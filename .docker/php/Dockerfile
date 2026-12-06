# PHP-FPM container built from an official base image (no prebuilt custom image).
# Ubuntu 24.04 + ondrej/php PPA: the same PHP packaging Ploi uses on production servers.
# The PHP version is a build arg, so switching versions = change PHP_VERSION in .env + `./dcp build`.
FROM ubuntu:24.04

ARG PHP_VERSION=8.5
ENV DEBIAN_FRONTEND=noninteractive \
    PHP_VERSION=${PHP_VERSION}

RUN apt-get update && \
    apt-get install -y --no-install-recommends software-properties-common ca-certificates curl gnupg && \
    add-apt-repository -y ppa:ondrej/php && \
    apt-get update && \
    apt-get install -y --no-install-recommends \
        git \
        unzip \
        openssh-client \
        # wkhtmltopdf (h4cc static binary) runtime libraries
        libxrender1 \
        libxext6 \
        libfontconfig1 \
        # image optimizers
        jpegoptim \
        optipng \
        pngquant \
        gifsicle \
        php${PHP_VERSION}-fpm \
        php${PHP_VERSION}-cli \
        php${PHP_VERSION}-bcmath \
        php${PHP_VERSION}-curl \
        php${PHP_VERSION}-gd \
        php${PHP_VERSION}-imagick \
        php${PHP_VERSION}-intl \
        php${PHP_VERSION}-mbstring \
        php${PHP_VERSION}-memcached \
        php${PHP_VERSION}-mysql \
        php${PHP_VERSION}-pgsql \
        php${PHP_VERSION}-redis \
        php${PHP_VERSION}-soap \
        php${PHP_VERSION}-sqlite3 \
        php${PHP_VERSION}-xml \
        php${PHP_VERSION}-zip && \
    curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer && \
    # the project is mounted from the host (owned by the host user) but composer/git run as root here;
    # without this git refuses the module clones in Modules/ and Themes/ ("dubious ownership")
    git config --system --add safe.directory '*' && \
    apt-get purge -y software-properties-common && \
    apt-get autoremove -y && \
    apt-get clean && \
    rm -rf /var/lib/apt/lists/* && \
    mkdir -p /run/php

COPY php_custom.ini /tmp/php_custom.ini
COPY zz-fpm-pool.conf /tmp/zz-fpm-pool.conf
RUN cp /tmp/php_custom.ini /etc/php/${PHP_VERSION}/cli/conf.d/99-app.ini && \
    cp /tmp/php_custom.ini /etc/php/${PHP_VERSION}/fpm/conf.d/99-app.ini && \
    cp /tmp/zz-fpm-pool.conf /etc/php/${PHP_VERSION}/fpm/pool.d/zz-app.conf && \
    ln -s /usr/sbin/php-fpm${PHP_VERSION} /usr/local/sbin/php-fpm && \
    rm /tmp/php_custom.ini /tmp/zz-fpm-pool.conf && \
    # the container runs as the host user (docker-compose `user:`), so FPM must not need root-owned paths
    sed -i -e 's#^pid = .*#pid = /tmp/php-fpm.pid#' -e 's#^error_log = .*#error_log = /proc/self/fd/2#' \
        /etc/php/${PHP_VERSION}/fpm/php-fpm.conf

WORKDIR /var/www

EXPOSE 9000

CMD ["php-fpm", "--nodaemonize"]
