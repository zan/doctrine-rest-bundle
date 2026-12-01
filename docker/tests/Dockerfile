ARG PHP_VERSION=8.2
FROM php:${PHP_VERSION}-cli-bookworm

# The CLI images already include PDO SQLite and the XML extensions.
# PHP 8.6 no longer includes mbstring in the base image.
RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip libicu-dev libonig-dev \
    && docker-php-ext-install intl \
    && if ! php -r 'exit(extension_loaded("mbstring") ? 0 : 1);'; then \
        docker-php-ext-install mbstring; \
    fi \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

# A global Flex plugin restricts transitive Symfony components as well as direct ones.
# It is tooling only and is never added to the bundle's dependencies.
ENV COMPOSER_HOME=/opt/composer
RUN composer global config allow-plugins.symfony/flex true \
    && composer global require symfony/flex:^2.6 --no-interaction --no-progress --no-scripts

WORKDIR /tmp
ENTRYPOINT ["bash", "/source/docker/tests/run.sh"]
