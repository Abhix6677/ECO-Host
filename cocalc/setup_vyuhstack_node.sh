#!/usr/bin/env bash
# ==============================================================================
# EcoHost Cloud Node Setup Script (for VyuhStack / LeetCode VM)
# ==============================================================================

set -e

echo "========================================================"
echo " 🚀 Setting up EcoHost Multi-Runtime Node on VyuhStack VM..."
echo "========================================================"

PORT=9000
SECRET="${COCALC_SECRET_KEY:?COCALC_SECRET_KEY must be set (generate one with: openssl rand -hex 32)}"

# 1. Kill any existing instances
pkill -f "deploy_receiver.py" 2>/dev/null || true
pkill -f "python3.*receiver" 2>/dev/null || true
pkill -f "cloudflared" 2>/dev/null || true
fuser -k $PORT/tcp 2>/dev/null || true
sleep 1

# 2. Ensure dependencies are installed (PHP CLI, Curl, Unzip)
echo "📦 Installing runtime dependencies (Python3, PHP-CLI, Unzip)..."
if command -v sudo >/dev/null 2>&1; then
    sudo apt update -y && sudo apt install -y python3 php-cli php-mbstring php-xml php-curl php-sqlite3 unzip curl tar || true
else
    apt update -y && apt install -y python3 php-cli php-mbstring php-xml php-curl php-sqlite3 unzip curl tar 2>/dev/null || true
fi

# 3. Download cloudflared if not present
if [ ! -f "$HOME/cloudflared" ]; then
    echo "⬇️ Downloading cloudflared..."
    curl -sSL "https://github.com/cloudflare/cloudflared/releases/latest/download/cloudflared-linux-amd64" -o "$HOME/cloudflared"
    chmod +x "$HOME/cloudflared"
fi

# 4. Deploy Master Python Receiver Daemon
echo "⚡ Writing multi-runtime deploy receiver daemon..."
cat << 'PYEOF' > ~/deploy_receiver.py
#!/usr/bin/env python3
"""
EcoHost CoCalc Multi-Runtime Webhook Receiver & Process Supervisor
==================================================================
Python 3.10+, standard library only.

Supports:
  - Static HTML/CSS/JS websites
  - Vanilla PHP applications (php -S built-in server)
  - Laravel enterprise applications (php -S with public/ docroot & .env injection)
  - Node.js applications (Express, Fastify, Next.js, etc.)
  - Python applications (Flask, FastAPI, Django, etc.)

Endpoints:
  GET  /health                  Health check
  POST /api/deploy              Deploy a multi-runtime site (multipart/form-data or application/zip)
  DEL  /api/site/{site_uuid}    Delete a deployed site & terminate supervised process
  GET  /site/{slug}/*           Reverse proxy to dynamic process or serve static files
  POST /site/{slug}/*           Reverse proxy all HTTP verbs to dynamic process
  PUT  /site/{slug}/*           Reverse proxy PUT requests
  DEL  /site/{slug}/*           Reverse proxy DELETE requests
  PATCH /site/{slug}/*          Reverse proxy PATCH requests
  OPTIONS /site/{slug}/*        Reverse proxy OPTIONS requests
"""

import argparse
import base64
import datetime
import http.client
import io
import json
import logging
import os
import platform
import re
import shutil
import socket
import subprocess
import sys
import threading
import time
import uuid
import zipfile
from http.server import BaseHTTPRequestHandler, HTTPServer
from pathlib import Path
from socketserver import ThreadingMixIn
from threading import Thread

# ---------------------------------------------------------------------------
# Configuration
# ---------------------------------------------------------------------------

DEFAULT_PORT   = 9000
DEFAULT_SECRET = ""  # No default: a cluster secret is required (see main()).
BASE_DIR       = Path(os.path.expanduser("~/websites"))
PUBLIC_DIR     = BASE_DIR / "public_sites"
TASKS_DIR      = BASE_DIR / "tasks"
WORKSPACE_DIR  = BASE_DIR / "workspace"

CLOUDFLARE_URL: str = ""
SECRET_TOKEN:   str = DEFAULT_SECRET
ECOHOST_URL:    str = ""
NODE_TOKEN:     str = ""

def get_os_type() -> str:
    s = platform.system().lower()
    if "windows" in s:
        return "windows"
    if "darwin" in s:
        return "macos"
    if "linux" in s:
        if "com.termux" in os.environ.get("PREFIX", "") or os.path.exists("/data/data/com.termux"):
            return "termux"
        return "linux"
    return s

UNIVERSAL_FORBIDDEN_EXTENSIONS = {
    ".exe", ".bat", ".cmd", ".com", ".msi", ".scr", ".vbs",
    ".ps1", ".psm1", ".psd1", ".dll", ".so", ".dylib",
    ".jar", ".war", ".class", ".asp", ".aspx", ".cfm", ".cgi"
}

STATIC_ONLY_FORBIDDEN_EXTENSIONS = {
    ".php", ".php3", ".php4", ".php5", ".php7", ".php8", ".phtml", ".phar",
    ".py", ".pyc", ".rb", ".pl", ".lua", ".sh", ".bash", ".zsh", ".fish"
}

# ---------------------------------------------------------------------------
# Logging
# ---------------------------------------------------------------------------

logging.basicConfig(
    level=logging.INFO,
    format="%(asctime)s [%(levelname)s] %(message)s",
    datefmt="%Y-%m-%d %H:%M:%S",
    handlers=[logging.StreamHandler(sys.stdout)],
)
log = logging.getLogger("ecohost")

# ---------------------------------------------------------------------------
# MIME types
# ---------------------------------------------------------------------------

MIME_TYPES = {
    ".html": "text/html; charset=utf-8",
    ".htm":  "text/html; charset=utf-8",
    ".css":  "text/css",
    ".js":   "application/javascript",
    ".mjs":  "application/javascript",
    ".json": "application/json",
    ".png":  "image/png",
    ".jpg":  "image/jpeg",
    ".jpeg": "image/jpeg",
    ".gif":  "image/gif",
    ".svg":  "image/svg+xml",
    ".ico":  "image/x-icon",
    ".webp": "image/webp",
    ".woff": "font/woff",
    ".woff2":"font/woff2",
    ".ttf":  "font/ttf",
    ".otf":  "font/otf",
    ".pdf":  "application/pdf",
    ".txt":  "text/plain; charset=utf-8",
    ".xml":  "application/xml",
}

# ---------------------------------------------------------------------------
# Process Supervisor for Multi-Runtime Dynamic Hosting
# ---------------------------------------------------------------------------

