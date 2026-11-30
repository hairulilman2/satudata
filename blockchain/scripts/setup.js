// Pemasangan interaktif: npm run setup:sepolia
//  1. membuat akun penerbit + SERVICE_TOKEN (bila belum ada)
//  2. menanyakan RPC_URL (Alchemy/Infura) dan memeriksa jaringannya
//  3. menunggu akun diisi ETH testnet dari faucet
//  4. deploy kontrak
//  5. mengisi .env Laravel (BLOCKCHAIN_*), setelah membuat cadangan
const crypto = require('crypto');
const fs = require('fs');
const path = require('path');
const readline = require('readline/promises');
const { spawnSync } = require('child_process');
const { ethers } = require('ethers');

const root = path.resolve(__dirname, '..');
const envPath = path.join(root, '.env');
const laravelEnvPath = path.resolve(root, '..', '.env');
const SEPOLIA = 11155111n;
// RPC publik tanpa API key (usulan; alamat publik bisa berganti atau dibatasi, jadi tidak dijamin).
const DEFAULT_PUBLIC_RPC = 'https://ethereum-sepolia-rpc.publicnode.com';

function readEnv(file) { return fs.existsSync(file) ? fs.readFileSync(file, 'utf8') : ''; }
function getVar(text, key) { return (text.match(new RegExp(`^${key}=(.*)$`, 'm')) ?? [])[1]?.trim().replace(/^"|"$/g, '') ?? ''; }
function setVar(text, key, value) {
  const line = `${key}=${/\s/.test(value) ? `"${value}"` : value}`;
  return new RegExp(`^${key}=`, 'm').test(text) ? text.replace(new RegExp(`^${key}=.*$`, 'm'), line) : text.trimEnd() + '\n' + line + '\n';
}
const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

