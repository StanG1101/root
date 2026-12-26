FROM php:8.4-cli
RUN docker-php-ext-install mysqli
WORKDIR /app
COPY *.php ./
USER www-data
CMD ["php", "sync.php"]