class ProcessSupervisor:
    """
    Supervises background runtime processes (PHP CLI, Node.js, Python)
    allocated on dynamic local ports (10000 - 10500).
    """
    PORT_RANGE_START = 10000
    PORT_RANGE_END   = 10500

    def __init__(self, state_file: Path):
        self.state_file = state_file
        self.lock = threading.RLock()
        self.sites: dict[str, dict] = {}        # site_uuid -> site metadata & Popen object
        self.slug_to_uuid: dict[str, str] = {}  # site_slug -> site_uuid
        self.active_tasks: dict[str, dict] = {} # task_uuid -> running task metadata
        self._load_state()

    def _load_state(self) -> None:
        if self.state_file.exists():
            try:
                data = json.loads(self.state_file.read_text(encoding="utf-8"))
                for s_uuid, info in data.items():
                    # Record known metadata without dead Popen handles
                    self.sites[s_uuid] = {
                        "site_uuid":     info.get("site_uuid", s_uuid),
                        "site_slug":     info.get("site_slug", s_uuid),
                        "project_type":  info.get("project_type", "static"),
                        "port":          int(info.get("port", 0)),
                        "docroot":       info.get("docroot", ""),
                        "entry_point":   info.get("entry_point", ""),
                        "start_command": info.get("start_command", ""),
                        "process":       None,
                        "pid":           None,
                        "status":        "stopped",
                    }
                    if info.get("site_slug"):
                        self.slug_to_uuid[info["site_slug"]] = s_uuid
            except Exception as e:
                log.warning("Could not read supervisor state file: %s", e)

    def _save_state(self) -> None:
        try:
            serializable = {}
            for s_uuid, info in self.sites.items():
                serializable[s_uuid] = {
                    "site_uuid":     info.get("site_uuid"),
                    "site_slug":     info.get("site_slug"),
                    "project_type":  info.get("project_type"),
                    "port":          info.get("port"),
                    "docroot":       info.get("docroot"),
                    "entry_point":   info.get("entry_point"),
                    "start_command": info.get("start_command"),
                    "pid":           info.get("pid"),
                    "status":        info.get("status"),
                }
            self.state_file.write_text(json.dumps(serializable, indent=2), encoding="utf-8")
        except Exception as e:
            log.warning("Could not persist supervisor state: %s", e)

    def is_port_in_use(self, port: int) -> bool:
        with socket.socket(socket.AF_INET, socket.SOCK_STREAM) as s:
            s.settimeout(0.5)
            return s.connect_ex(("127.0.0.1", port)) == 0

    def allocate_port(self) -> int:
        with self.lock:
            assigned_ports = {
                info["port"] for info in self.sites.values()
                if info.get("port") and info.get("status") == "running"
            }
            for port in range(self.PORT_RANGE_START, self.PORT_RANGE_END):
                if port not in assigned_ports and not self.is_port_in_use(port):
                    return port
            raise RuntimeError("No free dynamic ports available in range 10000-10500")

    def start_site(
        self,
        site_uuid: str,
        site_slug: str,
        project_type: str,
        work_dir: Path,
        docroot: str = "",
        entry_point: str = "",
        start_command: str = "",
        env_vars: dict = None,
    ) -> int:
        with self.lock:
            self._stop_site_locked(site_uuid)

            if project_type == "static":
                self.sites[site_uuid] = {
                    "site_uuid":    site_uuid,
                    "site_slug":    site_slug,
                    "project_type": "static",
                    "port":         None,
                    "docroot":      docroot,
                    "entry_point":  entry_point or "index.html",
                    "process":      None,
                    "pid":          None,
                    "status":       "static",
                }
                self.slug_to_uuid[site_slug] = site_uuid
                self._save_state()
                return 0

            port = self.allocate_port()

            # Build command and environment
            env = os.environ.copy()
            env["PORT"] = str(port)
            if env_vars:
                for k, v in env_vars.items():
                    env[str(k)] = str(v)

            cmd = ""
            if project_type == "laravel":
                # Ensure server.php router script exists in project root for clean rewrites
                server_php = work_dir / "server.php"
                if not server_php.exists():
                    server_php.write_text(
                        "<?php\n\n"
                        "/**\n"
                        " * Laravel Built-in Web Server Router for EcoHost\n"
                        " */\n\n"
                        "$uri = urldecode(\n"
                        "    parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? ''\n"
                        ");\n\n"
                        "if ($uri !== '/' && file_exists(__DIR__ . '/public' . $uri)) {\n"
                        "    return false;\n"
                        "}\n\n"
                        "require_once __DIR__ . '/public/index.php';\n",
                        encoding="utf-8"
                    )

                artisan_php = work_dir / "artisan"
                if not artisan_php.exists() and (work_dir / "bootstrap" / "app.php").exists():
                    artisan_php.write_text(
                        "#!/usr/bin/env php\n<?php\n"
                        "use Illuminate\\Foundation\\Application;\n"
                        "use Symfony\\Component\\Console\\Input\\ArgvInput;\n"
                        "define('LARAVEL_START', microtime(true));\n"
                        "if (file_exists(__DIR__ . '/vendor/autoload.php')) {\n"
                        "    require __DIR__ . '/vendor/autoload.php';\n"
                        "}\n"
                        "$app = require_once __DIR__ . '/bootstrap/app.php';\n"
                        "$status = $app->handleCommand(new ArgvInput);\n"
                        "exit($status);\n",
                        encoding="utf-8"
                    )

                # Prefer server.php router so subpaths & assets rewrite properly
                if not start_command or "-t public" in start_command:
                    cmd = f"php -S 127.0.0.1:{port} server.php"
                else:
                    cmd = (start_command.replace("$PORT", str(port))
                                       .replace("${PORT}", str(port))
                                       .replace("{port}", str(port)))
            elif start_command:
                cmd = (start_command.replace("$PORT", str(port))
                                   .replace("${PORT}", str(port))
                                   .replace("{port}", str(port)))
            elif project_type == "php":
                target_doc = docroot if docroot else "."
                cmd = f"php -S 127.0.0.1:{port} -t {target_doc}"
            elif project_type == "nodejs":
                ep = entry_point or "server.js"
                cmd = f"node {ep}"
            elif project_type == "python":
                ep = entry_point or "app.py"
                cmd = f"python3 {ep}"

            log_file_path = work_dir / ".process.log"
            log_file = open(log_file_path, "a", encoding="utf-8")

            log.info("Starting supervised %s server for %s on port %d: %s", project_type, site_slug, port, cmd)

            try:
                proc = subprocess.Popen(
                    cmd,
                    shell=True,
                    cwd=str(work_dir),
                    env=env,
                    stdout=log_file,
                    stderr=subprocess.STDOUT,
                )
            except Exception as e:
                log_file.close()
                log.error("Failed to launch process for site %s: %s", site_uuid, e)
                raise

            self.sites[site_uuid] = {
                "site_uuid":     site_uuid,
                "site_slug":     site_slug,
                "project_type":  project_type,
                "port":          port,
                "docroot":       docroot,
                "entry_point":   entry_point,
                "start_command": cmd,
                "process":       proc,
                "pid":           proc.pid,
                "status":        "running",
                "started_at":    time.time(),
            }
            self.slug_to_uuid[site_slug] = site_uuid
            self._save_state()

            # Allow runtime server a brief moment to initialize
            time.sleep(0.3)
            return port

    def _stop_site_locked(self, site_uuid: str) -> None:
        info = self.sites.get(site_uuid)
        if not info:
            return

        proc = info.get("process")
        if proc and proc.poll() is None:
            log.info("Stopping supervised process (PID %d) for site %s", proc.pid, site_uuid)
            try:
                proc.terminate()
                proc.wait(timeout=2)
            except Exception:
                try:
                    proc.kill()
                except Exception:
                    pass

        info["status"] = "stopped"
        info["process"] = None
        self._save_state()

    def stop_site(self, site_uuid: str) -> None:
        with self.lock:
            self._stop_site_locked(site_uuid)

    def get_site(self, identifier: str) -> dict | None:
        with self.lock:
            site_uuid = self.slug_to_uuid.get(identifier, identifier)
            info = self.sites.get(site_uuid)
            if not info:
                # Auto-discover unmanaged directory on disk if present
                for cand in (identifier, site_uuid):
                    cand_dir = PUBLIC_DIR / cand
                    if cand_dir.exists() and cand_dir.is_dir():
                        ptype = "static"
                        docroot = ""
                        entry_point = ""
                        if (cand_dir / "artisan").exists() or (cand_dir / "public" / "index.php").exists():
                            ptype = "laravel"
                            docroot = "public"
                            entry_point = "public/index.php"
                        elif (cand_dir / "package.json").exists():
                            ptype = "nodejs"
                        elif (cand_dir / "index.php").exists():
                            ptype = "php"
                            entry_point = "index.php"
                        elif (cand_dir / "app.py").exists() or (cand_dir / "main.py").exists():
                            ptype = "python"

                        if ptype != "static":
                            try:
                                self.start_site(
                                    site_uuid=cand,
                                    site_slug=cand,
                                    project_type=ptype,
                                    work_dir=cand_dir,
                                    docroot=docroot,
                                    entry_point=entry_point,
                                )
                                info = self.sites.get(cand)
                                break
                            except Exception as e:
                                log.warning("Auto-registration on access failed for %s: %s", cand, e)

            if not info:
                return None

            # Verify process health if running
            proc = info.get("process")
            if proc is not None:
                if proc.poll() is not None:
                    info["status"] = "crashed"
                    info["process"] = None

            return info

    def ensure_running(self, identifier: str) -> None:
        """
        Auto-revive dynamic process if stopped/crashed and directory still exists.
        """
        with self.lock:
            site_uuid = self.slug_to_uuid.get(identifier, identifier)
            info = self.sites.get(site_uuid)
            if not info or info.get("project_type") == "static":
                return

            proc = info.get("process")
            if proc is not None and proc.poll() is None:
                return  # Still running

            # Check if directory exists
            work_dir = PUBLIC_DIR / site_uuid
            if not work_dir.exists():
                work_dir = PUBLIC_DIR / info.get("site_slug", "")
            if not work_dir.exists():
                return

            log.info("Auto-reviving dynamic process for site %s (%s)", site_uuid, info.get("site_slug"))
            try:
                self.start_site(
                    site_uuid=site_uuid,
                    site_slug=info.get("site_slug", site_uuid),
                    project_type=info.get("project_type", "laravel"),
                    work_dir=work_dir,
                    docroot=info.get("docroot", ""),
                    entry_point=info.get("entry_point", ""),
                    start_command=info.get("start_command", ""),
                )
            except Exception as e:
                log.warning("Failed to auto-revive process for site %s: %s", site_uuid, e)

    def register_task(self, task_uuid: str, proc: subprocess.Popen, metadata: dict) -> None:
        with self.lock:
            self.active_tasks[task_uuid] = {
                "task_uuid": task_uuid,
                "process": proc,
                "pid": proc.pid,
                "metadata": metadata,
                "started_at": time.time(),
            }

    def unregister_task(self, task_uuid: str) -> None:
        with self.lock:
            self.active_tasks.pop(task_uuid, None)

    def cancel_task(self, task_uuid: str) -> bool:
        with self.lock:
            task = self.active_tasks.get(task_uuid)
            if not task:
                return False
            proc = task.get("process")
            if proc and proc.poll() is None:
                try:
                    proc.terminate()
                    proc.wait(timeout=2)
                except Exception:
                    try:
                        proc.kill()
                    except Exception:
                        pass
                return True
            return False


SUPERVISOR: ProcessSupervisor = None

# ---------------------------------------------------------------------------
# Request Handler
# ---------------------------------------------------------------------------

