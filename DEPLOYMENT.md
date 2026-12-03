# ECO-HOST Production Deployment & Operations Guide

**Target Audience:** Infrastructure Engineers, DevOps, Systems Administrators  
**Applicable Versions:** EcoHost 1.0.0+  
**Operating Systems:** Linux (Ubuntu 22.04/24.04 LTS, Debian 12), Windows Server 2022, Android Termux

---

## 1. System Architecture Overview

ECO-HOST follows a distributed master-worker topology:
- **Master Node:** Runs the Laravel 13 control plane, Redis cache/failover locks, SQLite/MySQL database, edge ingress reverse proxy, and interactive web terminal server.
- **Compute Worker Nodes:** Lightweight Linux/Windows/Termux servers running zero-dependency Python 3 daemons (`ecohost_agent.py` and `deploy_receiver.py`).
- **Edge Reverse Proxy:** Caddy 2 or Cloudflare Tunnel terminating wildcard HTTPS (`*.ecohost.local` or `*.yourdomain.com`) and on-demand customer domain SSL.

---

## 2. Hardware & Infrastructure Prerequisites

### 2.1 Master Control Plane
- **CPU:** 2+ vCPUs (x86_64 or ARM64)
- **RAM:** 2 GB minimum (4 GB recommended)
- **Disk:** 20 GB+ NVMe SSD
- **Network:** Static public IP or Cloudflare Tunnel, ports 80/443 open
- **Software:**
  - PHP 8.3+ with extensions: `pdo_sqlite`, `pdo_mysql`, `mbstring`, `zip`, `pcntl`, `bcmath`, `curl`, `fileinfo`, `redis`
  - Composer 2.x
  - Node.js 20+ & npm
  - Redis 7.x
  - Caddy 2.x (or Nginx)

### 2.2 Compute Worker Nodes (Per Node)
- **CPU:** 1+ vCPU
- **RAM:** 512 MB minimum (1 GB+ recommended for dynamic PHP/Node apps)
- **Disk:** 10 GB+ SSD
- **Software:** Python 3.8+ (Zero external pip libraries required)

---

## 3. Master Node Deployment (Bare Metal / VM)

### Step 1: Clone Repository & Install Dependencies
```bash
cd /var/www
git clone https://github.com/Abhix6677/ECO-Host.git ecohost
cd ecohost

# Install PHP dependencies
composer install --no-dev --optimize-autoloader --no-interaction

# Install frontend dependencies and build production assets
npm ci --quiet
npm run build
```

### Step 2: Configure Environment Variables
```bash
cp .env.example .env
php artisan key:generate
```
Edit `.env` to configure production parameters:
```ini
APP_ENV=production
APP_DEBUG=false
APP_URL=https://ecohost.yourdomain.com

DB_CONNECTION=sqlite
DB_DATABASE=/var/www/ecohost/database/database.sqlite

CACHE_STORE=redis
QUEUE_CONNECTION=redis
REDIS_HOST=127.0.0.1
REDIS_PORT=6379

ECOHOST_CLUSTER_NAME="Primary Cluster"
ECOHOST_ROOT_DOMAIN=ecohost.yourdomain.com
FAILOVER_ENABLED=true
FAILOVER_HEARTBEAT_TIMEOUT=30
INGRESS_PROXY_TIMEOUT=15
```

### Step 3: Run Database Migrations
```bash
touch database/database.sqlite
php artisan migrate --force
```

### Step 4: Storage Permissions & Directory Setup
```bash
mkdir -p storage/framework/{cache,sessions,views} storage/logs storage/sites storage/backups
chown -R www-data:www-data storage bootstrap/cache database
chmod -R 775 storage bootstrap/cache
```

### Step 5: Configure Master Background Scheduler & Queues
Add the Laravel schedule worker to system crontab (`crontab -e -u www-data`):
```cron
* * * * * cd /var/www/ecohost && php artisan schedule:run >> /dev/null 2>&1
```

---

## 4. Compute Worker Node Deployment

On each remote worker node (e.g. `192.168.1.50` or cloud VPS):

### Step 1: Copy Agent Scripts
```bash
sudo useradd -r -s /bin/false -d /opt/ecohost ecohost
sudo mkdir -p /opt/ecohost/cocalc /var/ecohost/storage/sites
sudo chown -R ecohost:ecohost /opt/ecohost /var/ecohost

# Copy cocalc/ directory to /opt/ecohost/cocalc
```

### Step 2: Install Systemd Services
Copy the provided service templates from `deploy/systemd/`:
```bash
sudo cp deploy/systemd/ecohost-agent.service /etc/systemd/system/
sudo cp deploy/systemd/ecohost-receiver.service /etc/systemd/system/

sudo systemctl daemon-reload
sudo systemctl enable --now ecohost-agent
sudo systemctl enable --now ecohost-receiver
```

### Step 3: Register Worker Node with Master
Run the registration command from the master server or UI (signature: `node:add {name} {base_url} {status=backup}` — `status` defaults to `backup`):
```bash
php artisan node:add "Worker-Node-01" "http://192.168.1.50:8000"
```

---

## 5. Docker Compose Deployment (Alternative 1-Command Setup)

For containerized environments, launch the complete master stack:
```bash
cd /var/www/ecohost/deploy
docker compose up -d
```
The stack spins up:
- `ecohost-master` — php-fpm on internal port 9000 (not published; reached only through Caddy)
- `ecohost-redis` — internal only (no published port)
- `ecohost-caddy` on ports 80/443 with on-demand TLS

---

## 6. DNS, Wildcard Domains & SSL Configuration

### DNS Setup (e.g. Cloudflare / Route53)
Configure the following DNS records pointing to your master edge server:
- `A` record: `ecohost.yourdomain.com` -> `<Master-IP>`
- `A` record (Wildcard Subdomains): `*.ecohost.yourdomain.com` -> `<Master-IP>`

### Caddy Reverse Proxy Configuration (`deploy/caddy/Caddyfile`)
Caddy automatically handles wildcard subdomains and verifies customer domains against `/api/domains/validate-ssl`:
```caddy
{
    on_demand_tls {
        # Ask check goes through Caddy's own internal :8080 listener —
        # php-fpm speaks FastCGI, not HTTP, so Caddy cannot ask the
        # master container directly.
        ask http://127.0.0.1:8080/api/domains/validate-ssl
        interval 2m
        burst 10
    }
}

:443 {
    tls {
        on_demand
    }
    root * /var/www/public
    php_fastcgi master:9000
    file_server
}
```

---

## 7. Disaster Recovery & Backup Routine

Run verified cluster backups anytime via CLI:
```bash
# Atomic database backup
php artisan ecohost:backup

# Full backup including all deployed website source files
php artisan ecohost:backup --include-storage
```
Backups are archived in `storage/backups/` with `.sha256` checksums.

---

## 8. Post-Deployment Verification Checklist

- [ ] Master health check returns HTTP 200: `curl -skI https://localhost/up` (through Caddy — the app health endpoint is `/up`; `/health` is only a Caddy-level probe in `deploy/caddy/Caddyfile`, not an app route)
- [ ] Database migrations current: `php artisan migrate:status`
- [ ] Redis cache reachable: `redis-cli ping` -> `PONG`
- [ ] Node agent status verified: `php artisan nodes:monitor`
- [ ] Ingress rate limiting active: burst requests to `/live/` return 429 after 300/min (verified in the F1–F20 re-verification; see FIX-REPORT.md)
- [ ] Background health probing scheduled: `php artisan websites:probe-health`
