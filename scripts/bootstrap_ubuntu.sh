#!/bin/bash
set -e

sudo apt update -y && sudo apt upgrade -y
sudo apt install -y php php-mbstring php-xml php-bcmath php-curl php-mysql mysql-server composer git unzip

if [ ! -d /var/www/sheets-sync ]; then
  sudo git clone https://github.com/kevinsada05/kevin-test.git /var/www/sheets-sync
fi

cd /var/www/sheets-sync

composer install

if [ ! -f .env ]; then
  cp .env.example .env
fi

DB_NAME="sheetsync"
DB_USER="sheetsync"
DB_PASS="password"

sudo mysql -uroot -e "CREATE DATABASE IF NOT EXISTS $DB_NAME;
CREATE USER IF NOT EXISTS '$DB_USER'@'localhost' IDENTIFIED BY '$DB_PASS';
GRANT ALL PRIVILEGES ON $DB_NAME.* TO '$DB_USER'@'localhost';
FLUSH PRIVILEGES;"

sed -i "s/DB_DATABASE=.*/DB_DATABASE=$DB_NAME/" .env
sed -i "s/DB_USERNAME=.*/DB_USERNAME=$DB_USER/" .env
sed -i "s/DB_PASSWORD=.*/DB_PASSWORD=$DB_PASS/" .env

php artisan migrate --force

sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R 775 storage bootstrap/cache

(crontab -l 2>/dev/null; echo "* * * * * cd /var/www/sheets-sync && php artisan schedule:run >> /tmp/laravel-scheduler.log 2>&1") | crontab -

echo "Setup finished ok"
