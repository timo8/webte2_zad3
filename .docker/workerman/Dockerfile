FROM php:7.4-cli

RUN docker-php-ext-install pcntl

WORKDIR /usr/src/zadanie3

COPY . /usr/src/zadanie3

EXPOSE 8282

CMD ["php", "wsserver.php", "start"]