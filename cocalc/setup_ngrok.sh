#!/usr/bin/env bash
# Quick Ngrok Setup for EcoHost Node
TOKEN="$1"

if [ -z "$TOKEN" ]; then
    echo "❌ Error: Please provide your ngrok token. Usage: bash setup_ngrok.sh <YOUR_NGROK_AUTHTOKEN>"
    exit 1
fi

echo "⬇️ Downloading ngrok..."
curl -sSL https://bin.equinox.io/c/bNyj1mQVY4c/ngrok-v3-stable-linux-amd64.tgz | tar -xz -C /tmp

echo "🔑 Configuring authtoken..."
/tmp/ngrok config add-authtoken "$TOKEN"

echo "⚡ Starting ngrok tunnel on port 9000..."
pkill -f "ngrok http" 2>/dev/null || true
nohup /tmp/ngrok http 9000 --log=stdout > /tmp/ngrok.log 2>&1 &
sleep 3

URL=$(curl -s http://127.0.0.1:4040/api/tunnels | grep -o 'https://[^"]*\.ngrok[^"]*')
if [ -n "$URL" ]; then
    echo ""
    echo "========================================================"
    echo "🎉 NGROK TUNNEL READY!"
    echo "🌐 Node URL: $URL"
    echo "========================================================"
else
    echo "⚠️ Tunnel starting... check logs:"
    cat /tmp/ngrok.log | head -n 20
fi
