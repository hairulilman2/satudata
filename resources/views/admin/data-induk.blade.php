@extends('layouts.app')

@section('title', 'Daftar Data Induk — Satu Data Sulteng')

@section('styles')
@include('admin.partials.styles')
<style>
.induk-page{width:min(100% - 48px,1280px);margin:28px auto;background:#fff;border:1px solid #e3eaf2;border-radius:10px;overflow:hidden;}
.induk-toolbar{display:flex;align-items:center;justify-content:space-between;gap:18px;padding:22px 24px;}
.induk-toolbar h1{margin:0;color:#1f2937;font-size:19px;line-height:1.2;}
.induk-description{margin:5px 0 0;color:#718096;font-size:12px;}
.induk-actions{display:flex;align-items:center;gap:10px;}
.induk-search{width:235px;height:38px;padding:0 12px;border:1px solid #dfe7ef;border-radius:7px;font:inherit;font-size:12px;}
.induk-button{height:38px;padding:0 15px;border:0;border-radius:7px;background:#1268ee;color:#fff;font:inherit;font-size:12px;font-weight:600;cursor:pointer;}
.induk-button:hover{background:#0758d7;}
.induk-actions-cell{white-space:nowrap;}
.induk-row-actions{display:flex;align-items:center;gap:6px;}
.induk-table-wrap{overflow-x:auto;border-top:1px solid #e3eaf2;}
.induk-table{width:100%;border-collapse:collapse;}
.induk-table th{padding:13px 15px;background:#eff4fa;color:#536072;font-size:11px;text-align:left;white-space:nowrap;}
.induk-table td{padding:18px 15px;border-top:1px solid #e3eaf2;color:#718096;font-size:12px;}
.induk-empty{text-align:center!important;padding:54px 15px!important;color:#8a96a5!important;}
.induk-modal{width:min(520px,calc(100% - 28px));max-width:none;max-height:calc(100% - 32px);padding:0;border:1px solid #dce5ef;border-radius:12px;box-shadow:0 20px 60px #102a4c33;overflow:auto;}
.induk-modal::backdrop{background:#102a4c66;}
.induk-modal-header{position:sticky;top:0;z-index:1;display:flex;align-items:center;justify-content:space-between;padding:9px 16px;background:#b8d2ff;}
.induk-modal-header h2{margin:0;color:#1458c5;font-size:15px;font-weight:600;}
.induk-modal-close{border:0;background:transparent;color:#fff;font-size:25px;line-height:1;cursor:pointer;}
.induk-form{display:grid;gap:12px;padding:12px 16px 16px;}
.induk-section{padding:11px;border:1px solid #e3eaf2;border-radius:8px;}
.induk-section h3{margin:0 0 10px;color:#536072;font-size:11px;font-weight:500;}
.induk-fields{display:grid;grid-template-columns:1fr 1fr;gap:9px 12px;}
.induk-field{display:grid;align-content:start;gap:5px;min-width:0;}
.induk-field[hidden]{display:none;}
#induk-code-field,#induk-name-field,#induk-access-field,#induk-category-field{grid-column:1;}
#induk-organization-field,#induk-type-field,#induk-region-field{grid-column:2;}
.induk-field label,.induk-field legend{color:#344256;font-size:11px;font-weight:600;}
.induk-field input,.induk-field select{width:100%;height:32px;padding:0 10px;border:1px solid #dfe7ef;border-radius:7px;background:#f3f4f6;color:#475569;font:inherit;font-size:11px;}
.induk-field textarea{width:100%;min-height:64px;padding:8px 10px;border:1px solid #dfe7ef;border-radius:7px;background:#f3f4f6;color:#475569;font:inherit;font-size:11px;resize:vertical;}
.induk-field select[multiple]{height:96px;padding:7px;}
.induk-field input::placeholder{color:#9aa5b1;}
.induk-field [role=alert]{color:#c53030;font-size:10px;}
.induk-metadata-options{display:grid;}
.induk-metadata-option{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:5px 0;color:#526075;font-size:11px;font-weight:400;}
.induk-metadata-option+.induk-metadata-option{border-top:1px solid #edf1f6;}
.induk-metadata-option input{appearance:auto;width:14px;height:14px;margin:0;padding:0;border:initial;border-radius:initial;background:initial;color:initial;font:initial;accent-color:#1268ee;}
.induk-form-actions{display:flex;justify-content:flex-end;gap:8px;}
.induk-secondary{height:36px;padding:0 14px;border:1px solid #dfe7ef;border-radius:6px;background:#fff;color:#526075;font:inherit;font-size:11px;cursor:pointer;}
.induk-save{height:36px;}
.induk-save:disabled{background:#9bbcf0;cursor:not-allowed;}
.induk-note{margin:0;color:#718096;font-size:11px;}
.induk-code-lookup{grid-column:1/-1;margin:0;color:#526075;font-size:11px;line-height:1.5;}
.induk-code-lookup[hidden]{display:none;}
.induk-code-lookup.is-found{color:#237446;}
.induk-code-lookup.is-missing{color:#526075;}
.induk-code-lookup.is-error{color:#b42318;}
.induk-source{display:inline-block;padding:4px 8px;border-radius:999px;background:#eaf2ff;color:#2457a6;font-size:10px;font-weight:600;white-space:nowrap;}
.induk-source.is-recommendation{background:#e8f8ef;color:#237446;}
.induk-assigned-list{display:flex;flex-wrap:wrap;gap:6px;max-width:260px;}
.induk-assigned-tag{display:inline-flex;align-items:center;justify-content:center;padding:4px 8px;border-radius:999px;background:#edf3ff;color:#2856b2;font-size:10px;font-weight:600;line-height:1.3;white-space:nowrap;}
@media(max-width:760px){.induk-page{width:calc(100% - 24px);margin:18px auto;}.induk-toolbar{align-items:stretch;flex-direction:column;padding:18px;}.induk-actions{width:100%;}.induk-search{flex:1;width:100%;}.induk-table{min-width:700px;}.induk-assigned-list{max-width:none;}}
@media(max-width:480px){.induk-fields{grid-template-columns:1fr;}#induk-code-field,#induk-name-field,#induk-access-field,#induk-type-field,#induk-category-field,#induk-organization-field,#induk-region-field{grid-column:1;}}
</style>
@endsection

@section('content')
<div class="admin-shell">
  @include('admin.partials.navigation', ['activePage' => $activePage])
  <div class="admin-main">
    @include('admin.partials.topbar', ['title' => $title])

    <main class="induk-page" aria-label="Daftar Data Induk">
      <div class="induk-toolbar">
        <div>
          <h1>Daftar Data Induk</h1>
          <p class="induk-description">Daftar data yang wajib disetor OPD, beserta aturannya.</p>
        </div>
        <div class="induk-actions">
          <form method="GET" action="{{ route('admin.data-masters.index') }}">
            <input class="induk-search" type="search" name="search" value="{{ $search }}" placeholder="Cari kode, data, atau OPD..." aria-label="Cari data induk">
          </form>
          <button class="induk-button" type="button" id="add-induk">+ Tambah Data</button>
        </div>
      </div>

      @if (session('status'))
        <p class="induk-description" role="status">{{ session('status') }}</p>
      @endif
      @if (session('error'))
        <p class="induk-description" role="alert">{{ session('error') }}</p>
      @endif
      @if ($errors->getBag('assignments')->any())
        <p class="induk-description" role="alert">{{ $errors->getBag('assignments')->first() }}</p>
      @endif

      <div class="induk-table-wrap">
        <table class="induk-table">
          <thead>
            <tr>
              <th scope="col">Kode</th>
              <th scope="col">Data</th>
              <th scope="col">Kategori</th>
              <th scope="col">Sumber Data</th>
              <th scope="col">OPD</th>
              <th scope="col">Hak Akses</th>
              <th scope="col">Metadata Tambahan</th>
              <th scope="col">Aksi</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($dataMasters as $dataMaster)
              <tr>
                <td>{{ $dataMaster->code ?: '—' }}</td>
                <td>{{ $dataMaster->name }}</td>
                <td>{{ $dataMaster->category?->name ?? '—' }}</td>
                <td>
                  <span class="induk-source {{ $dataMaster->recommendation_request_id ? 'is-recommendation' : '' }}">
                    {{ $dataMaster->recommendation_request_id ? 'Rekomendasi OPD' : 'Dibuat Admin' }}
                  </span>
                </td>
                <td>{{ $dataMaster->organization->name }}</td>
                <td>{{ ['public' => 'Publik', 'shared' => 'Bagi Pakai', 'excluded' => 'Dikecualikan'][$dataMaster->access_level] }}</td>
                <td>
                  <div>
                    <span>{{ ! empty($dataMaster->required_metadata) ? 'wajib' : 'tidak perlu' }}</span>
                    @if ($dataMaster->access_level === 'shared')
                      <div class="induk-assigned-list" style="margin-top:8px;">
                        @if ($dataMaster->assignedOrganizations->isEmpty())
                          <span class="induk-assigned-tag">Semua OPD</span>
                        @else
                          @foreach ($dataMaster->assignedOrganizations->sortBy('name') as $organization)
                            <span class="induk-assigned-tag">{{ strtoupper($organization->name) }}</span>
                          @endforeach
                        @endif
                      </div>
                    @endif
                  </div>
                </td>
                <td class="induk-actions-cell">
                  <div class="induk-row-actions">
                    <button
                      class="admin-action-button admin-action-edit"
                      type="button"
                      data-edit-data-master
                      data-update-url="{{ route('admin.data-masters.update', $dataMaster) }}"
                      data-id="{{ $dataMaster->id }}"
                      data-code="{{ $dataMaster->code }}"
                      data-name="{{ $dataMaster->name }}"
                      data-category-id="{{ $dataMaster->category_id }}"
                      data-organization-id="{{ $dataMaster->organization_id }}"
                      data-access-level="{{ $dataMaster->access_level }}"
                      data-type="{{ $dataMaster->type }}"
                      data-default-region="{{ $dataMaster->default_region }}"
                      data-metadata-required="{{ ! empty($dataMaster->required_metadata) ? 'true' : 'false' }}"
                      data-assigned-organization-ids="{{ $dataMaster->assignedOrganizations->pluck('id')->implode(',') }}"
                      data-table-columns="{{ implode(', ', $dataMaster->table_columns ?? []) }}"
                    >Edit</button>
                    <form method="POST" action="{{ route('admin.data-masters.destroy', $dataMaster) }}" data-delete-data-master>
                      @csrf
                      @method('DELETE')
                      <button class="admin-action-button admin-action-delete" type="submit">Hapus</button>
                    </form>
                  </div>
                </td>
              </tr>
            @empty
              <tr>
                <td class="induk-empty" colspan="8">Belum ada data induk.</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
      <div style="padding:16px 20px">{{ $dataMasters->links() }}</div>
    </main>
  </div>
</div>

<dialog class="induk-modal" id="induk-modal" aria-labelledby="induk-modal-title">
  <div class="induk-modal-header">
    <h2 id="induk-modal-title">Tambah Data Induk</h2>
    <button class="induk-modal-close" type="button" aria-label="Tutup" data-close-modal>&times;</button>
  </div>
  <form class="induk-form" method="POST" action="{{ route('admin.data-masters.store') }}" enctype="multipart/form-data" data-code-lookup-url="{{ route('admin.data-masters.lookup') }}">
    @csrf
    @php
      $oldAssignedOrganizations = old('assigned_organization_ids', []);
      $oldAssignedOrganizations = is_array($oldAssignedOrganizations) ? $oldAssignedOrganizations : [];
      $metadataRequired = old('metadata_required', '1') === '1';
    @endphp
    <section class="induk-section">
      <h3>Informasi Dasar</h3>
      <div class="induk-fields">
        <div class="induk-field" id="induk-code-field">
          <label for="induk-code">Kode Data</label>
          <input id="induk-code" name="code" type="text" value="{{ old('code') }}" placeholder="Contoh: 3.01.02">
          @error('code') <span role="alert">{{ $message }}</span> @enderror
        </div>
        <p class="induk-code-lookup" id="induk-code-lookup" role="status" hidden>
          <span id="induk-code-lookup-text"></span>
        </p>
        <div class="induk-field" id="induk-name-field">
          <label for="induk-name">Nama data <span aria-hidden="true">*</span></label>
          <input id="induk-name" name="name" type="text" value="{{ old('name') }}" placeholder="Masukkan nama data" required>
          @error('name') <span role="alert">{{ $message }}</span> @enderror
        </div>
        <div class="induk-field" id="induk-organization-field">
          <label for="induk-organization">OPD Penanggung Jawab</label>
          <select id="induk-organization" name="organization_id" required>
            <option value="">Pilih OPD</option>
            @foreach ($organizations as $organization)
              <option value="{{ $organization->id }}" @selected(old('organization_id') == $organization->id)>{{ $organization->name }}</option>
            @endforeach
          </select>
          @error('organization_id') <span role="alert">{{ $message }}</span> @enderror
        </div>
        <div class="induk-field" id="induk-access-field">
          <label for="induk-access">Hak Akses</label>
          <select id="induk-access" name="access_level" required>
            <option value="">Pilih hak akses</option>
            <option value="public" @selected(old('access_level') === 'public')>Publik</option>
            <option value="shared" @selected(old('access_level') === 'shared')>Bagi Pakai</option>
            <option value="excluded" @selected(old('access_level') === 'excluded')>Dikecualikan</option>
          </select>
          @error('access_level') <span role="alert">{{ $message }}</span> @enderror
        </div>
        <div class="induk-field" id="induk-type-field">
          <label for="induk-type">Jenis</label>
          <select id="induk-type" name="type" required>
            <option value="">Pilih jenis</option>
            <option value="attachment" @selected(old('type') === 'attachment')>File Lampiran</option>
            <option value="indicator_table" @selected(old('type') === 'indicator_table')>Tabel Indikator</option>
          </select>
          @error('type') <span role="alert">{{ $message }}</span> @enderror
        </div>
        <div class="induk-field" id="induk-category-field">
          <label for="induk-category">Kategori</label>
          <select id="induk-category" name="category_id" required>
            <option value="">Pilih kategori</option>
            @foreach ($categories as $category)
              <option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>{{ $category->name }}</option>
            @endforeach
          </select>
          @error('category_id') <span role="alert">{{ $message }}</span> @enderror
        </div>
        <div class="induk-field" id="induk-region-field">
          <label for="induk-region">Wilayah asal untuk peta</label>
          <select id="induk-region" name="default_region">
            <option value="">Semua kabupaten/kota</option>
            @foreach ($defaultRegions as $region)
              <option value="{{ $region }}" @selected(old('default_region') === $region)>{{ $region }}</option>
            @endforeach
          </select>
          @error('default_region') <span role="alert">{{ $message }}</span> @enderror
          <p class="induk-note">Pilih kabupaten/kota asal dataset untuk peta.</p>
        </div>
        <p class="induk-note" style="grid-column:1/-1">Publik dapat dilihat semua orang. Bagi Pakai dapat diberikan ke OPD tertentu atau semua OPD. Dikecualikan hanya dapat dilihat Admin Satu Data dan OPD Penanggung Jawab.</p>
        <div class="induk-field" id="induk-assigned-field" style="grid-column:1/-1" hidden>
          <label for="induk-assigned-organizations" id="induk-assigned-label">OPD yang ditugaskan</label>
          <select id="induk-assigned-organizations" name="assigned_organization_ids[]" multiple>
            <option value="all" data-shared-only @selected(in_array('all', $oldAssignedOrganizations, true))>Semua OPD</option>
            @foreach ($organizations as $organization)
              <option value="{{ $organization->id }}" @selected(in_array($organization->id, $oldAssignedOrganizations))>{{ $organization->name }}</option>
            @endforeach
          </select>
          <p class="induk-note">Pilih Semua OPD atau pilih OPD tertentu. Untuk memilih beberapa OPD, tahan Ctrl.</p>
          @error('assigned_organization_ids') <span role="alert">{{ $message }}</span> @enderror
          @error('assigned_organization_ids.*') <span role="alert">{{ $message }}</span> @enderror
        </div>
      </div>
    </section>
    <section class="induk-section">
      <h3>Aturan Pengisian</h3>
      <div class="induk-fields">
        <fieldset class="induk-field" style="border:0;padding:0;margin:0">
          <legend>Metadata Tambahan</legend>
          <p class="induk-note">Metadata Wajib dapat diatur untuk produsen data dan satuan.</p>
          <p class="induk-note">Deskripsi, cakupan wilayah, frekuensi, tahun data, dan sumber data wajib diisi OPD. Pilih apakah produsen data dan satuan juga wajib diisi.</p>
          <div class="induk-metadata-options" role="radiogroup" aria-label="Status metadata tambahan">
            <label class="induk-metadata-option">
              <span>wajib</span>
              <input id="induk-metadata-required" type="radio" name="metadata_required" value="1" @checked($metadataRequired)>
            </label>
            <label class="induk-metadata-option">
              <span>tidak perlu</span>
              <input type="radio" name="metadata_required" value="0" @checked(! $metadataRequired)>
            </label>
          </div>
          @error('metadata_required') <span role="alert">{{ $message }}</span> @enderror
        </fieldset>
        <p class="induk-note" id="induk-attachment-note" style="grid-column:1/-1" hidden>
          Jika tanpa template tabel, OPD mengirim file lampiran sendiri: CSV, Excel, atau PDF (maksimal 10 MB).
        </p>
        <div class="induk-field" id="induk-columns-field" style="grid-column:1/-1" hidden>
          <label for="induk-columns">Susunan kolom (pemisah koma)</label>
          <textarea id="induk-columns" name="table_columns" maxlength="2000" placeholder="Contoh: Tahun, Daerah, Jumlah">{{ old('table_columns') }}</textarea>
          @error('table_columns') <span role="alert">{{ $message }}</span> @enderror
          <p class="induk-note">Masukkan judul kolom yang akan diisi OPD. Maksimal 20 kolom dan setiap judul maksimal 80 karakter.</p>
        </div>
        <p class="induk-note" id="induk-sulteng-columns-note" style="grid-column:1/-1" hidden>Untuk wilayah Sulawesi Tengah, tabel otomatis berisi satu kolom Daerah dengan nama seluruh kabupaten/kota.</p>
        <div class="induk-field" id="induk-attachment-file-field" style="grid-column:1/-1" hidden>
          <label for="induk-table-file">Unggah file template tabel (Excel/CSV)</label>
          <input id="induk-table-file" name="table_file" type="file" accept=".xlsx,.csv" disabled>
          @error('table_file') <span role="alert">{{ $message }}</span> @enderror
          <p class="induk-note">Judul kolom pada baris pertama file akan menjadi susunan tabel yang diisi OPD. Jika file diunggah, jenis data otomatis menjadi Tabel Indikator. Maksimal 20 kolom, ukuran file maksimal 10 MB.</p>
        </div>
      </div>
    </section>
    @if ($categories->isEmpty() || $organizations->isEmpty())
      <p class="induk-note">Tambahkan kategori dan perangkat daerah terlebih dahulu sebelum menyimpan data induk.</p>
    @endif
    <div class="induk-form-actions">
      <button class="induk-secondary" type="button" data-close-modal>Batal</button>
      <button class="induk-button induk-save" type="submit" @disabled($categories->isEmpty() || $organizations->isEmpty())>Simpan Data Induk</button>
    </div>
  </form>
</dialog>
@endsection

@section('scripts')
<script nonce="{{ $cspNonce }}">
  const indukModal = document.getElementById('induk-modal');
  const indukForm = indukModal.querySelector('form');
  const indukModalTitle = document.getElementById('induk-modal-title');
  const indukFormMethod = document.createElement('input');
  indukFormMethod.type = 'hidden';
  indukFormMethod.name = '_method';
  indukForm.append(indukFormMethod);
  const codeInput = document.getElementById('induk-code');
  const nameInput = document.getElementById('induk-name');
  const organizationInput = document.getElementById('induk-organization');
  const categoryInput = document.getElementById('induk-category');
  const regionSelect = document.getElementById('induk-region');
  const metadataRequiredInput = document.getElementById('induk-metadata-required');
  const metadataNotRequiredInput = indukForm.querySelector('input[name="metadata_required"][value="0"]');
  const submitButton = indukForm.querySelector('button[type="submit"]');
  const codeLookupMessage = document.getElementById('induk-code-lookup');
  const codeLookupText = document.getElementById('induk-code-lookup-text');
  const manualValues = {
    name: nameInput.value,
    organization: organizationInput.value,
    category: categoryInput.value,
  };
  let lookupSequence = 0;
  let existingCodeMatched = false;
  let lookupTimeout;
  let selectedDefaultRegion = '';

  const resetLookupFields = () => {
    nameInput.value = manualValues.name;
    organizationInput.value = manualValues.organization;
    categoryInput.value = manualValues.category;
    existingCodeMatched = false;
    submitButton.disabled = false;
    codeLookupMessage.hidden = true;
    codeLookupText.textContent = '';
    codeLookupMessage.className = 'induk-code-lookup';
  };

  const setEditMode = (button) => {
    indukForm.dataset.mode = 'edit';
    indukForm.action = button.dataset.updateUrl;
    indukFormMethod.value = 'PATCH';
    indukModalTitle.textContent = 'Edit Data Induk';
    submitButton.textContent = 'Simpan Perubahan';
    codeInput.value = button.dataset.code || '';
    nameInput.value = button.dataset.name;
    organizationInput.value = button.dataset.organizationId;
    categoryInput.value = button.dataset.categoryId || '';
    document.getElementById('induk-access').value = button.dataset.accessLevel;
    typeSelect.value = button.dataset.type;
    selectedDefaultRegion = button.dataset.defaultRegion || '';
    regionSelect.value = selectedDefaultRegion;
    columnsInput.value = button.dataset.tableColumns || '';
    metadataRequiredInput.checked = button.dataset.metadataRequired === 'true';
    metadataNotRequiredInput.checked = !metadataRequiredInput.checked;
    attachmentFile.value = '';
    manualValues.name = nameInput.value;
    manualValues.organization = organizationInput.value;
    manualValues.category = categoryInput.value;
    const assignedOrganizationIds = (button.dataset.assignedOrganizationIds || '').split(',');
    Array.from(assignedOrganizations.options).forEach((option) => {
      option.selected = assignedOrganizationIds.includes(option.value);
    });
    if (button.dataset.accessLevel === 'shared' && assignedOrganizationIds.filter(Boolean).length === 0) {
      assignedOrganizations.querySelector('[data-shared-only]').selected = true;
    }
    resetLookupFields();
    updateAssignedOrganizationsVisibility();
    updateColumnsVisibility();
  };

  const setCreateMode = () => {
    indukForm.reset();
    indukForm.action = "{{ route('admin.data-masters.store') }}";
    indukForm.dataset.mode = 'create';
    indukFormMethod.value = '';
    indukModalTitle.textContent = 'Tambah Data Induk';
    submitButton.textContent = 'Simpan Data Induk';
    metadataRequiredInput.checked = true;
    metadataNotRequiredInput.checked = false;
    selectedDefaultRegion = '';
    regionSelect.value = '';
    manualValues.name = nameInput.value;
    manualValues.organization = organizationInput.value;
    manualValues.category = categoryInput.value;
    resetLookupFields();
    updateAssignedOrganizationsVisibility();
    updateColumnsVisibility();
  };

  const showLookupMessage = (message, state) => {
    codeLookupText.textContent = message;
    codeLookupMessage.className = `induk-code-lookup is-${state}`;
    codeLookupMessage.hidden = false;
  };

  [
    ['name', nameInput],
    ['organization', organizationInput],
    ['category', categoryInput],
  ].forEach(([key, input]) => {
    input.addEventListener('input', () => {
      if (!existingCodeMatched) manualValues[key] = input.value;
    });
    input.addEventListener('change', () => {
      if (!existingCodeMatched) manualValues[key] = input.value;
    });
  });

  codeInput.addEventListener('input', () => {
    if (indukForm.dataset.mode === 'edit') return;

    clearTimeout(lookupTimeout);
    const sequence = ++lookupSequence;
    const code = codeInput.value.trim();

    resetLookupFields();
    if (code === '') return;

    lookupTimeout = setTimeout(async () => {
      try {
        const url = new URL(indukForm.dataset.codeLookupUrl, window.location.origin);
        url.searchParams.set('code', code);
        const response = await fetch(url, {
          headers: { Accept: 'application/json' },
          credentials: 'same-origin',
        });
        if (!response.ok) throw new Error('Pencarian kode gagal.');

        const result = await response.json();
        if (sequence !== lookupSequence || code !== codeInput.value.trim()) return;

        if (!result.found) {
          showLookupMessage('Kode belum ditemukan. Isi detail untuk menambahkan Data Induk baru, lalu buat tugasnya melalui Periode Pengumpulan.', 'missing');
          return;
        }

        existingCodeMatched = true;
        nameInput.value = result.data.name;
        organizationInput.value = String(result.data.organization_id);
        categoryInput.value = result.data.category_id === null ? '' : String(result.data.category_id);
        submitButton.disabled = true;
        showLookupMessage(`Data ditemukan: ${result.data.name} · ${result.data.organization_name} · ${result.data.category_name || 'Tanpa kategori'} · Sumber: ${result.data.source}. Data tidak dibuat ulang dari form ini.`, 'found');
      } catch (error) {
        if (sequence === lookupSequence) {
          showLookupMessage('Pencarian kode gagal. Periksa koneksi lalu coba lagi.', 'error');
        }
      }
    }, 300);
  });

  const accessLevel = document.getElementById('induk-access');
  const assignedField = document.getElementById('induk-assigned-field');
  const assignedOrganizations = document.getElementById('induk-assigned-organizations');
  const assignedLabel = document.getElementById('induk-assigned-label');
  const allOrganizationsOption = assignedOrganizations.querySelector('[data-shared-only]');
  const updateAssignedOrganizationsVisibility = () => {
    const isShared = accessLevel.value === 'shared';
    assignedField.hidden = !isShared;
    assignedOrganizations.required = isShared;
    assignedOrganizations.disabled = !isShared;
    allOrganizationsOption.hidden = !isShared;
    if (!isShared && allOrganizationsOption.selected) {
      allOrganizationsOption.selected = false;
    }
    assignedLabel.textContent = 'OPD penerima akses bagi pakai';
  };
  assignedOrganizations.addEventListener('change', () => {
    if (allOrganizationsOption.selected && assignedOrganizations.selectedOptions.length > 1) {
      Array.from(assignedOrganizations.options).forEach((option) => {
        option.selected = option === allOrganizationsOption;
      });
    } else if (allOrganizationsOption.selected) {
      return;
    } else {
      allOrganizationsOption.selected = false;
    }
  });

  const typeSelect = document.getElementById('induk-type');
  const attachmentNote = document.getElementById('induk-attachment-note');
  const columnsField = document.getElementById('induk-columns-field');
  const columnsInput = document.getElementById('induk-columns');
  const sultengColumnsNote = document.getElementById('induk-sulteng-columns-note');
  const attachmentFileField = document.getElementById('induk-attachment-file-field');
  const attachmentFile = document.getElementById('induk-table-file');
  const updateColumnsVisibility = () => {
    const isIndicatorTable = typeSelect.value === 'indicator_table';
    const isAttachment = typeSelect.value === 'attachment';
    const isSultengTable = isIndicatorTable && selectedDefaultRegion === 'Sulawesi Tengah';
    columnsField.hidden = !isIndicatorTable || isSultengTable;
    columnsInput.disabled = !isIndicatorTable || isSultengTable;
    sultengColumnsNote.hidden = !isSultengTable;
    attachmentFileField.hidden = !isAttachment;
    attachmentFile.disabled = !isAttachment;
    attachmentNote.hidden = !isAttachment;
  };

  document.getElementById('add-induk').addEventListener('click', () => {
    setCreateMode();
    indukModal.showModal();
  });
  document.querySelectorAll('[data-edit-data-master]').forEach((button) => {
    button.addEventListener('click', () => {
      setEditMode(button);
      indukModal.showModal();
    });
  });
  document.querySelectorAll('[data-delete-data-master]').forEach((form) => {
    form.addEventListener('submit', (event) => {
      if (!window.confirm('Hapus data induk ini? Data yang sudah memiliki periode pengumpulan tidak dapat dihapus.')) {
        event.preventDefault();
      }
    });
  });
  accessLevel.addEventListener('change', updateAssignedOrganizationsVisibility);
  updateAssignedOrganizationsVisibility();
  typeSelect.addEventListener('change', updateColumnsVisibility);
  regionSelect.addEventListener('change', () => {
    selectedDefaultRegion = regionSelect.value;
    updateColumnsVisibility();
  });
  updateColumnsVisibility();
  document.querySelectorAll('[data-close-modal]').forEach((button) => {
    button.addEventListener('click', () => indukModal.close());
  });
  indukModal.addEventListener('click', (event) => {
    if (event.target === indukModal) indukModal.close();
  });
  @if ($errors->any())
    @if (session('editing_data_master_id'))
      const editingDataMasterButton = document.querySelector('[data-id="{{ session('editing_data_master_id') }}"]');
      if (editingDataMasterButton) {
        setEditMode(editingDataMasterButton);
        const oldValues = @json(old());
        ['code', 'name', 'organization_id', 'category_id', 'access_level', 'type', 'default_region', 'table_columns']
          .forEach((name) => {
            if (Object.prototype.hasOwnProperty.call(oldValues, name)) {
              indukForm.elements.namedItem(name).value = oldValues[name];
            }
          });
        const oldAssignedOrganizationIds = @json(old('assigned_organization_ids', [])).map(String);
        Array.from(assignedOrganizations.options).forEach((option) => {
          option.selected = oldAssignedOrganizationIds.includes(option.value);
        });
        metadataRequiredInput.checked = @json(old('metadata_required', '0')) === '1';
        metadataNotRequiredInput.checked = !metadataRequiredInput.checked;
        manualValues.name = nameInput.value;
        manualValues.organization = organizationInput.value;
        manualValues.category = categoryInput.value;
        updateAssignedOrganizationsVisibility();
        updateColumnsVisibility();
        indukModal.showModal();
      }
    @else
      indukModal.showModal();
    @endif
  @endif
</script>
@endsection
