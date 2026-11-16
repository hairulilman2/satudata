@extends('layouts.app')

@section('title', 'Perangkat Daerah — Satu Data Sulteng')

@section('styles')
<style>
:root{--org-ink:#202124;--org-muted:#7a7a7a;--org-line:#e8e8e8;--org-blue:#4169f5;--org-bg:#f4f4f4;}
*{box-sizing:border-box;}
body{min-height:100vh;margin:0;background:var(--org-bg);color:var(--org-ink);font-family:Inter,"Segoe UI",sans-serif;}
.admin-shell{min-height:100vh;display:grid;grid-template-columns:240px minmax(0,1fr);}
.admin-sidebar{position:sticky;top:0;height:100vh;padding:20px 12px 14px;background:#102a4c;color:#e5edf8;display:flex;flex-direction:column;}
.admin-brand{display:block;padding:0 8px 22px;border-bottom:1px solid rgba(255,255,255,.08);text-decoration:none;}
.admin-brand strong{display:block;color:#7db5ff;font-size:19px;letter-spacing:.04em;}
.admin-brand span{display:block;margin-top:3px;color:#8190a8;font-size:11px;}
.admin-brand small{display:block;margin-top:16px;color:#60708a;font-size:9px;font-weight:700;text-transform:uppercase;}
.admin-nav{padding-top:0;}
.admin-nav-label{margin:0 12px 11px;color:#7488a8;font-size:9px;font-weight:700;text-transform:uppercase;}
.admin-nav-group+.admin-nav-group{margin-top:21px;}
.admin-nav a,.admin-nav-item{display:flex;align-items:center;gap:10px;min-height:40px;margin:2px 0;padding:0 16px;border-radius:5px;color:#b2c1d6;font-size:13px;text-decoration:none;}
.admin-nav button.admin-nav-item{width:100%;border:0;background:transparent;text-align:left;font:inherit;cursor:pointer;}
.admin-nav a:hover,.admin-nav a:focus-visible,.admin-nav a[aria-current=page],.admin-nav button:hover,.admin-nav button:focus-visible,.admin-nav button[aria-pressed=true]{background:transparent;color:#7db5ff;text-decoration:underline;text-decoration-color:#7db5ff;text-decoration-thickness:2px;text-underline-offset:5px;}
.admin-nav-icon{width:16px;height:16px;flex:none;}
.admin-nav-item{color:#b2c1d6;}
.admin-side-footer{margin-top:auto;padding:12px 8px 0;border-top:1px solid rgba(255,255,255,.08);color:#7888a2;font-size:10px;text-align:center;}
.admin-main{min-width:0;}
.admin-topbar{height:66px;padding:0 24px;background:#fff;border-bottom:1px solid #e3eaf2;display:flex;align-items:center;justify-content:space-between;gap:16px;}
.admin-topbar-title{color:#4d5c72;font-size:14px;font-weight:600;}
.admin-user{display:flex;align-items:center;gap:12px;}
.admin-profile-menu{position:relative;}
.admin-profile-menu summary{display:flex;align-items:center;gap:12px;list-style:none;cursor:pointer;}
.admin-profile-menu summary::-webkit-details-marker{display:none;}
.admin-user-copy{text-align:right;}.admin-user-copy strong,.admin-user-copy span{display:block;}.admin-user-copy strong{font-size:12px;font-weight:600;}.admin-user-copy span{margin-top:3px;color:#718096;font-size:10px;}
.admin-profile-chevron{width:14px;height:14px;color:#64748b;transition:transform .15s;}.admin-profile-menu[open] .admin-profile-chevron{transform:rotate(180deg);}
.admin-profile-popover{position:absolute;top:calc(100% + 12px);right:-8px;z-index:40;width:192px;padding:6px 0;border:1px solid #e5e7eb;border-radius:8px;background:#fff;box-shadow:0 8px 20px rgba(16,24,40,.14);}
.admin-profile-popover a,.admin-profile-popover button{display:block;width:100%;padding:10px 14px;border:0;background:transparent;color:#526075;text-align:left;text-decoration:none;font:inherit;font-size:12px;cursor:pointer;}
.admin-profile-popover a:hover,.admin-profile-popover button:hover{background:#f5f7fa;color:#1f2937;}
.org-main{width:min(100% - 40px,1180px);margin:0 auto;padding:10px 0 32px;}
.org-heading{min-height:59px;margin-bottom:13px;padding:12px 19px;border-radius:8px;background:#fff;display:flex;align-items:center;justify-content:space-between;gap:16px;}
.org-heading h1{margin:0;font-size:14px;font-weight:600;}.org-heading p{margin:3px 0 0;color:var(--org-muted);font-size:9px;}
.org-add{height:29px;padding:0 11px;border:0;border-radius:6px;background:var(--org-blue);color:#fff;display:inline-flex;align-items:center;gap:5px;font:inherit;font-size:10px;cursor:pointer;}.org-add:hover{background:#3154dc;}.org-add svg{width:12px;height:12px;}
.org-status{margin:0 0 10px;padding:10px 13px;border:1px solid #b7e2cf;border-radius:6px;background:#effaf4;color:#176b46;font-size:12px;}
.org-table-wrap{overflow-x:auto;border-radius:4px;background:#fff;}.org-table{width:100%;border-collapse:collapse;text-align:left;white-space:nowrap;}.org-table th{height:34px;padding:0 16px;background:#edf3ff;color:#252b38;font-size:9px;font-weight:700;}.org-table td{height:33px;padding:0 16px;border-bottom:1px solid #ededed;color:#777;font-size:10px;}.org-table tr:last-child td{border-bottom:0;}.org-table th:first-child,.org-table td:first-child{width:12%;padding-left:30px;}.org-table th:last-child,.org-table td:last-child{width:130px;text-align:center;}
.org-actions{display:flex;align-items:center;justify-content:center;gap:8px;}.org-actions form{margin:0;}.org-actions .admin-action-button{display:inline-flex;align-items:center;justify-content:center;min-height:32px;padding:0 10px;border:1px solid;border-radius:7px;background:#fff;font:inherit;font-size:11px;font-weight:600;line-height:1;text-decoration:none;white-space:nowrap;cursor:pointer;transition:background .15s ease,border-color .15s ease;}.org-actions .admin-action-edit{border-color:#cfe0fb;background:#eef5ff;color:#1f6fe5;}.org-actions .admin-action-edit:hover{border-color:#a9c8f7;background:#e2eeff;}.org-actions .admin-action-delete{border-color:#f6d5d3;background:#fff3f2;color:#b42318;}.org-actions .admin-action-delete:hover{border-color:#eeb5b1;background:#ffe9e7;}.org-actions .admin-action-button:focus-visible{outline:2px solid #2864e8;outline-offset:2px;}.org-empty{text-align:center!important;padding:26px!important;color:#858585!important;}
.org-pagination{padding:12px 16px;background:#fff;}
.org-modal{width:min(calc(100% - 32px),360px);max-height:calc(100% - 32px);overflow-y:auto;padding:0;border:0;border-radius:23px;background:#fff;color:var(--org-ink);box-shadow:0 18px 55px rgba(20,30,50,.22);}.org-modal::backdrop{background:rgba(28,35,48,.42);}.org-modal-header{min-height:43px;padding:10px 18px;background:var(--org-blue);display:flex;align-items:center;justify-content:space-between;}.org-modal-header h2{margin:0;color:#fff;font-size:13px;font-weight:600;}.org-modal-close{width:25px;height:25px;padding:0;border:0;background:transparent;color:#fff;font-size:25px;line-height:1;cursor:pointer;}.org-modal-close:hover{color:#dbe5ff;}.org-form{padding:14px 24px 18px;}.org-field{margin-bottom:9px;}.org-field label{display:block;margin-bottom:4px;color:#657084;font-size:10px;font-weight:500;}.org-field input{width:100%;height:34px;padding:0 10px;border:1px solid transparent;border-radius:6px;background:#e8e8e8;color:var(--org-ink);font:inherit;font-size:12px;}.org-field input:focus{outline:2px solid #9db3ff;outline-offset:1px;border-color:#6684ff;background:#fff;}.org-error{margin:4px 0 0;color:#c43d49;font-size:10px;}.org-form-actions{display:flex;justify-content:stretch;padding-top:5px;}.org-save{width:100%;height:34px;padding:0 13px;border:0;border-radius:999px;background:var(--org-blue);color:#fff;font:inherit;font-size:11px;cursor:pointer;}.org-save:hover{background:#3154dc;}
@media(max-width:760px){.admin-shell{grid-template-columns:1fr;}.admin-sidebar{position:static;height:auto;padding:14px 12px 10px;}.admin-brand{padding-bottom:12px;}.admin-brand small,.admin-side-footer{display:none;}.admin-nav{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:4px;overflow:visible;padding-top:10px;}.admin-nav-group{display:contents;}.admin-nav-label{display:none;}.admin-nav a,.admin-nav-item{min-width:0;min-height:44px;margin:0;padding:8px 10px;border-radius:8px;background:rgba(255,255,255,.04);font-size:12px;line-height:1.3;white-space:normal;}.admin-nav a[aria-current=page]{background:#1b3a64;color:#fff;text-decoration:none;}.admin-topbar{position:sticky;top:0;z-index:20;height:56px;padding:0 16px;}.admin-topbar-title{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}.admin-profile-menu summary{min-height:44px;gap:6px;}.admin-user-copy{max-width:42vw;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}.admin-user-copy strong,.admin-user-copy span{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}.admin-profile-chevron{flex:none;}.org-main{padding-top:10px;}}
@media(max-width:600px){.org-main{width:calc(100% - 24px);}.org-heading{padding:11px 13px;}.org-table th,.org-table td{padding-right:12px;padding-left:12px;}.org-table th:first-child,.org-table td:first-child{padding-left:15px;}}
@media(max-width:420px){.admin-topbar{padding:0 12px;}.admin-topbar-title{font-size:12px;}.org-main{width:calc(100% - 20px);}}
</style>
@endsection

@section('content')
<div class="admin-shell">
  @include('admin.partials.navigation', ['activePage' => null])

  <div class="admin-main">
    @include('admin.partials.topbar', ['title' => 'Perangkat Daerah'])
<main class="org-main">
  <section class="org-heading" aria-labelledby="org-title">
    <div><h1 id="org-title">PERANGKAT DAERAH</h1><p>Pengelolaan data OPD SATUDATA</p></div>
    <button class="org-add" type="button" id="addOrganization">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
      Tambah
    </button>
  </section>

  @if (session('status'))
    <p class="org-status" role="status">{{ session('status') }}</p>
  @endif

  <div class="org-table-wrap">
    <table class="org-table">
      <thead><tr><th scope="col">Kode</th><th scope="col">nama opd</th><th scope="col">Alias</th><th scope="col">Aksi</th></tr></thead>
      <tbody>
        @forelse ($organizations as $organization)
          <tr>
            <td>{{ $organization->code ?: '—' }}</td>
            <td>{{ $organization->name ?: 'OPD ' . $organization->getKey() }}</td>
            <td>{{ $organization->alias }}</td>
            <td>
              <div class="org-actions">
                <button class="admin-action-button admin-action-edit" type="button" data-edit-organization data-organization-id="{{ $organization->getKey() }}" data-code="{{ $organization->code }}" data-name="{{ $organization->name }}" data-alias="{{ $organization->alias }}" data-update-url="{{ route('admin.organizations.update', $organization) }}" aria-label="Edit {{ $organization->name ?: 'OPD ' . $organization->getKey() }}" title="Edit">
                  Edit
                </button>
                <form method="POST" action="{{ route('admin.organizations.destroy', $organization) }}" onsubmit="return confirm('Hapus perangkat daerah ini?')">
                  @csrf
                  @method('DELETE')
                  <button class="admin-action-button admin-action-delete" type="submit" aria-label="Hapus {{ $organization->name ?: 'OPD ' . $organization->getKey() }}" title="Hapus">
                    Hapus
                  </button>
                </form>
              </div>
            </td>
          </tr>
        @empty
          <tr><td class="org-empty" colspan="4">Belum ada data perangkat daerah.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  @if ($organizations->hasPages())
    <div class="org-pagination">{{ $organizations->links() }}</div>
  @endif
</main>

<dialog class="org-modal" id="organizationModal" aria-labelledby="organizationModalTitle">
  <div class="org-modal-header">
    <h2 id="organizationModalTitle">Tambah Perangkat Daerah</h2>
    <button class="org-modal-close" type="button" data-close-modal aria-label="Tutup">&times;</button>
  </div>
  <form class="org-form" id="organizationForm" method="POST" action="{{ route('admin.organizations.store') }}" data-store-url="{{ route('admin.organizations.store') }}">
    @csrf
    <input type="hidden" name="_method" id="organizationMethod" value="PUT" disabled>
    <input type="hidden" name="organization_id" id="organizationId" value="{{ old('organization_id') }}">
    <div class="org-field">
      <label for="organizationCode">Kode</label>
      <input id="organizationCode" name="code" value="{{ old('code') }}" maxlength="20" required>
      @error('code')<p class="org-error">{{ $message }}</p>@enderror
    </div>
    <div class="org-field">
      <label for="organizationName">Nama opd</label>
      <input id="organizationName" name="name" value="{{ old('name') }}" maxlength="255" required style="text-transform: uppercase;">
      @error('name')<p class="org-error">{{ $message }}</p>@enderror
    </div>
    <div class="org-field">
      <label for="organizationAlias">Alias</label>
      <input id="organizationAlias" name="alias" value="{{ old('alias') }}" maxlength="100" style="text-transform: uppercase;">
      @error('alias')<p class="org-error">{{ $message }}</p>@enderror
    </div>
    <div class="org-form-actions">
      <button class="org-save" type="submit">Simpan</button>
    </div>
  </form>
</dialog>
  </div>
</div>
@endsection

@section('scripts')
<script nonce="{{ $cspNonce }}">
const organizationModal = document.getElementById('organizationModal');
const organizationForm = document.getElementById('organizationForm');
const organizationMethod = document.getElementById('organizationMethod');
const organizationId = document.getElementById('organizationId');
const organizationFields = {
  code: document.getElementById('organizationCode'),
  name: document.getElementById('organizationName'),
  alias: document.getElementById('organizationAlias'),
};

function uppercaseInputValue(value) {
  return value === null || value === undefined ? '' : String(value).toUpperCase();
}

function bindUppercaseInput(field) {
  field.addEventListener('input', (event) => {
    event.target.value = uppercaseInputValue(event.target.value);
  });
}

['name', 'alias'].forEach((fieldName) => bindUppercaseInput(organizationFields[fieldName]));

function openOrganizationForm(button = null, preserveInput = false) {
  const editing = button !== null;
  document.getElementById('organizationModalTitle').textContent = editing ? 'Ubah Perangkat Daerah' : 'Tambah Perangkat Daerah';
  organizationForm.action = editing ? button.dataset.updateUrl : organizationForm.dataset.storeUrl;
  organizationMethod.disabled = !editing;
  organizationId.value = editing ? button.dataset.organizationId : '';

  if (!preserveInput) {
    for (const field of Object.keys(organizationFields)) {
      const value = editing ? button.dataset[field] : '';
      organizationFields[field].value = field === 'name' || field === 'alias' ? uppercaseInputValue(value) : value;
    }
  }

  organizationModal.showModal();
}

document.getElementById('addOrganization').addEventListener('click', () => openOrganizationForm());
document.querySelectorAll('[data-edit-organization]').forEach((button) => {
  button.addEventListener('click', () => openOrganizationForm(button));
});
document.querySelectorAll('[data-close-modal]').forEach((button) => {
  button.addEventListener('click', () => organizationModal.close());
});

if (@json($errors->any())) {
  const previousId = organizationId.value;
  const editButton = [...document.querySelectorAll('[data-edit-organization]')]
    .find((button) => button.dataset.organizationId === previousId);
  openOrganizationForm(editButton, true);
}
</script>
@endsection