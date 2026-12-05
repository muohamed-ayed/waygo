#!/usr/bin/env bash
# Rebuilds public/js/waygo.bundle.js from public/js/waygo.js.
# The pages load the bundle, so edit waygo.js and run this; the asset version hash
# in the layout changes on its own. Needs node (npx terser); it is a build step only,
# nothing at runtime depends on node.
set -euo pipefail
cd "$(dirname "$0")/.."
npx --yes terser public/js/waygo.js -c -m -o public/js/waygo.bundle.js
echo "bundle rebuilt: $(wc -c < public/js/waygo.bundle.js) bytes"
