FROM debian:bookworm-slim

LABEL org.opencontainers.image.source="https://github.com/cpancloud/runtime-images" \
      org.opencontainers.image.vendor="CPanCloud" \
      org.opencontainers.image.description="CPanCloud SteamCMD / Source / Rust / Survival Games runtime"

ENV DEBIAN_FRONTEND=noninteractive USER=container HOME=/home/container
RUN dpkg --add-architecture i386 \
    && apt-get update && apt-get install -y --no-install-recommends \
    bash ca-certificates curl g++ gcc gdb iproute2 lib32gcc-s1 lib32stdc++6 lib32tinfo6 \
    lib32z1 libc6-i386 libcurl4 libgdiplus libsdl2-2.0-0 libssl3 libstdc++6 \
    locales net-tools numactl procps tar tini tzdata unzip xz-utils \
    && rm -rf /var/lib/apt/lists/* \
    && (id -u container >/dev/null 2>&1 || useradd -d /home/container -m -u 1000 -s /bin/bash container)

COPY common/entrypoint.sh /entrypoint.sh
RUN chmod +x /entrypoint.sh

USER container
WORKDIR /home/container
ENTRYPOINT ["/usr/bin/tini", "--"]
CMD ["/bin/bash", "/entrypoint.sh"]
