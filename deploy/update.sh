#!/usr/bin/env bash
# Tarik (pull) kode terbaru dari GitHub ke VM + jalankan migrasi database.
#   cd /var/www/html/crud-mahasiswa && sudo bash deploy/update.sh
set -e
cd "$(dirname "$0")/.."
git config --global --add safe.directory "$(pwd)"
git pull

for f in database/migrations/*.sql; do
  echo "Migrasi: $f"
  mysql < "$f"
done

chown -R www-data:www-data "$(pwd)"
echo "Kode & database sudah diperbarui."
