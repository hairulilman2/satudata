@props(['taskId'])

<div class="region-matching-panel" x-data="regionMatchingPanel({{ $taskId }})" x-cloak>
    {{-- Info Banner --}}
    <div class="region-matching-info">
        <svg width="16" height="16" viewBox="0 0 16 16" fill="none">
            <path d="M8 14A6 6 0 108 2a6 6 0 000 12z" fill="#2864e8" opacity="0.2"/>
            <path d="M8 11V8m0-3h.01M14 8A6 6 0 112 8a6 6 0 0112 0z" stroke="#2864e8" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
        <div>
            <strong>Sistem Penyelaras Wilayah Kemendagri</strong>
            <p>Sistem akan otomatis mencocokkan nama wilayah dengan kode resmi Kemendagri. Beri wilayah berdasarkan kode wilayah Sulteng dengan tingkat kecocokan berbeda.</p>
        </div>
    </div>

    {{-- Legend Status --}}
    <div class="region-matching-legend">
        <div class="legend-item">
            <span class="status-badge status-exact">● Cocok Pasti</span>
            <small>&gt;90% kecocokan - terpilih otomatis</small>
        </div>
        <div class="legend-item">
            <span class="status-badge status-similar">● Cek Saran</span>
            <small>60-90% kecocokan - pilih dari dropdown</small>
        </div>
        <div class="legend-item">
            <span class="status-badge status-unknown">● Wajib Diperbaiki</span>
            <small>&lt;60% kecocokan - harus diperbaiki manual</small>
        </div>
    </div>

    {{-- Hasil Matching (Hidden sampai ada data) --}}
    <div class="region-matching-results" x-show="hasResults" style="display: none;">
        {{-- Summary Card --}}
        <div class="matching-summary">
            <div class="summary-stats">
                <div class="stat-item">
                    <span class="stat-count" x-text="summary.total">0</span>
                    <span class="stat-label">Total Wilayah</span>
                </div>
                <div class="stat-item stat-success">
                    <span class="stat-count" x-text="summary.exact">0</span>
                    <span class="stat-label">Cocok Pasti</span>
                </div>
                <div class="stat-item stat-warning">
                    <span class="stat-count" x-text="summary.similar">0</span>
                    <span class="stat-label">Perlu Review</span>
                </div>
                <div class="stat-item stat-danger">
                    <span class="stat-count" x-text="summary.unknown">0</span>
                    <span class="stat-label">Tidak Dikenal</span>
                </div>
            </div>
        </div>

        {{-- Tabel Mapping --}}
        <div class="region-mapping-table-wrapper">
            <table class="region-mapping-table">
                <thead>
                    <tr>
                        <th style="width: 50px;">No</th>
                        <th>Wilayah dari Excel</th>
                        <th>Kode</th>
                        <th style="width: 280px;">Cocokkan Dengan</th>
                        <th style="width: 120px;">Status</th>
                        <th style="width: 80px; text-align: right;">Nilai</th>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="(match, idx) in matches" :key="idx">
                        <tr>
                            <td class="row-number" x-text="idx + 1"></td>
                            <td>
                                <span x-text="match.original || '(kosong)'" class="region-original"></span>
                            </td>
                            <td>
                                <span x-text="match.code || '-'" class="region-code"></span>
                            </td>
                            <td>
                                <select 
                                    x-model="regionMapping[match.index]"
                                    :class="{'mapping-select': true, 'is-error': match.status === 'unknown'}"
                                    :disabled="isProcessing"
                                    @change="handleMappingChange(match.index)">
                                    <option value="">-- Pilih Wilayah --</option>
                                    <template x-if="match.status === 'exact'">
                                        <option :value="match.matched" selected x-text="match.matched"></option>
                                    </template>
                                    <template x-if="match.status === 'similar'">
                                        <template x-for="suggestion in match.suggestions">
                                            <option 
                                                :value="suggestion" 
                                                :selected="suggestion === match.matched"
                                                x-text="suggestion"></option>
                                        </template>
                                    </template>
                                    <template x-if="match.status === 'unknown'">
                                        <template x-for="region in validRegions">
                                            <option :value="region" x-text="region"></option>
                                        </template>
                                    </template>
                                </select>
                                <small class="mapping-hint" x-show="match.status === 'unknown'" style="display: none;">
                                    Nama tidak dikenali, pilih wilayah yang sesuai
                                </small>
                            </td>
                            <td>
                                <span 
                                    :class="'status-badge status-' + match.status"
                                    x-text="match.confidence_label"></span>
                            </td>
                            <td style="text-align: right;">
                                <span x-text="formatNumber(match.value)"></span>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>

        {{-- Validation Errors --}}
        <div class="validation-errors" x-show="validationErrors.length > 0" style="display: none;">
            <h4>⚠ Perhatian:</h4>
            <ul>
                <template x-for="error in validationErrors">
                    <li x-text="error"></li>
                </template>
            </ul>
        </div>

        {{-- Action Buttons --}}
        <div class="matching-actions">
            <button 
                type="button" 
                class="btn-reset"
                @click="resetMatching()"
                :disabled="isProcessing">
                Reset Pemetaan
            </button>
            <button 
                type="button" 
                class="btn-validate"
                @click="validateMapping()"
                :disabled="isProcessing || summary.unknown > 0">
                <span x-show="!isProcessing">✓ Validasi Pemetaan</span>
                <span x-show="isProcessing">Memvalidasi...</span>
            </button>
        </div>
    </div>
