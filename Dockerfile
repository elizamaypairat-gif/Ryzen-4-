
FROM wordpress:php8.2-apache

RUN usermod -a -G 1000 www-data

COPY . /var/www/html/

EXPOSE 80
