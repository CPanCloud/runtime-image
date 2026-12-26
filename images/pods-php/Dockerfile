ARG VERSION=8.3
FROM php:${VERSION}-cli-bookworm

LABEL org.opencontainers.image.source="https://github.com/cpancloud/runtime-images" \
      org.opencontainers.image.vendor="CPanCloud" \
      org.opencontainers.image.description="CPanCloud Pods PHP runtime with Composer"

ENV DEBIAN_FRONTEND=noninteractive \
    CPANCLOUD_RUNTIME=php \
    USER=container \
    HOME=/home/container

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

RUN apt-get update && apt-get install -y --no-install-recommends \
    bash ca-certificates curl git iproute2 libicu-dev libonig-dev libpq-dev libzip-dev tini tzdata unzip \
    && docker-php-ext-install -j"$(nproc)" bcmath intl mbstring opcache pcntl pdo_mysql pdo_pgsql zip \
    && rm -rf /var/lib/apt/lists/* \
    && (id -u container >/dev/null 2>&1 || useradd -d /home/container -m -u 1000 -s /bin/bash container)

COPY common/entrypoint.sh /entrypoint.sh
COPY common/cpancloud-run /usr/local/bin/cpancloud-run
RUN chmod +x /entrypoint.sh /usr/local/bin/cpancloud-run

USER container
WORKDIR /home/container
ENTRYPOINT ["/usr/bin/tini", "--"]
CMD ["/bin/bash", "/entrypoint.sh"]
