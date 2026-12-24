#!/usr/bin/env bash
set -euo pipefail

SLUG="pingcommerce-for-whatsapp"
DIST_DIR="dist"
STAGE_DIR="${DIST_DIR}/${SLUG}"

rm -rf "${STAGE_DIR}" "${DIST_DIR}/${SLUG}.zip"
mkdir -p "${STAGE_DIR}"

rsync -av \
  --exclude=".git" \
  --exclude=".gitignore" \
  --exclude=".DS_Store" \
  --exclude="dist" \
  --exclude="node_modules" \
  --exclude="blueprint.json" \
  --exclude="README.md" \
  --exclude="build-release.sh" \
  --exclude="tests" \
  ./ "${STAGE_DIR}/"

(cd "${DIST_DIR}" && zip -r "${SLUG}.zip" "${SLUG}")
rm -rf "${STAGE_DIR}"

echo "Release built: ${DIST_DIR}/${SLUG}.zip"
