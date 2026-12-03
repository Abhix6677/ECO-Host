#!/usr/bin/env python3
"""
EcoHost Distributed Node Agent & Multi-Runtime Process Supervisor
==================================================================
Supports: Linux, Windows, macOS, Android (Termux)
Python 3.8+, Standard Library Only (zero required third-party packages)

Execution Capabilities:
  - Normal Shell Execution (Command execution with cwd, env, stdout/stderr capture)
  - Streaming Real-Time Terminal (Server-Sent Events streaming directly to web xterm.js)
  - Distributed Task Execution (Isolated sandbox per task, batching, fan-out/fan-in)
  - Hybrid Runtime Management (Microservices, background workers, dynamic web apps)
  - Dynamic Web Hosting (Static, PHP, Laravel, Node.js, Python, Flask, FastAPI)
  - Accurate Hardware Telemetry (Real physical RAM, CPU cores, Disk, Network Latency)
  - File Transfers & Artifact Storage (Upload, download, directory listing)
  - Automatic Heartbeat & Registration with EcoHost Central Master
"""

import argparse
import datetime
import http.client
import io
import json
import logging
import os
import platform
import re
import select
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
# Platform Identification
# ---------------------------------------------------------------------------

IS_WINDOWS = platform.system() == "Windows"
IS_LINUX   = platform.system() == "Linux"
IS_DARWIN  = platform.system() == "Darwin"
IS_TERMUX  = "com.termux" in os.environ.get("PREFIX", "") or "TERMUX_VERSION" in os.environ or os.path.exists("/data/data/com.termux")

def get_os_type() -> str:
    if IS_TERMUX:
        return "android_termux"
    if IS_WINDOWS:
        return "windows"
    if IS_LINUX:
        return "linux"
    if IS_DARWIN:
        return "darwin"
    return sys.platform

# ---------------------------------------------------------------------------
# Configuration & Constants
# ---------------------------------------------------------------------------

DEFAULT_PORT   = 9000
DEFAULT_SECRET = ""  # No default: a cluster secret is required (see main()).
AGENT_VERSION  = "3.0.0-hybrid-distributed"

if IS_WINDOWS:
    DEFAULT_BASE_DIR = Path(os.environ.get("USERPROFILE", "C:\\")) / ".ecohost" / "workspace"
else:
    DEFAULT_BASE_DIR = Path(os.path.expanduser("~/websites"))

BASE_DIR       = DEFAULT_BASE_DIR
PUBLIC_DIR     = BASE_DIR / "public_sites"
TASKS_DIR      = BASE_DIR / "tasks"
SHARED_DIR     = BASE_DIR / "shared"

CLOUDFLARE_URL: str = ""
SECRET_TOKEN:   str = ""
ECOHOST_URL:    str = ""
NODE_TOKEN:     str = ""

UNIVERSAL_FORBIDDEN_EXTENSIONS = {
    ".scr", ".vbs", ".psm1", ".psd1"
}

STATIC_ONLY_FORBIDDEN_EXTENSIONS = {
    ".php", ".php3", ".php4", ".php5", ".php7", ".php8", ".phtml", ".phar",
    ".py", ".pyc", ".rb", ".pl", ".lua", ".sh", ".bash", ".zsh", ".fish"
}

logging.basicConfig(
    level=logging.INFO,
    format="%(asctime)s [%(levelname)s] [%(name)s] %(message)s",
    datefmt="%Y-%m-%d %H:%M:%S",
    handlers=[logging.StreamHandler(sys.stdout)],
)
log = logging.getLogger("ecohost-agent")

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
# Cross-Platform Hardware Telemetry (Standard Library)
# ---------------------------------------------------------------------------

