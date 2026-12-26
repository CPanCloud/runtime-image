ARG VERSION=21
FROM eclipse-temurin:${VERSION}-jre-jammy

LABEL org.opencontainers.image.source="https://github.com/cpancloud/runtime-images" \
      org.opencontainers.image.vendor="CPanCloud" \
      org.opencontainers.image.description="CPanCloud Game Host Java runtime"

ENV DEBIAN_FRONTEND=noninteractive USER=container HOME=/home/container
RUN apt-get update && apt-get install -y --no-install-recommends \
    bash ca-certificates curl fontconfig iproute2 libfreetype6 openssl tar tini tzdata \
    && rm -rf /var/lib/apt/lists/* \
    && (id -u container >/dev/null 2>&1 || useradd -d /home/container -m -u 1000 -s /bin/bash container)

COPY common/entrypoint.sh /entrypoint.sh
RUN chmod +x /entrypoint.sh

USER container
WORKDIR /home/container
ENTRYPOINT ["/usr/bin/tini", "--"]
CMD ["/bin/bash", "/entrypoint.sh"]
