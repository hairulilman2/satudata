@php($chain = $indicator['blockchain'] ?? null)
@if ($chain !== null && ($chain['status'] ?? 'none') !== 'none' && $chain['status'] !== 'failed')
    <style>
        .sd-chain { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; padding: 10px 14px; border: 1px solid var(--line); border-top: 0; background: #fff; font-size: 11px; color: #344054; }
        .sd-chain-state { display: inline-flex; align-items: center; gap: 6px; padding: 5px 9px; border-radius: 999px; font-weight: 700; }
        .sd-chain-state[data-state="confirmed"] { background: #e7f6ec; color: #17653a; }
        .sd-chain-state[data-state="pending"] { background: #fff4db; color: #8a5a00; }
        .sd-chain-state[data-state="invalid"] { background: #fde8e8; color: #a31d1d; }
        .sd-chain code { max-width: 220px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; padding: 3px 6px; border-radius: 4px; background: #f1f5fa; font-size: 10px; }
        .sd-chain button, .sd-chain a { padding: 6px 10px; border: 1px solid var(--blue); border-radius: 5px; background: #fff; color: var(--blue); font-size: 11px; font-weight: 700; cursor: pointer; }
        .sd-chain button:disabled { opacity: .6; cursor: wait; }
        body.dark .sd-chain { background: #111c2c; border-color: #26354b; color: #e7ecf5; }
        body.dark .sd-chain code { background: #1b2a40; }
    </style>
    <div class="sd-chain" id="sd-chain" data-verify-url="{{ route('api.datasets.verify', $indicator['id']) }}">
        @if ($chain['status'] === 'confirmed')
            <span class="sd-chain-state" data-state="pending" id="sd-chain-state">Memeriksa keaslian data...</span>
            @if (! empty($chain['explorer_url']))
                <a href="{{ $chain['explorer_url'] }}" target="_blank" rel="noopener">Lihat transaksi</a>
            @endif
            <button type="button" id="sd-chain-verify">Verifikasi ulang</button>
        @elseif ($chain['status'] === 'pending')
            <span class="sd-chain-state" data-state="pending">⏳ Menunggu konfirmasi blockchain</span>
        @endif
    </div>
    @if ($chain['status'] === 'confirmed' && ($indicator['access_level'] ?? '') === 'public')
        <script nonce="{{ $cspNonce }}">
            (() => {
                const box = document.getElementById('sd-chain');
                const button = document.getElementById('sd-chain-verify');
                const state = document.getElementById('sd-chain-state');
                if (!box || !button || !state) return;

                async function verify() {
                    button.disabled = true;
                    state.dataset.state = 'pending';
                    state.textContent = 'Memeriksa keaslian data...';
                    try {
                        const response = await fetch(box.dataset.verifyUrl, { headers: { Accept: 'application/json' } });
                        const result = (await response.json()).data;
                        if (result.verified) {
                            state.dataset.state = 'confirmed';
                            state.textContent = result.file
                                ? '✓ Data dan berkas CSV masih asli'
                                : '✓ Data masih asli';
                        } else if (result.reason === 'chain_unavailable') {
                            state.dataset.state = 'pending';
                            state.textContent = 'Blockchain belum dapat dihubungi, coba lagi nanti';
                        } else {
                            state.dataset.state = 'invalid';
                            state.textContent = result.file && !result.file.verified && result.chain_hash && result.current_hash === result.chain_hash
                                ? '✗ Berkas CSV berbeda dari yang tercatat di blockchain'
                                : '✗ Data berbeda dari yang tercatat di blockchain';
                        }
                    } catch (error) {
                        state.dataset.state = 'pending';
                        state.textContent = 'Verifikasi gagal dijalankan, coba lagi nanti';
                    } finally {
                        button.disabled = false;
                    }
                }

                button.addEventListener('click', verify);
                verify();
            })();
        </script>
    @endif
@endif
