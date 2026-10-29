@extends('layouts.app')

@section('title', 'Data Kategori — Satu Data Sulteng')

@section('styles')
@include('admin.partials.styles')
<style>
:root {
  --page-bg: #edf3f6;
  --card-bg: rgba(255, 255, 255, 0.52);
  --panel-border: #dde5ee;
  --line: #dfe7ef;
  --text: #1f2937;
  --muted: #6b7280;
  --btn-blue: #1e67e8;
  --header-blue: #0f6ef7;
}

* { box-sizing: border-box; }

html, body {
  margin: 0;
  min-height: 100vh;
  background: var(--page-bg);
  color: var(--text);
  font-family: Inter, "Segoe UI", sans-serif;
}

body {
  min-height: 100vh;
}

.page-wrap {
  min-height: 100vh;
  background: var(--page-bg);
}

.topbar {
  height: 72px;
  padding: 0 28px 0 30px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  border-bottom: 1px solid rgba(148, 163, 184, 0.24);
  background: rgba(255, 255, 255, 0.12);
}

.page-title {
  font-size: 18px;
  line-height: 1.2;
  font-weight: 600;
  color: #1d2733;
}

.user-box {
  display: flex;
  align-items: center;
  gap: 12px;
}

.user-pill {
  display: flex;
  align-items: center;
  gap: 12px;
  color: #1f2937;
}

.user-copy {
  text-align: right;
  line-height: 1.15;
}

.user-copy strong {
  display: block;
  font-size: 14px;
  font-weight: 700;
}

.user-copy span {
  display: block;
  margin-top: 2px;
  font-size: 11px;
  color: var(--muted);
  text-transform: lowercase;
}

.user-chevron {
  width: 15px;
  height: 15px;
  color: #667085;
}

.category-shell {
  width: min(100% - 32px, 1280px);
  margin: 28px auto 0;
  background: var(--card-bg);
  border: 1px solid var(--panel-border);
  border-radius: 12px;
  box-shadow: inset 0 0 0 1px rgba(255, 255, 255, 0.25);
}

.category-toolbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 18px;
  padding: 22px 24px 18px;
}

.category-toolbar h1 {
  margin: 0;
  font-size: 19px;
  line-height: 1.2;
  font-weight: 700;
  color: #1f2937;
}

.category-total {
  margin-top: 8px;
  color: var(--muted);
  font-size: 12px;
}

.category-actions {
  display: flex;
  align-items: center;
  gap: 12px;
}

.category-search {
  width: 240px;
  height: 40px;
  padding: 0 14px;
  border: 1px solid var(--line);
  border-radius: 8px;
  background: #fff;
  color: var(--text);
  font: inherit;
  font-size: 12px;
}

.category-search::placeholder {
  color: #9aa5b1;
}

.category-search:focus {
  outline: none;
  border-color: #a7c0ff;
  box-shadow: 0 0 0 3px rgba(30, 103, 232, 0.08);
}

.category-button {
  border: none;
  border-radius: 8px;
  background: var(--btn-blue);
  color: #fff;
  height: 40px;
  padding: 0 18px;
  font: inherit;
  font-weight: 600;
  font-size: 13px;
  cursor: pointer;
  box-shadow: 0 4px 8px rgba(30, 103, 232, 0.18);
}

.category-button:hover {
  background: #175fe2;
}

.category-modal {
  width: min(460px, calc(100% - 28px));
  max-width: none;
  padding: 0;
  border: 1px solid var(--panel-border);
  border-radius: 12px;
  box-shadow: 0 20px 60px rgba(16, 42, 76, 0.2);
}

.category-modal::backdrop {
  background: rgba(16, 42, 76, 0.55);
}

.category-modal-form {
  display: grid;
  gap: 14px;
  padding: 20px;
}

.category-modal-form h2 {
  margin: 0;
  color: #174b9b;
  font-size: 17px;
}

.category-modal-field {
  display: grid;
  gap: 6px;
}

.category-modal-field label {
  color: #344256;
  font-size: 12px;
  font-weight: 600;
}

.category-modal-field input {
  width: 100%;
  height: 38px;
  padding: 0 10px;
  border: 1px solid var(--line);
  border-radius: 7px;
  font: inherit;
  font-size: 12px;
}

