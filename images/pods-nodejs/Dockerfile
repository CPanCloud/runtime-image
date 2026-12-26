ARG VERSION=22
FROM node:${VERSION}-bookworm-slim

LABEL org.opencontainers.image.source="https://github.com/cpancloud/runtime-images" \
      org.opencontainers.image.vendor="CPanCloud" \
      org.opencontainers.image.description="CPanCloud Pods Node.js runtime"

ENV DEBIAN_FRONTEND=noninteractive \
    CPANCLOUD_RUNTIME=nodejs \
    USER=container \
    HOME=/home/container

RUN apt-get update && apt-get install -y --no-install-recommends \
    bash ca-certificates curl git iproute2 openssl python3 make g++ tini tzdata \
    && rm -rf /var/lib/apt/lists/* \
    && rm -f /usr/local/bin/yarn /usr/local/bin/yarnpkg /usr/local/bin/pnpm /usr/local/bin/pnpx \
    && npm install -g pnpm yarn tsx pm2 --no-audit --no-fund \
    && npm cache clean --force \
    && (id -u container >/dev/null 2>&1 || useradd -d /home/container -m -s /bin/bash container)

COPY common/entrypoint.sh /entrypoint.sh
COPY common/cpancloud-run /usr/local/bin/cpancloud-run
RUN chmod +x /entrypoint.sh /usr/local/bin/cpancloud-run

USER container
WORKDIR /home/container
ENTRYPOINT ["/usr/bin/tini", "--"]
CMD ["/bin/bash", "/entrypoint.sh"]
