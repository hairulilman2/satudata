// Menulis etherscan-standard-input.json untuk verifikasi kontrak di Etherscan:
// Etherscan > Contract > Verify & Publish > "Solidity (Standard-Json-Input)".
const fs = require('fs');
const path = require('path');
const solc = require('solc');

const root = path.resolve(__dirname, '..');
const input = {
  language: 'Solidity',
  sources: { 'DatasetRegistry.sol': { content: fs.readFileSync(path.join(root, 'contracts/DatasetRegistry.sol'), 'utf8') } },
  settings: { evmVersion: 'paris', optimizer: { enabled: true, runs: 200 }, outputSelection: { '*': { '*': ['abi', 'evm.bytecode', 'evm.deployedBytecode', 'metadata'] } } },
};
fs.writeFileSync(path.join(root, 'etherscan-standard-input.json'), JSON.stringify(input, null, 2));
console.log('Ditulis: etherscan-standard-input.json');
console.log('Compiler yang dipilih di Etherscan:', 'v' + solc.version().replace('.Emscripten.clang', ''));
