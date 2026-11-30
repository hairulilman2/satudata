#!/usr/bin/env sh
# Menjalankan 1 node Besu QBFT. Data chain tersimpan di besu/data (tetap ada setelah restart).
cd "$(dirname "$0")"
BESU="${BESU_BIN:-besu}"
exec "$BESU" \
  --genesis-file=network/genesis.json \
  --node-private-key-file=node.key \
  --data-path=data \
  --rpc-http-enabled --rpc-http-api=ETH,NET,WEB3,QBFT \
  --host-allowlist="*" \
  --min-gas-price=0
