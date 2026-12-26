FROM debian:bookworm-slim

LABEL org.opencontainers.image.source="https://github.com/cpancloud/runtime-images" \
      org.opencontainers.image.vendor="CPanCloud" \
      org.opencontainers.image.description="CPanCloud GTA / FiveM / RedM / open.mp runtime"

ENV DEBIAN_FRONTEND=noninteractive USER=container HOME=/home/container
RUN dpkg --add-architecture i386 \
    && apt-get update && apt-get install -y --no-install-recommends \
    bash ca-certificates curl git iproute2 libc6-i386 lib32stdc++6 libstdc++6 openssl tar tini tzdata unzip xz-utils \
    && rm -rf /var/lib/apt/lists/* \
    && (id -u container >/dev/null 2>&1 || useradd -d /home/container -m -u 1000 -s /bin/bash container)

COPY common/entrypoint.sh /entrypoint.sh
RUN chmod +x /entrypoint.sh

USER container
WORKDIR /home/container
ENTRYPOINT ["/usr/bin/tini", "--"]
CMD ["/bin/bash", "/entrypoint.sh"]
