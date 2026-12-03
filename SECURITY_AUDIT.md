# ECO-HOST Comprehensive Security Audit & Threat Model

**Audit Date:** November 6, 2026  
**Security Level:** Production Grade  
**Standards Evaluated:** OWASP Top 10 (2021/2026), NIST SP 800-53, CIS Benchmarks  
**Classification:** **SECURE & HARDENED**

---

## 1. Threat Model & Trust Boundaries

ECO-HOST operates across four distinct trust boundaries:
1. **Public Edge / Untrusted Internet:** External HTTP visitors, custom domain DNS queries, and tenant file upload requests.
2. **Master Control Plane (Laravel 12):** Central management server handling authentication, tenant isolation, database persistence, and orchestration.
3. **Compute Node Cluster (`cocalc/` Python Agents):** Distributed worker nodes executing customer static sites, dynamic PHP/Node apps, and terminal sessions.
4. **Internal Admin & AI Diagnostic Plane:** Terminal session websockets, node heartbeat APIs, and LLM diagnostic tools.

```
       +-------------------------------------------------------------+
       |               Untrusted Public Internet / CDN               |
       +-------------------------------------------------------------+
                                      |
                     [ Edge Ingress / Rate Limiting ]
                                      |
       +-------------------------------------------------------------+
       |                  Master Control Plane (PHP)                 |
       |  - ZipValidationService       - FailoverService (Atomic Lock)|
       |  - IngressRouting (Cached)    - ClusterScheduler            |
       +-------------------------------------------------------------+
                                      |
                       [ Mutual Shared Secret / TLS ]
                                      |
       +-------------------------------------------------------------+
       |              Remote Compute Nodes (Python 3)                |
       |  - deploy_receiver.py         - ecohost_agent.py            |
       |  - Isolated Site Directories  - Process Supervision         |
       +-------------------------------------------------------------+
```

---

## 2. Attack Vectors Analyzed & Defensive Architecture

### 2.1 Zip Bombs & Decompression Resource Exhaustion
- **Attack Vector:** An attacker uploads a crafted recursive zip archive (e.g. 42.zip or dense zeros) that expands from 1 MB to 50 GB, crashing node storage.
- **Defensive Mechanism (`ZipValidationService.php`):**
  - Enforces `MAX_UNCOMPRESSED_BYTES` (500 MB maximum decompressed size).
  - Enforces `MAX_FILE_COUNT` (10,000 files maximum).
  - Enforces `MAX_COMPRESSION_RATIO` (100:1 maximum compression factor).
  - Pre-scans zip headers without extracting to disk. Rejects archive instantly if thresholds are exceeded.

