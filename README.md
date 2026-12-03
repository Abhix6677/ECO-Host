# EcoHost: Hybrid Distributed Computing Platform & Hosting Engine

EcoHost is an advanced web hosting platform and **Hybrid Distributed Computing System** that unifies heterogeneous backend compute nodes (Linux servers, Windows workstations, Android Termux edge nodes) into a cohesive cluster managed through an interactive web dashboard and full-featured **xterm.js Web Terminal**.

---

## 🌟 Key Features

- **Unified Web Terminal (xterm.js):** Connect to, manage, and stream execution across all cluster nodes with ANSI colors, command history, and real-time Server-Sent Events (SSE).
- **Three Execution Modes:**
  1. **Normal Shell:** Execute interactive commands directly on target nodes using local resources.
  2. **Distributed Execution:** Automatic fan-out and combine for parallel workloads and cluster-wide broadcasts (`broadcast: <cmd>`).
  3. **Hybrid Runtime:** Smart service and background worker placement on optimal nodes based on requirements.
- **Intelligent Resource Scheduler:** Multi-factor scoring algorithm (RAM headroom, CPU/cores, network latency, slot availability, and runtime affinity) with automatic failover recovery.
- **Accurate Partitioned Memory Telemetry:** Distinguishes cluster aggregate physical RAM from individual node limits (`largest_single_node_mb`) to prevent false perceptions of a flat shared memory space.
- **Zero-Dependency Cross-Platform Agent:** Standalone Python agent (`cocalc/ecohost_agent.py`) compatible with Linux, Windows, macOS, and Android (Termux).
- **Automated High Availability & Failover:** Instant health probing, automatic node draining/recovery, and task re-queuing.

---

## 🚀 Quick Setup & Architecture Guide

For comprehensive documentation on node setup, scheduler algorithms, execution modes, API endpoints, benchmarks, and physical memory architecture, see:

👉 **[Distributed Cluster Documentation (docs/DISTRIBUTED_CLUSTER.md)](docs/DISTRIBUTED_CLUSTER.md)**

---

## 💻 Starting a Compute Node

Run the lightweight agent on any connected machine:

```bash
# Linux / macOS / Termux
python3 cocalc/ecohost_agent.py --port 8999 --token "YOUR_CLUSTER_TOKEN" --mode hybrid

# Windows (PowerShell)
python cocalc\ecohost_agent.py --port 8999 --token "YOUR_CLUSTER_TOKEN" --mode hybrid
```

---

## 🧪 Testing

EcoHost features a complete automated test suite verifying cluster scheduling, discrete memory validation, failover recovery, and multi-mode execution:

```bash
php artisan test
```
All 172 tests pass across unit, feature, and cluster suites.
