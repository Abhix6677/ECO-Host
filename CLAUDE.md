# EcoHost - Project Instructions & Guidelines

## Tech Stack
- **Backend**: Laravel 12 (PHP ^8.3), SQLite/MySQL/PostgreSQL, Redis / Cache Locks
- **Node Agents**: Python 3.8+ (Zero external dependencies; standard library only: `http.server`, `subprocess`, `ctypes`, `threading`, `json`)
- **Frontend**: Blade, Alpine.js, Tailwind CSS v4, Vite 8, Lucide Icons, xterm.js 5.3 + Fit/WebLinks addons
- **Testing**: PHPUnit 12 (161 feature & unit tests, 818 assertions), Python unittest

## Testing & Verification Commands
- **Run PHP Tests**: `php artisan test` (161 tests across lifecycle, failover, terminal, AI, cluster)
- **Run Single Test**: `php artisan test --filter=ClusterTerminalAndSchedulerTest`
- **Run Python Receiver Tests**: `python -m unittest tests/test_deploy_receiver_deletion.py`
- **Compile Python Agents**: `python -m py_compile cocalc/ecohost_agent.py cocalc/ecohost_shard_runner.py cocalc/deploy_receiver.py`
- **Build Frontend Assets**: `npm run build` (or `npm run dev` for Vite HMR)

## Architecture Invariants
1. **Discrete Partitioned Memory**:
   - The cluster is NOT a flat shared memory space. Nodes have physical isolation.
   - Always report `total_physical_mb`, `free_physical_mb`, `largest_single_node_mb`, and `largest_single_node_free_mb`.
   - Never dispatch a task to a node whose free RAM is below task requirements.
2. **Three-Tier Execution Engine**:
   - `normal`: Stateful interactive shell pinned to a specific target node or cluster default with persistent `cwd`.
   - `distributed`: Parallel task partitioning (`fan_out_combine`) and cluster-wide execution (`broadcast: <cmd>`).
   - `hybrid`: Dynamic workload analyzer routing commands to optimal nodes based on requirements (Python, Node, RAM, CPU).
3. **Scheduler Scoring Formula (0.0 to 100.0)**:
   - $\text{Score} = (\text{RAM Headroom} \times 0.30) + (\text{CPU Headroom} \times 0.25) + (\text{Network Latency} \times 0.20) + (\text{Slot Availability} \times 0.15) + (\text{Affinity} \times 0.10)$
4. **Resilient Ingress & High Availability**:
   - Edge reverse-proxying handles wildcards (`{subdomain}.lvh.me`, `{subdomain}.ecohost.local`) and `/live/{slug}`.
   - Atomic cache locking (`ecohost:failover:global_lock`) prevents split-brain failovers.
   - Automatic zero-downtime local host fallback (`public_path: local://storage/sites/...`) if all remote cluster nodes fail.
5. **Zero-Dependency Python Agents (`cocalc/`)**:
   - `ecohost_agent.py` and `deploy_receiver.py` must NEVER import non-standard-library Python packages (e.g. no `requests`, `psutil`, `flask`).
   - Use Windows `kernel32.dll` via `ctypes` and Linux `/proc/meminfo` for hardware telemetry.

## Key Directory Structure
- `app/Models/`: `Node`, `Website`, `Deployment`, `TerminalSession`, `DistributedJob`, `JobTask`, `AiSetting`
- `app/Services/`:
  - `ClusterSchedulerService.php`: Scoring, fan-out, broadcast, partitioned memory aggregation
  - `DeploymentService.php`: Release orchestration, failover during deploy, local fallback
  - `IngressRoutingService.php`: Edge HTTP proxying, on-demand failover retry, MIME streaming
  - `FailoverService.php`: Distributed health tracking, standby promotion, atomic locking
  - `AiAssistantService.php` & `AiProjectAnalyzerService.php`: LLM tool-calling and heuristic fallback
  - `ZipValidationService.php`: Zip bomb & path traversal security auditing
- `cocalc/`:
  - `ecohost_agent.py`: Compute node daemon (REST + SSE, terminal, jobs, files)
  - `deploy_receiver.py`: Supervised application worker and site deployment daemon
  - `ecohost_shard_runner.py`: High-performance streaming sharded data runner (<100MB RSS)
- `resources/views/`: Blade views for terminal, websites, nodes, admin, AI settings
- `tests/Feature/`: Comprehensive end-to-end and integration feature suites
