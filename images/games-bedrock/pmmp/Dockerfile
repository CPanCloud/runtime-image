FROM debian:bookworm-slim

LABEL org.opencontainers.image.source="https://github.com/cpancloud/runtime-images" \
      org.opencontainers.image.vendor="CPanCloud" \
      org.opencontainers.image.description="CPanCloud PocketMine-MP (PHP 8.3 ZTS) Bedrock runtime"

ENV DEBIAN_FRONTEND=noninteractive USER=container HOME=/home/container

RUN apt-get update && apt-get install -y --no-install-recommends \
    bash ca-certificates curl iproute2 libgmp10 libyaml-0-2 openssl tar tini tzdata unzip \
    && rm -rf /var/lib/apt/lists/* \
    && (id -u container >/dev/null 2>&1 || useradd -d /home/container -m -u 1000 -s /bin/bash container)

COPY common/entrypoint.sh /entrypoint.sh
RUN chmod +x /entrypoint.sh

USER container
WORKDIR /home/container
ENTRYPOINT ["/usr/bin/tini", "--"]
CMD ["/bin/bash", "/entrypoint.sh"]