</div>

<style>
.region-matching-panel{display:grid;gap:16px;padding:18px;border:1px solid #e3eaf2;border-radius:10px;background:#fff;}

.region-matching-info{display:flex;align-items:flex-start;gap:12px;padding:14px 16px;border-radius:8px;background:#eef4ff;border:1px solid #c5dbff;}
.region-matching-info svg{flex:none;margin-top:2px;}
.region-matching-info strong{display:block;margin:0 0 4px;color:#1e3a8a;font-size:13px;}
.region-matching-info p{margin:0;color:#1e40af;font-size:11px;line-height:1.6;}

.region-matching-legend{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:10px;padding:12px;background:#f8fafc;border:1px solid #e3eaf2;border-radius:7px;}
.legend-item{display:grid;gap:2px;}
.status-badge{display:inline-flex;align-items:center;padding:4px 10px;border-radius:999px;font-size:10px;font-weight:600;white-space:nowrap;line-height:1;}
.status-badge.status-exact{background:#dcf5e4;color:#20733b;}
.status-badge.status-similar{background:#fff2c8;color:#8a6500;}
.status-badge.status-unknown{background:#ffe0e0;color:#ad2929;}
.legend-item small{color:#718096;font-size:10px;}

.region-matching-results{display:grid;gap:16px;}

.matching-summary{padding:14px;background:#f8fafc;border:1px solid #e3eaf2;border-radius:8px;}
.summary-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(120px,1fr));gap:12px;}
.stat-item{display:flex;flex-direction:column;align-items:center;padding:8px;background:#fff;border-radius:6px;}
.stat-count{font-size:20px;font-weight:700;color:#344256;}
.stat-label{margin-top:4px;color:#718096;font-size:10px;text-align:center;}
.stat-item.stat-success .stat-count{color:#20733b;}
.stat-item.stat-warning .stat-count{color:#d97706;}
.stat-item.stat-danger .stat-count{color:#dc2626;}

.region-mapping-table-wrapper{overflow-x:auto;border:1px solid #e3eaf2;border-radius:8px;}
.region-mapping-table{width:100%;min-width:800px;border-collapse:collapse;}
.region-mapping-table th{padding:10px 12px;background:#eff4fa;color:#536072;font-size:11px;font-weight:600;text-align:left;border-bottom:2px solid #d8e3ee;}
.region-mapping-table td{padding:10px 12px;border-bottom:1px solid #e8edf4;color:#526075;font-size:12px;}
.row-number{text-align:center;font-weight:600;color:#718096;}
.region-original{font-weight:500;}
.region-code{display:inline-block;padding:2px 6px;background:#f0f1f3;border-radius:4px;font-size:10px;font-family:monospace;color:#526075;}
.mapping-select{width:100%;min-height:36px;padding:0 10px;border:1px solid #dfe7ef;border-radius:6px;background:#fff;color:#344256;font:inherit;font-size:11px;}
.mapping-select.is-error{border-color:#dc2626;background:#fff5f5;}
.mapping-hint{display:block;margin-top:4px;color:#b42318;font-size:10px;font-style:italic;}

.validation-errors{padding:12px 16px;background:#fff5f5;border:1px solid #fecaca;border-radius:7px;}
.validation-errors h4{margin:0 0 8px;color:#b91c1c;font-size:12px;}
.validation-errors ul{margin:0;padding-left:18px;}
.validation-errors li{color:#dc2626;font-size:11px;line-height:1.6;}

.matching-actions{display:flex;align-items:center;justify-content:space-between;gap:10px;}
.btn-reset,.btn-validate{padding:10px 16px;border:0;border-radius:7px;font:inherit;font-size:12px;font-weight:600;cursor:pointer;}
.btn-reset{border:1px solid #dfe7ef;background:#fff;color:#526075;}
.btn-reset:hover{background:#f8fafc;}
.btn-validate{background:#10b981;color:#fff;}
.btn-validate:hover{background:#059669;}
.btn-validate:disabled,.btn-reset:disabled{opacity:0.5;cursor:not-allowed;}

body.dark .region-matching-panel{border-color:#1e2a47;background:#111b35;}
body.dark .region-matching-info{border-color:#2d4679;background:#1b2d50;}
body.dark .region-matching-info strong{color:#c5d0e2;}
body.dark .region-matching-info p{color:#a7b7d8;}
body.dark .region-matching-legend{border-color:#263552;background:#0b1429;}
body.dark .matching-summary{border-color:#263552;background:#0b1429;}
body.dark .stat-item{background:#111b35;}
body.dark .stat-count{color:#e4eaf5;}
body.dark .region-mapping-table th{background:#1b2d50;color:#c5d0e2;border-bottom-color:#34415d;}
body.dark .region-mapping-table td{border-color:#263552;color:#c5d0e2;}
body.dark .mapping-select{border-color:#34415d;background:#0b1429;color:#e4eaf5;}
body.dark .validation-errors{background:#2d1515;border-color:#5c2323;}

@media(max-width:768px){
    .summary-stats{grid-template-columns:repeat(2,1fr);}
    .region-matching-legend{grid-template-columns:1fr;}
}
</style>

<script>
function regionMatchingPanel(taskId) {
    return {
        taskId: taskId,
        hasResults: false,
        matches: [],
        regionMapping: {},
        validRegions: [],
        summary: {
            total: 0,
            exact: 0,
            similar: 0,
            unknown: 0
        },
        validationErrors: [],
        isProcessing: false,

        init() {
            // Listen untuk event dari parent component
            window.addEventListener('region-matching-preview', (event) => {
                if (event.detail.importRows) {
                    this.analyzeRegions(event.detail.importRows);
                }
            });
        },

        async analyzeRegions(importRows) {
            this.isProcessing = true;
            this.validationErrors = [];

            try {
                const response = await fetch('/operator/region-matching/preview', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({ import_rows: importRows })
                });

                const data = await response.json();

                if (data.success) {
                    this.matches = data.matches;
                    this.summary = data.summary;
                    this.validRegions = data.valid_regions;
                    this.hasResults = true;

                    // Auto-fill mapping untuk exact dan similar matches
                    this.regionMapping = {};
                    data.matches.forEach(match => {
                        if (match.matched) {
                            this.regionMapping[match.index] = match.matched;
                        }
                    });

                    // Dispatch event bahwa matching sudah ready
                    window.dispatchEvent(new CustomEvent('region-matching-ready', {
                        detail: { mapping: this.regionMapping }
                    }));
                }
            } catch (error) {
                console.error('Error analyzing regions:', error);
                alert('Terjadi kesalahan saat menganalisis wilayah. Silakan coba lagi.');
            } finally {
                this.isProcessing = false;
            }
        },

        async validateMapping() {
            this.isProcessing = true;
            this.validationErrors = [];

            try {
                const response = await fetch('/operator/region-matching/validate', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({ region_mapping: this.regionMapping })
                });

                const data = await response.json();

                if (data.success) {
                    // Dispatch event untuk parent component
                    window.dispatchEvent(new CustomEvent('region-mapping-validated', {
                        detail: { 
                            mapping: this.regionMapping,
                            matches: this.matches 
                        }
                    }));
                    
                    alert('✓ Validasi berhasil! Semua wilayah sudah terpetakan dengan benar.');
                } else {
                    this.validationErrors = data.errors || [];
                }
            } catch (error) {
                console.error('Error validating mapping:', error);
                alert('Terjadi kesalahan saat validasi. Silakan coba lagi.');
            } finally {
                this.isProcessing = false;
            }
        },

        handleMappingChange(index) {
            // Update status di UI jika ada perubahan manual
            const match = this.matches.find(m => m.index === index);
            if (match && this.regionMapping[index]) {
                // Bisa tambahkan logika tambahan jika perlu
            }
        },

        resetMatching() {
            if (confirm('Yakin ingin reset semua pemetaan wilayah?')) {
                this.hasResults = false;
                this.matches = [];
                this.regionMapping = {};
                this.summary = { total: 0, exact: 0, similar: 0, unknown: 0 };
                this.validationErrors = [];
                
                window.dispatchEvent(new CustomEvent('region-matching-reset'));
            }
        },

        formatNumber(value) {
            if (value === null || value === undefined || value === '') {
                return '-';
            }
            return parseFloat(value).toLocaleString('id-ID');
        }
    }
}
</script>
