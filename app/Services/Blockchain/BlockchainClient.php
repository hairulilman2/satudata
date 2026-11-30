<?php

namespace App\Services\Blockchain;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

class BlockchainClient
{
    /**
     * Catat hash ke smart contract.
     *
     * @return array{tx_hash: string, block_number: int}
     */
    public function anchor(int $submissionId, int $datasetId, string $dataHash, string $action): array
    {
        $response = $this->request()->timeout(120)->post('/anchor', [
            'submissionId' => $submissionId,
            'datasetId' => $datasetId,
            'dataHash' => $dataHash,
            'action' => $action,
        ])->throw();

        return [
            'tx_hash' => (string) $response->json('txHash'),
            'block_number' => (int) $response->json('blockNumber'),
        ];
    }

    /**
     * Kirim satu potongan arsip (gzip) ke blockchain.
     *
     * @return array{tx_hash: string, block_number: int}
     */
    public function archive(int $submissionId, int $datasetId, string $fileHash, int $part, int $parts, string $chunk): array
    {
        $response = $this->request()->timeout(120)->post('/archive', [
            'submissionId' => $submissionId,
            'datasetId' => $datasetId,
            'fileHash' => $fileHash,
            'part' => $part,
            'parts' => $parts,
            'data' => base64_encode($chunk),
        ])->throw();

        return [
            'tx_hash' => (string) $response->json('txHash'),
            'block_number' => (int) $response->json('blockNumber'),
        ];
    }

    /**
     * Potongan arsip yang terbaca dari log blockchain pada rentang blok tertentu.
     *
     * @return list<array{part: int, parts: int, data: string}>
     */
    public function archiveParts(int $submissionId, string $fileHash, int $fromBlock, int $toBlock): array
    {
        $response = $this->request()->timeout(60)->get('/archive/'.$submissionId, [
            'fromBlock' => $fromBlock,
            'toBlock' => $toBlock,
            'fileHash' => $fileHash,
        ])->throw();

        return array_values($response->json('parts', []));
    }

    /**
     * Seluruh catatan on-chain untuk satu submission, urut dari yang terlama.
     *
     * @return list<array{dataHash: string, action: string, timestamp: int, publisher: string}>
     */
    public function records(int $submissionId): array
    {
        $response = $this->request()->timeout(15)->get('/records/'.$submissionId)->throw();

        return array_values($response->json('records', []));
    }

    private function request(): PendingRequest
    {
        return Http::baseUrl(config('blockchain.service_url'))
            ->withToken((string) config('blockchain.service_token'))
            ->acceptJson();
    }
}
