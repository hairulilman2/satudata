@extends('layouts.app')

@section('title', 'Manajemen Rekomendasi — Satu Data Sulteng')

@section('styles')
@include('admin.partials.styles')
<style>
.recommendation-page{width:min(100% - 40px,1200px);margin:24px auto 40px;}
.recommendation-heading{display:flex;align-items:center;justify-content:space-between;gap:20px;padding:22px 20px;border:1px solid #e8edf4;border-radius:16px;background:#fff;box-shadow:0 2px 5px rgba(16,24,40,.03);}
.recommendation-heading h1{margin:0;color:#1f2937;font-size:16px;font-weight:700;text-transform:uppercase;}
.recommendation-heading p{margin:5px 0 0;color:#8290a5;font-size:10px;letter-spacing:.08em;text-transform:uppercase;}
.recommendation-create{flex:none;min-height:38px;padding:0 17px;border:0;border-radius:12px;background:#2864e8;color:#fff;font:inherit;font-size:10px;font-weight:700;cursor:pointer;box-shadow:0 3px 7px rgba(40,100,232,.2);}
.recommendation-modal{width:min(450px,calc(100% - 32px));max-width:none;max-height:calc(100% - 32px);padding:0;border:0;border-radius:24px;background:#fff;box-shadow:0 20px 60px rgba(16,24,40,.28);}
.recommendation-modal::backdrop{background:rgba(43,51,66,.68);backdrop-filter:blur(3px);}
.recommendation-modal-header{display:flex;min-height:68px;align-items:center;justify-content:space-between;gap:12px;padding:0 24px;background:#2864e8;color:#fff;}
.recommendation-modal-header h2{margin:0;font-size:13px;font-weight:700;text-transform:uppercase;}
.recommendation-modal-close{width:32px;height:32px;border:0;background:transparent;color:#fff;font-size:25px;line-height:1;cursor:pointer;}
.recommendation-form{display:grid;gap:18px;padding:30px 24px 24px;}
.recommendation-field{display:grid;gap:5px;}
.recommendation-field label{color:#94a3b8;font-size:10px;font-weight:700;letter-spacing:.07em;text-transform:uppercase;}
.recommendation-field input,.recommendation-field select,.recommendation-field textarea{width:100%;min-height:38px;padding:9px 12px;border:1px solid #edf0f5;border-radius:12px;background:#fff;color:#344256;font:inherit;font-size:12px;}
.recommendation-field input::placeholder,.recommendation-field textarea::placeholder{color:#7b8494;}
.recommendation-field textarea{min-height:76px;resize:vertical;}
.recommendation-error{color:#b42318;font-size:10px;}
.recommendation-note{margin:0;color:#718096;font-size:10px;line-height:1.5;}
.recommendation-form-actions{display:grid;}
.recommendation-submit{min-height:47px;padding:0 14px;border:0;border-radius:12px;background:#2864e8;color:#fff;font:inherit;font-size:10px;font-weight:700;cursor:pointer;box-shadow:0 5px 12px rgba(40,100,232,.2);}
.recommendation-notice{margin:12px 0;padding:11px 14px;border:1px solid #b7e4c7;border-radius:8px;background:#f0fbf3;color:#246b3d;font-size:11px;}
.recommendation-table-wrap{overflow-x:auto;margin-top:16px;border:1px solid #e3eaf2;border-radius:16px;background:#fff;box-shadow:0 2px 5px rgba(16,24,40,.03);}
.recommendation-table{width:100%;border-collapse:collapse;}
.recommendation-table th{padding:16px 20px;color:#8995a8;font-size:9px;font-weight:600;text-align:left;text-transform:uppercase;white-space:nowrap;}
.recommendation-table td{padding:14px 20px;border-top:1px solid #edf1f6;color:#526075;font-size:11px;vertical-align:top;}
.recommendation-id{color:#526075;font-weight:600;white-space:nowrap;}
.recommendation-name strong,.recommendation-name span{display:block;}
.recommendation-name strong{color:#344256;font-size:11px;}
.recommendation-name span,.recommendation-description{margin-top:4px;color:#8794a8;font-size:10px;line-height:1.5;}
.recommendation-status{display:inline-flex;padding:5px 9px;border-radius:99px;font-size:9px;font-weight:600;white-space:nowrap;}
.recommendation-status.is-pending{background:#fff4d6;color:#946b00;}
.recommendation-status.is-approved{background:#e6f7ec;color:#247642;}
.recommendation-status.is-revision{background:#e8f4fe;color:#1d7fc4;}
.recommendation-status.is-rejected{background:#fff0ee;color:#ae3b30;}
.recommendation-detail summary{color:#2864e8;font-size:10px;font-weight:600;cursor:pointer;}
.recommendation-detail p{max-width:300px;margin:7px 0 0;color:#718096;font-size:10px;line-height:1.5;}
.recommendation-empty{padding:40px 20px!important;color:#8794a8!important;text-align:center;}
.recommendation-pagination{padding:12px 18px;}
@media(max-width:760px){.recommendation-page{width:calc(100% - 24px);margin:16px auto 28px;}.recommendation-heading{padding:17px 14px;}.recommendation-heading h1{font-size:14px;}.recommendation-create{min-height:36px;padding:0 11px;font-size:9px;}.recommendation-modal-header{min-height:60px;padding:0 18px;}.recommendation-form{gap:15px;padding:24px 18px 18px;}.recommendation-table{min-width:720px;}}
</style>
@endsection

@section('content')
<div class="admin-shell">
  @include('operator.partials.navigation', ['activePage' => $activePage])
  <div class="admin-main">
    @include('operator.partials.topbar', ['title' => 'Rekomendasi'])
    <main class="recommendation-page" aria-label="Manajemen rekomendasi OPD">
      <header class="recommendation-heading">
        <div>
          <h1>Manajemen Rekomendasi</h1>
          <p>Satu Data Statistik</p>
        </div>
        <button class="recommendation-create" id="recommendation-open" type="button">Minta Rekomendasi Baru</button>
      </header>

      @if (session('status'))
        <p class="recommendation-notice" role="status">{{ session('status') }}</p>
      @endif

      <div class="recommendation-table-wrap">
        <table class="recommendation-table">
          <thead>
            <tr>
              <th scope="col">ID Tabel</th>
              <th scope="col">OPD &amp; Nama Tabel</th>
              <th scope="col">Kategori</th>
              <th scope="col">Susunan Kolom</th>
              <th scope="col">Status</th>
              <th scope="col">Alasan</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($recommendations as $recommendation)
              <tr>
                <td class="recommendation-id">REC-{{ str_pad((string) $recommendation->id, 4, '0', STR_PAD_LEFT) }}</td>
                <td class="recommendation-name">
                  <strong>{{ $recommendation->table_name }}</strong>
                  <span>{{ $organizationName }}</span>
                  @if ($recommendation->region)
                    <span>Wilayah: {{ $recommendation->region }}</span>
                  @endif
                </td>
                <td>
                  {{ $recommendation->category?->name ?? 'Belum ditentukan' }}
                </td>
                <td>
                  {{ $recommendation->requested_columns ?? $recommendation->requested_schedule ?? 'Belum ditentukan' }}
                  @if ($recommendation->requested_columns && $recommendation->requested_schedule)
                    <span class="recommendation-description">Jadwal: {{ $recommendation->requested_schedule }}</span>
                  @endif
                </td>
                <td>
                  <span class="recommendation-status is-{{ $recommendation->status }}">
                    {{ ['pending' => 'Menunggu', 'approved' => 'Disetujui', 'revision' => 'Perlu Koreksi', 'rejected' => 'Ditolak'][$recommendation->status] ?? $recommendation->status }}
                  </span>
                </td>
                <td>
                  <p>{{ $recommendation->justification }}</p>
                  @if ($recommendation->review_note)
                    <p><strong>Catatan Admin:</strong> {{ $recommendation->review_note }}</p>
                  @endif
                  @if ($recommendation->reviewer)
                    <p>Ditinjau oleh {{ $recommendation->reviewer->name }}@if($recommendation->reviewed_at), {{ $recommendation->reviewed_at->translatedFormat('d M Y, H:i') }}@endif</p>
                  @endif
                </td>
              </tr>
            @empty
              <tr><td class="recommendation-empty" colspan="6">Belum ada permintaan rekomendasi. Klik “Minta Rekomendasi Baru” untuk membuat permintaan.</td></tr>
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

<dialog class="recommendation-modal" id="recommendation-modal" aria-labelledby="recommendation-modal-title">
  <div class="recommendation-modal-header">
    <h2 id="recommendation-modal-title">Ajukan Struktur Baru</h2>
    <button class="recommendation-modal-close" type="button" aria-label="Tutup" data-close-recommendation>&times;</button>
  </div>
  <form class="recommendation-form" method="POST" action="{{ route('operator.recommendations.store') }}">
    @csrf
    <div class="recommendation-field">
      <label for="recommendation-table-name">Nama tabel</label>
      <input id="recommendation-table-name" name="table_name" value="{{ old('table_name') }}" maxlength="255" placeholder="Contoh: Produksi Padi 2024" required>
      @error('table_name') <span class="recommendation-error" role="alert">{{ $message }}</span> @enderror
    </div>
    <div class="recommendation-field">
      <label for="recommendation-category">Kategori</label>
      <select id="recommendation-category" name="category_id" required>
        <option value="">-- Pilih Kategori --</option>
        @foreach ($categories as $category)
          <option value="{{ $category->id }}" @selected((string) old('category_id') === (string) $category->id)>{{ $category->name }}</option>
        @endforeach
      </select>
      @error('category_id') <span class="recommendation-error" role="alert">{{ $message }}</span> @enderror
    </div>
    <div class="recommendation-field">
      <label for="recommendation-region">Wilayah</label>
      <select id="recommendation-region" name="region" required>
        <option value="">-- Pilih Wilayah --</option>
        @foreach ($regions as $region)
          <option value="{{ $region }}" @selected(old('region') === $region)>{{ $region }}</option>
        @endforeach
      </select>
      @error('region') <span class="recommendation-error" role="alert">{{ $message }}</span> @enderror
    </div>
    <div class="recommendation-field">
      <label for="recommendation-columns">Susunan kolom (pemisah koma)</label>
      <textarea id="recommendation-columns" name="requested_columns" maxlength="2000" placeholder="Jumlah, Luas, Lebar" required>{{ old('requested_columns') }}</textarea>
      <p class="recommendation-note">Kolom wilayah tidak wajib. Jika tidak dicantumkan, setiap baris data akan dipetakan ke wilayah yang tersedia.</p>
      @error('requested_columns') <span class="recommendation-error" role="alert">{{ $message }}</span> @enderror
    </div>
    <div class="recommendation-field">
      <label for="recommendation-justification">Alasan pengajuan</label>
      <textarea id="recommendation-justification" name="justification" minlength="10" maxlength="2000" placeholder="Jelaskan alasan dan kebutuhan data ini" required>{{ old('justification') }}</textarea>
      @error('justification') <span class="recommendation-error" role="alert">{{ $message }}</span> @enderror
    </div>
    <div class="recommendation-form-actions">
      <button class="recommendation-submit" type="submit">Kirim Pengajuan</button>
    </div>
  </form>
</dialog>
@endsection

@section('scripts')
<script nonce="{{ $cspNonce }}">
  const recommendationModal = document.getElementById('recommendation-modal');
  document.getElementById('recommendation-open').addEventListener('click', () => recommendationModal.showModal());
  document.querySelectorAll('[data-close-recommendation]').forEach((button) => {
    button.addEventListener('click', () => recommendationModal.close());
  });
  recommendationModal.addEventListener('click', (event) => {
    if (event.target === recommendationModal) recommendationModal.close();
  });
  @if ($errors->any())
    recommendationModal.showModal();
  @endif
</script>
@endsection
