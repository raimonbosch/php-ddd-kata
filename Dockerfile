FROM ubuntu:24.04

ENV DEBIAN_FRONTEND=noninteractive

RUN apt-get update && apt-get install -y \
    php8.3-fpm \
    php8.3-cli \
    php8.3-dev \
    php8.3-common \
    php8.3-curl \
    php8.3-mbstring \
    php8.3-xml \
    php8.3-zip \
    php-pear \
    build-essential \
    curl \
    git \
    unzip \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# Install Redis via PECL
RUN pecl install redis
RUN echo "extension=redis.so" > /etc/php/8.3/mods-available/redis.ini \
    && phpenmod redis

# Install Composer
RUN curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer

#Install Python environment
RUN apt-get update && apt-get install -y \
    python3 \
    python3-pip \
    python3-venv

RUN pip3 install --no-cache-dir requests --break-system-packages

WORKDIR /var/www/html

# Prepare FPM socket directory and permissions
RUN mkdir -p /run/php && chown www-data:www-data /run/php

# Copy composer files
COPY composer.json composer.lock ./
RUN composer install --no-interaction --optimize-autoloader --ignore-platform-reqs

COPY . .
