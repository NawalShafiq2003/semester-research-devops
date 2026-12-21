#!/usr/bin/env bash
# Adds the :latest tag next to the semantic version tag for all three images.
set -euo pipefail
TAG="${IMAGE_TAG:-v1.0.0}"
for svc in ml-service backend-php frontend; do
  docker tag "covertype/${svc}:${TAG}" "covertype/${svc}:latest"
done
docker images 'covertype/*'
