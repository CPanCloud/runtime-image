FROM redis:7.4-alpine

LABEL org.opencontainers.image.source="https://github.com/cpancloud/runtime-images" \
      org.opencontainers.image.vendor="CPanCloud" \
      org.opencontainers.image.description="CPanCloud Managed Redis 7 runtime"

ENV USER=container HOME=/home/container
RUN apk add --no-cache bash ca-certificates iproute2 tini tzdata \
    && adduser -D -h /home/container -u 1000 container

COPY common/entrypoint.sh /entrypoint.sh
RUN chmod +x /entrypoint.sh

USER container
WORKDIR /home/container
ENTRYPOINT ["/sbin/tini", "--"]
CMD ["/bin/bash", "/entrypoint.sh"]