(async () => {
  const rl = readline.createInterface({ input: process.stdin, output: process.stdout });
  let waiting = false;
  rl.on('close', () => setImmediate(() => {
    if (waiting) { console.log('\nInput ditutup sebelum selesai. Jalankan ulang: npm run setup:sepolia'); process.exit(1); }
  }));
  const ask = async (question) => {
    waiting = true;
    const answer = await rl.question(question);
    waiting = false;
    return answer.trim();
  };

  // 1. akun penerbit + token
  if (!fs.existsSync(envPath)) fs.copyFileSync(path.join(root, '.env.example'), envPath);
  let env = readEnv(envPath);
  if (!getVar(env, 'PRIVATE_KEY')) env = setVar(env, 'PRIVATE_KEY', ethers.Wallet.createRandom().privateKey);
  if (!getVar(env, 'SERVICE_TOKEN')) env = setVar(env, 'SERVICE_TOKEN', crypto.randomBytes(24).toString('hex'));
  fs.writeFileSync(envPath, env);
  const wallet = new ethers.Wallet(getVar(env, 'PRIVATE_KEY'));
  console.log('\n[1/5] Akun penerbit :', wallet.address);

  // 2. RPC
  let rpc = getVar(env, 'RPC_URL');
  let provider; let chainId;
  for (;;) {
    if (!rpc || /ISI_API_KEY|KUNCI_ANDA|127\.0\.0\.1|localhost/.test(rpc)) {
      rpc = await ask(`\n[2/5] RPC URL Sepolia. Tempel URL dari Alchemy/Infura, atau tekan Enter untuk RPC publik tanpa API key\n      (${DEFAULT_PUBLIC_RPC}): `);
      if (!rpc) rpc = DEFAULT_PUBLIC_RPC;
    }
    try {
      provider = new ethers.JsonRpcProvider(rpc);
      const network = await Promise.race([
        provider.getNetwork(),
        new Promise((_, reject) => setTimeout(() => reject(new Error('timeout')), 12000)),
      ]);
      chainId = network.chainId;
      break;
    } catch (error) {
      provider?.destroy();
      console.log('     Tidak bisa terhubung ke ' + rpc + '. Periksa lagi, atau coba RPC lain (Alchemy/Infura).');
      rpc = '';
    }
  }
  if (chainId !== SEPOLIA) {
    console.log(`     Peringatan: chainId ${chainId}, bukan Sepolia (${SEPOLIA}). Pastikan app di Alchemy/Infura memakai jaringan Sepolia.`);
    if ((await ask('     Tetap lanjut? (y/n): ')).toLowerCase() !== 'y') { rl.close(); process.exit(1); }
  } else {
    console.log('     Terhubung ke Sepolia.');
  }
  env = setVar(env, 'RPC_URL', rpc);
  fs.writeFileSync(envPath, env);

  // 3. saldo
  let balance = await provider.getBalance(wallet.address);
  if (balance === 0n) {
    console.log('\n[3/5] Akun belum punya ETH testnet. Minta dari faucet Sepolia ke alamat ini:');
    console.log('      ' + wallet.address);
    console.log('      (cari "Sepolia faucet" di Google; skrip menunggu dan memeriksa tiap 10 detik, Ctrl+C untuk berhenti)');
    for (let i = 0; i < 90 && balance === 0n; i++) {
      await sleep(10000);
      balance = await provider.getBalance(wallet.address);
    }
    if (balance === 0n) { console.log('Saldo masih 0. Jalankan ulang perintah ini setelah faucet masuk.'); rl.close(); process.exit(1); }
  }
  console.log('\n[3/5] Saldo akun    :', ethers.formatEther(balance), 'ETH');
  rl.close();

  // 4. deploy
  console.log('\n[4/5] Deploy kontrak...');
  const deploy = spawnSync(process.execPath, [path.join(__dirname, 'deploy-evm.js')], { cwd: root, stdio: 'inherit' });
  if (deploy.status !== 0) { console.log('Deploy gagal. Perbaiki pesan di atas lalu jalankan ulang perintah ini.'); process.exit(1); }
  env = readEnv(envPath);

  // Pemulihan arsip membaca log blockchain; RPC publik sering menolaknya, jadi periksa sekarang.
  try {
    const head = await provider.getBlockNumber();
    await provider.getLogs({ address: getVar(env, 'CONTRACT_ADDRESS'), fromBlock: Math.max(0, head - 9), toBlock: head });
    console.log('      Pembacaan log: OK (pemulihan arsip seharusnya bisa berjalan).');
  } catch (error) {
    console.log('      Peringatan: RPC ini menolak pembacaan log. Hash dan arsip tetap bisa ditulis, tetapi');
    console.log('      "php artisan blockchain:recover" bisa gagal. Solusi: pakai API key gratis (Alchemy/Infura).');
  }

  // 5. .env Laravel
  console.log('\n[5/5] Mengisi .env Laravel...');
  const values = {
    BLOCKCHAIN_ENABLED: 'true',
    BLOCKCHAIN_SERVICE_URL: `http://127.0.0.1:${getVar(env, 'PORT') || 4010}`,
    BLOCKCHAIN_SERVICE_TOKEN: getVar(env, 'SERVICE_TOKEN'),
    BLOCKCHAIN_NETWORK: chainId === SEPOLIA ? 'Sepolia Testnet' : `Chain ${chainId}`,
  };
  if (chainId === SEPOLIA) values.BLOCKCHAIN_EXPLORER_TX_URL = 'https://sepolia.etherscan.io/tx/{hash}';

  if (fs.existsSync(laravelEnvPath)) {
    fs.copyFileSync(laravelEnvPath, laravelEnvPath + '.bak-blockchain');
    let laravelEnv = readEnv(laravelEnvPath);
    for (const [key, value] of Object.entries(values)) laravelEnv = setVar(laravelEnv, key, value);
    fs.writeFileSync(laravelEnvPath, laravelEnv);
    console.log('      .env Laravel diperbarui (cadangan: .env.bak-blockchain).');
  } else {
    console.log('      File .env Laravel tidak ditemukan di folder utama. Tambahkan baris ini secara manual:');
    for (const [key, value] of Object.entries(values)) console.log(`      ${key}=${/\s/.test(value) ? `"${value}"` : value}`);
  }

  console.log('\nSelesai. Langkah berikutnya:');
  console.log('  1. Terminal ini:   npm start            (biarkan berjalan)');
  console.log('  2. Folder utama:   php artisan migrate && php artisan config:clear');
  console.log('  3. Folder utama:   composer dev          (server + queue worker)');
  console.log('  4. Publikasikan data publik sebagai admin, lalu buka halaman detail datasetnya.');
  process.exit(0);
})().catch((error) => { console.error(error.shortMessage ?? error.message); process.exit(1); });
