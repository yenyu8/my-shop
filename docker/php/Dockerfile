# syntax=docker/dockerfile:1
FROM php:8.2-fpm

# ---------------------------------------------------------------------------
# 系统依赖（全部为了编译下面的 PHP 扩展）
#   libpng/libjpeg/libfreetype -> gd
#   libzip                      -> zip
#   libicu                      -> intl
#   libonig                     -> mbstring
#   libxml2                     -> dom / simplexml / xml
#   libcurl                     -> curl
#   libssl                      -> openssl
#   libsodium                   -> sodium (部分支付 SDK 的签名实现会用到)
#   unzip git                   -> composer 解包与拉取 dist 包
# ---------------------------------------------------------------------------
RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        libpng-dev \
        libjpeg62-turbo-dev \
        libfreetype6-dev \
        libzip-dev \
        libicu-dev \
        libonig-dev \
        libxml2-dev \
        libcurl4-openssl-dev \
        libssl-dev \
        libsodium-dev \
        unzip \
        git \
    && rm -rf /var/lib/apt/lists/*

# ---------------------------------------------------------------------------
# PHP 扩展
#   composer.json 硬性要求: bcmath ctype curl dom fileinfo gd json libxml
#                          mbstring openssl pdo simplexml tokenizer xml
#   额外补充: pdo_mysql(驱动) zip(composer 解包) intl mbstring opcache
#             sockets gd/fileinfo(验证码与图片上传) sodium
#   注: json/libxml/openssl/pdo/tokenizer/ctype 在官方镜像中已内置，无需再装。
# ---------------------------------------------------------------------------
RUN docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" \
        bcmath \
        curl \
        dom \
        fileinfo \
        gd \
        intl \
        mbstring \
        opcache \
        pdo_mysql \
        simplexml \
        sockets \
        xml \
        zip

# ---------------------------------------------------------------------------
# php.ini 覆盖：上传大小、时区、OPcache
# （opcache.validate_timestamps=1 是为了容器里改 PHP 代码后立即生效；正式环境可改 0）
# ---------------------------------------------------------------------------
RUN printf '%s\n' \
        'memory_limit=512M' \
        'upload_max_filesize=64M' \
        'post_max_size=64M' \
        'max_execution_time=120' \
        'max_input_time=120' \
        'date.timezone=Asia/Shanghai' \
        'opcache.enable=1' \
        'opcache.memory_consumption=256' \
        'opcache.max_accelerated_files=20000' \
        'opcache.validate_timestamps=1' \
        'opcache.revalidate_freq=2' \
        > /usr/local/etc/php/conf.d/zz-cardsystem.ini

# ---------------------------------------------------------------------------
# Composer 2
# ---------------------------------------------------------------------------
ENV COMPOSER_ALLOW_SUPERUSER=1 \
    COMPOSER_HOME=/tmp/composer \
    COMPOSER_NO_INTERACTION=1

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www

# php-fpm 默认监听 9000，保持官方镜像默认即可；
# 需要改用 TCP 显式声明时取消下一行注释。
# EXPOSE 9000

CMD ["php-fpm"]
