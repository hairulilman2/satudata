@extends('layouts.app')

@section('title', 'Log Aktivitas — Satu Data Sulteng')

@section('styles')
@include('admin.partials.styles')
<style>
.activity-log-page{width:min(100% - 48px,1280px);margin:28px auto;background:#fff;border:1px solid #e3eaf2;border-radius:10px;overflow:hidden;}
.activity-log-heading{padding:20px 22px;border-bottom:1px solid #e3eaf2;}
.activity-log-heading h1{margin:0;color:#1f2937;font-size:18px;font-weight:600;}
.activity-log-heading p{margin:5px 0 0;color:#718096;font-size:11px;}
.activity-log-table-wrap{overflow-x:auto;}
.activity-log-table{width:100%;border-collapse:collapse;}
.activity-log-table th{padding:12px 14px;background:#eff4fa;color:#536072;font-size:11px;text-align:left;white-space:nowrap;}
.activity-log-table td{padding:13px 14px;border-top:1px solid #e3eaf2;color:#526075;font-size:11px;vertical-align:top;}
.activity-log-time{min-width:145px;white-space:nowrap;}
.activity-log-table td strong,.activity-log-role,.activity-log-organization{display:block;}
.activity-log-table td strong{color:#344256;font-weight:600;}
.activity-log-role,.activity-log-organization{margin-top:4px;color:#8793a2;font-size:10px;}
.activity-log-action{display:inline-block;padding:4px 8px;border-radius:999px;background:#e8f0fe;color:#1c5cf0;font-size:10px;font-weight:600;}
.activity-log-details{max-width:540px;line-height:1.55;}
.activity-log-empty{padding:44px 14px!important;color:#8a96a5!important;text-align:center;}
.activity-log-pagination{padding:14px 18px;}
@media(max-width:760px){.activity-log-page{width:calc(100% - 24px);margin:18px auto;}.activity-log-table{min-width:720px;}}
</style>
@endsection

@section('content')
<div class="admin-shell">
  @include('admin.partials.navigation', ['activePage' => $activePage])
  <div class="admin-main">
    @include('admin.partials.topbar', ['title' => $title])
    <main class="activity-log-page" aria-label="Log Aktivitas administrator">
      <div class="activity-log-heading">
        <h1>LOG AKTIVITAS</h1>
        <p>Jejak aktivitas sistem dari administrator dan seluruh OPD.</p>
      </div>
      @include('shared.activity-log-table', [
        'showOrganization' => true,
        'emptyMessage' => 'Belum ada aktivitas yang tercatat.',
      ])
    </main>
  </div>
</div>
@endsection