class ReceiverHandler(BaseHTTPRequestHandler):

    server_version = "EcoHostReceiver/2.0-MultiRuntime"
    protocol_version = "HTTP/1.1"

    def _send(self, status: int, data: dict) -> None:
        body = json.dumps(data, indent=2).encode("utf-8")
        self.send_response(status)
        self.send_header("Content-Type", "application/json")
        self.send_header("Content-Length", str(len(body)))
        self.send_header("Access-Control-Allow-Origin", "*")
        self.send_header("Access-Control-Allow-Headers", "*")
        self.send_header("Access-Control-Allow-Methods", "GET, POST, PUT, DELETE, OPTIONS")
        self.send_header("Connection", "close")
        self.end_headers()
        self.wfile.write(body)

    def _ok(self, data: dict) -> None:
        self._send(200, data)

    def _err(self, status: int, message: str) -> None:
        log.warning("HTTP %d — %s", status, message)
        self._send(status, {"status": "error", "message": message})

    def _auth(self) -> bool:
        tok = (
            self.headers.get("X-EcoHost-Token", "")
            or self.headers.get("X-Node-Token", "")
            or self.headers.get("Authorization", "").replace("Bearer ", "").strip()
        )
        # Fail closed: with no secret configured, nothing authenticates.
        if not tok:
            return False
        if SECRET_TOKEN and tok == SECRET_TOKEN:
            return True
        if NODE_TOKEN and tok == NODE_TOKEN:
            return True
        return False

    def log_message(self, fmt, *args):
        log.info("%s - %s", self.address_string(), fmt % args)

    # -----------------------------------------------------------------------
    # Reverse Proxying to Supervised Process
    # -----------------------------------------------------------------------

    def _try_proxy_request(self, method: str) -> bool:
        """
        Check if request path matches /site/{slug}/... or /storage/sites/{slug}/...
        If a supervised dynamic process is active for this slug, proxy the request.
        """
        path_without_qs = self.path.split("?")[0]
        prefix = None
        for p in ("/storage/sites/", "/site/", "/s/"):
            if path_without_qs.startswith(p):
                prefix = p
                break

        if not prefix:
            return False

        rel = path_without_qs[len(prefix):].lstrip("/")
        parts = rel.split("/", 1)
        site_identifier = parts[0]
        sub_path = parts[1] if len(parts) > 1 else ""

        site_info = SUPERVISOR.get_site(site_identifier)
        if not site_info:
            return False

        if site_info.get("project_type") == "static":
            return False  # Static files served directly

        # Ensure dynamic process is running, auto-reviving if needed
        SUPERVISOR.ensure_running(site_identifier)
        site_info = SUPERVISOR.get_site(site_identifier)

        port = site_info.get("port")
        if not port:
            return False

        # Read incoming request body if present
        body = None
        content_length = int(self.headers.get("Content-Length", "0"))
        if content_length > 0:
            body = self.rfile.read(content_length)

        # Forward request to dynamic local server
        qs = ""
        if "?" in self.path:
            qs = self.path.split("?", 1)[1]

        # Dynamic frameworks handle root route '/'; rewrite index.html / index.php to '/'
        clean_sub = sub_path.strip("/")
        if clean_sub in ("index.html", "index.php") and site_info.get("project_type") in ("laravel", "php", "nodejs", "python"):
            sub_path = ""

        target_path = "/" + sub_path.lstrip("/")
        if qs:
            target_path += "?" + qs

        forward_headers = {}
        for k, v in self.headers.items():
            if k.lower() not in ("host", "connection", "transfer-encoding"):
                forward_headers[k] = v
        host_hdr = self.headers.get("Host", f"127.0.0.1:{port}")
        forward_headers["Host"] = f"127.0.0.1:{port}"
        forward_headers["X-Forwarded-Host"] = host_hdr
        forward_headers["X-Forwarded-Proto"] = "https" if ("ngrok" in host_hdr or "cloudflare" in host_hdr or "https" in self.headers.get("X-Forwarded-Proto", "")) else "http"
        forward_headers["X-Forwarded-For"] = self.client_address[0] if self.client_address else "127.0.0.1"

        try:
            conn = http.client.HTTPConnection("127.0.0.1", port, timeout=30)
            conn.request(method, target_path, body=body, headers=forward_headers)
            resp = conn.getresponse()
            resp_data = resp.read()

            self.send_response(resp.status)
            for h_key, h_val in resp.getheaders():
                if h_key.lower() not in ("connection", "transfer-encoding"):
                    self.send_header(h_key, h_val)
            self.send_header("Content-Length", str(len(resp_data)))
            self.end_headers()
            self.wfile.write(resp_data)
            conn.close()

            self._record_access_log(site_identifier, sub_path, resp.status, method)
            return True

        except Exception as e:
            log.warning("Proxy error connecting to 127.0.0.1:%d for site %s: %s", port, site_identifier, e)
            self._record_access_log(site_identifier, sub_path, 502, method)
            self._err(502, f"EcoHost Node: Upstream process error on port {port}: {e}")
            return True

    # -----------------------------------------------------------------------
    # Route Handlers for All Verbs
    # -----------------------------------------------------------------------

    def do_GET(self) -> None:
        path = self.path.split("?")[0]

        # Health check
        if path in ("/health", "/api/health"):
            ram_info = {"total_gb": 0.0, "used_gb": 0.0, "free_gb": 0.0, "percent": 0.0, "total_bytes": 0, "used_bytes": 0, "available_bytes": 0}
            try:
                mem = {}
                with open("/proc/meminfo") as f:
                    for line in f:
                        parts = line.split(":")
                        if len(parts) == 2:
                            mem[parts[0].strip()] = int(parts[1].split()[0])
                total_kb = mem.get("MemTotal", 0)
                avail_kb = mem.get("MemAvailable", mem.get("MemFree", 0))
                used_kb = max(0, total_kb - avail_kb)
                total_bytes = total_kb * 1024
                avail_bytes = avail_kb * 1024
                used_bytes = used_kb * 1024
                ram_info = {
                    "total_gb": round(total_kb / (1024 * 1024), 2),
                    "used_gb": round(used_kb / (1024 * 1024), 2),
                    "free_gb": round(avail_kb / (1024 * 1024), 2),
                    "percent": round((used_kb / total_kb) * 100, 1) if total_kb > 0 else 0.0,
                    "total_bytes": total_bytes,
                    "used_bytes": used_bytes,
                    "available_bytes": avail_bytes,
                }
            except Exception:
                pass

            storage_info = {"total_gb": 0.0, "used_gb": 0.0, "free_gb": 0.0, "percent": 0.0, "total_bytes": 0, "used_bytes": 0, "available_bytes": 0}
            try:
                du = shutil.disk_usage(str(BASE_DIR))
                storage_info = {
                    "total_gb": round(du.total / (1024**3), 2),
                    "used_gb": round(du.used / (1024**3), 2),
                    "free_gb": round(du.free / (1024**3), 2),
                    "percent": round((du.used / du.total) * 100, 1) if du.total > 0 else 0.0,
                    "total_bytes": du.total,
                    "used_bytes": du.used,
                    "available_bytes": du.free,
                }
            except Exception:
                pass

            cpu_percent = 0.0
            try:
                load = os.getloadavg()[0]
                cpus = os.cpu_count() or 1
                cpu_percent = round(min(100.0, (load / cpus) * 100), 1)
            except Exception:
                pass

            self._ok({
                "status":           "healthy",
                "version":          "2.0-MultiRuntime",
                "engine":           "EcoHost-Cloud-VM",
                "server":           "EcoHost Multi-Runtime Receiver",
                "ram":              ram_info,
                "storage":          storage_info,
                "cpu_percent":      cpu_percent,
                "cpu":              {"usage_percent": cpu_percent},
                "storage_dir":      str(BASE_DIR),
                "public_sites":     str(PUBLIC_DIR),
                "cloudflare":       CLOUDFLARE_URL or "(not configured)",
                "active_processes": len([s for s in SUPERVISOR.sites.values() if s.get("status") == "running"]),
            })
            return

        # Cluster telemetry & health
        if path == "/api/cluster/info":
            ram_info = {"total_gb": 0.0, "used_gb": 0.0, "free_gb": 0.0, "percent": 0.0, "total_bytes": 0, "used_bytes": 0, "available_bytes": 0}
            try:
                mem = {}
                with open("/proc/meminfo") as f:
                    for line in f:
                        parts = line.split(":")
                        if len(parts) == 2:
                            mem[parts[0].strip()] = int(parts[1].split()[0])
                total_kb = mem.get("MemTotal", 0)
                avail_kb = mem.get("MemAvailable", mem.get("MemFree", 0))
                used_kb = max(0, total_kb - avail_kb)
                ram_info = {
                    "total_mb": round(total_kb / 1024.0, 1),
                    "used_mb": round(used_kb / 1024.0, 1),
                    "free_mb": round(avail_kb / 1024.0, 1),
                    "percent": round((used_kb / total_kb) * 100, 1) if total_kb > 0 else 0.0,
                }
            except Exception:
                pass

            cpu_percent = 0.0
            cpus = os.cpu_count() or 1
            try:
                load = os.getloadavg()[0]
                cpu_percent = round(min(100.0, (load / cpus) * 100), 1)
            except Exception:
                pass

            du_mb = {"total": 10240.0, "used": 1024.0, "free": 9216.0, "percent": 10.0}
            try:
                du = shutil.disk_usage(str(BASE_DIR))
                du_mb = {
                    "total": round(du.total / (1024 * 1024), 1),
                    "used": round(du.used / (1024 * 1024), 1),
                    "free": round(du.free / (1024 * 1024), 1),
                    "percent": round((du.used / max(du.total, 1)) * 100, 1),
                }
            except Exception:
                pass

            runtimes = ["shell"]
            for cmd, name in [("python3", "python"), ("node", "nodejs"), ("php", "php"), ("docker", "docker")]:
                if shutil.which(cmd): runtimes.append(name)

            self._ok({
                "status": "ok",
                "os_type": "linux",
                "architecture": platform.machine(),
                "cpu_cores": cpus,
                "cpu_usage": cpu_percent,
                "ram_total_mb": ram_info.get("total_mb", 1024.0),
                "ram_used_mb": ram_info.get("used_mb", 256.0),
                "ram_free_mb": ram_info.get("free_mb", 768.0),
                "ram_usage": ram_info.get("percent", 25.0),
                "disk_total_mb": du_mb["total"],
                "disk_used_mb": du_mb["used"],
                "disk_free_mb": du_mb["free"],
                "disk_usage": du_mb["percent"],
                "supported_runtimes": runtimes,
                "active_processes": len([s for s in SUPERVISOR.sites.values() if s.get("status") == "running"]),
                "active_tasks": len(SUPERVISOR.active_tasks),
            })
            return

        # File download / list
        if path == "/api/files/download":
            self._handle_file_download()
            return

        if path == "/api/files/list":
            self._handle_file_list()
            return

        # Site visitor logs
        if path.startswith("/api/site/") and path.endswith("/logs"):
            parts = path.strip("/").split("/")
            if len(parts) == 4:
                site_uuid = parts[2]
                self._get_site_logs(site_uuid)
                return

        # Check if dynamic process handles GET
        if self._try_proxy_request("GET"):
            return

        # Fallback to static file server
        if path.startswith(("/storage/sites/", "/site/", "/s/")):
            self._serve_static(path)
            return

        self._err(404, "Not found.")

    def do_HEAD(self) -> None:
        self.do_GET()

    def do_POST(self) -> None:
        path = self.path.split("?")[0]
        if path == "/api/deploy":
            self._handle_deploy()
            return

        if path == "/api/terminal/execute":
            self._handle_terminal_execute()
            return

        if path == "/api/terminal/stream":
            self._handle_terminal_stream()
            return

        if path == "/api/jobs/execute-task":
            self._handle_execute_task()
            return

        if path == "/api/jobs/cancel":
            self._handle_cancel_task()
            return

        if path == "/api/files/upload":
            self._handle_file_upload()
            return

        if self._try_proxy_request("POST"):
            return

        self._err(404, "Not found.")

    def do_PUT(self) -> None:
        if self._try_proxy_request("PUT"):
            return
        self._err(404, "Not found.")

    def do_PATCH(self) -> None:
        if self._try_proxy_request("PATCH"):
            return
        self._err(404, "Not found.")

    def do_OPTIONS(self) -> None:
        if self._try_proxy_request("OPTIONS"):
            return
        self._err(404, "Not found.")

    def do_DELETE(self) -> None:
        prefix = "/api/site/"
        if self.path.startswith(prefix):
            self._handle_delete(self.path[len(prefix):].strip("/"))
            return

        if self._try_proxy_request("DELETE"):
            return

        self._err(404, "Not found.")

    # -----------------------------------------------------------------------
    # Terminal & Distributed Computing Handlers
    # -----------------------------------------------------------------------

    def _handle_terminal_execute(self) -> None:
        if not self._auth():
            self._err(401, "Unauthorized: invalid token.")
            return

        try:
            content_length = int(self.headers.get("Content-Length", "0"))
            raw_body = self.rfile.read(content_length)
            payload = json.loads(raw_body.decode("utf-8")) if raw_body else {}
        except Exception as e:
            self._err(400, f"Malformed JSON: {e}")
            return

        command = payload.get("command", "").strip()
        if not command:
            self._err(400, "Missing required 'command' field.")
            return

        timeout_sec = min(int(payload.get("timeout", 60)), 600)
        req_cwd = payload.get("working_dir") or payload.get("cwd") or ""
        env_vars = payload.get("env", {})

        WORKSPACE_DIR.mkdir(parents=True, exist_ok=True)
        if req_cwd:
            expanded = os.path.expanduser(str(req_cwd))
            if os.path.isabs(expanded) and os.path.isdir(expanded):
                run_cwd = Path(expanded)
            else:
                target_cwd = (BASE_DIR / str(req_cwd).lstrip("/\\")).resolve()
                if target_cwd.is_dir():
                    run_cwd = target_cwd
                else:
                    run_cwd = WORKSPACE_DIR
        else:
            run_cwd = WORKSPACE_DIR

        env = os.environ.copy()
        for k, v in env_vars.items():
            env[str(k)] = str(v)

        log.info("Executing terminal command: %s [CWD: %s, Timeout: %ds]", command, run_cwd, timeout_sec)
        start_time = time.time()
        try:
            is_windows = platform.system() == "Windows"
            CWD_MARKER = "___ECOHOST_CWD___"
            if not is_windows:
                wrapped_cmd = f"{command}\n__ec_code=$?\necho '{CWD_MARKER}'\npwd\nexit $__ec_code"
            else:
                wrapped_cmd = f"{command} & echo {CWD_MARKER} & cd"

            proc = subprocess.Popen(
                wrapped_cmd,
                shell=True,
                cwd=str(run_cwd),
                env=env,
                stdout=subprocess.PIPE,
                stderr=subprocess.PIPE,
            )
            stdout_bytes, stderr_bytes = proc.communicate(timeout=timeout_sec)
            elapsed_ms = round((time.time() - start_time) * 1000, 2)

            stdout_str = stdout_bytes.decode("utf-8", errors="replace")
            stderr_str = stderr_bytes.decode("utf-8", errors="replace")

            new_cwd = str(run_cwd)
            if CWD_MARKER in stdout_str:
                parts = stdout_str.split(CWD_MARKER)
                stdout_str = parts[0]
                tail = parts[1].strip()
                if tail:
                    detected_cwd = tail.splitlines()[-1].strip()
                    if os.path.isdir(detected_cwd):
                        new_cwd = detected_cwd

            MAX_BUF = 512 * 1024
            if len(stdout_str) > MAX_BUF: stdout_str = stdout_str[:MAX_BUF] + "\n... [truncated]"
            if len(stderr_str) > MAX_BUF: stderr_str = stderr_str[:MAX_BUF] + "\n... [truncated]"

            self._ok({
                "status": "success",
                "exit_code": proc.returncode,
                "stdout": stdout_str,
                "stderr": stderr_str,
                "execution_time_ms": elapsed_ms,
                "cwd": new_cwd,
                "node_os": get_os_type(),
            })
        except subprocess.TimeoutExpired:
            proc.kill()
            self._ok({
                "status": "timeout",
                "exit_code": 124,
                "stdout": "",
                "stderr": f"Command timed out after {timeout_sec}s.",
                "execution_time_ms": round((time.time() - start_time) * 1000, 2),
                "cwd": str(run_cwd),
                "node_os": get_os_type(),
            })
        except Exception as exc:
            self._err(500, f"Execution failed: {exc}")

    def _handle_terminal_stream(self) -> None:
        if not self._auth():
            self._err(401, "Unauthorized: invalid token.")
            return

        try:
            content_length = int(self.headers.get("Content-Length", "0"))
            raw_body = self.rfile.read(content_length)
            payload = json.loads(raw_body.decode("utf-8")) if raw_body else {}
        except Exception as e:
            self._err(400, f"Malformed JSON: {e}")
            return

        command = payload.get("command", "").strip()
        if not command:
            self._err(400, "Missing required 'command' field.")
            return

        timeout_sec = min(int(payload.get("timeout", 60)), 600)
        req_cwd = payload.get("working_dir") or payload.get("cwd") or ""
        WORKSPACE_DIR.mkdir(parents=True, exist_ok=True)
        if req_cwd:
            expanded = os.path.expanduser(str(req_cwd))
            if os.path.isabs(expanded) and os.path.isdir(expanded):
                run_cwd = Path(expanded)
            else:
                target_cwd = (BASE_DIR / str(req_cwd).lstrip("/\\")).resolve()
                run_cwd = target_cwd if target_cwd.is_dir() else WORKSPACE_DIR
        else:
            run_cwd = WORKSPACE_DIR

        env = os.environ.copy()
        for k, v in payload.get("env", {}).items():
            env[str(k)] = str(v)

        self.send_response(200)
        self.send_header("Content-Type", "text/event-stream")
        self.send_header("Cache-Control", "no-cache")
        self.send_header("Connection", "keep-alive")
        self.send_header("Access-Control-Allow-Origin", "*")
        self.end_headers()

        def send_sse(event_name: str, data_dict: dict):
            try:
                msg = f"event: {event_name}\ndata: {json.dumps(data_dict)}\n\n"
                self.wfile.write(msg.encode("utf-8"))
                self.wfile.flush()
            except Exception:
                pass

        start_time = time.time()
        try:
            proc = subprocess.Popen(
                command,
                shell=True,
                cwd=str(run_cwd),
                env=env,
                stdout=subprocess.PIPE,
                stderr=subprocess.STDOUT,
                bufsize=1,
            )
                bufsize=1,
            )
            send_sse("start", {"command": command, "pid": proc.pid, "os": "linux"})

            while True:
                line = proc.stdout.readline()
                if not line:
                    if proc.poll() is not None:
                        break
                    time.sleep(0.05)
                    continue

                send_sse("output", {"text": line.decode("utf-8", errors="replace")})

                if time.time() - start_time > timeout_sec:
                    proc.kill()
                    send_sse("output", {"text": f"\n[Process killed: exceeded timeout of {timeout_sec}s]\n"})
                    break

            proc.wait(timeout=2)
            elapsed_ms = round((time.time() - start_time) * 1000, 2)
            send_sse("exit", {"exit_code": proc.returncode, "execution_time_ms": elapsed_ms})
        except Exception as exc:
            send_sse("error", {"message": str(exc)})

    def _handle_execute_task(self) -> None:
        if not self._auth():
            self._err(401, "Unauthorized.")
            return

        try:
            content_length = int(self.headers.get("Content-Length", "0"))
            raw_body = self.rfile.read(content_length)
            payload = json.loads(raw_body.decode("utf-8")) if raw_body else {}
        except Exception as e:
            self._err(400, f"Malformed JSON: {e}")
            return

        task_uuid   = payload.get("task_uuid", f"task_{uuid.uuid4().hex[:12]}")
        job_uuid    = payload.get("job_uuid", "job_direct")
        command     = payload.get("command", "").strip()
        runtime     = payload.get("runtime", "shell").lower()
        input_data  = payload.get("input_data")
        timeout_sec = min(int(payload.get("timeout", 60)), 600)
        env_vars    = payload.get("env", {})

        if not command and not input_data:
            self._err(400, "Missing command or input_data.")
            return

        task_dir = TASKS_DIR / task_uuid
        task_dir.mkdir(parents=True, exist_ok=True)

        input_file = task_dir / "input.json"
        if input_data is not None:
            if isinstance(input_data, (dict, list)):
                input_file.write_text(json.dumps(input_data, indent=2), encoding="utf-8")
            else:
                input_file.write_text(str(input_data), encoding="utf-8")

        env = os.environ.copy()
        env["TASK_UUID"] = task_uuid
        env["JOB_UUID"]  = job_uuid
        env["TASK_DIR"]  = str(task_dir)
        env["INPUT_FILE"] = str(input_file)
        for k, v in env_vars.items():
            env[str(k)] = str(v)

        exec_cmd = command
        if runtime == "python":
            python_bin = sys.executable or "python3"
            if command.endswith(".py") and (task_dir / command).exists():
                exec_cmd = f"{python_bin} {command}"
            elif "\n" in command or not command.endswith(".py"):
                script_path = task_dir / "script.py"
                script_path.write_text(command, encoding="utf-8")
                exec_cmd = f"{python_bin} script.py"
        elif runtime == "nodejs":
            if "\n" in command or not command.endswith(".js"):
                script_path = task_dir / "script.js"
                script_path.write_text(command, encoding="utf-8")
                exec_cmd = "node script.js"
        elif runtime in ("dask", "ray"):
            python_bin = sys.executable or "python3"
            script_path = task_dir / f"{runtime}_task.py"
            script_path.write_text(command, encoding="utf-8")
            exec_cmd = f"{python_bin} {script_path.name}"

        log.info("Executing distributed task %s [%s]: %s", task_uuid, runtime, exec_cmd)
        start_time = time.time()
        try:
            proc = subprocess.Popen(
                exec_cmd,
                shell=True,
                cwd=str(task_dir),
                env=env,
                stdout=subprocess.PIPE,
                stderr=subprocess.PIPE,
            )
            SUPERVISOR.register_task(task_uuid, proc, {"job_uuid": job_uuid, "runtime": runtime})

            stdout_bytes, stderr_bytes = proc.communicate(timeout=timeout_sec)
            elapsed_ms = round((time.time() - start_time) * 1000, 2)
            SUPERVISOR.unregister_task(task_uuid)

            stdout_str = stdout_bytes.decode("utf-8", errors="replace")
            stderr_str = stderr_bytes.decode("utf-8", errors="replace")

            output_json_path = task_dir / "output.json"
            parsed_output = None
            if output_json_path.exists():
                try:
                    parsed_output = json.loads(output_json_path.read_text(encoding="utf-8"))
                except Exception:
                    pass

            self._ok({
                "status": "completed" if proc.returncode == 0 else "failed",
                "task_uuid": task_uuid,
                "job_uuid": job_uuid,
                "exit_code": proc.returncode,
                "stdout": stdout_str,
                "stderr": stderr_str,
                "output_data": parsed_output,
                "execution_time_ms": elapsed_ms,
                "node_os": "linux",
            })
        except subprocess.TimeoutExpired:
            SUPERVISOR.cancel_task(task_uuid)
            self._ok({
                "status": "timeout",
                "task_uuid": task_uuid,
                "job_uuid": job_uuid,
                "exit_code": 124,
                "stdout": "",
                "stderr": f"Task timed out after {timeout_sec}s.",
                "output_data": None,
                "execution_time_ms": round((time.time() - start_time) * 1000, 2),
                "node_os": "linux",
            })
        except Exception as exc:
            SUPERVISOR.unregister_task(task_uuid)
            self._err(500, f"Task failure: {exc}")

    def _handle_cancel_task(self) -> None:
        if not self._auth():
            self._err(401, "Unauthorized.")
            return
        try:
            content_length = int(self.headers.get("Content-Length", "0"))
            raw_body = self.rfile.read(content_length)
            payload = json.loads(raw_body.decode("utf-8")) if raw_body else {}
        except Exception as e:
            self._err(400, f"Malformed JSON: {e}")
            return
        task_uuid = payload.get("task_uuid", "")
        success = SUPERVISOR.cancel_task(task_uuid)
        self._ok({"status": "cancelled" if success else "not_found", "task_uuid": task_uuid})

    def _handle_file_upload(self) -> None:
        if not self._auth():
            self._err(401, "Unauthorized.")
            return

        dest_filename = self.headers.get("X-File-Path", "").strip().lstrip("/\\")
        if not dest_filename:
            dest_filename = f"upload_{int(time.time())}.bin"

        dest_path = (BASE_DIR / dest_filename).resolve()
        try:
            dest_path.relative_to(BASE_DIR.resolve())
        except ValueError:
            self._err(403, "Path traversal forbidden.")
            return

        dest_path.parent.mkdir(parents=True, exist_ok=True)
        length = int(self.headers.get("Content-Length", "0"))
        data = self.rfile.read(length)
        dest_path.write_bytes(data)
        self._ok({
            "status": "success",
            "file_path": str(dest_path),
            "size_bytes": len(data),
            "relative_path": dest_filename,
        })

    def _handle_file_download(self) -> None:
        if not self._auth():
            self._err(401, "Unauthorized.")
            return

        req_path = ""
        if "?" in self.path:
            from urllib.parse import parse_qs
            qs = parse_qs(self.path.split("?", 1)[1])
            req_path = qs.get("path", [""])[0]

        if not req_path:
            self._err(400, "Missing 'path' query parameter.")
            return

        file_path = (BASE_DIR / req_path.strip().lstrip("/\\")).resolve()
        try:
            file_path.relative_to(BASE_DIR.resolve())
        except ValueError:
            self._err(403, "Path traversal forbidden.")
            return

        if not file_path.exists() or not file_path.is_file():
            self._err(404, f"File not found: {req_path}")
            return

        content = file_path.read_bytes()
        content_type = MIME_TYPES.get(file_path.suffix.lower(), "application/octet-stream")
        self.send_response(200)
        self.send_header("Content-Type", content_type)
        self.send_header("Content-Length", str(len(content)))
        self.send_header("Content-Disposition", f'attachment; filename="{file_path.name}"')
        self.end_headers()
        self.wfile.write(content)

    def _handle_file_list(self) -> None:
        if not self._auth():
            self._err(401, "Unauthorized.")
            return

        req_dir = ""
        if "?" in self.path:
            from urllib.parse import parse_qs
            qs = parse_qs(self.path.split("?", 1)[1])
            req_dir = qs.get("dir", [""])[0]

        target_dir = (BASE_DIR / req_dir.strip().lstrip("/\\")).resolve()
        try:
            target_dir.relative_to(BASE_DIR.resolve())
        except ValueError:
            self._err(403, "Path traversal forbidden.")
            return

        if not target_dir.exists() or not target_dir.is_dir():
            self._err(404, "Directory not found.")
            return

        items = []
        try:
            for entry in target_dir.iterdir():
                stat = entry.stat()
                items.append({
                    "name": entry.name,
                    "is_dir": entry.is_dir(),
                    "size_bytes": stat.st_size if not entry.is_dir() else 0,
                    "modified_at": datetime.datetime.fromtimestamp(stat.st_mtime).isoformat(),
                })
        except Exception as e:
            self._err(500, f"Failed to list directory: {e}")
            return

        self._ok({
            "status": "success",
            "directory": str(target_dir),
            "items": items,
        })

    # -----------------------------------------------------------------------
    # Deployment Implementation
    # -----------------------------------------------------------------------

    def _handle_deploy(self) -> None:
        if not self._auth():
            self._err(401, "Unauthorized: invalid or missing X-EcoHost-Token.")
            return

        content_type = self.headers.get("Content-Type", "")
        form = {}
        zip_bytes = b""

        if "application/zip" in content_type or "application/octet-stream" in content_type:
            length = int(self.headers.get("Content-Length", "0"))
            zip_bytes = self.rfile.read(length)
            form["user_id"]        = self.headers.get("X-User-Id", "1").strip()
            form["site_uuid"]      = (self.headers.get("X-Site-Uuid") or self.headers.get("X-Site-Slug") or "site-" + uuid.uuid4().hex[:8]).strip()
            form["site_slug"]      = (self.headers.get("X-Site-Slug") or form["site_uuid"]).strip()
            form["project_type"]   = (self.headers.get("X-Project-Type") or "static").strip()
            form["docroot"]        = (self.headers.get("X-Docroot") or "").strip()
            form["entry_point"]    = (self.headers.get("X-Entry-Point") or "").strip()
            form["start_command"]  = (self.headers.get("X-Start-Command") or "").strip()
            form["env_vars"]       = self.headers.get("X-Env-Vars", "{}")
        elif "multipart/form-data" in content_type:
            length = int(self.headers.get("Content-Length", "0"))
            body = self.rfile.read(length)
            parsed = False
            try:
                from email.parser import BytesParser
                from email.policy import default
                raw_msg = f"Content-Type: {content_type}\r\n\r\n".encode("utf-8") + body
                msg = BytesParser(policy=default).parsebytes(raw_msg)
                for part in msg.iter_parts():
                    disp = part.get("Content-Disposition", "")
                    name_match = re.search(r'name="([^"]+)"', disp)
                    if not name_match:
                        continue
                    field_name = name_match.group(1)
                    if field_name == "zip_file":
                        zip_bytes = part.get_payload(decode=True)
                    else:
                        val = part.get_payload(decode=True)
                        if val is not None:
                            form[field_name] = val.decode("utf-8", errors="ignore")
                parsed = True
            except Exception:
                pass

            if not parsed or not zip_bytes:
                try:
                    m = re.search(r'boundary=([^\s;]+)', content_type)
                    if m:
                        boundary = m.group(1).strip('"\'').encode("utf-8")
                        parts = body.split(b"--" + boundary)
                        for part in parts:
                            if b"\r\n\r\n" in part:
                                header_part, body_part = part.split(b"\r\n\r\n", 1)
                                header_text = header_part.decode("utf-8", errors="ignore")
                                body_data = body_part.rstrip(b"\r\n--")
                                name_match = re.search(r'name="([^"]+)"', header_text)
                                if name_match:
                                    field_name = name_match.group(1)
                                    if field_name == "zip_file":
                                        zip_bytes = body_data
                                    else:
                                        form[field_name] = body_data.decode("utf-8", errors="ignore")
                except Exception as exc:
                    log.exception("Failed to parse multipart body")
                    self._err(400, f"Multipart parse error: {exc}")
                    return
        else:
            self._err(415, "Expected multipart/form-data or application/zip.")
            return

        user_id       = (form.get("user_id") or "1").strip()
        site_uuid     = (form.get("site_uuid") or "").strip()
        site_slug     = (form.get("site_slug") or site_uuid).strip()
        project_type  = (form.get("project_type") or "static").strip().lower()
        docroot       = (form.get("docroot") or "").strip()
        entry_point   = (form.get("entry_point") or "").strip()
        start_command = (form.get("start_command") or "").strip()

        raw_env = form.get("env_vars", "{}")
        try:
            env_vars = json.loads(raw_env) if isinstance(raw_env, str) else (raw_env or {})
        except Exception:
            env_vars = {}

        if not site_uuid:
            self._err(400, "Missing required field: site_uuid.")
            return

        if "/" in site_uuid or "\\" in site_uuid or ".." in site_uuid:
            self._err(400, "Invalid site_uuid value.")
            return

        if "/" in site_slug or "\\" in site_slug or ".." in site_slug:
            site_slug = site_uuid

        if not zip_bytes:
            self._err(400, "Missing or empty zip_file.")
            return

        log.info("Deploy request: user=%s uuid=%s slug=%s type=%s size=%d",
                 user_id, site_uuid, site_slug, project_type, len(zip_bytes))

        if not zipfile.is_zipfile(io.BytesIO(zip_bytes)):
            self._err(422, "Uploaded file is not a valid ZIP archive.")
            return

        # Stop existing process before extracting new files
        SUPERVISOR.stop_site(site_uuid)

        user_dir   = BASE_DIR / f"user_{user_id}" / site_uuid
        public_dir = PUBLIC_DIR / site_uuid
        slug_dir   = PUBLIC_DIR / site_slug

        for d in (user_dir, public_dir):
            if d.exists():
                shutil.rmtree(d)
            d.mkdir(parents=True, exist_ok=True)

        if slug_dir.exists() and slug_dir != public_dir:
            try:
                if slug_dir.is_symlink():
                    slug_dir.unlink()
                else:
                    shutil.rmtree(slug_dir)
            except Exception:
                pass

        # Select forbidden extensions based on runtime
        forbidden = set(UNIVERSAL_FORBIDDEN_EXTENSIONS)
        if project_type == "static":
            forbidden.update(STATIC_ONLY_FORBIDDEN_EXTENSIONS)

        # Extract safely
        file_count = 0
        try:
            with zipfile.ZipFile(io.BytesIO(zip_bytes), "r") as zf:
                for member in zf.infolist():
                    name = member.filename
                    if name.startswith("/") or ".." in name or name.startswith("\\") or ":" in name:
                        continue

                    ext = os.path.splitext(name)[1].lower()
                    if ext in forbidden:
                        continue

                    dest_file = (public_dir / name).resolve()
                    if not str(dest_file).startswith(str(public_dir.resolve())):
                        continue

                    if member.is_dir():
                        dest_file.mkdir(parents=True, exist_ok=True)
                        continue

                    dest_file.parent.mkdir(parents=True, exist_ok=True)
                    with zf.open(member) as src, open(dest_file, "wb") as dst:
                        shutil.copyfileobj(src, dst)
                    file_count += 1

                    user_file = (user_dir / name).resolve()
                    if str(user_file).startswith(str(user_dir.resolve())):
                        user_file.parent.mkdir(parents=True, exist_ok=True)
                        shutil.copyfile(dest_file, user_file)

        except Exception as exc:
            shutil.rmtree(user_dir, ignore_errors=True)
            shutil.rmtree(public_dir, ignore_errors=True)
            log.exception("ZIP extraction failed")
            self._err(500, f"Extraction error: {exc}")
            return

        # Auto-unwrap single top-level directory (e.g. GitHub archive repo-main/)
        for target_dir in (user_dir, public_dir):
            items = [item for item in target_dir.iterdir() if not item.name.startswith(".")]
            if len(items) == 1 and items[0].is_dir():
                single_sub = items[0]
                log.info("Auto-unwrapping top-level folder in %s: %s", target_dir.name, single_sub.name)
                for child in single_sub.iterdir():
                    shutil.move(str(child), str(target_dir / child.name))
                shutil.rmtree(single_sub)

        # Validate project landmarks / entrypoint
        valid_entry = False
        if project_type == "laravel":
            valid_entry = (public_dir / "artisan").exists() or (public_dir / "public" / "index.php").exists() or (public_dir / "composer.json").exists()
        elif project_type == "php":
            valid_entry = (public_dir / "index.php").exists() or (public_dir / "public" / "index.php").exists() or (public_dir / "index.html").exists()
        elif project_type == "nodejs":
            valid_entry = (public_dir / "package.json").exists() or (public_dir / "server.js").exists() or (public_dir / "app.js").exists() or (public_dir / "index.js").exists()
        elif project_type == "python":
            valid_entry = (public_dir / "requirements.txt").exists() or (public_dir / "app.py").exists() or (public_dir / "main.py").exists() or (public_dir / "wsgi.py").exists()
        else: # static
            valid_entry = (public_dir / "index.html").exists()

        if not valid_entry and not (public_dir / "index.html").exists():
            shutil.rmtree(user_dir, ignore_errors=True)
            shutil.rmtree(public_dir, ignore_errors=True)
            self._err(422, f"Project files do not contain a recognized entrypoint for project_type '{project_type}'.")
            return

        # Laravel automated environment & framework setup
        if project_type == "laravel":
            env_file = public_dir / ".env"
            example_env = public_dir / ".env.example"
            if not env_file.exists() and example_env.exists():
                try:
                    shutil.copyfile(str(example_env), str(env_file))
                except Exception:
                    pass

            if not env_file.exists():
                env_file.write_text(
                    "APP_NAME=EcoHost-Laravel\n"
                    "APP_ENV=production\n"
                    "APP_KEY=\n"
                    "APP_DEBUG=true\n"
                    "APP_URL=http://localhost\n"
                    "LOG_CHANNEL=stack\n",
                    encoding="utf-8"
                )

            # Ensure valid APP_KEY
            content = env_file.read_text(encoding="utf-8", errors="ignore")
            has_valid_key = False
            for line in content.splitlines():
                if line.startswith("APP_KEY=") and len(line.split("=", 1)[1].strip()) > 10:
                    has_valid_key = True
                    break
            if not has_valid_key:
                random_key = base64.b64encode(os.urandom(32)).decode("ascii")
                if "APP_KEY=" in content:
                    content = re.sub(r'APP_KEY=.*', f'APP_KEY=base64:{random_key}', content)
                else:
                    content += f"\nAPP_KEY=base64:{random_key}\n"
                env_file.write_text(content, encoding="utf-8")

            # Ensure writable framework storage directories
            for s_sub in (
                "storage/framework/views",
                "storage/framework/cache",
                "storage/framework/cache/data",
                "storage/framework/sessions",
                "storage/logs",
                "bootstrap/cache",
            ):
                s_path = public_dir / s_sub
                s_path.mkdir(parents=True, exist_ok=True)
                try:
                    os.chmod(s_path, 0o777)
                except Exception:
                    pass

            # Ensure server.php router exists
            server_php = public_dir / "server.php"
            if not server_php.exists():
                server_php.write_text(
                    "<?php\n\n"
                    "/**\n"
                    " * Laravel Built-in Web Server Router for EcoHost\n"
                    " */\n\n"
                    "$uri = urldecode(\n"
                    "    parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? ''\n"
                    ");\n\n"
                    "if ($uri !== '/' && file_exists(__DIR__ . '/public' . $uri)) {\n"
                    "    return false;\n"
                    "}\n\n"
                    "require_once __DIR__ . '/public/index.php';\n",
                    encoding="utf-8"
                )

            # Ensure artisan CLI exists
            artisan_php = public_dir / "artisan"
            if not artisan_php.exists() and (public_dir / "bootstrap" / "app.php").exists():
                artisan_php.write_text(
                    "#!/usr/bin/env php\n<?php\n"
                    "use Illuminate\\Foundation\\Application;\n"
                    "use Symfony\\Component\\Console\\Input\\ArgvInput;\n"
                    "define('LARAVEL_START', microtime(true));\n"
                    "if (file_exists(__DIR__ . '/vendor/autoload.php')) {\n"
                    "    require __DIR__ . '/vendor/autoload.php';\n"
                    "}\n"
                    "$app = require_once __DIR__ . '/bootstrap/app.php';\n"
                    "$status = $app->handleCommand(new ArgvInput);\n"
                    "exit($status);\n",
                    encoding="utf-8"
                )

            # If vendor/autoload.php is missing and composer.json exists, run composer install
            if not (public_dir / "vendor" / "autoload.php").exists() and (public_dir / "composer.json").exists():
                log.info("Laravel vendor/ missing for %s. Running composer install --no-scripts...", site_uuid)
                try:
                    subprocess.run(
                        ["composer", "install", "--no-scripts", "--no-dev", "-n", "--prefer-dist", "--ignore-platform-req=php+"],
                        cwd=str(public_dir),
                        stdout=subprocess.PIPE,
                        stderr=subprocess.STDOUT,
                        timeout=180,
                    )
                except Exception as comp_err:
                    log.warning("Composer install skipped or failed: %s", comp_err)

        # Inject environment variables to .env if dynamic
        if project_type in ("laravel", "php", "nodejs", "python") and env_vars:
            env_file = public_dir / ".env"
            env_lines = []
            if env_file.exists():
                env_lines = env_file.read_text(encoding="utf-8", errors="ignore").splitlines()
            for k, v in env_vars.items():
                env_lines.append(f"{k}={v}")
            # Ensure Laravel has an APP_KEY
            if project_type == "laravel" and not any(line.startswith("APP_KEY=") for line in env_lines):
                random_key = base64.b64encode(os.urandom(32)).decode("ascii")
                env_lines.append(f"APP_KEY=base64:{random_key}")
            env_file.write_text("\n".join(env_lines) + "\n", encoding="utf-8")

        # Create slug symlink / directory alias
        if site_slug and site_slug != site_uuid:
            slug_dir = PUBLIC_DIR / site_slug
            if slug_dir.exists() or slug_dir.is_symlink():
                try:
                    if slug_dir.is_symlink():
                        slug_dir.unlink()
                    else:
                        shutil.rmtree(str(slug_dir))
                except Exception:
                    pass
            try:
                slug_dir.symlink_to(public_dir)
            except Exception:
                try:
                    shutil.copytree(str(public_dir), str(slug_dir))
                except Exception:
                    pass

        # Start supervisor process if dynamic project
        assigned_port = 0
        if project_type != "static":
            try:
                assigned_port = SUPERVISOR.start_site(
                    site_uuid=site_uuid,
                    site_slug=site_slug,
                    project_type=project_type,
                    work_dir=public_dir,
                    docroot=docroot,
                    entry_point=entry_point,
                    start_command=start_command,
                    env_vars=env_vars,
                )
            except Exception as proc_err:
                log.error("Failed to start supervisor process: %s", proc_err)
                self._err(500, f"Failed to start {project_type} server process: {proc_err}")
                return

        clean_path = f"/site/{site_slug}/"
        public_base = CLOUDFLARE_URL
        if not public_base:
            host_header = self.headers.get("Host", "")
            if "ngrok" in host_header or "trycloudflare.com" in host_header:
                proto = "https"
                public_base = f"{proto}://{host_header}"

        live_url = f"{public_base}{clean_path}" if public_base else clean_path

        response = {
            "status":          "success",
            "message":         f"Site deployed successfully as {project_type} on EcoHost node.",
            "site_uuid":       site_uuid,
            "site_slug":       site_slug,
            "user_id":         user_id,
            "project_type":    project_type,
            "assigned_port":   assigned_port,
            "file_count":      file_count,
            "cocalc_path":     str(public_dir),
            "public_url_path": clean_path,
            "live_url":        live_url,
        }

        self._ok(response)

    # -----------------------------------------------------------------------
    # Delete Site and Terminate Process
    # -----------------------------------------------------------------------

    def _handle_delete(self, site_uuid: str) -> None:
        if not self._auth():
            self._err(401, "Unauthorized: invalid or missing X-EcoHost-Token.")
            return

        if not site_uuid or "/" in site_uuid or "\\" in site_uuid or ".." in site_uuid:
            self._err(400, "Invalid site_uuid.")
            return

        # Terminate any running supervised process
        SUPERVISOR.stop_site(site_uuid)

        deleted = []
        pub = PUBLIC_DIR / site_uuid
        if pub.exists():
            shutil.rmtree(pub)
            deleted.append(str(pub))

        for user_dir in BASE_DIR.glob("user_*"):
            target = user_dir / site_uuid
            if target.exists():
                shutil.rmtree(target)
                deleted.append(str(target))

        self._ok({
            "status":        "success",
            "message":       f"Deleted all files and stopped process for site {site_uuid}.",
            "site_uuid":     site_uuid,
            "deleted_paths": deleted,
        })

    # -----------------------------------------------------------------------
    # Logs and Static Serving
    # -----------------------------------------------------------------------

    def _get_site_logs(self, site_uuid: str) -> None:
        if not self._auth():
            self._err(401, "Unauthorized: invalid or missing X-EcoHost-Token.")
            return

        entries = []
        checked_log_files = set()

        # Identify all potential directories for this site (UUID, slug, or mapped aliases)
        candidate_identifiers = [site_uuid]
        linked_uuid = SUPERVISOR.slug_to_uuid.get(site_uuid)
        if linked_uuid and linked_uuid not in candidate_identifiers:
            candidate_identifiers.append(linked_uuid)

        site_info = SUPERVISOR.sites.get(site_uuid)
        if site_info and site_info.get("site_slug") and site_info["site_slug"] not in candidate_identifiers:
            candidate_identifiers.append(site_info["site_slug"])

        for ident in candidate_identifiers:
            s_dir = PUBLIC_DIR / ident
            if not s_dir.exists():
                continue

            log_file = s_dir / ".access.log"
            try:
                resolved_log = log_file.resolve()
                if resolved_log.exists() and resolved_log not in checked_log_files:
                    checked_log_files.add(resolved_log)
                    for line in resolved_log.read_text(encoding="utf-8", errors="ignore").splitlines():
                        line = line.strip()
                        if line and line not in entries:
                            entries.append(line)
            except Exception:
                pass

            proc_log = s_dir / ".process.log"
            try:
                resolved_proc = proc_log.resolve()
                if resolved_proc.exists() and resolved_proc not in checked_log_files:
                    checked_log_files.add(resolved_proc)
                    for line in resolved_proc.read_text(encoding="utf-8", errors="ignore").splitlines()[-25:]:
                        line = line.strip()
                        if line:
                            entries.append(f"[APP LOG] {line}")
            except Exception:
                pass

        self._ok({
            "status":    "success",
            "site_uuid": site_uuid,
            "logs":      entries[-60:],
        })

    def _serve_static(self, url_path: str) -> None:
        prefix = "/storage/sites/" if url_path.startswith("/storage/sites/") else ("/site/" if url_path.startswith("/site/") else "/s/")
        rel = url_path[len(prefix):].lstrip("/")
        parts = rel.split("/", 1)
        site_uuid = parts[0]
        sub_path = parts[1] if len(parts) > 1 and parts[1] else "index.html"

        if not sub_path or sub_path.endswith("/"):
            sub_path = sub_path.rstrip("/") + "/index.html"

        file_path = (PUBLIC_DIR / site_uuid / sub_path).resolve()

        try:
            file_path.relative_to(PUBLIC_DIR.resolve())
        except ValueError:
            self._err(403, "Forbidden.")
            return

        if not file_path.exists() or not file_path.is_file():
            self._record_access_log(site_uuid, sub_path, 404, "GET")
            self._err(404, f"File not found: {sub_path}")
            return

        content = file_path.read_bytes()
        content_type = MIME_TYPES.get(file_path.suffix.lower(), "application/octet-stream")

        self._record_access_log(site_uuid, sub_path, 200, "GET")

        self.send_response(200)
        self.send_header("Content-Type", content_type)
        self.send_header("Content-Length", str(len(content)))
        self.send_header("Cache-Control", "public, max-age=3600")
        self.send_header("Connection", "close")
        self.end_headers()
        self.wfile.write(content)

    def _record_access_log(self, site_uuid: str, sub_path: str, status_code: int, method: str) -> None:
        try:
            client_ip = "127.0.0.1"
            if "X-Forwarded-For" in self.headers:
                client_ip = self.headers["X-Forwarded-For"].split(",")[0].strip()
            elif "X-Real-IP" in self.headers:
                client_ip = self.headers["X-Real-IP"].strip()
            elif self.client_address:
                client_ip = self.client_address[0]

            now_str = datetime.datetime.now().strftime("%Y-%m-%d %H:%M:%S")
            clean_sub = ("/" + sub_path.lstrip("/")) if sub_path else "/"
            status_text = "OK" if 200 <= status_code < 300 else ("REDIRECT" if 300 <= status_code < 400 else ("NOT FOUND" if status_code == 404 else f"HTTP {status_code}"))
            log_line = f"[{now_str}] HTTP {method} {clean_sub} -> {status_code} {status_text} | IP: {client_ip}\n"

            # Gather target directories (both site_uuid and any linked slug)
            targets = [PUBLIC_DIR / site_uuid]
            linked_uuid = SUPERVISOR.slug_to_uuid.get(site_uuid)
            if linked_uuid and linked_uuid != site_uuid:
                targets.append(PUBLIC_DIR / linked_uuid)

            site_info = SUPERVISOR.sites.get(site_uuid)
            if site_info and site_info.get("site_slug") and site_info["site_slug"] != site_uuid:
                targets.append(PUBLIC_DIR / site_info["site_slug"])

            written_paths = set()
            for t_dir in targets:
                if not t_dir.exists():
                    continue
                try:
                    resolved_file = (t_dir / ".access.log").resolve()
                    if resolved_file not in written_paths:
                        written_paths.add(resolved_file)
                        with open(resolved_file, "a", encoding="utf-8") as f:
                            f.write(log_line)
                except Exception:
                    pass
        except Exception:
            pass


