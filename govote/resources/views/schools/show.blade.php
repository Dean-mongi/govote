@extends('layouts.app')
@section('title', $school->name)
@section('content')
<div class="wrap">
  <div class="page-head">
    <div class="flex" style="gap:16px">
      <div class="school-badge" style="width:56px;height:56px;font-size:19px">{{ $school->initials() }}</div>
      <div>
        <div class="eyebrow">School workspace</div>
        <h1>{{ $school->name }}</h1>
        <p>{{ $school->motto ?: 'No motto set' }} · {{ $school->region ?: 'No region' }} · Your role: <strong>{{ ucfirst($role) }}</strong></p>
      </div>
    </div>
    <div class="actions">
      <a href="{{ route('dashboard') }}" class="btn btn-ghost">← Dashboard</a>
      @if(in_array($role, ['owner','admin','officer']))
      <button class="btn btn-primary" onclick="document.getElementById('new-election').showModal()">+ New election</button>
      @endif
    </div>
  </div>

  <div class="grid" style="grid-template-columns:1.7fr 1fr;gap:20px">
    <div>
      <div class="card mb-3">
        <div class="card-head"><h2>Elections</h2><span class="small muted">{{ $elections->count() }} total</span></div>
        <div class="card-body">
          @forelse($elections as $election)
            @php $st = $election->effectiveStatus(); $t = $election->turnout(); @endphp
            <div class="list-row">
              <div class="grow">
                <div class="title"><a href="{{ route('elections.show', $election) }}">{{ $election->title }}</a></div>
                <div class="sub">{{ $election->positions_count }} positions · {{ $election->voters_count }} voters · {{ $t['percent'] }}% turnout</div>
                <div class="bar mt-1" style="max-width:260px"><span style="width:{{ $t['percent'] }}%"></span></div>
              </div>
              <span class="badge badge-{{ $st }}"><span class="dot"></span> {{ ucfirst($st) }}</span>
              <a href="{{ route('elections.show', $election) }}" class="btn btn-sm btn-ghost">Open</a>
            </div>
          @empty
            <div class="empty"><div class="icon">🗳️</div><h3>No elections yet</h3><p>Create an election to add positions, candidates and voters.</p></div>
          @endforelse
        </div>
      </div>

      <div class="card">
        <div class="card-head"><h2>School activity</h2></div>
        <div class="card-body">
          @forelse($audit as $log)
            <div class="list-row" style="padding:10px 0">
              <div class="grow"><div class="title" style="font-size:13.5px">{{ $log->detail ?: $log->action }}</div><div class="sub">{{ $log->user?->name ?? 'System' }} · {{ $log->created_at->format('M j, Y H:i') }}</div></div>
            </div>
          @empty
            <div class="empty" style="padding:24px"><p class="small">No activity recorded yet.</p></div>
          @endforelse
        </div>
      </div>
    </div>

    <div>
      <div class="card mb-3">
        <div class="card-head"><h2>Election team</h2></div>
        <div class="card-body">
          @foreach($members as $m)
            <div class="list-row" style="padding:10px 0">
              <div class="avatar">{{ strtoupper(substr($m->name,0,1)) }}</div>
              <div class="grow"><div class="title" style="font-size:13.5px">{{ $m->name }}</div><div class="sub">{{ $m->email }}</div></div>
              <span class="badge badge-{{ $m->pivot->role === 'owner' ? 'amber' : 'draft' }}">{{ ucfirst($m->pivot->role) }}</span>
              @if(in_array($role, ['owner','admin']) && $m->id !== $school->owner_id)
                <form method="POST" action="{{ route('schools.members.destroy', [$school, $m]) }}" onsubmit="return confirm('Remove this member?')">@csrf @method('DELETE')<button class="btn btn-sm btn-danger">✕</button></form>
              @endif
            </div>
          @endforeach
          @if(in_array($role, ['owner','admin','officer']))
          <div class="divider"></div>
          <form method="POST" action="{{ route('schools.members.store', $school) }}">
            @csrf
            <div class="field"><label>Add officer by email</label><input type="email" name="email" placeholder="officer@school.ac.tz" required></div>
            <div class="field"><label>Role</label><select name="role"><option value="officer">Officer — can manage elections</option><option value="viewer">Viewer — read-only access</option></select></div>
            <button class="btn btn-ghost btn-block btn-sm">Add team member</button>
          </form>
          @endif
        </div>
      </div>

      @if(in_array($role, ['owner','admin','officer']))
      <div class="card">
        <div class="card-head"><h2>School details</h2></div>
        <div class="card-body">
          <form method="POST" action="{{ route('schools.update', $school) }}">
            @csrf @method('PUT')
            <div class="field"><label>Name</label><input type="text" name="name" value="{{ $school->name }}" required></div>
            <div class="field"><label>Motto</label><input type="text" name="motto" value="{{ $school->motto }}"></div>
            <div class="field-row">
              <div class="field"><label>Region</label><input type="text" name="region" value="{{ $school->region }}"></div>
              <div class="field"><label>Logo initials</label><input type="text" name="logo_text" value="{{ $school->logo_text }}" maxlength="8"></div>
            </div>
            <button class="btn btn-ghost btn-block btn-sm">Save changes</button>
          </form>
        </div>
      </div>
      @endif
    </div>
  </div>
</div>

<dialog id="new-election" class="card" style="max-width:520px;width:92%;padding:0;border:none">
  <form method="POST" action="{{ route('schools.elections.store', $school) }}">
    @csrf
    <div class="card-head"><h2>Create an election</h2><button type="button" class="btn btn-sm btn-ghost" onclick="this.closest('dialog').close()">✕</button></div>
    <div class="card-body">
      <div class="field"><label>Election title</label><input type="text" name="title" required placeholder="e.g. 2026 Student Council Election"></div>
      <div class="field"><label>Description (optional)</label><textarea name="description" placeholder="What is this election for?"></textarea></div>
      <div class="field-row">
        <div class="field"><label>Opens (optional)</label><input type="datetime-local" name="starts_at"></div>
        <div class="field"><label>Closes (optional)</label><input type="datetime-local" name="ends_at"></div>
      </div>
      <button class="btn btn-primary btn-block">Create election</button>
    </div>
  </form>
</dialog>
@endsection
