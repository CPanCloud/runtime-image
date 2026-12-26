ARG VERSION=1.24
FROM golang:${VERSION}-bookworm

LABEL org.opencontainers.image.source="https://github.com/cpancloud/runtime-images" \
      org.opencontainers.image.vendor="CPanCloud" \
      org.opencontainers.image.description="CPanCloud Pods Go runtime"

ENV DEBIAN_FRONTEND=noninteractive \
    CPANCLOUD_RUNTIME=golang \
    USER=container \
    HOME=/home/container \
    GOPATH=/home/container/.go \
    GOCACHE=/home/container/.cache/go-build

RUN apt-get update && apt-get install -y --no-install-recommends \
    bash ca-certificates curl git iproute2 tini tzdata \
    && rm -rf /var/lib/apt/lists/* \
    && (id -u container >/dev/null 2>&1 || useradd -d /home/container -m -u 1000 -s /bin/bash container)

COPY common/entrypoint.sh /entrypoint.sh
COPY common/cpancloud-run /usr/local/bin/cpancloud-run
RUN chmod +x /entrypoint.sh /usr/local/bin/cpancloud-run

USER container
WORKDIR /home/container
ENTRYPOINT ["/usr/bin/tini", "--"]
CMD ["/bin/bash", "/entrypoint.sh"]