class HardwareTelemetry:
    """
    Measures authentic physical RAM, CPU cores, CPU usage, Disk capacity and
    network latency without falsely pooling physically separate memory.
    """

    _last_cpu_times = None
    _last_cpu_check = 0.0
    _cached_cpu_usage = 10.0

    @classmethod
    def get_memory_info(cls) -> dict:
        total_mb = 1024.0
        used_mb  = 300.0
        free_mb  = 724.0
        usage_pct = 30.0

        if IS_WINDOWS:
            try:
                import ctypes
                class MEMORYSTATUSEX(ctypes.Structure):
                    _fields_ = [
                        ("dwLength", ctypes.c_ulong),
                        ("dwMemoryLoad", ctypes.c_ulong),
                        ("ullTotalPhys", ctypes.c_ulonglong),
                        ("ullAvailPhys", ctypes.c_ulonglong),
                        ("ullTotalPageFile", ctypes.c_ulonglong),
                        ("ullAvailPageFile", ctypes.c_ulonglong),
                        ("ullTotalVirtual", ctypes.c_ulonglong),
                        ("ullAvailVirtual", ctypes.c_ulonglong),
                        ("ullAvailExtendedVirtual", ctypes.c_ulonglong),
                    ]
                stat = MEMORYSTATUSEX()
                stat.dwLength = ctypes.sizeof(MEMORYSTATUSEX)
                if ctypes.windll.kernel32.GlobalMemoryStatusEx(ctypes.byref(stat)):
                    total_mb = round(stat.ullTotalPhys / (1024 * 1024), 1)
                    free_mb  = round(stat.ullAvailPhys / (1024 * 1024), 1)
                    used_mb  = round(total_mb - free_mb, 1)
                    usage_pct = float(stat.dwMemoryLoad)
            except Exception as e:
                log.debug("Windows memory read exception: %s", e)
        elif os.path.exists("/proc/meminfo"):
            try:
                mem = {}
                with open("/proc/meminfo", "r", encoding="utf-8") as f:
                    for line in f:
                        parts = line.split(":")
                        if len(parts) == 2:
                            val = parts[1].strip().split()[0]
                            mem[parts[0].strip()] = int(val)
                if "MemTotal" in mem:
                    total_mb = round(mem["MemTotal"] / 1024.0, 1)
                    avail_kb = mem.get("MemAvailable", mem.get("MemFree", 0) + mem.get("Buffers", 0) + mem.get("Cached", 0))
                    free_mb = round(avail_kb / 1024.0, 1)
                    used_mb = round(total_mb - free_mb, 1)
                    usage_pct = round(((total_mb - free_mb) / max(total_mb, 1.0)) * 100, 1)
            except Exception as e:
                log.debug("Linux /proc/meminfo read exception: %s", e)
        else:
            # Fallback using sysctl on Darwin or basic defaults
            try:
                if IS_DARWIN:
                    out = subprocess.check_output(["sysctl", "-n", "hw.memsize"], timeout=2).strip()
                    total_mb = round(int(out) / (1024 * 1024), 1)
                    used_mb = round(total_mb * 0.5, 1)
                    free_mb = round(total_mb - used_mb, 1)
                    usage_pct = 50.0
            except Exception:
                pass

        return {
            "ram_total_mb": total_mb,
            "ram_used_mb":  used_mb,
            "ram_free_mb":  free_mb,
            "ram_usage":    usage_pct,
        }

    @classmethod
    def get_cpu_info(cls) -> dict:
        cores = os.cpu_count() or 1
        now = time.time()

        if now - cls._last_cpu_check < 2.0:
            return {"cpu_cores": cores, "cpu_usage": cls._cached_cpu_usage}

        cpu_usage = 10.0
        if IS_LINUX and os.path.exists("/proc/stat"):
            try:
                with open("/proc/stat", "r", encoding="utf-8") as f:
                    line = f.readline()
                fields = [float(x) for x in line.strip().split()[1:]]
                idle = fields[3] + (fields[4] if len(fields) > 4 else 0)
                total = sum(fields)
                if cls._last_cpu_times:
                    last_idle, last_total = cls._last_cpu_times
                    diff_idle = idle - last_idle
                    diff_total = total - last_total
                    if diff_total > 0:
                        cpu_usage = round(100.0 * (1.0 - (diff_idle / diff_total)), 1)
                cls._last_cpu_times = (idle, total)
            except Exception:
                pass
        else:
            # Simple synthetic sample on Windows/others or fallback
            try:
                t1 = time.process_time()
                time.sleep(0.02)
                t2 = time.process_time()
                cpu_usage = min(100.0, max(1.0, round(((t2 - t1) / (0.02 * cores)) * 100.0, 1)))
            except Exception:
                cpu_usage = 12.5

        cls._cached_cpu_usage = cpu_usage
        cls._last_cpu_check = now
        return {"cpu_cores": cores, "cpu_usage": cpu_usage}

    @classmethod
    def get_disk_info(cls, path: Path) -> dict:
        try:
            total, used, free = shutil.disk_usage(str(path))
            total_mb = round(total / (1024 * 1024), 1)
            used_mb  = round(used / (1024 * 1024), 1)
            free_mb  = round(free / (1024 * 1024), 1)
            usage_pct = round((used / max(total, 1)) * 100, 1)
            return {
                "disk_total_mb": total_mb,
                "disk_used_mb":  used_mb,
                "disk_free_mb":  free_mb,
                "disk_usage":    usage_pct,
            }
        except Exception:
            return {
                "disk_total_mb": 10240.0,
                "disk_used_mb":  1024.0,
                "disk_free_mb":  9216.0,
                "disk_usage":    10.0,
            }

    @classmethod
    def detect_runtimes(cls) -> list[str]:
        runtimes = ["shell"]
        checks = [
            ("python3", "python"),
            ("python", "python"),
            ("node", "nodejs"),
            ("php", "php"),
            ("docker", "docker"),
            ("dask", "dask"),
            ("ray", "ray"),
            ("bash", "bash"),
            ("pwsh", "powershell"),
            ("powershell", "powershell"),
        ]
        for cmd, name in checks:
            if shutil.which(cmd):
                if name not in runtimes:
                    runtimes.append(name)

        # Inspect Python libraries for Dask / Ray
        try:
            import dask
            if "dask" not in runtimes:
                runtimes.append("dask")
        except ImportError:
            pass

        try:
            import ray
            if "ray" not in runtimes:
                runtimes.append("ray")
        except ImportError:
            pass

        return runtimes

