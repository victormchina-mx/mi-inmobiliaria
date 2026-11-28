#!/bin/bash
# Cron de TarsoHub en Hostinger compartido. En hPanel (Trabajos Cron, cada minuto) el comando es solo:
#   /bin/bash /home/USUARIO/domains/vmch.net/tarzo-repo/taller-tarzo/deploy/hostinger-compartido/cron.sh
# hPanel altera caracteres como > y &&, por eso la redirección y el cambio de carpeta viven aquí.
cd "$(dirname "$0")/../.." || exit 1
PHP_BIN="${PHP_BIN:-/usr/bin/php}"
"$PHP_BIN" artisan schedule:run >> storage/logs/cron.log 2>&1
