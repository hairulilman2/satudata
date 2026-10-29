@extends('layouts.app')

@section('title', $title . ' — Satu Data Sulteng')

@section('styles')
@include('admin.partials.styles')
@endsection

@section('content')
<div class="admin-shell">
  @include('operator.partials.navigation', ['activePage' => $activePage])
  <div class="admin-main">
    @include('operator.partials.topbar', ['title' => $title])
  </div>
</div>
@endsection
