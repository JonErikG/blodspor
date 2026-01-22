#!/bin/bash

echo "================================"
echo "Xexun Proxy Installation"
echo "================================"

# Finn IP-adresse
echo ""
echo "Server IP Address:"
curl -4 ifconfig.me
echo ""
echo ""

# Sjekk om Node.js er installert
if ! command -v node &> /dev/null; then
    echo "Installing Node.js..."
    curl -fsSL https://deb.nodesource.com/setup_20.x | sudo -E bash -
    sudo apt install -y nodejs
else
    echo "Node.js already installed: $(node --version)"
fi

# Sjekk om PM2 er installert
if ! command -v pm2 &> /dev/null; then
    echo "Installing PM2..."
    sudo npm install -g pm2
else
    echo "PM2 already installed: $(pm2 --version)"
fi

# Gå til proxy-mappen
cd ~/xexun-proxy

# Start proxyen
echo ""
echo "Starting proxy..."
pm2 start xexun-proxy.js --name xexun-proxy

# Sett opp autostart
echo "Setting up autostart..."
pm2 startup | tail -1 | sudo bash
pm2 save

# Vis status
echo ""
echo "================================"
echo "Installation Complete!"
echo "================================"
pm2 status

echo ""
echo "View logs with: pm2 logs xexun-proxy"
echo "Stop with: pm2 stop xexun-proxy"
echo "Restart with: pm2 restart xexun-proxy"
