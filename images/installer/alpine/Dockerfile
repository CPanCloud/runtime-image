FROM alpine:3.21

LABEL org.opencontainers.image.source="https://github.com/cpancloud/runtime-images" \
      org.opencontainers.image.vendor="CPanCloud" \
      org.opencontainers.image.description="CPanCloud lightweight Alpine installer container"

RUN apk add --no-cache \
    bash ca-certificates curl file git jq tar tzdata unzip xz zip zstd

WORKDIR /mnt/server