.category-code-feedback {
  min-height: 14px;
  color: var(--muted);
  font-size: 11px;
}

.category-code-feedback[data-state="available"] {
  color: #237446;
}

.category-code-feedback[data-state="taken"],
.category-code-feedback[data-state="error"] {
  color: #b42318;
}

.category-modal-actions {
  display: flex;
  justify-content: flex-end;
  gap: 8px;
}

.category-modal-actions button {
  min-height: 36px;
  padding: 0 14px;
  border: 1px solid var(--line);
  border-radius: 7px;
  background: #fff;
  color: #526075;
  font: inherit;
  font-size: 12px;
  cursor: pointer;
}

.category-modal-actions #catSave {
  border-color: var(--btn-blue);
  background: var(--btn-blue);
  color: #fff;
}

.category-table-wrap {
  border-top: 1px solid var(--line);
  background: #fff;
  overflow-x: auto;
  -webkit-overflow-scrolling: touch;
}

.category-table {
  width: 100%;
  min-width: 620px;
  border-collapse: collapse;
}

.category-table thead th {
  text-align: left;
  padding: 14px 22px;
  font-size: 11px;
  font-weight: 700;
  letter-spacing: 0.04em;
  text-transform: uppercase;
  color: #536072;
  background: #eff4fa;
  white-space: nowrap;
}

.category-table thead th.category-actions-head {
  text-align: right;
}

.category-table tbody td {
  padding: 16px 22px;
  border-top: 1px solid var(--line);
  color: #526075;
  font-size: 12px;
  vertical-align: middle;
}

.category-table tbody tr:hover {
  background: #f7fafd;
}

.category-code {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-width: 60px;
  padding: 4px 9px;
  border-radius: 6px;
  background: #eef4fb;
  color: #1f6fe5;
  font-size: 11px;
  font-weight: 700;
  letter-spacing: 0.04em;
}

.category-code.is-empty {
  background: transparent;
  color: #98a3af;
  font-weight: 500;
}

.category-name {
  color: #1f2937;
  font-weight: 600;
}

.category-row-actions {
  text-align: right;
  white-space: nowrap;
}

.category-action {
  min-height: 32px;
  padding: 0 13px;
  border: 1px solid transparent;
  border-radius: 7px;
  font: inherit;
  font-size: 11px;
  font-weight: 600;
  cursor: pointer;
  transition: background 0.15s ease, border-color 0.15s ease;
}

.category-action + .category-action {
  margin-left: 6px;
}

.category-action-edit {
  border-color: #cfe0fb;
  background: #eef5ff;
  color: #1f6fe5;
}

.category-action-edit:hover {
  border-color: #a9c8f7;
  background: #e2eeff;
}

.category-action-delete {
  border-color: #f6d5d3;
  background: #fff3f2;
  color: #b42318;
}

.category-action-delete:hover {
  border-color: #eeb5b1;
  background: #ffe9e7;
}

.category-empty {
  padding: 48px 0 !important;
  text-align: center;
  color: #98a3af;
  font-size: 15px;
}

@media (max-width: 700px) {
  .topbar {
    padding: 0 18px;
  }

  .page-title {
    font-size: 16px;
  }

  .category-shell {
    width: calc(100% - 20px);
    margin-top: 18px;
  }

  .category-toolbar {
    flex-direction: column;
    align-items: stretch;
  }

  .category-actions {
    width: 100%;
  }

  .category-search {
    flex: 1;
    width: 100%;
  }
}
</style>
@endsection

@section('content')
<div class="admin-shell">
  @include('admin.partials.navigation', ['activePage' => 'kategori'])
  <div class="admin-main">
    @include('admin.partials.topbar', ['title' => 'Kategori'])

  <main class="category-shell" aria-label="Data kategori">
    <div class="category-toolbar">
      <div>
        <h1>Data Kategori</h1>
        <div class="category-total">Total kategori: 0</div>
      </div>

      <div class="category-actions">
        <input class="category-search" type="search" name="search" placeholder="Cari kategori..." aria-label="Cari kategori">
        <button class="category-button" type="button" id="add-category">+ Tambah</button>
      </div>
    </div>

    <div class="category-table-wrap">
      <table class="category-table">
        <thead>
          <tr>
            <th scope="col">Kode</th>
            <th scope="col">Nama Kategori</th>
            <th scope="col" class="category-actions-head">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td class="category-empty" colspan="3">Data tidak ditemukan.</td>
          </tr>
        </tbody>
      </table>
    </div>
  </main>
  </div>
