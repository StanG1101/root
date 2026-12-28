FROM php:8.4-apache
RUN docker-php-ext-install mysqli
COPY Inventory.php /var/www/Inventory.php
COPY public/ /var/www/html/
RUN printf '%s\n' 'ServerTokens Prod' 'ServerSignature Off' '<Directory /var/www/html>' 'Options -Indexes' '</Directory>' > /etc/apache2/conf-enabled/stockflow.conf