# ---------------------------------------------------------------------------
# Threaded Server
# ---------------------------------------------------------------------------

class ThreadedHTTPServer(ThreadingMixIn, HTTPServer):
    daemon_threads = True


def main() -> None:
    global SECRET_TOKEN, CLOUDFLARE_URL, ECOHOST_URL, NODE_TOKEN, SUPERVISOR

    parser = argparse.ArgumentParser(description="EcoHost CoCalc Multi-Runtime Receiver")
    parser.add_argument("--port", type=int, default=DEFAULT_PORT, help="Port to listen on (default: 9000)")
    parser.add_argument("--secret", type=str, default="", help="Secret token for authentication (or set COCALC_SECRET_KEY env var)")
    parser.add_argument("--cloudflare-url", type=str, default="", help="Cloudflare trycloudflare.com URL")
    parser.add_argument("--ecohost-url", type=str, default="", help="EcoHost Master URL for heartbeat/auto-registration")
    parser.add_argument("--node-token", type=str, default="", help="EcoHost node authentication token")
    args = parser.parse_args()

    SECRET_TOKEN   = args.secret or os.environ.get("COCALC_SECRET_KEY", "")
    if not SECRET_TOKEN:
        parser.error("a cluster secret is required: pass --secret or set COCALC_SECRET_KEY (generate one with: openssl rand -hex 32)")
    CLOUDFLARE_URL = args.cloudflare_url.rstrip("/") if args.cloudflare_url else ""
    ECOHOST_URL    = args.ecohost_url.rstrip("/") if args.ecohost_url else ""
    NODE_TOKEN     = args.node_token or os.environ.get("ECOHOST_NODE_TOKEN", SECRET_TOKEN)

    BASE_DIR.mkdir(parents=True, exist_ok=True)
    PUBLIC_DIR.mkdir(parents=True, exist_ok=True)

    SUPERVISOR = ProcessSupervisor(BASE_DIR / ".supervised_sites.json")

    log.info("=" * 60)
    log.info(" EcoHost CoCalc Multi-Runtime Receiver & Process Supervisor")
    log.info("-" * 60)
    log.info(" Port           : %d", args.port)
    log.info(" Dynamic Ports  : %d - %d", ProcessSupervisor.PORT_RANGE_START, ProcessSupervisor.PORT_RANGE_END)
    log.info(" Storage        : %s", BASE_DIR)
    log.info(" Public sites   : %s", PUBLIC_DIR)
    log.info(" Secret         : %s", "configured" if SECRET_TOKEN else "MISSING")
    log.info(" Cloudflare URL : %s", CLOUDFLARE_URL or "(none)")
    if ECOHOST_URL:
        log.info(" EcoHost Master : %s", ECOHOST_URL)
    log.info("=" * 60)

    # Background Heartbeat Worker
    if ECOHOST_URL:
        def heartbeat_worker():
            import urllib.request
            endpoint = f"{ECOHOST_URL}/api/nodes/heartbeat"
            while True:
                time.sleep(5)
                try:
                    disk_pct = 0.0
                    try:
                        total, used, free = shutil.disk_usage(str(BASE_DIR))
                        disk_pct = round((used / total) * 100, 1)
                    except Exception:
                        pass

                    sites_meta = []
                    try:
                        for s_dir in PUBLIC_DIR.iterdir():
                            if s_dir.is_dir() and not s_dir.name.startswith("."):
                                sites_meta.append({"slug": s_dir.name, "artifact_hash": "active"})
                    except Exception:
                        pass

                    payload = json.dumps({
                        "token":          NODE_TOKEN,
                        "cpu_usage":      10.0,
                        "ram_usage":      30.0,
                        "disk_usage":     disk_pct,
                        "agent_version":  "2.0.0-multiruntime",
                        "deployed_sites": sites_meta
                    }).encode("utf-8")

                    req = urllib.request.Request(
                        endpoint,
                        data=payload,
                        headers={"Content-Type": "application/json", "X-Node-Token": NODE_TOKEN}
                    )
                    with urllib.request.urlopen(req, timeout=5) as resp:
                        pass
                except Exception:
                    pass

        Thread(target=heartbeat_worker, daemon=True).start()

    server = ThreadedHTTPServer(("0.0.0.0", args.port), ReceiverHandler)

    try:
        server.serve_forever()
    except KeyboardInterrupt:
        log.info("Shutting down receiver and terminating supervised processes...")
        for s_uuid in list(SUPERVISOR.sites.keys()):
            SUPERVISOR.stop_site(s_uuid)
        server.server_close()


