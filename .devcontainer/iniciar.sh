#!/usr/bin/env bash
set -euo pipefail
cd /var/www/html/softwarekush
if php -r 'require "includes/bootstrap.php"; exit(conectar()->query("SHOW TABLES")->num_rows ? 0 : 1);'; then
  echo 'La demostración ya está instalada; se conserva su contenido.'
else
  php scripts/instalar_demo.php
fi
printf '\nAcceso de demostración: MaestroDemo\n'
php -r 'echo "Contraseña: ".getenv("CLINICA_DEMO_PASSWORD").PHP_EOL;'
printf 'Abre la pestaña PUERTOS, puerto 80, y pulsa Abrir en el navegador.\n'
printf 'Para compartir solo la demo, cambia a Público únicamente el puerto 80.\n'
