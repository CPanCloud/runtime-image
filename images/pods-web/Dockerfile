FROM caddy:2.9-alpine

LABEL org.opencontainers.image.source="https://github.com/cpancloud/runtime-images" \
      org.opencontainers.image.vendor="CPanCloud" \
      org.opencontainers.image.description="CPanCloud Pods Static Web / SPA runtime (Caddy)"

ENV CPANCLOUD_RUNTIME=web \
    USER=container \
    HOME=/home/container \
    XDG_CONFIG_HOME=/home/container/.config \
    XDG_DATA_HOME=/home/container/.local/share

RUN apk add --no-cache bash ca-certificates curl iproute2 tini tzdata \
    && adduser -D -h /home/container -u 1000 container

COPY common/entrypoint.sh /entrypoint.sh
COPY common/cpancloud-run /usr/local/bin/cpancloud-run
RUN chmod +x /entrypoint.sh /usr/local/bin/cpancloud-run

USER container
WORKDIR /home/container
ENTRYPOINT ["/sbin/tini", "--"]
CMD ["/bin/bash", "/entrypoint.sh"]
