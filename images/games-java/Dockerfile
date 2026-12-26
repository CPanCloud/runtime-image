ARG VERSION=21
ARG BASE_IMAGE=eclipse-temurin:21-jre-jammy
FROM ${BASE_IMAGE}

LABEL org.opencontainers.image.source="https://github.com/CPanCloud/runtime-image" \
      org.opencontainers.image.vendor="CPanCloud" \
      org.opencontainers.image.description="CPanCloud Game Host Java runtime"

ENV DEBIAN_FRONTEND=noninteractive USER=container HOME=/home/container
RUN apt-get update && apt-get install -y --no-install-recommends \
    bash ca-certificates curl fontconfig iproute2 libfreetype6 openssl tar tini tzdata \
    && rm -rf /var/lib/apt/lists/* \
    && (id -u container >/dev/null 2>&1 || useradd -d /home/container -m -u 1000 -s /bin/bash container || useradd -d /home/container -m -s /bin/bash container)

COPY common/entrypoint.sh /entrypoint.sh
RUN chmod +x /entrypoint.sh

USER container
WORKDIR /home/container
ENTRYPOINT ["/usr/bin/tini", "--"]
CMD ["/bin/bash", "/entrypoint.sh"]
