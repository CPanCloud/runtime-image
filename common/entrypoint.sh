#!/bin/bash
set -e

cd /home/container || exit 1

export INTERNAL_IP="$(ip route get 1 2>/dev/null | awk '{print $(NF-2);exit}' || echo '127.0.0.1')"
export TZ="${TZ:-UTC}"

# Convert Pterodactyl {{VARIABLE}} placeholders to ${VARIABLE} safely
MODIFIED_STARTUP=$(echo -e "${STARTUP}" | sed -e 's/{{/${/g' -e 's/}}/}/g')
printf '\033[1;36m[CPanCloud]\033[0m Starting runtime...\n'

exec /bin/bash -lc "${MODIFIED_STARTUP}"
