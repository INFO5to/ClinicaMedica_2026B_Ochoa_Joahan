#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")"
if [[ -s web.runtime.env && -s db.runtime.env ]]; then exit 0; fi
umask 077
database_password="$(openssl rand -hex 20)"
root_password="$(openssl rand -hex 24)"
teacher_password="Docente-$(openssl rand -hex 6)!"
printf 'MARIADB_DATABASE=softwarekush_demo\nMARIADB_USER=clinica\nMARIADB_PASSWORD=%s\nMARIADB_ROOT_PASSWORD=%s\n' \
  "$database_password" "$root_password" > db.runtime.env
printf 'CLINICA_DB_HOST=db\nCLINICA_DB_USER=clinica\nCLINICA_DB_PASSWORD=%s\nCLINICA_DB_DATABASE=softwarekush_demo\nCLINICA_DEMO_PASSWORD=%s\nHTTPS=on\n' \
  "$database_password" "$teacher_password" > web.runtime.env
echo 'Configuración privada de demostración preparada. No se agrega al repositorio.'
