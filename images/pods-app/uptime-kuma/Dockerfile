FROM node:20-bookworm-slim

LABEL org.opencontainers.image.source="https://github.com/cpancloud/runtime-images" \
      org.opencontainers.image.vendor="CPanCloud" \
      org.opencontainers.image.description="CPanCloud Managed Uptime Kuma runtime"

ENV DEBIAN_FRONTEND=noninteractive USER=container HOME=/home/container
RUN apt-get update && apt-get install -y --no-install-recommends \
    bash ca-certificates curl git iproute2 iputils-ping sqlite3 tini tzdata \
    && rm -rf /var/lib/apt/lists/* \
    && (id -u container >/dev/null 2>&1 || useradd -d /home/container -m -u 1000 -s /bin/bash container || useradd -d /home/container -m -s /bin/bash container)

COPY common/entrypoint.sh /entrypoint.sh
RUN chmod +x /entrypoint.sh

USER container
WORKDIR /home/container
ENTRYPOINT ["/usr/bin/tini", "--"]
CMD ["/bin/bash", "/entrypoint.sh"]
