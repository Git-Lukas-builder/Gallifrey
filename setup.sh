#!/usr/bin/env bash
# Gallifrey CTF - zet de site klaar op een Kali/Debian/Ubuntu VM.
# Draai vanuit de repo-map met:   sudo bash setup.sh
set -e

# Ga naar de map waar dit script staat (de repo-root)
cd "$(dirname "$0")"

echo "[*] Pakketten installeren..."
apt update
apt install -y apache2 php libapache2-mod-php php-mysql mariadb-server

echo "[*] Apache en MariaDB aanzetten..."
systemctl enable apache2 mariadb
systemctl start apache2 mariadb

echo "[*] root zonder wachtwoord laten inloggen (zoals XAMPP)..."
mysql -e "ALTER USER 'root'@'localhost' IDENTIFIED VIA mysql_native_password USING PASSWORD(''); FLUSH PRIVILEGES;"

echo "[*] Site kopieren naar /var/www/html ..."
rm -f /var/www/html/index.html
cp -r Code/* /var/www/html/

echo "[*] Database importeren..."
mysql < database/setup.sql

echo "[*] Rechten goedzetten..."
chown -R www-data:www-data /var/www/html

echo "[+] Klaar! Open http://localhost/ in de VM."
