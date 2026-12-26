@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
<div class="wrap">
  <div class="page-head">
    <div>
      <div class="eyebrow">Election officer dashboard</div>
      <h1>Welcome, {{ auth()->user()->name }}</h1>
      <p>Manage your schools, elections and voting activity from one place.</p>
    </div>
    <div class="actions">
      <button class="btn btn-primary" onclick="document.getElementById('new-school').showModal()">+ New school</button>
    </div>
  </div>

  <div class="grid g4 mb-3">
    <div class="stat"><div class="label">Schools</div><div class="value">{{ $stats['schools'] }}</div></div>
    <div class="stat"><div class="label">Elections</div><div class="value">{{ $stats['elections'] }}</div><div class="sub">{{ $stats['open'] }} open now</div></div>
    <div class="stat"><div class="label">Registered voters</div><div class="value">{{ number_format($stats['voters']) }}</div></div>
    <div class="stat"><div class="label">Ballots cast</div><div class="value">{{ number_format($stats['ballots']) }}</div></div>
  </div>

  <div class="grid" style="grid-template-columns:1.6fr 1fr;gap:20px">
    <div>
      <div class="card mb-3">
        <div class="card-head"><h2>Your schools</h2><span class="small muted">{{ $schools->count() }} total</span></div>
        <div class="card-body">
          @forelse($schools as $school)
            <div class="list-row">
              <div class="school-badge">{{ $school->initials() }}</div>
              <div class="grow">
                <div class="title"><a href="{{ route('schools.show', $school) }}">{{ $school->name }}</a></div>
                <div class="sub">{{ $school->elections_count }} election{{ $school->elections_count === 1 ? '' : 's' }} · {{ $school->region ?: 'No region set' }}</div>
              </div>
              <a href="{{ route('schools.show', $school) }}" class="btn btn-sm btn-ghost">Open</a>
            </div>
          @empty
            <div class="empty"><div class="icon">🏫</div><h3>No schools yet</h3><p>Create your first school to start setting up elections.</p><button class="btn btn-primary" onclick="document.getElementById('new-school').showModal()">+ New school</button></div>
          @endforelse
        </div>
      </div>

      <div class="card">
        <div class="card-head"><h2>Recent elections</h2></div>
        <div class="card-body">
          @forelse($elections->take(6) as $election)
            <div class="list-row">
              <div class="grow">
                <div class="title"><a href="{{ route('elections.show', $election) }}">{{ $election->title }}</a></div>
                <div class="sub">{{ $election->school->name }} · {{ $election->created_at->format('M j, Y') }}</div>
              </div>
              @php $st = $election->effectiveStatus(); @endphp
              <span class="badge badge-{{ $st }}"><span class="dot"></span> {{ ucfirst($st) }}</span>
            </div>
          @empty
            <div class="empty"><div class="icon">🗳️</div><h3>No elections yet</h3><p>Open a school and create an election to get started.</p></div>
          @endforelse
        </div>
      </div>
    </div>

    <div>
      <div class="card">
        <div class="card-head"><h2>Recent activity</h2></div>
        <div class="card-body">
          @forelse($recentActivity as $log)
            <div class="list-row" style="padding:10px 0">
              <div class="grow">
                <div class="title" style="font-size:13.5px">{{ $log->detail ?: $log->action }}</div>
                <div class="sub">{{ $log->user?->name ?? 'System' }} · {{ $log->created_at->diffForHumans() }}</div>
              </div>
            </div>
          @empty
            <div class="empty" style="padding:24px"><p class="small">No activity yet.</p></div>
          @endforelse
        </div>
      </div>
    </div>
  </div>
</div>

<dialog id="new-school" class="card" style="max-width:480px;width:92%;padding:0;border:none">
  <form method="POST" action="{{ route('schools.store') }}">
    @csrf
    <div class="card-head"><h2>Create a school</h2><button type="button" class="btn btn-sm btn-ghost" onclick="this.closest('dialog').close()">✕</button></div>
    <div class="card-body">
      <div class="field"><label>School name</label><input type="text" name="name" required placeholder="e.g. Mwanza Secondary School"></div>
      <div class="field-row">
        <div class="field"><label>Region</label><input type="text" name="region" placeholder="e.g. Mwanza"></div>
        <div class="field"><label>Logo initials</label><input type="text" name="logo_text" maxlength="8" placeholder="MSS"></div>
      </div>
      <div class="field"><label>Motto (optional)</label><input type="text" name="motto" placeholder="Knowledge is power"></div>
      <button class="btn btn-primary btn-block">Create school</button>
    </div>
  </form>
</dialog>
@endsection
