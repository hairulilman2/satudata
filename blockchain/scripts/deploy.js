const hre = require('hardhat');

async function main() {
  const registry = await hre.ethers.deployContract('DatasetRegistry');
  await registry.waitForDeployment();
  console.log('CONTRACT_ADDRESS=' + (await registry.getAddress()));
}

main().catch((error) => {
  console.error(error);
  process.exitCode = 1;
});
