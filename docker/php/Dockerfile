ARG PHP_TAG="8.4-fpm"

FROM php:$PHP_TAG

# PHP 8.6's images have no pecl, so the extensions come with PIE, on every version. Empty means the newest stable
# release: on 8.6 none of phpredis or Xdebug builds yet, so its service names pre-releases (docker-compose.yml).
ARG REDIS_VERSION=""
ARG XDEBUG_VERSION=""

RUN apt-get update && apt-get install -y git-core zlib1g-dev libzip-dev zip unzip libonig-dev
# mbstring is not built into PHP 8.6's images any more.
RUN docker-php-ext-install zip pdo_mysql && \
    (php -m | grep -qx mbstring || docker-php-ext-install mbstring)

RUN --mount=type=bind,from=ghcr.io/php/pie:1.5.5-bin,source=/pie,target=/usr/local/bin/pie \
    pie install --skip-enable-extension "phpredis/phpredis${REDIS_VERSION:+:$REDIS_VERSION}" && \
    pie install --skip-enable-extension "xdebug/xdebug${XDEBUG_VERSION:+:$XDEBUG_VERSION}" && \
    docker-php-ext-enable redis

RUN echo 'xdebug.file_link_format="phpstorm://open?url=file://%%f&line=%%l"' >> /usr/local/etc/php/conf.d/docker-php-ext-xdebug.ini && \
        echo "xdebug.mode=develop" >> /usr/local/etc/php/conf.d/docker-php-ext-xdebug.ini && \
        echo "xdebug.max_nesting_level=10000" >> /usr/local/etc/php/conf.d/docker-php-ext-xdebug.ini && \
        echo "xdebug.remote_handler=dbgp" >> /usr/local/etc/php/conf.d/docker-php-ext-xdebug.ini

RUN php -r "copy('https://getcomposer.org/installer', 'composer-setup.php');" && \
    php -r "if (hash_file('SHA384', 'composer-setup.php') === trim(file_get_contents('https://composer.github.io/installer.sig'))) { echo 'Installer verified'; } else { echo 'Installer corrupt'; unlink('composer-setup.php'); } echo PHP_EOL;" && \
    php composer-setup.php && \
    mv composer.phar /usr/local/bin/composer && \
    unlink composer-setup.php

WORKDIR /srv/www
