// Membuat akun penerbit baru (khusus testnet!) dan SERVICE_TOKEN di blockchain/.env bila belum ada.
const crypto = require('crypto');
const fs = require('fs');
const path = require('path');
const { ethers } = require('ethers');

const root = path.resolve(__dirname, '..');
const envPath = path.join(root, '.env');
if (!fs.existsSync(envPath)) fs.copyFileSync(path.join(root, '.env.example'), envPath);
let env = fs.readFileSync(envPath, 'utf8');
const get = (key) => (env.match(new RegExp(`^${key}=(.*)$`, 'm')) ?? [])[1]?.trim() ?? '';
const set = (key, value) => {
  env = new RegExp(`^${key}=`, 'm').test(env) ? env.replace(new RegExp(`^${key}=.*$`, 'm'), `${key}=${value}`) : env.trimEnd() + `\n${key}=${value}\n`;
};

if (get('PRIVATE_KEY')) {
  console.log('PRIVATE_KEY sudah ada di .env, tidak diganti.');
} else {
  set('PRIVATE_KEY', ethers.Wallet.createRandom().privateKey);
}
if (!get('SERVICE_TOKEN')) set('SERVICE_TOKEN', crypto.randomBytes(24).toString('hex'));
fs.writeFileSync(envPath, env);

console.log('Alamat penerbit :', new ethers.Wallet(get('PRIVATE_KEY')).address);
console.log('SERVICE_TOKEN   :', get('SERVICE_TOKEN'));
console.log('\nUntuk Sepolia: minta ETH testnet ke alamat itu lewat faucet, lalu isi RPC_URL (Alchemy/Infura) di blockchain/.env.');
console.log('Jangan pakai kunci dompet yang berisi uang asli.');
