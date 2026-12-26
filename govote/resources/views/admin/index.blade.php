@extends('layouts.app')
@section('title', 'Administration')
@section('content')
<div class="wrap">
  <div class="page-head">
    <div><div class="eyebrow">System administration</div><h1>Platform overview</h1><p>Manage users, schools and monitor platform activity.</p></div>
  </div>
  <div class="grid g4 mb-3">
    <div class="stat"><div class="label">Users</div><div class="value">{{ $stats['users'] }}</div></div>
    <div class="stat"><div class="label">Schools</div><div class="value">{{ $stats['schools'] }}</div></div>
    <div class="stat"><div class="label">Elections</div><div class="value">{{ $stats['elections'] }}</div></div>
    <div class="stat"><div class="label">Ballots cast</div><div class="value">{{ number_format($stats['votes']) }}</div></div>
  </div>

  <div class="card mb-3">
    <div class="card-head"><h2>Users</h2></div>
    <div class="card-body table-wrap">
      <table>
        <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Schools</th><th>Status</th><th></th></tr></thead>
        <tbody>
        @foreach($users as $u)
          <tr>
            <td><strong>{{ $u->name }}</strong></td>
            <td class="small">{{ $u->email }}</td>
            <td><span class="badge badge-{{ $u->role === 'admin' ? 'amber' : 'draft' }}">{{ ucfirst($u->role) }}</span></td>
            <td>{{ $u->owned_schools_count }}</td>
            <td>@if($u->is_active)<span class="badge badge-open">Active</span>@else<span class="badge badge-red">Disabled</span>@endif</td>
            <td>
              <div class="flex" style="gap:4px;justify-content:flex-end">
                <form method="POST" action="{{ route('admin.users.role', $u) }}">@csrf<input type="hidden" name="role" value="{{ $u->role === 'admin' ? 'officer' : 'admin' }}"><button class="btn btn-sm btn-ghost">{{ $u->role === 'admin' ? 'Make officer' : 'Make admin' }}</button></form>
                <form method="POST" action="{{ route('admin.users.toggle', $u) }}">@csrf<button class="btn btn-sm btn-ghost">{{ $u->is_active ? 'Disable' : 'Enable' }}</button></form>
              </div>
            </td>
          </tr>
        @endforeach
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <div class="card-head"><h2>Recent platform activity</h2></div>
    <div class="card-body">
      @forelse($audit as $log)
        <div class="list-row" style="padding:10px 0"><div class="grow"><div class="title" style="font-size:13.5px">{{ $log->detail ?: $log->action }}</div><div class="sub">{{ $log->user?->name ?? 'System' }} · {{ $log->school?->name ?? '—' }} · {{ $log->created_at->format('M j, Y H:i') }}</div></div></div>
      @empty
        <p class="small muted">No activity yet.</p>
      @endforelse
    </div>
  </div>
</div>
@endsection
