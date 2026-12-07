@extends('layouts.app')

@section('title', 'Manajemen Rekomendasi — Satu Data Sulteng')

@section('styles')
@include('admin.partials.styles')
<style>
.recommendation-page{width:min(100% - 32px,1320px);margin:24px auto 40px;}
.recommendation-heading{display:flex;align-items:center;justify-content:space-between;gap:14px;padding:18px 20px;border:1px solid #dfe8f1;border-radius:14px;background:#fff;box-shadow:0 2px 6px rgba(15,23,42,.04);}
.recommendation-heading h1{margin:0;color:#1f2937;font-size:16px;font-weight:700;letter-spacing:.04em;text-transform:uppercase;}
.recommendation-heading p{margin:6px 0 0;color:#8a96ab;font-size:10px;letter-spacing:.08em;text-transform:uppercase;}
.recommendation-count{color:#64748b;font-size:10px;font-weight:600;letter-spacing:.06em;text-transform:uppercase;}
.recommendation-notice{margin:14px 0;padding:11px 14px;border:1px solid #b7e4c7;border-radius:8px;background:#f0fbf3;color:#246b3d;font-size:11px;}
.recommendation-error{margin:14px 0;padding:11px 14px;border:1px solid #f1b8b2;border-radius:8px;background:#fff4f2;color:#a12b20;font-size:11px;}
.recommendation-table-wrap{overflow-x:auto;margin-top:16px;border:1px solid #dfe8f1;border-radius:14px;background:#fff;box-shadow:0 2px 6px rgba(15,23,42,.04);}
.recommendation-table{width:100%;border-collapse:collapse;min-width:1100px;}
.recommendation-table th{padding:16px 20px;color:#8d96a8;font-size:9px;font-weight:700;letter-spacing:.12em;text-align:left;text-transform:uppercase;white-space:nowrap;}
.recommendation-table td{padding:16px 20px;border-top:1px solid #edf1f6;color:#526075;font-size:11px;vertical-align:top;}
.recommendation-id{white-space:nowrap;}
.recommendation-table-code{display:inline-flex;align-items:center;justify-content:center;max-width:180px;min-width:105px;padding:6px 12px;border-radius:7px;background:#edf6ff;color:#1f6fe5;font-size:10px;font-weight:700;letter-spacing:.08em;line-height:1.5;overflow-wrap:anywhere;text-align:center;text-transform:uppercase;white-space:normal;}
.recommendation-name{min-width:250px;}
.recommendation-org{display:block;color:#1e73d8;font-size:11px;font-weight:700;margin-bottom:6px;letter-spacing:.04em;text-transform:uppercase;}
.recommendation-table-name{display:block;color:#1f2937;font-size:14px;font-weight:700;line-height:1.5;}
.recommendation-justification{display:block;margin-top:8px;color:#697588;font-size:10px;line-height:1.6;}
.recommendation-justification strong{color:#4c5768;}
.recommendation-preview{display:inline-block;margin-top:8px;color:#6a7585;font-size:10px;font-weight:600;text-decoration:none;cursor:pointer;}
.recommendation-label{display:block;color:#98a2b3;font-size:9px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;margin-bottom:5px;}
.recommendation-category,.recommendation-schedule{color:#475467;font-size:11px;font-weight:600;}
.recommendation-status{display:inline-flex;align-items:center;justify-content:center;padding:6px 10px;border-radius:999px;font-size:9px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;white-space:nowrap;}
.recommendation-status.is-pending{background:#eef2f7;color:#4b5563;}
.recommendation-status.is-approved{background:#eafaf1;color:#197a44;}
.recommendation-status.is-revision{background:#e8f4fe;color:#1d7fc4;}
.recommendation-status.is-rejected{background:#fff0ee;color:#b42318;}
.recommendation-controls{display:flex;align-items:center;justify-content:flex-end;gap:6px;flex-wrap:wrap;}
.recommendation-inline-action{min-height:24px;padding:0 9px;border:0;border-radius:6px;color:#fff;font:inherit;font-size:9px;font-weight:700;cursor:pointer;letter-spacing:.03em;}
.recommendation-inline-action.is-approve{background:#1ca15d;}
.recommendation-inline-action.is-revision{background:#2ca2f2;}
.recommendation-inline-action.is-reject{background:#d94a4a;}
.recommendation-reviewer{display:block;color:#67748a;font-size:10px;line-height:1.5;}
.recommendation-empty{padding:42px 20px!important;color:#8794a8!important;text-align:center;}
.recommendation-pagination{padding:12px 18px;}
.approval-modal,.reason-modal{position:fixed;inset:0;display:none;align-items:center;justify-content:center;background:rgba(38,48,56,.52);z-index:9999;}
.approval-modal.is-open,.reason-modal.is-open{display:flex;}
.approval-dialog,.reason-dialog{width:min(560px,calc(100% - 24px));background:#fff;border-radius:16px;box-shadow:0 22px 60px rgba(16,24,40,.18);overflow:hidden;}
.approval-dialog{max-height:calc(100vh - 32px);display:flex;flex-direction:column;}
.approval-header,.reason-header{display:flex;align-items:center;justify-content:space-between;padding:18px 22px;background:#1fa36d;color:#fff;}
.reason-modal.is-correction .reason-header{background:#2ca2f2;}
.reason-modal.is-reject .reason-header{background:#d94a4a;}
.approval-header h3,.reason-header h3{margin:0;color:#fff;font-size:17px;font-weight:800;letter-spacing:.05em;text-transform:uppercase;}
.approval-close,.reason-close{width:28px;height:28px;border:0;background:transparent;color:#fff;font-size:28px;line-height:1;cursor:pointer;}
.approval-body,.reason-body{padding:24px 22px 20px;background:#fff;}
.approval-body{overflow-y:auto;}
.approval-form,.reason-form{display:grid;gap:16px;}
.approval-field{display:grid;gap:8px;}
.approval-field label{color:#7d8898;font-size:10px;font-weight:700;letter-spacing:.12em;text-transform:uppercase;}
.approval-field input{width:100%;min-height:42px;padding:9px 12px;border:1px solid #dfe7ef;border-radius:8px;background:#fff;color:#344256;font:inherit;font-size:12px;}
.approval-field-error{margin:0;color:#c0362c;font-size:10px;font-weight:600;}
.approval-summary{display:grid;gap:12px;margin:0;}
.approval-summary-title{margin:0;color:#344256;font-size:12px;font-weight:700;}
.approval-summary div{display:grid;gap:4px;}
.approval-summary dt{color:#7d8898;font-size:10px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;}
.approval-summary dd{margin:0;color:#344256;font-size:12px;line-height:1.5;overflow-wrap:anywhere;white-space:pre-line;}
.approval-help{margin:0;color:#7d8898;font-size:10px;line-height:1.5;}
.reason-field textarea{min-height:130px;resize:vertical;}
.approval-submit,.reason-submit{min-height:42px;padding:0 14px;border:0;border-radius:10px;background:#1fa36d;color:#fff;font:inherit;font-size:12px;font-weight:800;letter-spacing:.06em;text-transform:uppercase;cursor:pointer;}
.reason-modal.is-correction .reason-submit{background:#2ca2f2;}
.reason-modal.is-reject .reason-submit{background:#d94a4a;}
@media(max-width:760px){.recommendation-page{width:calc(100% - 24px);margin:16px auto 28px;}.recommendation-heading{padding:16px 14px;}.recommendation-heading h1{font-size:14px;}.recommendation-table{min-width:980px;}.approval-body{padding:18px 16px;}}
</style>
@endsection

@section('content')
<div class="admin-shell">
  @include('admin.partials.navigation', ['activePage' => $activePage])
  <div class="admin-main">
    @include('admin.partials.topbar', ['title' => 'Rekomendasi'])
    <main class="recommendation-page" aria-label="Tinjau permintaan rekomendasi OPD">
      <header class="recommendation-heading">
        <div>
          <h1>Manajemen Rekomendasi</h1>
          <p>Permintaan rekomendasi dari Perangkat Daerah</p>
        </div>
        <span class="recommendation-count">{{ $recommendations->total() }} permintaan</span>
      </header>

      @if (session('status'))
        <p class="recommendation-notice" role="status">{{ session('status') }}</p>
      @endif
      @if ($errors->any())
        <p class="recommendation-error" role="alert">{{ $errors->first() }}</p>
      @endif

      <div class="recommendation-table-wrap">
        <table class="recommendation-table">
          <thead>
            <tr>
              <th scope="col">ID Tabel</th>
              <th scope="col">OPD &amp; Alasan</th>
              <th scope="col">Kategori Resmi</th>
              <th scope="col">Nama Tabel</th>
              <th scope="col">Status</th>
              <th scope="col" class="recommendation-action-head" aria-label="Aksi kontrol"></th>
            </tr>
          </thead>
          <tbody>
            @forelse ($recommendations as $recommendation)
              <tr>
                <td class="recommendation-id">
                  <span class="recommendation-table-code">{{ strtoupper(str_replace('_', ' ', $recommendation->table_name ?: 'tabel')) }}</span>
                </td>
                <td class="recommendation-name">
                  <span class="recommendation-org">{{ strtoupper($recommendation->organization->name ?? 'OPD') }}</span>
                  <span class="recommendation-justification"><strong>Alasan:</strong> {{ $recommendation->justification }}</span>
                  <a href="#" class="recommendation-preview">Lihat preview struktur</a>
                </td>
                <td class="recommendation-category">
                  <span class="recommendation-label">Kategori</span>
                  {{ $recommendation->category?->name ?? 'Belum diklasifikasi' }}
                </td>
                <td class="recommendation-schedule">
                  <span class="recommendation-label">Nama Tabel</span>
                  {{ $recommendation->table_name }}
                  @if ($recommendation->region)
                    <span class="recommendation-label" style="margin-top:8px;">Wilayah</span>
                    {{ $recommendation->region }}
                  @endif
                </td>
                <td>
                  <span class="recommendation-status is-{{ $recommendation->status }}">
                    {{ ['pending' => 'Menunggu', 'approved' => 'Disetujui', 'revision' => 'Perlu Koreksi', 'rejected' => 'Ditolak'][$recommendation->status] ?? $recommendation->status }}
                  </span>
                  @if ($recommendation->review_note)
                    <span class="recommendation-justification" style="margin-top:8px;">
                      <strong>Catatan:</strong> {{ $recommendation->review_note }}
                    </span>
                  @endif
                </td>
                <td>
                  @if ($recommendation->status === 'pending')
                    <div class="recommendation-controls">
                      <button class="recommendation-inline-action is-approve" type="button" data-open-approval="approval-modal-{{ $recommendation->id }}">Setuju</button>
                      <button class="recommendation-inline-action is-revision" type="button" data-open-reason="correction-modal-{{ $recommendation->id }}">Koreksi</button>
                      <button class="recommendation-inline-action is-reject" type="button" data-open-reason="reject-modal-{{ $recommendation->id }}">Tolak</button>
                    </div>
                  @else
                    <span class="recommendation-reviewer">
                      Ditinjau {{ $recommendation->reviewer?->name ?? 'Admin' }}
                      @if ($recommendation->reviewed_at)
                        · {{ $recommendation->reviewed_at->translatedFormat('d M Y') }}
                      @endif
                    </span>
                  @endif
                </td>
              </tr>
            @empty
              <tr><td class="recommendation-empty" colspan="6">Belum ada permintaan rekomendasi dari OPD.</td></tr>
            @endforelse
          </tbody>
        </table>
        @if ($recommendations->hasPages())
          <div class="recommendation-pagination">{{ $recommendations->links() }}</div>
        @endif
      </div>
    </main>
  </div>
</div>

@foreach ($recommendations as $recommendation)
  @if ($recommendation->status === 'pending')
    <div class="approval-modal" id="approval-modal-{{ $recommendation->id }}" aria-hidden="true">
      <div class="approval-dialog" role="dialog" aria-modal="true" aria-labelledby="approval-title-{{ $recommendation->id }}">
        <div class="approval-header">
          <h3 id="approval-title-{{ $recommendation->id }}">Konfirmasi Persetujuan</h3>
          <button class="approval-close" type="button" data-close-approval="approval-modal-{{ $recommendation->id }}" aria-label="Tutup">&times;</button>
        </div>
        <div class="approval-body">
          <form class="approval-form" method="POST" action="{{ route('admin.recommendations.review', $recommendation) }}">
            @csrf
            <input type="hidden" name="decision" value="approved">

            <p class="approval-help">Admin cukup mengisi kode Data Induk. Data lain dari permintaan OPD akan otomatis ditambahkan ke Daftar Data Induk setelah disetujui. Periode pengumpulan dapat dibuat kemudian.</p>
            <div class="approval-field">
              <label for="approved-code-{{ $recommendation->id }}">Kode Data Induk</label>
              <input id="approved-code-{{ $recommendation->id }}" name="table_code" type="text" value="{{ old('table_code') }}" placeholder="Contoh: 3.01.02" required aria-describedby="approved-code-error-{{ $recommendation->id }}">
              @error('table_code')
                <p class="approval-field-error" id="approved-code-error-{{ $recommendation->id }}">{{ $message }}</p>
              @enderror
            </div>
            <div class="approval-field">
              <span style="color:#7d8898;font-size:10px;font-weight:700;letter-spacing:.12em;text-transform:uppercase;">Metadata Tambahan (Produsen Data &amp; Satuan)</span>
              <div style="display:flex;gap:16px;align-items:center;color:#344256;font-size:12px;">
                <label style="display:inline-flex;gap:8px;align-items:center;font-size:12px;font-weight:600;color:#344256;text-transform:none;letter-spacing:0;">
                  <input type="radio" name="metadata_required" value="1" @checked(old('metadata_required', '0') === '1')>
                  <span>Wajib</span>
                </label>
                <label style="display:inline-flex;gap:8px;align-items:center;font-size:12px;font-weight:600;color:#344256;text-transform:none;letter-spacing:0;">
                  <input type="radio" name="metadata_required" value="0" @checked(old('metadata_required', '0') !== '1')>
                  <span>Tidak perlu</span>
                </label>
              </div>
              @error('metadata_required')
                <p class="approval-field-error">{{ $message }}</p>
              @enderror
            </div>
            <h4 class="approval-summary-title">Ringkasan Permintaan OPD</h4>
            <dl class="approval-summary">
              <div><dt>Perangkat Daerah</dt><dd>{{ $recommendation->organization->name }}</dd></div>
              <div><dt>Nama Tabel</dt><dd>{{ $recommendation->table_name }}</dd></div>
              <div><dt>Kategori</dt><dd>{{ $recommendation->category?->name ?? 'Belum ditentukan' }}</dd></div>
              <div><dt>Wilayah</dt><dd>{{ $recommendation->region ?: 'Belum ditentukan' }}</dd></div>
              <div><dt>Susunan Kolom</dt><dd>{{ $recommendation->requested_columns ?: 'Belum ditentukan' }}</dd></div>
              <div><dt>Alasan Pengajuan</dt><dd>{{ $recommendation->justification }}</dd></div>
            </dl>
            <button class="approval-submit" type="submit">Setujui Permohonan</button>
          </form>
        </div>
      </div>
    </div>

    <div class="reason-modal is-correction" id="correction-modal-{{ $recommendation->id }}" aria-hidden="true">
      <div class="reason-dialog" role="dialog" aria-modal="true" aria-labelledby="correction-title-{{ $recommendation->id }}">
        <div class="reason-header">
          <h3 id="correction-title-{{ $recommendation->id }}">Koreksi</h3>
          <button class="reason-close" type="button" data-close-reason="correction-modal-{{ $recommendation->id }}" aria-label="Tutup">&times;</button>
        </div>
        <div class="reason-body">
          <form class="reason-form" method="POST" action="{{ route('admin.recommendations.review', $recommendation) }}">
            @csrf
            <input type="hidden" name="decision" value="revision">
            <div class="reason-field">
              <label for="correction-reason-{{ $recommendation->id }}">Alasan</label>
              <textarea id="correction-reason-{{ $recommendation->id }}" name="review_note" placeholder="Tuliskan alasan koreksi..." required></textarea>
            </div>
            <button class="reason-submit" type="submit">Kirim Koreksi</button>
          </form>
        </div>
      </div>
    </div>

    <div class="reason-modal is-reject" id="reject-modal-{{ $recommendation->id }}" aria-hidden="true">
      <div class="reason-dialog" role="dialog" aria-modal="true" aria-labelledby="reject-title-{{ $recommendation->id }}">
        <div class="reason-header">
          <h3 id="reject-title-{{ $recommendation->id }}">Tolak</h3>
          <button class="reason-close" type="button" data-close-reason="reject-modal-{{ $recommendation->id }}" aria-label="Tutup">&times;</button>
        </div>
        <div class="reason-body">
          <form class="reason-form" method="POST" action="{{ route('admin.recommendations.review', $recommendation) }}">
            @csrf
            <input type="hidden" name="decision" value="rejected">
            <div class="reason-field">
              <label for="reject-reason-{{ $recommendation->id }}">Alasan</label>
              <textarea id="reject-reason-{{ $recommendation->id }}" name="review_note" placeholder="Tuliskan alasan penolakan..." required></textarea>
            </div>
            <button class="reason-submit" type="submit">Kirim Penolakan</button>
          </form>
        </div>
      </div>
    </div>
  @endif
@endforeach

<script nonce="{{ $cspNonce }}">
  document.addEventListener('DOMContentLoaded', function () {
    const approvalButtons = document.querySelectorAll('[data-open-approval]');
    approvalButtons.forEach(function (button) {
      button.addEventListener('click', function () {
        const modalId = this.getAttribute('data-open-approval');
        const modal = document.getElementById(modalId);
        if (modal) {
          modal.classList.add('is-open');
          modal.setAttribute('aria-hidden', 'false');
        }
      });
    });

    const closeApprovalButtons = document.querySelectorAll('[data-close-approval]');
    closeApprovalButtons.forEach(function (button) {
      button.addEventListener('click', function () {
        const modalId = this.getAttribute('data-close-approval');
        const modal = document.getElementById(modalId);
        if (modal) {
          modal.classList.remove('is-open');
          modal.setAttribute('aria-hidden', 'true');
        }
      });
    });

    const reasonButtons = document.querySelectorAll('[data-open-reason]');
    reasonButtons.forEach(function (button) {
      button.addEventListener('click', function () {
        const modalId = this.getAttribute('data-open-reason');
        const modal = document.getElementById(modalId);
        if (modal) {
          modal.classList.add('is-open');
          modal.setAttribute('aria-hidden', 'false');
        }
      });
    });

    const closeReasonButtons = document.querySelectorAll('[data-close-reason]');
    closeReasonButtons.forEach(function (button) {
      button.addEventListener('click', function () {
        const modalId = this.getAttribute('data-close-reason');
        const modal = document.getElementById(modalId);
        if (modal) {
          modal.classList.remove('is-open');
          modal.setAttribute('aria-hidden', 'true');
        }
      });
    });

    document.querySelectorAll('.approval-modal, .reason-modal').forEach(function (modal) {
      modal.addEventListener('click', function (event) {
        if (event.target === modal) {
          modal.classList.remove('is-open');
          modal.setAttribute('aria-hidden', 'true');
        }
      });
    });
  });
</script>

@endsection
