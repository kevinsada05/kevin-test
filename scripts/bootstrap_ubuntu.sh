#!/bin/bash
set -e

sudo apt update -y && sudo apt upgrade -y
sudo apt install -y php php-mbstring php-xml php-bcmath php-curl php-mysql mysql-server composer git unzip

if [ ! -d /var/www/kevin-test ]; then
  sudo git clone https://github.com/kevinsada05/kevin-test.git /var/www/kevin-test
fi

cd /var/www/kevin-test

composer install

if [ ! -f .env ]; then
  cp .env.example .env
fi

sudo mysql -uroot -e "CREATE DATABASE IF NOT EXISTS kevintest;
CREATE USER IF NOT EXISTS 'kevin'@'localhost' IDENTIFIED BY 'password';
GRANT ALL PRIVILEGES ON kevintest.* TO 'kevin'@'localhost';
FLUSH PRIVILEGES;"

sed -i "s/DB_DATABASE=.*/DB_DATABASE=kevintest/" .env
sed -i "s/DB_USERNAME=.*/DB_USERNAME=kevin/" .env
sed -i "s/DB_PASSWORD=.*/DB_PASSWORD=password/" .env

php artisan migrate --force

sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R 775 storage bootstrap/cache

(crontab -l 2>/dev/null; echo "* * * * * cd /var/www/kevin-test && php artisan schedule:run >> /tmp/laravel-scheduler.log 2>&1") | crontab -

echo "Finish setup ok "
