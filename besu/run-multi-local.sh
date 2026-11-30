#!/usr/bin/env sh
# STAGING / UJI di satu komputer: menjalankan semua validator di nodes/ (port p2p 30303+n, RPC 8545+n)
# ditambah 1 node RPC publik hanya-baca (non-validator) di port 8600.
# Produksi: tiap instansi menjalankan SATU node di servernya sendiri, bukan skrip ini.
cd "$(dirname "$0")"
BESU="${BESU_BIN:-besu}"
COMMON="--genesis-file=network/genesis.json --min-gas-price=0 --host-allowlist=* --p2p-host=127.0.0.1 \
  --permissions-accounts-config-file-enabled --permissions-accounts-config-file=permissions_config.toml"
ENODE="enode://$(sed 's/^0x//' nodes/node0/key.pub)@127.0.0.1:30303"
mkdir -p nodes/logs; : > nodes/pids

n=0
for dir in nodes/node*/; do
  [ -f "${dir}key" ] || continue
  BOOT=""; [ "$n" -gt 0 ] && BOOT="--bootnodes=$ENODE"
  "$BESU" $COMMON $BOOT --node-private-key-file="${dir}key" --data-path="${dir}data" \
    --p2p-port=$((30303 + n)) --rpc-http-enabled --rpc-http-port=$((8545 + n)) \
    --rpc-http-api=ETH,NET,WEB3,QBFT > "nodes/logs/node$n.log" 2>&1 &
  echo $! >> nodes/pids
  n=$((n + 1))
done

# Node RPC publik: bukan validator, hanya membaca (tanpa kunci validator, API dibatasi)
"$BESU" $COMMON --bootnodes="$ENODE" --data-path=nodes/rpc-data --p2p-port=30399 \
  --rpc-http-enabled --rpc-http-port=8600 --rpc-http-api=ETH,NET,WEB3 > nodes/logs/rpc.log 2>&1 &
echo $! >> nodes/pids

echo "$n validator + 1 node RPC berjalan. Hentikan dengan ./stop-multi-local.sh"
wait