# ---------------------------------------------------------------------------
# Process Supervisor for Multi-Runtime Dynamic Hosting & Tasks
# ---------------------------------------------------------------------------

class ProcessSupervisor:
    """
    Supervises background runtime processes (Web apps, background workers, jobs)
    allocated on dynamic local ports (10000 - 10500).
    """
    PORT_RANGE_START = 10000
    PORT_RANGE_END   = 10500

    def __init__(self, state_file: Path):
        self.state_file = state_file
        self.lock = threading.Lock()
        self.sites: dict[str, dict] = {}        # site_uuid -> site metadata
        self.slug_to_uuid: dict[str, str] = {}  # site_slug -> site_uuid
        self.active_tasks: dict[str, dict] = {} # task_uuid -> running task metadata
        self._load_state()

    def _load_state(self) -> None:
        if self.state_file.exists():
            try:
                data = json.loads(self.state_file.read_text(encoding="utf-8"))
                for s_uuid, info in data.items():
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
            s.settimeout(0.4)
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

            env = os.environ.copy()
            env["PORT"] = str(port)
            if env_vars:
                for k, v in env_vars.items():
                    env[str(k)] = str(v)

            cmd = ""
            if start_command:
                cmd = (start_command.replace("$PORT", str(port))
                                   .replace("${PORT}", str(port))
                                   .replace("{port}", str(port)))
            elif project_type == "laravel":
                cmd = f"php -S 127.0.0.1:{port} -t public"
            elif project_type == "php":
                target_doc = docroot if docroot else "."
                cmd = f"php -S 127.0.0.1:{port} -t {target_doc}"
            elif project_type == "nodejs":
                ep = entry_point or "server.js"
                cmd = f"node {ep}"
            elif project_type == "python":
                ep = entry_point or "app.py"
                python_cmd = sys.executable or "python3"
                cmd = f"{python_cmd} {ep}"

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
                return None

            proc = info.get("process")
            if proc is not None:
                if proc.poll() is not None:
                    info["status"] = "crashed"
                    info["process"] = None

            return info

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

