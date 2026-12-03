
FROM wordpress:php8.2-apache

RUN groupadd -g 1000 rendergroup && usermod -a -G rendergroup www-data

COPY . /var/www/html/

EXPOSE 80
