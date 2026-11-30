// Menyiapkan jaringan Besu (QBFT) untuk Satu Data. Pemakaian: node scripts/besu-init.js [jumlah_validator=1]
//
//  1. membuat PRIVATE_KEY penerbit + SERVICE_TOKEN di blockchain/.env bila belum ada
//  2. menulis besu/qbftConfigFile.json dengan saldo awal untuk akun penerbit
const crypto = require('crypto');
const fs = require('fs');
const path = require('path');
const { ethers } = require('ethers');

const validators = Number(process.argv[2] ?? 1);
if (!Number.isInteger(validators) || validators < 1) { console.error('Jumlah validator harus bilangan bulat >= 1'); process.exit(1); }
const root = path.resolve(__dirname, '..');
const envPath = path.join(root, '.env');
const besuDir = path.resolve(root, '..', 'besu');

if (!fs.existsSync(envPath)) fs.copyFileSync(path.join(root, '.env.example'), envPath);
let env = fs.readFileSync(envPath, 'utf8');

function get(key) {
  const match = env.match(new RegExp(`^${key}=(.*)$`, 'm'));
  return match ? match[1].trim() : '';
}
function set(key, value) {
  const line = `${key}=${value}`;
  env = new RegExp(`^${key}=`, 'm').test(env)
    ? env.replace(new RegExp(`^${key}=.*$`, 'm'), line)
    : env.trimEnd() + '\n' + line + '\n';
}

if (!get('PRIVATE_KEY')) set('PRIVATE_KEY', ethers.Wallet.createRandom().privateKey);
if (!get('SERVICE_TOKEN')) set('SERVICE_TOKEN', crypto.randomBytes(24).toString('hex'));
set('RPC_URL', 'http://127.0.0.1:8545');
fs.writeFileSync(envPath, env);

const address = new ethers.Wallet(get('PRIVATE_KEY')).address;

const config = {
  genesis: {
    config: {
      chainId: 20261,
      londonBlock: 0,
      shanghaiTime: 0,
      zeroBaseFee: true,
      qbft: { blockperiodseconds: 2, epochlength: 30000, requesttimeoutseconds: 4 },
    },
    nonce: '0x0',
    timestamp: '0x58ee40ba',
    gasLimit: '0x1fffffffffffff',
    difficulty: '0x1',
    mixHash: '0x63746963616c2062797a616e74696e65206661756c7420746f6c6572616e6365',
    coinbase: '0x0000000000000000000000000000000000000000',
    alloc: { [address.slice(2).toLowerCase()]: { balance: '0xad78ebc5ac6200000' } },
  },
  blockchain: { nodes: { generate: true, count: validators } },
};
fs.mkdirSync(besuDir, { recursive: true });
fs.writeFileSync(path.join(besuDir, 'qbftConfigFile.json'), JSON.stringify(config, null, 2) + '\n');

// Allowlist akun: hanya akun penerbit yang boleh mengirim transaksi ke jaringan.
fs.writeFileSync(path.join(besuDir, 'permissions_config.toml'), `accounts-allowlist=["${address.toLowerCase()}"]\n`);

console.log('Jumlah validator   :', validators);
console.log('Akun penerbit      :', address);
console.log('blockchain/.env     : PRIVATE_KEY dan SERVICE_TOKEN siap');
console.log('besu/qbftConfigFile.json dan besu/permissions_config.toml ditulis');
console.log('\nIsi di .env Laravel:\nBLOCKCHAIN_ENABLED=true\nBLOCKCHAIN_SERVICE_URL=http://127.0.0.1:4010\nBLOCKCHAIN_SERVICE_TOKEN=' + get('SERVICE_TOKEN'));
