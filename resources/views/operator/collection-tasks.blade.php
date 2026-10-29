@extends('layouts.app')

@section('title', 'Tugas Pengumpulan — Satu Data Sulteng')

@section('styles')
@include('admin.partials.styles')
<style>
.operator-tasks{width:min(100% - 48px,1280px);margin:28px auto;background:#fff;border:1px solid #e3eaf2;border-radius:10px;overflow:hidden;}
.operator-tasks-heading{padding:22px 24px;}
.operator-tasks-heading h1{margin:0;color:#1f2937;font-size:19px;}
.operator-tasks-heading p{margin:5px 0 0;color:#718096;font-size:12px;}
.operator-task-table-wrap{overflow-x:auto;border-top:1px solid #e3eaf2;}
.operator-task-table{width:100%;border-collapse:collapse;}
.operator-task-table th{padding:13px 15px;background:#eff4fa;color:#536072;font-size:11px;text-align:left;white-space:nowrap;}
.operator-task-table td{padding:18px 15px;border-top:1px solid #e3eaf2;color:#526075;font-size:12px;}
.operator-task-empty{text-align:center!important;padding:54px 15px!important;color:#8a96a5!important;}
.operator-task-status{display:inline-block;padding:5px 10px;border-radius:999px;background:#e8f0fe;color:#1c5cf0;font-size:10px;font-weight:600;white-space:nowrap;}
.operator-task-expired{display:block;margin-top:5px;color:#ad2929;font-size:10px;font-weight:600;}
.operator-task-action{color:#1268ee;font-size:11px;font-weight:600;text-decoration:none;white-space:nowrap;}
.operator-task-action:hover{text-decoration:underline;}
@media(max-width:760px){.operator-tasks{width:calc(100% - 24px);margin:18px auto;}.operator-task-table{min-width:760px;}}
</style>
@endsection

@section('content')
<div class="admin-shell">
  @include('operator.partials.navigation', ['activePage' => $activePage])
  <div class="admin-main">
    @include('operator.partials.topbar', ['title' => 'Tugas Pengumpulan'])
    <main class="operator-tasks" aria-label="Tugas Pengumpulan">
      <div class="operator-tasks-heading">
        <h1>Tugas Pengumpulan</h1>
        <p>Daftar lembar tugas yang diterbitkan untuk perangkat daerah Anda.</p>
      </div>
      <div class="operator-task-table-wrap">
        <table class="operator-task-table">
          <thead>
            <tr>
              <th scope="col">Kode</th>
              <th scope="col">Data</th>
              <th scope="col">Periode</th>
              <th scope="col">Batas Akhir</th>
              <th scope="col">Status</th>
              <th scope="col">Aksi</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($tasks as $task)
              <tr>
                <td>{{ $task->collectionPeriod->dataMaster->code ?: '—' }}</td>
                <td>{{ $task->collectionPeriod->dataMaster->name }}</td>
                <td>{{ $task->collectionPeriod->name }}</td>
                <td>
                  {{ $task->deadline()->translatedFormat('d M Y, H:i') }}
                  @if ($task->hasPassedDeadline() && (!$task->submission || $task->submission->needsRevision()))
                    <span class="operator-task-expired">Waktu Habis</span>
                  @endif
                </td>
                <td>
                  <span class="operator-task-status">{{ $task->isLocked() ? 'Terkunci' : ($task->submission?->statusLabel() ?? ($task->needsRevision() ? 'Perlu Revisi' : ($task->status === 'assigned' ? 'Menunggu Pengisian' : $task->status))) }}</span>
                </td>
                <td><a class="operator-task-action" href="{{ route('operator.data-statistics.index') }}">Buka Data Statistik</a></td>
              </tr>
            @empty
              <tr>
                <td class="operator-task-empty" colspan="6">Belum ada tugas pengumpulan untuk OPD Anda.</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
      <div style="padding:16px 20px">{{ $tasks->links() }}</div>
    </main>
  </div>
</div>
@endsection