</div>
<dialog class="category-modal" id="category-modal" aria-labelledby="catModalTitle">
  <form class="category-modal-form">
    <h2 id="catModalTitle">Tambah Kategori</h2>
    <div class="category-modal-field">
      <label for="catCode">Kode</label>
      <input id="catCode" name="code" type="text" maxlength="50" autocomplete="off" aria-describedby="catCodeFeedback">
      <span class="category-code-feedback" id="catCodeFeedback" role="status" aria-live="polite"></span>
    </div>
    <div class="category-modal-field">
      <label for="catName">Nama Kategori</label>
      <input id="catName" name="name" type="text" maxlength="191" required>
    </div>
    <div class="category-modal-actions">
      <button id="catCancel" type="button">Batal</button>
      <button id="catSave" type="submit">Simpan</button>
    </div>
  </form>
</dialog>
@endsection

@section('scripts')
<script nonce="{{ $cspNonce }}">
(function () {
  const indexUrl = "{{ route('admin.categories.index') }}";
  const storeUrl = "{{ route('admin.categories.store') }}";
  const checkCodeUrl = "{{ route('admin.categories.check-code') }}";
  const tableBody = document.querySelector('.category-table tbody');
  const totalEl = document.querySelector('.category-total');
  const searchInput = document.querySelector('.category-search');
  const addButton = document.getElementById('add-category');
  const modal = document.getElementById('category-modal');
  const modalForm = modal.querySelector('.category-modal-form');
  const codeInput = modal.querySelector('#catCode');
  const codeFeedback = modal.querySelector('#catCodeFeedback');
  const saveButton = modal.querySelector('#catSave');
  let editingId = null;
  let codeCheckTimer = null;
  let codeCheckController = null;

  function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]').getAttribute('content');
  }

  function setLoading(state) {
    if (state) {
      tableBody.innerHTML = '<tr><td class="category-empty" colspan="3">Memuat...</td></tr>';
    }
  }

  async function fetchCategories() {
    setLoading(true);
    const q = encodeURIComponent(searchInput.value || '');
    const res = await fetch(indexUrl + (q ? ('?search=' + q) : ''), { credentials: 'same-origin' });
    if (!res.ok) return showEmpty('Gagal memuat data.');
    const data = await res.json();
    renderTable(data.data, data.total);
  }

  function showEmpty(message = 'Data tidak ditemukan.') {
    totalEl.textContent = 'Total kategori: 0';
    tableBody.innerHTML = `<tr><td class="category-empty" colspan="3">${message}</td></tr>`;
  }

  function renderTable(items, total) {
    totalEl.textContent = 'Total kategori: ' + (total ?? items.length);
    if (!items || items.length === 0) {
      return showEmpty();
    }

    tableBody.innerHTML = items.map(item => `
      <tr data-id="${item.id}">
        <td>${item.code ? `<span class="category-code">${escapeHtml(item.code)}</span>` : '<span class="category-code is-empty">—</span>'}</td>
        <td class="category-name">${escapeHtml(item.name)}</td>
        <td class="category-row-actions">
          <button type="button" class="category-action category-action-edit btn-edit" data-id="${item.id}">Edit</button>
          <button type="button" class="category-action category-action-delete btn-delete" data-id="${item.id}">Hapus</button>
        </td>
      </tr>
    `).join('\n');

    // attach handlers
    document.querySelectorAll('.btn-edit').forEach(btn => btn.addEventListener('click', onEdit));
    document.querySelectorAll('.btn-delete').forEach(btn => btn.addEventListener('click', onDelete));
  }

  function escapeHtml(text) {
    return (text + '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  function onEdit(e) {
    const id = e.currentTarget.dataset.id;
    const row = document.querySelector(`tr[data-id="${id}"]`);
    const name = row.children[1].textContent.trim();
    const code = row.children[0].textContent.trim();
    openModal({ id, name, code: code === '—' ? '' : code });
  }

  function onDelete(e) {
    const id = e.currentTarget.dataset.id;
    if (!confirm('Hapus kategori ini?')) return;
    fetch(indexUrl + '/' + id, {
      method: 'DELETE',
      headers: {
        'X-CSRF-TOKEN': csrfToken(),
        'Accept': 'application/json'
      },
      credentials: 'same-origin'
    }).then(r => {
      if (r.ok) fetchCategories();
      else alert('Gagal menghapus.');
    }).catch(()=> alert('Gagal menghapus.'));
  }

  function openModal(data = null) {
    editingId = data?.id ?? null;
    modal.querySelector('#catModalTitle').textContent = editingId ? 'Edit Kategori' : 'Tambah Kategori';
    codeInput.value = data?.code ?? '';
    modal.querySelector('#catName').value = data?.name ?? '';
    updateCodeAvailability();
    modal.showModal();
  }

  function setCodeFeedback(message, state = '') {
    codeFeedback.textContent = message;
    codeFeedback.dataset.state = state;
    codeInput.setAttribute('aria-invalid', state === 'taken' ? 'true' : 'false');
    saveButton.disabled = state === 'checking' || state === 'taken';
  }

  function updateCodeAvailability() {
    window.clearTimeout(codeCheckTimer);
    codeCheckController?.abort();

    const code = codeInput.value.trim();
    if (!code) {
      setCodeFeedback('');
      return;
    }

    setCodeFeedback('Memeriksa kode...', 'checking');
    codeCheckTimer = window.setTimeout(async () => {
      codeCheckController = new AbortController();
      const params = new URLSearchParams({ code });
      if (editingId) params.set('ignore', editingId);

      try {
        const response = await fetch(checkCodeUrl + '?' + params.toString(), {
          headers: { 'Accept': 'application/json' },
          credentials: 'same-origin',
          signal: codeCheckController.signal
        });
        if (!response.ok) throw new Error('Pemeriksaan kode gagal.');

        const result = await response.json();
        if (codeInput.value.trim() !== code) return;

        setCodeFeedback(
          result.available ? 'Kode tersedia.' : 'Kode ini telah terpakai.',
          result.available ? 'available' : 'taken'
        );
      } catch (error) {
        if (error.name === 'AbortError' || codeInput.value.trim() !== code) return;
        setCodeFeedback('Tidak dapat memeriksa kode. Silakan coba lagi.', 'error');
      }
    }, 250);
  }

  async function onSubmitForm(e) {
    e.preventDefault();
    const code = modal.querySelector('#catCode').value.trim() || null;
    const name = modal.querySelector('#catName').value.trim();
    if (!name) return alert('Nama kategori wajib diisi.');

    const payload = { code, name };
    const url = editingId ? (indexUrl + '/' + editingId) : storeUrl;
    const method = editingId ? 'PUT' : 'POST';

    try {
      const res = await fetch(url, {
        method,
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': csrfToken(),
          'Accept': 'application/json'
        },
        credentials: 'same-origin',
        body: JSON.stringify(payload)
      });

      if (res.ok) {
        modal.close();
        modalForm.reset();
        fetchCategories();
      } else {
        const error = await res.json();
        alert(error.message || Object.values(error.errors || {}).flat().join('\n') || 'Gagal menyimpan kategori.');
      }
    } catch (err) {
      alert('Gagal menyimpan kategori. Periksa koneksi lalu coba lagi.');
    }
  }

  // wire search and add
  searchInput.addEventListener('input', function () { fetchCategories(); });
  addButton.addEventListener('click', () => openModal());
  codeInput.addEventListener('input', updateCodeAvailability);
  modal.querySelector('#catCancel').addEventListener('click', () => modal.close());
  modal.addEventListener('click', (event) => {
    if (event.target === modal) modal.close();
  });
  modalForm.addEventListener('submit', onSubmitForm);

  // initial load
  fetchCategories();
})();
</script>
@endsection
