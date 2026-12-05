#!/usr/bin/env bash
# WAYGO on a LAN: prints the address to open on a phone, then serves on port 8000.
set -e
cd "$(dirname "$0")/.."
ip=$(hostname -I 2>/dev/null | awk '{print $1}')
echo
echo " WAYGO - LAN address"
echo " -------------------"
echo "   http://${ip:-127.0.0.1}:8000"
echo
php artisan serve --host=0.0.0.0 --port=8000
