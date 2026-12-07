#!/usr/bin/env bash
# Setup aplikasi CRUD Mahasiswa di VM Ubuntu (VirtualBox).
# Jalankan dari dalam folder repo hasil clone:
#   sudo git clone <URL_GITHUB> /var/www/html/crud-mahasiswa
#   cd /var/www/html/crud-mahasiswa && sudo bash deploy/setup_vm.sh
set -e
cd "$(dirname "$0")/.."

echo "==> 1. Install Apache, MySQL, PHP (lewati yang sudah terpasang)"
apt-get update -y
apt-get install -y apache2 mysql-server php libapache2-mod-php php-mysql php-mbstring git curl
systemctl enable --now apache2 mysql

echo "==> 2. Buat database db_mahasiswa + user aplikasi"
mysql < database/schema.sql
mysql < database/create_user.sql
for f in database/migrations/*.sql; do mysql < "$f"; done

echo "==> 3. Isi 100.000 data mahasiswa"
php database/seed.php 100000

echo "==> 4. Install ngrok"
if ! command -v ngrok >/dev/null; then
  curl -sSL https://ngrok-agent.s3.amazonaws.com/ngrok.asc | tee /etc/apt/trusted.gpg.d/ngrok.asc >/dev/null
  echo "deb https://ngrok-agent.s3.amazonaws.com buster main" | tee /etc/apt/sources.list.d/ngrok.list
  apt-get update -y && apt-get install -y ngrok
fi

chown -R www-data:www-data "$(pwd)"
git config --global --add safe.directory "$(pwd)"
systemctl reload apache2

IP=$(hostname -I | awk '{print $1}')
cat <<EOF

=================== SELESAI ===================
Buka di jaringan lokal : http://$IP/crud-mahasiswa/
Supaya bisa dibuka di HP lewat internet:
  1) ngrok config add-authtoken <TOKEN_DARI_dashboard.ngrok.com>
  2) ngrok http 80
  3) Buka URL https://xxxx.ngrok-free.app/crud-mahasiswa/ di HP
================================================
EOF
