require('dotenv').config();
const express = require('express');
const { ethers } = require('ethers');

const ABI = [
  'function anchor(uint256 submissionId, uint256 datasetId, bytes32 dataHash, uint8 action)',
  'function archiveFile(uint256 submissionId, uint256 datasetId, bytes32 fileHash, uint16 part, uint16 parts, bytes data)',
  'event FileArchived(uint256 indexed submissionId, uint256 indexed datasetId, bytes32 fileHash, uint16 part, uint16 parts, bytes data)',
  'function entryCount(uint256 submissionId) view returns (uint256)',
  'function entryAt(uint256 submissionId, uint256 index) view returns (bytes32 dataHash, uint8 action, uint64 timestamp, address publisher)',
];
const ACTIONS = { published: 1, unpublished: 2, file_published: 3 };
const ACTION_NAMES = { 1: 'published', 2: 'unpublished', 3: 'file_published' };
const CONFIRM_TIMEOUT_MS = Number(process.env.CONFIRM_TIMEOUT_MS ?? 100000);
// Penyedia RPC gratis sering membatasi rentang eth_getLogs (mis. 10 blok); kueri dipecah per jendela ini.
const LOGS_WINDOW = Number(process.env.LOGS_WINDOW ?? 10);
const MAX_CHUNK_BYTES = 120 * 1024;

function createApp({ contract, token, signer }) {
  const app = express();
  app.use(express.json({ limit: '256kb' }));

  app.use((req, res, next) => {
    if (!token || req.get('authorization') !== `Bearer ${token}`) {
      return res.status(401).json({ error: 'unauthorized' });
    }
    next();
  });

  // Satu signer = satu antrean nonce; transaksi diproses berurutan.
  let queue = Promise.resolve();
  const enqueue = (task) => {
    const run = queue.then(task, task);
    queue = run.catch(() => {});
    return run;
  };

  app.post('/anchor', async (req, res) => {
    const { submissionId, datasetId, dataHash, action } = req.body ?? {};
    if (!Number.isInteger(submissionId) || !Number.isInteger(datasetId)
      || !/^[0-9a-f]{64}$/.test(dataHash ?? '') || !(action in ACTIONS)) {
      return res.status(422).json({ error: 'invalid payload' });
    }

    try {
      const receipt = await enqueue(async () => {
        const tx = await contract.anchor(submissionId, datasetId, '0x' + dataHash, ACTIONS[action]);
        return tx.wait(1, CONFIRM_TIMEOUT_MS);
      });
      res.json({ txHash: receipt.hash, blockNumber: receipt.blockNumber });
    } catch (error) {
      console.error(error);
      signer?.reset?.(); // sinkronkan ulang nonce lokal setelah transaksi gagal
      res.status(502).json({ error: 'anchor failed', detail: error.shortMessage ?? error.message });
    }
  });

  app.post('/archive', async (req, res) => {
    const { submissionId, datasetId, fileHash, part, parts, data } = req.body ?? {};
    const bytes = typeof data === 'string' && /^[A-Za-z0-9+/]+={0,2}$/.test(data) ? Buffer.from(data, 'base64') : null;
    if (!Number.isInteger(submissionId) || !Number.isInteger(datasetId) || !/^[0-9a-f]{64}$/.test(fileHash ?? '')
      || !Number.isInteger(part) || !Number.isInteger(parts) || parts < 1 || parts > 65535 || part < 0 || part >= parts
      || bytes === null || bytes.length === 0 || bytes.length > MAX_CHUNK_BYTES) {
      return res.status(422).json({ error: 'invalid payload' });
    }

    try {
      const receipt = await enqueue(async () => {
        const tx = await contract.archiveFile(submissionId, datasetId, '0x' + fileHash, part, parts, bytes);
        return tx.wait(1, CONFIRM_TIMEOUT_MS);
      });
      res.json({ txHash: receipt.hash, blockNumber: receipt.blockNumber });
    } catch (error) {
      console.error(error);
      signer?.reset?.();
      res.status(502).json({ error: 'archive failed', detail: error.shortMessage ?? error.message });
    }
  });

  // Membaca ulang potongan arsip dari log. fromBlock/toBlock = rentang blok transaksi arsip.
  app.get('/archive/:submissionId(\\d+)', async (req, res) => {
    const fromBlock = Number(req.query.fromBlock);
    const toBlock = Number(req.query.toBlock);
    const fileHash = String(req.query.fileHash ?? '');
    if (!Number.isInteger(fromBlock) || !Number.isInteger(toBlock) || fromBlock < 0 || toBlock < fromBlock
      || toBlock - fromBlock > 5000 || !/^[0-9a-f]{64}$/.test(fileHash)) {
      return res.status(422).json({ error: 'invalid query' });
    }

    try {
      const filter = contract.filters.FileArchived(BigInt(req.params.submissionId));
      const parts = new Map();
      for (let start = fromBlock; start <= toBlock; start += LOGS_WINDOW) {
        const end = Math.min(start + LOGS_WINDOW - 1, toBlock);
        for (const log of await contract.queryFilter(filter, start, end)) {
          if (log.args.fileHash.slice(2) !== fileHash) continue;
          parts.set(Number(log.args.part), {
            part: Number(log.args.part),
            parts: Number(log.args.parts),
            data: Buffer.from(ethers.getBytes(log.args.data)).toString('base64'),
            blockNumber: log.blockNumber,
            txHash: log.transactionHash,
          });
        }
      }
      res.json({ parts: [...parts.values()].sort((a, b) => a.part - b.part) });
    } catch (error) {
      console.error(error);
      res.status(502).json({ error: 'read failed', detail: error.shortMessage ?? error.message });
    }
  });

  app.get('/records/:submissionId(\\d+)', async (req, res) => {
    try {
      const id = BigInt(req.params.submissionId);
      const count = Number(await contract.entryCount(id));
      const records = [];
      for (let i = 0; i < count; i++) {
        const [dataHash, action, timestamp, publisher] = await contract.entryAt(id, i);
        records.push({
          dataHash: dataHash.slice(2),
          action: ACTION_NAMES[Number(action)],
          timestamp: Number(timestamp),
          publisher,
        });
      }
      res.json({ records });
    } catch (error) {
      console.error(error);
      res.status(502).json({ error: 'read failed', detail: error.shortMessage ?? error.message });
    }
  });

  return app;
}

module.exports = { createApp, ABI };

if (require.main === module) {
  const { RPC_URL, PRIVATE_KEY, CONTRACT_ADDRESS, SERVICE_TOKEN, PORT = 4010 } = process.env;
  for (const [name, value] of Object.entries({ RPC_URL, PRIVATE_KEY, CONTRACT_ADDRESS, SERVICE_TOKEN })) {
    if (!value) { console.error(`${name} belum diisi di .env`); process.exit(1); }
  }
  const provider = new ethers.JsonRpcProvider(RPC_URL);
  // NonceManager melacak nonce secara lokal; tanpa ini dua transaksi berurutan bisa bentrok nonce.
  const signer = new ethers.NonceManager(new ethers.Wallet(PRIVATE_KEY, provider));
  const contract = new ethers.Contract(CONTRACT_ADDRESS, ABI, signer);
  createApp({ contract, token: SERVICE_TOKEN, signer })
    .listen(PORT, '127.0.0.1', () => console.log(`Blockchain service di http://127.0.0.1:${PORT}`));
}
