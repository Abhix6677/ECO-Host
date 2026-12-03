#!/usr/bin/env bash
# ==============================================================================
# EcoHost - Tailscale 24/7 Mesh Node Setup Script
# Zero Tunnel Expirations - Permanent Fixed Private Mesh IP
# ==============================================================================

set -e

PORT=9000
SECRET="${COCALC_SECRET_KEY:?COCALC_SECRET_KEY must be set (generate one with: openssl rand -hex 32)}"
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" 2>/dev/null && pwd || echo "$HOME")"

echo "========================================================"
echo "🚀 EcoHost Tailscale Mesh Node Initializer"
echo "========================================================"

# 1. Start deploy_receiver.py if not already running on port 9000
echo "📡 Checking EcoHost Receiver on port $PORT..."
if ! curl -s "http://127.0.0.1:$PORT/health" > /dev/null 2>&1; then
    echo "⚡ Launching EcoHost Receiver on port $PORT..."
    if [ ! -f "$SCRIPT_DIR/deploy_receiver.py" ]; then
        curl -sSL -o "$SCRIPT_DIR/deploy_receiver.py" https://raw.githubusercontent.com/abhisheksharma007-cpu/ECO-Host/master/cocalc/deploy_receiver.py || true
    fi
    nohup python3 "$SCRIPT_DIR/deploy_receiver.py" --port $PORT --secret "$SECRET" > ~/receiver.log 2>&1 &
    sleep 2
    echo "✅ Receiver started on port $PORT"
else
    echo "✅ Receiver is already active on port $PORT"
fi

# 2. Check if Tailscale is installed
echo "🔍 Checking Tailscale installation..."
if ! command -v tailscale > /dev/null 2>&1; then
    echo "⬇️ Installing Tailscale..."
    if command -v sudo > /dev/null 2>&1; then
        curl -fsSL https://tailscale.com/install.sh | sudo sh
    else
        curl -fsSL https://tailscale.com/install.sh | sh
    fi
fi

# 3. Start Tailscale daemon and connect
echo "🔗 Connecting to Tailscale Mesh Network..."
if command -v sudo > /dev/null 2>&1; then
    sudo tailscale up --accept-routes
else
    tailscale up --accept-routes
fi

# 4. Fetch the permanent Tailscale IP
NODE_IP=$(tailscale ip -4 2>/dev/null || echo "")

if [ -n "$NODE_IP" ]; then
    echo ""
    echo "========================================================"
    echo "🎉 TAILSCALE NODE READY & PERMANENT!"
    echo "🌐 Tailscale Private IP : $NODE_IP"
    echo "🔗 EcoHost Node Endpoint: http://$NODE_IP:$PORT"
    echo "========================================================"
    echo "Copy 'http://$NODE_IP:$PORT' and paste into your EcoHost Dashboard:"
    echo "http://localhost:8000/admin/nodes -> '+ Connect New Node'"
    echo "========================================================"
else
    echo "⚠️ Tailscale authentication required. Please open the login link shown above in your browser."
fi
