#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
DIST_DIR="${ROOT_DIR}/dist"
STAGE_DIR="${DIST_DIR}/stage"
PLUGIN_SLUG="wenova-link"
ZIP_PATH="${DIST_DIR}/${PLUGIN_SLUG}.zip"

mkdir -p "${DIST_DIR}"
rm -rf "${STAGE_DIR}" "${ZIP_PATH}"
mkdir -p "${STAGE_DIR}/${PLUGIN_SLUG}"

if [[ -f "${ROOT_DIR}/.distignore" ]]; then
  rsync -a \
    --exclude-from="${ROOT_DIR}/.distignore" \
    --exclude="dist/" \
    "${ROOT_DIR}/" "${STAGE_DIR}/${PLUGIN_SLUG}/"
else
  rsync -a \
    --exclude=".git/" \
    --exclude="dist/" \
    --exclude="tests/" \
    --exclude="docs/" \
    --exclude="scripts/" \
    "${ROOT_DIR}/" "${STAGE_DIR}/${PLUGIN_SLUG}/"
fi

if [[ ! -f "${STAGE_DIR}/${PLUGIN_SLUG}/wenova-link.php" ]]; then
  echo "error: wenova-link.php missing from staged package" >&2
  exit 1
fi

rm -rf \
  "${STAGE_DIR}/${PLUGIN_SLUG}/.git" \
  "${STAGE_DIR}/${PLUGIN_SLUG}/tests" \
  "${STAGE_DIR}/${PLUGIN_SLUG}/docs" \
  "${STAGE_DIR}/${PLUGIN_SLUG}/scripts" \
  "${STAGE_DIR}/${PLUGIN_SLUG}/dist"

(
  cd "${STAGE_DIR}"
  zip -r "${ZIP_PATH}" "${PLUGIN_SLUG}" >/dev/null
)

SIZE_BYTES="$(wc -c < "${ZIP_PATH}" | tr -d ' ')"
SIZE_MB="$(awk -v b="${SIZE_BYTES}" 'BEGIN { printf "%.2f", b/1024/1024 }')"

echo "Built ${ZIP_PATH} (${SIZE_MB} MB)"
echo "Top-level contents:"
unzip -l "${ZIP_PATH}" | sed -n '1,40p'

python3 -c "size=int('${SIZE_BYTES}'); limit=10*1024*1024; assert size < limit, size; print('ZIP size under 10MB limit: OK')"

rm -rf "${STAGE_DIR}"
