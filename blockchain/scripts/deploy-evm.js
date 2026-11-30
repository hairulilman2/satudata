// Compile DatasetRegistry.sol (solc-js, tanpa unduhan compiler) lalu deploy ke RPC_URL memakai PRIVATE_KEY.
// Bekerja di jaringan EVM mana pun (Besu, Sepolia, dll.). CONTRACT_ADDRESS ditulis ke blockchain/.env.
require('dotenv').config();
const fs = require('fs');
const path = require('path');
const solc = require('solc');
const { ethers } = require('ethers');

const root = path.resolve(__dirname, '..');
const { RPC_URL, PRIVATE_KEY } = process.env;
if (!RPC_URL || !PRIVATE_KEY) { console.error('RPC_URL dan PRIVATE_KEY harus diisi di blockchain/.env (buat akun: npm run wallet:new)'); process.exit(1); }

const output = JSON.parse(solc.compile(JSON.stringify({
  language: 'Solidity',
  sources: { 'DatasetRegistry.sol': { content: fs.readFileSync(path.join(root, 'contracts/DatasetRegistry.sol'), 'utf8') } },
  settings: { evmVersion: 'paris', optimizer: { enabled: true, runs: 200 }, outputSelection: { '*': { '*': ['abi', 'evm.bytecode.object'] } } },
})));
const errors = (output.errors || []).filter((e) => e.severity === 'error');
if (errors.length) { console.error(errors.map((e) => e.formattedMessage).join('\n')); process.exit(1); }
const contract = output.contracts['DatasetRegistry.sol'].DatasetRegistry;

const EXPLORERS = { 11155111n: 'https://sepolia.etherscan.io' };

(async () => {
  const provider = new ethers.JsonRpcProvider(RPC_URL);
  const wallet = new ethers.Wallet(PRIVATE_KEY, provider);
  const { chainId } = await provider.getNetwork();
  const balance = await provider.getBalance(wallet.address);
  console.log(`Jaringan chainId ${chainId}, akun ${wallet.address}, saldo ${ethers.formatEther(balance)}`);
  if (balance === 0n) {
    const hint = chainId === 11155111n
      ? 'Minta ETH Sepolia ke alamat di atas lewat faucet Sepolia, lalu jalankan ulang.'
      : 'Isi saldo akun ini (di Besu: pastikan alamatnya ada di alloc genesis, jalankan besu:init lalu generate-network ulang).';
    console.error('Saldo 0. ' + hint);
    process.exit(1);
  }

  const factory = new ethers.ContractFactory(contract.abi, '0x' + contract.evm.bytecode.object, wallet);
  const deployed = await factory.deploy();
  let timer;
  const timeout = new Promise((_, reject) => { timer = setTimeout(() => reject(new Error(
    'Transaksi belum masuk blok dalam 180 detik. Cek: node/RPC aktif dan sinkron, akun punya saldo, dan (Besu) alamatnya ada di besu/permissions_config.toml.')), 180000); });
  try { await Promise.race([deployed.waitForDeployment(), timeout]); } finally { clearTimeout(timer); }
  const address = await deployed.getAddress();

  const envPath = path.join(root, '.env');
  let env = fs.readFileSync(envPath, 'utf8');
  env = /^CONTRACT_ADDRESS=/m.test(env) ? env.replace(/^CONTRACT_ADDRESS=.*$/m, `CONTRACT_ADDRESS=${address}`) : env.trimEnd() + `\nCONTRACT_ADDRESS=${address}\n`;
  fs.writeFileSync(envPath, env);
  console.log('Kontrak ter-deploy:', address, '(sudah ditulis ke blockchain/.env)');
  if (EXPLORERS[chainId]) console.log('Lihat di Etherscan:', `${EXPLORERS[chainId]}/address/${address}`);
  process.exit(0);
})().catch((error) => { console.error(error.info?.error?.message ?? error.shortMessage ?? error.message); process.exit(1); });
