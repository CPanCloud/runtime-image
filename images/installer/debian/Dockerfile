FROM debian:bookworm-slim

LABEL org.opencontainers.image.source="https://github.com/cpancloud/runtime-images" \
      org.opencontainers.image.vendor="CPanCloud" \
      org.opencontainers.image.description="CPanCloud Debian Bookworm installer container"

ENV DEBIAN_FRONTEND=noninteractive

RUN apt-get update && apt-get install -y --no-install-recommends \
    bash ca-certificates curl file git jq tar tzdata unzip xz-utils zip zstd \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /mnt/server