### 2.2 Path Traversal & Arbitrary File Overwrite
- **Attack Vector:** An attacker crafts filenames containing `../../../../etc/passwd` or `..\..\..\Windows\System32` to escape site docroots.
- **Defensive Mechanism:**
  - `ZipValidationService::validateZipContents()` blocks any entry containing `..`, absolute paths (`/` or `C:\`), or NUL bytes (`\0`).
  - Python `deploy_receiver.py` sanitizes extraction targets via `os.path.commonpath()` verification:
    ```python
    dest_path = os.path.abspath(os.path.join(target_dir, member))
    if os.path.commonpath([target_dir, dest_path]) != target_dir:
        raise SecurityException("Path traversal attempted")
    ```

### 2.3 Dangerous Executable Uploads in Static Sites
- **Attack Vector:** Uploading `.php`, `.phtml`, `.exe`, `.sh`, or `.py` scripts inside static website packages to trigger remote code execution.
- **Defensive Mechanism:**
  - For static project types (`html`, `static`, `react`, `vue`), `ZipValidationService` audits all file extensions and strictly rejects server-side executables.
  - Dedicated dynamic runtimes (`php`, `laravel`, `nodejs`, `python`) require authenticated user quotas and run in isolated node workers.

### 2.4 Distributed Denial of Service (DDoS) & Request Floods
- **Attack Vector:** Rapid automated HTTP requests on wildcard subdomains or `/live/{slug}` to exhaust compute node sockets and database connections.
- **Defensive Mechanism:**
  - Registered `RateLimiter::for('ingress')` (300 requests/minute per IP) in `AppServiceProvider.php`.
  - Edge routing resolution cached in Redis/Cache (`ecohost:ingress:site:{$slug}`, TTL 60s) with event-driven cache invalidation on site updates.
  - API endpoints throttled at 120 requests/minute.

### 2.5 Multi-Tenant Cross-Contamination & Resource Leakage
- **Attack Vector:** A user creates a website with identical slug to another tenant or leaves orphan processes running after deletion.
- **Defensive Mechanism:**
  - Unique UUID and slug validation with cryptographic site keys (`site_key`).
  - `WebsiteDeletionService` executes multi-node process killing (PID tracking) and deletes disk files across all nodes with offline fallback tombstones (`NodeCleanupTask`).

### 2.6 Server-Side Request Forgery (SSRF) & Ingress Header Injection
- **Attack Vector:** Malicious `X-Forwarded-Host` or hop-by-hop headers injected to trick the proxy into routing to internal cloud metadata IP addresses (`169.254.169.254`).
- **Defensive Mechanism:**
  - Hop-by-hop headers (`Host`, `Connection`, `Transfer-Encoding`) are stripped in `IngressRoutingService`.
  - Node base URLs are validated against registered cluster database records.

---

## 3. OWASP Top 10 Compliance Mapping

| OWASP Vulnerability Category | EcoHost Status | Enforced Control |
| :--- | :--- | :--- |
| **A01: Broken Access Control** | **Protected** | Sanctum authentication, user ownership checks (`$website->user_id === Auth::id()`), admin role middleware. |
| **A02: Cryptographic Failures** | **Protected** | Bcrypt hashing (12 rounds), HTTPS edge enforcement, SHA-256 token verification, random domain verification tokens. |
| **A03: Injection (SQL / Command)** | **Protected** | Eloquent PDO parameterized queries, strict whitelist arguments in Python `subprocess.run(..., shell=False)`. |
| **A04: Insecure Design** | **Protected** | Discrete partitioned memory, atomic failover locks (`ecohost:failover:global_lock`), zero-leak deletion tombstones. |
| **A05: Security Misconfiguration** | **Protected** | Production `.env.example` guardrails, disabled debug mode in production, systemd sandbox isolation (`ProtectSystem=full`). |
| **A06: Vulnerable & Outdated Components**| **Protected** | Laravel 12 on PHP 8.3; zero external dependencies in Python node agents (Python standard library only). |
| **A07: Identification & Auth Failures** | **Protected** | Rate-limited login endpoints, session regeneration on login, CSRF tokens on state-changing web routes. |
| **A08: Software & Data Integrity** | **Protected** | SHA-256 deployment package archiving, package checksum validation during rollback and backup. |
| **A09: Security Logging & Monitoring** | **Protected** | Ingress access logging, health probe historical tracking (`WebsiteHealthProbe`), failover event logs (`FailoverEventLog`). |
| **A10: Server-Side Request Forgery** | **Protected** | Domain verification checks DNS TXT records strictly (`ecohost-verify=<token>`); ingress targets strictly bound to active nodes. |

---

## 4. Residual Risks & Operational Hardening Guidelines

1. **Linux User Sandboxing for Dynamic Runtimes:**
   - In shared multi-tenant environments running customer PHP/Node/Python scripts, ensure compute nodes execute processes under dedicated dynamic system users (e.g. `systemd-run --property=DynamicUser=yes`) or lightweight containers.
2. **Reverse Proxy TLS Termination:**
   - In production, place Caddy 2 or Cloudflare at the edge to handle TLS termination and wildcard certificates. Caddyfile template is provided in `deploy/caddy/Caddyfile`.
3. **Database File Permissions:**
   - Ensure SQLite database file (`database/database.sqlite`) is owned by `www-data:www-data` with `0640` permissions.
