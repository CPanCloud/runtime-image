#!/usr/bin/env bash
set -euo pipefail

# Safe single-image local build & push helper for emergency hotfixes.
# Recommended primary build path: push to https://github.com/cpancloud/runtime-images (GitHub Actions Public Unlimited).

if [ "$#" -lt 3 ]; then
    echo "Usage: $0 <dockerfile_path> <repo_name> <tag> [version_arg] [--push] [--prune]"
    echo "Example: $0 images/pods-nodejs/Dockerfile pods-nodejs 22 22 --push --prune"
    exit 1
fi

DOCKERFILE="$1"
REPO="$2"
TAG="$3"
VERSION_ARG="${4:-}"
DO_PUSH=0
DO_PRUNE=0

for arg in "$@"; do
    [ "$arg" = "--push" ] && DO_PUSH=1
    [ "$arg" = "--prune" ] && DO_PRUNE=1
done

AVAIL_KB=$(df -k / | awk 'NR==2 {print $4}')
MIN_KB=$((4 * 1024 * 1024))
if [ "$AVAIL_KB" -lt "$MIN_KB" ]; then
    echo "ERROR: Free disk space on / is below 4 GB. Use GitHub Actions instead to protect production disk." >&2
    exit 1
fi

IMAGE="ghcr.io/cpancloud/${REPO}:${TAG}"
echo "Building ${IMAGE} from ${DOCKERFILE}..."

if [ -n "$VERSION_ARG" ] && [ "$VERSION_ARG" != "--push" ] && [ "$VERSION_ARG" != "--prune" ]; then
    docker build -f "$DOCKERFILE" --build-arg "VERSION=${VERSION_ARG}" -t "$IMAGE" .
else
    docker build -f "$DOCKERFILE" -t "$IMAGE" .
fi

if [ "$DO_PUSH" -eq 1 ]; then
    echo "Pushing ${IMAGE}..."
    docker push "$IMAGE"
fi

if [ "$DO_PRUNE" -eq 1 ]; then
    echo "Cleaning up local image and build cache..."
    docker rmi "$IMAGE" || true
    docker builder prune -f --filter "until=5m" || true
fi

echo "Done: ${IMAGE}"