class AgentRequestHandler(BaseHTTPRequestHandler):

    server_version = f"EcoHostAgent/{AGENT_VERSION}"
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
            return False

        port = site_info.get("port")
        if not port:
            return False

        body = None
        content_length = int(self.headers.get("Content-Length", "0"))
        if content_length > 0:
            body = self.rfile.read(content_length)

        qs = ""
        if "?" in self.path:
            qs = self.path.split("?", 1)[1]

        target_path = "/" + sub_path.lstrip("/")
        if qs:
            target_path += "?" + qs

        forward_headers = {}
        for k, v in self.headers.items():
            if k.lower() not in ("host", "connection", "transfer-encoding"):
                forward_headers[k] = v
        forward_headers["Host"] = f"127.0.0.1:{port}"
        forward_headers["X-Forwarded-For"] = self.client_address[0] if self.client_address else "127.0.0.1"

        try:
            conn = http.client.HTTPConnection("127.0.0.1", port, timeout=20)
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
            self._err(502, f"EcoHost Node: Upstream process error on port {port}: {e}")
            return True

    # -----------------------------------------------------------------------
    # Route Handlers
    # -----------------------------------------------------------------------

    def do_OPTIONS(self) -> None:
        self.send_response(200)
        self.send_header("Access-Control-Allow-Origin", "*")
        self.send_header("Access-Control-Allow-Headers", "*")
        self.send_header("Access-Control-Allow-Methods", "GET, POST, PUT, DELETE, OPTIONS, PATCH")
        self.send_header("Content-Length", "0")
        self.end_headers()

    def do_GET(self) -> None:
        path = self.path.split("?")[0]

        # Health & cluster telemetry endpoints
        if path in ("/health", "/api/health", "/api/cluster/info"):
            mem = HardwareTelemetry.get_memory_info()
            cpu = HardwareTelemetry.get_cpu_info()
            disk = HardwareTelemetry.get_disk_info(BASE_DIR)
            runtimes = HardwareTelemetry.detect_runtimes()

            self._ok({
                "status":           "ok",
                "server":           "EcoHost Hybrid Distributed Node Agent",
                "agent_version":    AGENT_VERSION,
                "os_type":          get_os_type(),
                "architecture":     platform.machine(),
                "platform_details": platform.platform(),
                "storage":          str(BASE_DIR),
                "public_sites":     str(PUBLIC_DIR),
                "cloudflare":       CLOUDFLARE_URL or "(not configured)",
                "cpu_cores":        cpu["cpu_cores"],
                "cpu_usage":        cpu["cpu_usage"],
                "ram_total_mb":     mem["ram_total_mb"],
                "ram_used_mb":      mem["ram_used_mb"],
                "ram_free_mb":      mem["ram_free_mb"],
                "ram_usage":        mem["ram_usage"],
                "disk_total_mb":    disk["disk_total_mb"],
                "disk_used_mb":     disk["disk_used_mb"],
                "disk_free_mb":     disk["disk_free_mb"],
                "disk_usage":       disk["disk_usage"],
                "supported_runtimes": runtimes,
                "active_processes": len([s for s in SUPERVISOR.sites.values() if s.get("status") == "running"]),
                "active_tasks":     len(SUPERVISOR.active_tasks),
            })
            return

        # Terminal File Download
        if path == "/api/files/download":
            self._handle_file_download()
            return

        # Terminal File List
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

        # 1. Standard Site Deploy
        if path == "/api/deploy":
            self._handle_deploy()
            return

        # 2. Terminal Shell Command Execution (Normal Mode)
        if path == "/api/terminal/execute":
            self._handle_terminal_execute()
            return

        # 3. Terminal Real-Time Streaming Command Execution
        if path == "/api/terminal/stream":
            self._handle_terminal_stream()
            return

        # 4. Distributed Task Execution (Task Mode)
        if path == "/api/jobs/execute-task":
            self._handle_execute_task()
            return

        # 5. Cancel Task / Process
        if path == "/api/jobs/cancel":
            self._handle_cancel_task()
            return

        # 6. File Upload to Workspace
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

    def do_DELETE(self) -> None:
        prefix = "/api/site/"
        if self.path.startswith(prefix):
            self._handle_delete(self.path[len(prefix):].strip("/"))
            return

        if self._try_proxy_request("DELETE"):
            return

        self._err(404, "Not found.")

    # -----------------------------------------------------------------------
    # Terminal Shell Execution Handler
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
            self._err(400, f"Malformed JSON request: {e}")
            return

        command = payload.get("command", "").strip()
        if not command:
            self._err(400, "Missing required 'command' field.")
            return

        timeout_sec = min(int(payload.get("timeout", 60)), 300)
        req_cwd = payload.get("working_dir") or payload.get("cwd") or ""
        env_vars = payload.get("env", {})

        # Resolve working directory safely
        workspace_dir = BASE_DIR / "workspace"
        workspace_dir.mkdir(parents=True, exist_ok=True)

        if req_cwd:
            expanded = os.path.expanduser(str(req_cwd))
            if os.path.isabs(expanded) and os.path.isdir(expanded):
                run_cwd = Path(expanded)
            else:
                target_cwd = (BASE_DIR / str(req_cwd).lstrip("/\\")).resolve()
                if target_cwd.is_dir():
                    run_cwd = target_cwd
                else:
                    run_cwd = workspace_dir
        else:
            run_cwd = workspace_dir

        env = os.environ.copy()
        for k, v in env_vars.items():
            env[str(k)] = str(v)

        log.info("Executing terminal command: %s [CWD: %s, Timeout: %ds]", command, run_cwd, timeout_sec)

        start_time = time.time()
        try:
            CWD_MARKER = "___ECOHOST_CWD___"
            if not IS_WINDOWS:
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

            # Max buffer cap (512 KB) to prevent memory blowout
            MAX_BUF = 512 * 1024
            if len(stdout_str) > MAX_BUF:
                stdout_str = stdout_str[:MAX_BUF] + "\n... [stdout truncated at 512KB]"
            if len(stderr_str) > MAX_BUF:
                stderr_str = stderr_str[:MAX_BUF] + "\n... [stderr truncated at 512KB]"

            self._ok({
                "status":            "success",
                "exit_code":         proc.returncode,
                "stdout":            stdout_str,
                "stderr":            stderr_str,
                "execution_time_ms": elapsed_ms,
                "cwd":               new_cwd,
                "node_os":           get_os_type(),
            })

        except subprocess.TimeoutExpired:
            proc.kill()
            self._ok({
                "status":            "timeout",
                "exit_code":         124,
                "stdout":            "",
                "stderr":            f"Command timed out after {timeout_sec} seconds.",
                "execution_time_ms": round((time.time() - start_time) * 1000, 2),
                "cwd":               str(run_cwd),
                "node_os":           get_os_type(),
            })
        except Exception as exc:
            self._err(500, f"Command execution failed: {exc}")

    # -----------------------------------------------------------------------
    # Streaming Real-Time Command Execution (Server-Sent Events)
    # -----------------------------------------------------------------------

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
        workspace_dir = BASE_DIR / "workspace"
        workspace_dir.mkdir(parents=True, exist_ok=True)
        if req_cwd:
            expanded = os.path.expanduser(str(req_cwd))
            if os.path.isabs(expanded) and os.path.isdir(expanded):
                run_cwd = Path(expanded)
            else:
                target_cwd = (BASE_DIR / str(req_cwd).lstrip("/\\")).resolve()
                run_cwd = target_cwd if target_cwd.is_dir() else workspace_dir
        else:
            run_cwd = workspace_dir

        env = os.environ.copy()
        if "env" in payload:
            for k, v in payload["env"].items():
                env[str(k)] = str(v)

        # Send SSE Headers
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

            send_sse("start", {
                "command": command,
                "pid": proc.pid,
                "os": get_os_type(),
            })

            while True:
                line = proc.stdout.readline()
                if not line:
                    if proc.poll() is not None:
                        break
                    time.sleep(0.05)
                    continue

                line_str = line.decode("utf-8", errors="replace")
                send_sse("output", {"text": line_str})

                if time.time() - start_time > timeout_sec:
                    proc.kill()
                    send_sse("output", {"text": f"\n[Process killed: exceeded timeout of {timeout_sec}s]\n"})
                    break

            proc.wait(timeout=2)
            elapsed_ms = round((time.time() - start_time) * 1000, 2)
            send_sse("exit", {
                "exit_code": proc.returncode,
                "execution_time_ms": elapsed_ms,
            })

        except Exception as exc:
            send_sse("error", {"message": str(exc)})

    # -----------------------------------------------------------------------
    # Distributed Task Execution (Task Mode)
    # -----------------------------------------------------------------------

    def _handle_execute_task(self) -> None:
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

        # Write input data file if provided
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

        # Formulate execution command based on runtime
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
                exec_cmd = f"node script.js"
        elif runtime in ("dask", "ray"):
            # Execute with python driver
            python_bin = sys.executable or "python3"
            script_path = task_dir / f"{runtime}_task.py"
            script_path.write_text(command, encoding="utf-8")
            exec_cmd = f"{python_bin} {script_path.name}"

        log.info("Executing distributed task %s [Runtime: %s]: %s", task_uuid, runtime, exec_cmd)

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

            # Check if task generated output.json
            output_json_path = task_dir / "output.json"
            parsed_output = None
            if output_json_path.exists():
                try:
                    parsed_output = json.loads(output_json_path.read_text(encoding="utf-8"))
                except Exception:
                    pass

            self._ok({
                "status":            "completed" if proc.returncode == 0 else "failed",
                "task_uuid":         task_uuid,
                "job_uuid":          job_uuid,
                "exit_code":         proc.returncode,
                "stdout":            stdout_str,
                "stderr":            stderr_str,
                "output_data":       parsed_output,
                "execution_time_ms": elapsed_ms,
                "node_os":           get_os_type(),
            })

        except subprocess.TimeoutExpired:
            SUPERVISOR.cancel_task(task_uuid)
            self._ok({
                "status":            "timeout",
                "task_uuid":         task_uuid,
                "job_uuid":          job_uuid,
                "exit_code":         124,
                "stdout":            "",
                "stderr":            f"Task timed out after {timeout_sec}s.",
                "output_data":       None,
                "execution_time_ms": round((time.time() - start_time) * 1000, 2),
                "node_os":           get_os_type(),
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
        if not task_uuid:
            self._err(400, "Missing task_uuid.")
            return

        success = SUPERVISOR.cancel_task(task_uuid)
        self._ok({"status": "cancelled" if success else "not_found", "task_uuid": task_uuid})

    # -----------------------------------------------------------------------
    # File Transfers (Upload / Download / List)
    # -----------------------------------------------------------------------

    def _handle_file_upload(self) -> None:
        if not self._auth():
            self._err(401, "Unauthorized.")
            return

        content_type = self.headers.get("Content-Type", "")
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
        log.info("Uploaded file written to %s (%d bytes)", dest_path, len(data))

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
    # Deployment Implementation (Preserving 100% of EcoHost Web Hosting)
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

        forbidden = set(UNIVERSAL_FORBIDDEN_EXTENSIONS)
        if project_type == "static":
            forbidden.update(STATIC_ONLY_FORBIDDEN_EXTENSIONS)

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

        # Auto-unwrap single top-level directory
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

        if project_type in ("laravel", "php", "nodejs", "python") and env_vars:
            env_file = public_dir / ".env"
            env_lines = []
            if env_file.exists():
                env_lines = env_file.read_text(encoding="utf-8", errors="ignore").splitlines()
            for k, v in env_vars.items():
                env_lines.append(f"{k}={v}")
            if project_type == "laravel" and not any(line.startswith("APP_KEY=") for line in env_lines):
                env_lines.append("APP_KEY=base64:c29tZXJhbmRvbWtleWZvcmVjb2hvc3RsYXJhdmVsMTIz")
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
        live_url = f"{CLOUDFLARE_URL}{clean_path}" if CLOUDFLARE_URL else None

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

    def _handle_delete(self, site_uuid: str) -> None:
        if not self._auth():
            self._err(401, "Unauthorized: invalid or missing X-EcoHost-Token.")
            return

        if not site_uuid or "/" in site_uuid or "\\" in site_uuid or ".." in site_uuid:
            self._err(400, "Invalid site_uuid.")
            return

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

    def _get_site_logs(self, site_uuid: str) -> None:
        if not self._auth():
            self._err(401, "Unauthorized: invalid or missing X-EcoHost-Token.")
            return

        log_file = PUBLIC_DIR / site_uuid / ".access.log"
        proc_log = PUBLIC_DIR / site_uuid / ".process.log"
        entries = []

        if log_file.exists():
            try:
                entries.extend(log_file.read_text(encoding="utf-8", errors="ignore").splitlines()[-50:])
            except Exception:
                pass

        if proc_log.exists():
            try:
                for line in proc_log.read_text(encoding="utf-8", errors="ignore").splitlines()[-50:]:
                    entries.append(f"[PROCESS] {line}")
            except Exception:
                pass

        self._ok({
            "status":    "success",
            "site_uuid": site_uuid,
            "logs":      entries,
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
            site_dir = PUBLIC_DIR / site_uuid
            if not site_dir.exists():
                return
            log_file = site_dir / ".access.log"
            now_str = datetime.datetime.now().strftime("%Y-%m-%d %H:%M:%S")
            client_ip = self.client_address[0] if self.client_address else "127.0.0.1"
            log_line = f"[{now_str}] HTTP {method} /{sub_path} - {status_code} - Visitor IP: {client_ip}\n"
            with open(log_file, "a", encoding="utf-8") as f:
                f.write(log_line)
        except Exception:
            pass


# ---------------------------------------------------------------------------
# Threaded Server
# ---------------------------------------------------------------------------

class ThreadedHTTPServer(ThreadingMixIn, HTTPServer):
    daemon_threads = True


def main() -> None:
    global SECRET_TOKEN, CLOUDFLARE_URL, ECOHOST_URL, NODE_TOKEN, SUPERVISOR, BASE_DIR, PUBLIC_DIR, TASKS_DIR, SHARED_DIR

    parser = argparse.ArgumentParser(description="EcoHost Hybrid Distributed Node Agent")
    parser.add_argument("--port", type=int, default=DEFAULT_PORT, help="Port to listen on (default: 9000)")
    parser.add_argument("--secret", type=str, default="", help="Secret token for authentication (or set COCALC_SECRET_KEY env var)")
    parser.add_argument("--cloudflare-url", type=str, default="", help="Cloudflare trycloudflare.com URL")
    parser.add_argument("--ecohost-url", type=str, default="", help="EcoHost Master URL for heartbeat/auto-registration")
    parser.add_argument("--node-token", type=str, default="", help="EcoHost node authentication token")
    parser.add_argument("--storage-dir", type=str, default="", help="Custom storage root directory")
    args = parser.parse_args()

    SECRET_TOKEN   = args.secret or os.environ.get("COCALC_SECRET_KEY", "")
    if not SECRET_TOKEN:
        parser.error("a cluster secret is required: pass --secret or set COCALC_SECRET_KEY (generate one with: openssl rand -hex 32)")
    CLOUDFLARE_URL = args.cloudflare_url.rstrip("/") if args.cloudflare_url else ""
    ECOHOST_URL    = args.ecohost_url.rstrip("/") if args.ecohost_url else ""
    NODE_TOKEN     = args.node_token or os.environ.get("ECOHOST_NODE_TOKEN", SECRET_TOKEN)

    if args.storage_dir:
        BASE_DIR = Path(args.storage_dir).resolve()
    PUBLIC_DIR = BASE_DIR / "public_sites"
    TASKS_DIR  = BASE_DIR / "tasks"
    SHARED_DIR = BASE_DIR / "shared"

    BASE_DIR.mkdir(parents=True, exist_ok=True)
    PUBLIC_DIR.mkdir(parents=True, exist_ok=True)
    TASKS_DIR.mkdir(parents=True, exist_ok=True)
    SHARED_DIR.mkdir(parents=True, exist_ok=True)
    (BASE_DIR / "workspace").mkdir(parents=True, exist_ok=True)

    SUPERVISOR = ProcessSupervisor(BASE_DIR / ".supervised_sites.json")

    log.info("=" * 65)
    log.info(" EcoHost Hybrid Distributed Node Agent v%s", AGENT_VERSION)
    log.info("-" * 65)
    log.info(" OS / Arch      : %s (%s)", get_os_type(), platform.machine())
    log.info(" Port           : %d", args.port)
    log.info(" Dynamic Ports  : %d - %d", ProcessSupervisor.PORT_RANGE_START, ProcessSupervisor.PORT_RANGE_END)
    log.info(" Base Dir       : %s", BASE_DIR)
    log.info(" Runtimes       : %s", ", ".join(HardwareTelemetry.detect_runtimes()))
    log.info(" Secret         : %s", "configured" if SECRET_TOKEN else "MISSING")
    log.info(" Cloudflare URL : %s", CLOUDFLARE_URL or "(none)")
    if ECOHOST_URL:
        log.info(" EcoHost Master : %s", ECOHOST_URL)
    log.info("=" * 65)

    # Background Heartbeat Worker
    if ECOHOST_URL:
        def heartbeat_worker():
            import urllib.request
            endpoint = f"{ECOHOST_URL}/api/nodes/heartbeat"
            while True:
                time.sleep(5)
                try:
                    mem = HardwareTelemetry.get_memory_info()
                    cpu = HardwareTelemetry.get_cpu_info()
                    disk = HardwareTelemetry.get_disk_info(BASE_DIR)
                    runtimes = HardwareTelemetry.detect_runtimes()

                    sites_meta = []
                    try:
                        for s_dir in PUBLIC_DIR.iterdir():
                            if s_dir.is_dir() and not s_dir.name.startswith("."):
                                sites_meta.append({"slug": s_dir.name, "artifact_hash": "active"})
                    except Exception:
                        pass

                    t0 = time.time()
                    payload = json.dumps({
                        "token":               NODE_TOKEN,
                        "cpu_usage":           cpu["cpu_usage"],
                        "cpu_cores":           cpu["cpu_cores"],
                        "ram_usage":           mem["ram_usage"],
                        "ram_total":           mem["ram_total_mb"],
                        "ram_used":            mem["ram_used_mb"],
                        "disk_usage":          disk["disk_usage"],
                        "disk_total":          disk["disk_total_mb"],
                        "disk_used":           disk["disk_used_mb"],
                        "os_type":             get_os_type(),
                        "architecture":        platform.machine(),
                        "supported_runtimes":  runtimes,
                        "active_jobs_count":   len(SUPERVISOR.active_tasks),
                        "agent_version":       AGENT_VERSION,
                        "deployed_sites":      sites_meta,
                    }).encode("utf-8")

                    req = urllib.request.Request(
                        endpoint,
                        data=payload,
                        headers={"Content-Type": "application/json", "X-Node-Token": NODE_TOKEN}
                    )
                    with urllib.request.urlopen(req, timeout=5) as resp:
                        latency_ms = round((time.time() - t0) * 1000, 1)
                        log.debug("Heartbeat sent successfully (Latency: %sms)", latency_ms)

                except Exception as hb_err:
                    log.debug("Heartbeat error: %s", hb_err)

        Thread(target=heartbeat_worker, daemon=True).start()

    server = ThreadedHTTPServer(("0.0.0.0", args.port), AgentRequestHandler)

    try:
        server.serve_forever()
    except KeyboardInterrupt:
        log.info("Shutting down agent and terminating supervised processes...")
        for s_uuid in list(SUPERVISOR.sites.keys()):
            SUPERVISOR.stop_site(s_uuid)
        server.server_close()


if __name__ == "__main__":
    main()