if __name__ == "__main__":
    main()

PYEOF

echo "⚡ Starting deploy receiver on port $PORT..."
nohup python3 -u ~/deploy_receiver.py --port $PORT --secret "$SECRET" > ~/receiver.log 2>&1 &
sleep 2
echo "✅ Receiver started on port $PORT"

# 5. Launch Cloudflare Tunnel
echo "🌐 Starting Cloudflare Tunnel to generate public URL..."
nohup "$HOME/cloudflared" tunnel --url "http://localhost:$PORT" > ~/tunnel.log 2>&1 &

echo "⏳ Waiting for Cloudflare URL..."
sleep 6

TUNNEL_URL=$(python3 -c "
import re, time
for _ in range(12):
    try:
        data = open('$HOME/tunnel.log').read()
        m = re.findall(r'https://[a-zA-Z0-9\-]+\.trycloudflare\.com', data)
        if m:
            print(m[-1])
            break
    except:
        pass
    time.sleep(1)
")

if [ -n "$TUNNEL_URL" ]; then
    echo "========================================================"
    echo "🎉 Node is RUNNING & READY TO CONNECT!"
    echo "========================================================"
    echo "Your Node URL : $TUNNEL_URL"
    echo "Terminal Link : https://vyuhstack.com/ssh-terminal/18961"
    echo "========================================================"
    echo "Now open EcoHost Admin Panel (http://localhost:8000/admin/nodes):"
    echo "1. Click '+ Connect New Node'"
    echo "2. Node Name: VyuhStack-18961"
    echo "3. Base Endpoint URL: $TUNNEL_URL"
    echo "4. Status: Active or Standby"
    echo "5. Terminal Link: https://vyuhstack.com/ssh-terminal/18961"
    echo "6. Click 'Register & Connect Node'!"
    echo "========================================================"
else
    echo "⚠️ Cloudflare tunnel URL is still generating. Run: cat ~/tunnel.log to check URL."
fi
