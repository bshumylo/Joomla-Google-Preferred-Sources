#!/usr/bin/env bash
# Live test stand: boots Joomla + MariaDB, installs and enables the plugin.
# Requires Docker. Linux/macOS equivalent of run-live-test.bat.
set -euo pipefail
cd "$(dirname "$0")"
LOG=test-results.log

echo "[$(date)] Starting containers..." | tee "$LOG"
docker compose up -d >>"$LOG" 2>&1

echo "[$(date)] Waiting for Joomla auto-install..." | tee -a "$LOG"
for i in $(seq 1 90); do
    if docker compose exec joomla test -f /var/www/html/configuration.php 2>/dev/null; then
        break
    fi
    [ "$i" = 90 ] && { echo "TIMEOUT" | tee -a "$LOG"; exit 1; }
    sleep 10
done

echo "[$(date)] Installing plugin..." | tee -a "$LOG"
# Copy to a writable temp dir without repo extras: installing straight from
# the read-only bind mount (with .git etc.) makes the installer fail.
docker compose exec joomla sh -c "rm -rf /tmp/plg && mkdir -p /tmp/plg && cd /plugin-src && cp -r preferredsources.xml services src tmpl language media LICENSE /tmp/plg/" >>"$LOG" 2>&1
docker compose exec joomla php cli/joomla.php extension:install --path=/tmp/plg >>"$LOG" 2>&1

echo "[$(date)] Enabling plugin..." | tee -a "$LOG"
docker compose exec joomla php /plugin-src/tests/docker/enable-plugin.php >>"$LOG" 2>&1

# The PSR-4 autoload map was built while the plugin was disabled — rebuild it.
echo "[$(date)] Rebuilding namespace map..." | tee -a "$LOG"
docker compose exec joomla sh -c "rm -f /var/www/html/administrator/cache/autoload_psr4.php && curl -s -o /dev/null http://localhost/" >>"$LOG" 2>&1

echo "[$(date)] SUCCESS. Site: http://localhost:8080  Admin: http://localhost:8080/administrator (admin / admin12345678)" | tee -a "$LOG"
