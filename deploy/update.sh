#!/usr/bin/env bash
# Tarik (pull) kode terbaru dari GitHub ke VM.
#   cd /var/www/html/crud-mahasiswa && sudo bash deploy/update.sh
set -e
cd "$(dirname "$0")/.."
git pull
chown -R www-data:www-data "$(pwd)"
echo "Kode sudah diperbarui."
