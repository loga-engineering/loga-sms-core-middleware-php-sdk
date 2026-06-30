#!/usr/bin/env bash
set -euo pipefail

echo "=== Loga SMS PHP (Slim) Integration Sample ==="

# 1. Copy environment if not present
if [ ! -f .env ]; then
    cp .env.example .env
    echo "[INFO] .env created from .env.example — edit it with your credentials"
fi

# 2. Install dependencies
echo "[INFO] Installing dependencies..."
composer install

# 3. Run the built-in server
echo "[INFO] Starting PHP built-in server on http://localhost:8080"
php -S localhost:8080 -t public
