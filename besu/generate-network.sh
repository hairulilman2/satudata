#!/usr/bin/env sh
# Membuat genesis + kunci tiap validator dari besu/qbftConfigFile.json
# (jalankan `npm run besu:init -- <jumlah_validator>` dulu di blockchain/).
set -e
cd "$(dirname "$0")"
BESU="${BESU_BIN:-besu}"
rm -rf network nodes
"$BESU" operator generate-blockchain-config --config-file=qbftConfigFile.json --to=network --private-key-file-name=key
i=0
for dir in network/keys/*/; do
  mkdir -p "nodes/node$i"
  cp "${dir}key" "nodes/node$i/key"
  cp "${dir}key.pub" "nodes/node$i/key.pub"
  i=$((i + 1))
done
cp nodes/node0/key node.key
echo "Selesai: network/genesis.json, node.key, dan kunci $i validator di besu/nodes/. Kirim hanya nodes/nodeN/key milik tiap pemilik node."
