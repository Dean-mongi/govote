@extends('layouts.app')
@section('title', $election->title)
@section('content')
@php
  $st = $election->effectiveStatus();
  $canManage = in_array($election->school->roleFor(auth()->user()), ['owner','admin','officer'], true);
  $issued = session('issued_codes');
@endphp
<div class="wrap">
  <div class="page-head">
    <div>
      <div class="eyebrow"><a href="{{ route('schools.show', $election->school) }}">{{ $election->school->name }}</a> / Election</div>
      <h1>{{ $election->title }}</h1>
      <p>{{ $election->description ?: 'No description set.' }}</p>
    </div>
    <div class="actions">
      <span class="badge badge-{{ $st }}" style="padding:7px 12px"><span class="dot"></span> {{ ucfirst($st) }}</span>
      <a href="{{ route('elections.preview', $election) }}" class="btn btn-ghost">👁 Preview ballot</a>
      @if($canManage && $st === 'draft')
        <form method="POST" action="{{ route('elections.open', $election) }}">@csrf<button class="btn btn-primary">Open voting</button></form>
      @endif
      @if($canManage && $st === 'open')
        <form method="POST" action="{{ route('elections.close', $election) }}" onsubmit="return confirm('Close this election? Students will no longer be able to vote.')">@csrf<button class="btn btn-danger">Close election</button></form>
      @endif
      @if($canManage && $st === 'closed' && !$election->results_published)
        <form method="POST" action="{{ route('elections.publish', $election) }}">@csrf<button class="btn btn-amber">Publish results</button></form>
      @endif
      @if($canManage && $election->results_published)
        <a href="{{ route('results.public', $election->public_slug) }}" target="_blank" class="btn btn-amber">View public results ↗</a>
      @endif
    </div>
  </div>

  @if($issued)
  <div class="card mb-3" style="border-color:var(--amber-500);background:var(--amber-100)">
    <div class="card-head" style="border-color:#f0d9a8">
      <h2>⚠ Save these voting codes now</h2>
      <div class="actions">
        <button class="btn btn-sm btn-ghost" onclick="downloadCodes()">⬇ Download CSV</button>
        <button class="btn btn-sm btn-ghost" onclick="window.print()">🖨 Print slips</button>
      </div>
    </div>
    <div class="card-body">
      <p class="small" style="color:#8a5a00">These codes are shown <strong>once only</strong> — they are stored hashed and cannot be recovered. Print or download them before leaving this page.</p>
      <div class="slips-grid mt-2" id="issued-slips">
        @foreach($issued as $i)
        <div class="slip">
          <div class="school">{{ $election->school->name }} · {{ $election->title }}</div>
          <div class="who">{{ $i['name'] }}</div>
          <div class="meta">{{ $i['class'] ?: '—' }} {{ $i['admission'] ? '· ' . $i['admission'] : '' }}</div>
          <div class="code">{{ $i['code'] }}</div>
          <div class="meta">Enter at {{ url('/vote') }} — one use only</div>
        </div>
        @endforeach
      </div>
    </div>
  </div>
  @endif

  <div class="tabs">
    <a href="{{ route('elections.show', [$election, 'tab' => 'overview']) }}" class="{{ $tab === 'overview' ? 'active' : '' }}">Overview</a>
    <a href="{{ route('elections.show', [$election, 'tab' => 'ballot']) }}" class="{{ $tab === 'ballot' ? 'active' : '' }}">Positions &amp; Candidates</a>
    <a href="{{ route('elections.show', [$election, 'tab' => 'voters']) }}" class="{{ $tab === 'voters' ? 'active' : '' }}">Voters &amp; Codes</a>
    <a href="{{ route('elections.show', [$election, 'tab' => 'results']) }}" class="{{ $tab === 'results' ? 'active' : '' }}">Results</a>
    <a href="{{ route('elections.show', [$election, 'tab' => 'settings']) }}" class="{{ $tab === 'settings' ? 'active' : '' }}">Settings</a>
  </div>

  {{-- OVERVIEW --}}
  @if($tab === 'overview')
    <div class="grid g4 mb-3">
      <div class="stat"><div class="label">Eligible voters</div><div class="value">{{ $turnout['eligible'] }}</div></div>
      <div class="stat"><div class="label">Ballots cast</div><div class="value">{{ $turnout['voted'] }}</div><div class="sub">{{ $turnout['percent'] }}% turnout</div></div>
      <div class="stat"><div class="label">Positions</div><div class="value">{{ $election->positions->count() }}</div></div>
      <div class="stat"><div class="label">Candidates</div><div class="value">{{ $election->positions->sum(fn($p) => $p->candidates->count()) }}</div></div>
    </div>

    <div class="grid" style="grid-template-columns:1.5fr 1fr;gap:20px">
      <div class="card">
        <div class="card-head"><h2>Live turnout</h2><span class="small muted">Updates on page refresh</span></div>
        <div class="card-body">
          <div class="flex-between mb-1"><span class="small muted">Voted</span><span class="small"><strong>{{ $turnout['voted'] }}</strong> of {{ $turnout['eligible'] }}</span></div>
          <div class="bar amber" style="height:14px"><span style="width:{{ $turnout['percent'] }}%"></span></div>
          <div class="flex-between mt-1"><span class="small muted">{{ $turnout['percent'] }}% turnout</span><span class="small muted">{{ $turnout['eligible'] - $turnout['voted'] }} yet to vote</span></div>

          <div class="divider"></div>
          <h3 class="mb-1">Election checklist</h3>
          @php
            $checks = [
              ['Positions added', $election->positions->count() > 0],
              ['Candidates registered', $election->positions->sum(fn($p) => $p->candidates->count()) > 0],
              ['Voters imported', $turnout['eligible'] > 0],
              ['Voting codes generated', $election->voterCodes()->where('status','active')->count() > 0],
              ['Election opened', $st !== 'draft'],
              ['Results published', $election->results_published],
            ];
          @endphp
          @foreach($checks as [$label, $done])
            <div class="flex" style="padding:6px 0"><span style="color:{{ $done ? 'var(--green)' : 'var(--muted)' }};font-weight:800">{{ $done ? '✓' : '○' }}</span><span class="{{ $done ? '' : 'muted' }}">{{ $label }}</span></div>
          @endforeach
        </div>
      </div>

      <div class="card">
        <div class="card-head"><h2>Election details</h2></div>
        <div class="card-body">
          <div class="kv"><span class="k">Status</span><span class="v">{{ ucfirst($st) }}</span></div>
          <div class="kv"><span class="k">Opens</span><span class="v">{{ $election->starts_at?->format('M j, Y H:i') ?? 'Not set' }}</span></div>
          <div class="kv"><span class="k">Closes</span><span class="v">{{ $election->ends_at?->format('M j, Y H:i') ?? 'Not set' }}</span></div>
          <div class="kv"><span class="k">Abstain allowed</span><span class="v">{{ $election->allow_abstain ? 'Yes' : 'No' }}</span></div>
          <div class="kv"><span class="k">Results published</span><span class="v">{{ $election->results_published ? 'Yes' : 'No' }}</span></div>
          <div class="kv"><span class="k">Public results link</span><span class="v small mono">{{ $election->public_slug }}</span></div>
        </div>
      </div>
    </div>

    <div class="card mt-3">
      <div class="card-head"><h2>Election activity</h2></div>
      <div class="card-body">
        @forelse($audit as $log)
          <div class="list-row" style="padding:10px 0"><div class="grow"><div class="title" style="font-size:13.5px">{{ $log->detail ?: $log->action }}</div><div class="sub">{{ $log->user?->name ?? 'System' }} · {{ $log->created_at->format('M j, Y H:i') }}</div></div></div>
        @empty
          <div class="empty" style="padding:24px"><p class="small">No activity yet.</p></div>
        @endforelse
      </div>
    </div>
  @endif

  {{-- BALLOT: positions & candidates --}}
  @if($tab === 'ballot')
    @if($canManage)
    <div class="card mb-3">
      <div class="card-head"><h2>Add a position</h2></div>
      <div class="card-body">
        <form method="POST" action="{{ route('positions.store', $election) }}" class="flex flex-wrap" style="align-items:flex-end;gap:12px">
          @csrf
          <div style="flex:1;min-width:200px"><label>Position title</label><input type="text" name="title" required placeholder="e.g. Head Prefect"></div>
          <div style="flex:2;min-width:240px"><label>Description (optional)</label><input type="text" name="description" placeholder="What does this role do?"></div>
          <button class="btn btn-primary">+ Add position</button>
        </form>
      </div>
    </div>
    @endif

    @forelse($election->positions as $position)
      <div class="card mb-3">
        <div class="card-head">
          <div>
            <h2>{{ $position->title }}</h2>
            @if($position->description)<div class="small muted">{{ $position->description }}</div>@endif
          </div>
          <div class="actions">
            <span class="small muted">{{ $position->candidates->count() }} candidate{{ $position->candidates->count() === 1 ? '' : 's' }}</span>
            @if($canManage)
            <button class="btn btn-sm btn-primary" onclick="document.getElementById('add-cand-{{ $position->id }}').showModal()">+ Candidate</button>
            <form method="POST" action="{{ route('positions.destroy', $position) }}" onsubmit="return confirm('Delete this position and its candidates?')">@csrf @method('DELETE')<button class="btn btn-sm btn-danger">Delete</button></form>
            @endif
          </div>
        </div>
        <div class="card-body">
          @if($position->candidates->isEmpty())
            <div class="empty"><div class="icon">🧑‍🎓</div><h3>No candidates yet</h3><p>Add candidates with a photo, class and manifesto.</p></div>
          @else
            <div class="cand-grid">
              @foreach($position->candidates as $c)
                <div class="cand">
                  <div class="cand-photo">
                    @if($c->photoUrl())<img src="{{ $c->photoUrl() }}" alt="{{ $c->name }}">@else<span class="initials">{{ $c->initials() }}</span>@endif
                  </div>
                  <div class="cand-body">
                    <h3>{{ $c->name }}</h3>
                    @if($c->slogan)<div class="cand-slogan">“{{ $c->slogan }}”</div>@endif
                    <div class="cand-meta">{{ $c->class_name ?: '—' }}{{ $c->registration_no ? ' · ' . $c->registration_no : '' }}</div>
                    @if($c->manifesto)<p class="small muted mt-1" style="margin-bottom:0">{{ \Illuminate\Support\Str::limit($c->manifesto, 110) }}</p>@endif
                  </div>
                  @if($canManage)
                  <div class="cand-foot">
                    <button class="btn btn-sm btn-ghost" onclick="document.getElementById('edit-cand-{{ $c->id }}').showModal()">Edit</button>
                    <form method="POST" action="{{ route('candidates.destroy', $c) }}" onsubmit="return confirm('Delete this candidate?')">@csrf @method('DELETE')<button class="btn btn-sm btn-danger">Delete</button></form>
                  </div>
                  @endif
                </div>
              @endforeach
            </div>
          @endif
        </div>
      </div>

      @if($canManage)
      <dialog id="add-cand-{{ $position->id }}" class="card" style="max-width:560px;width:92%;padding:0;border:none">
        <form method="POST" action="{{ route('candidates.store', $position) }}" enctype="multipart/form-data">
          @csrf
          <div class="card-head"><h2>Add candidate — {{ $position->title }}</h2><button type="button" class="btn btn-sm btn-ghost" onclick="this.closest('dialog').close()">✕</button></div>
          <div class="card-body">
            <div class="field"><label>Full name</label><input type="text" name="name" required></div>
            <div class="field-row">
              <div class="field"><label>Class</label><input type="text" name="class_name" placeholder="e.g. Form 4A"></div>
              <div class="field"><label>Registration no. (optional)</label><input type="text" name="registration_no"></div>
            </div>
            <div class="field"><label>Campaign slogan (optional)</label><input type="text" name="slogan" placeholder="e.g. Every voice counts"></div>
            <div class="field"><label>Manifesto (optional)</label><textarea name="manifesto" placeholder="Short statement of what they will do"></textarea></div>
            <div class="field"><label>Profile photo (optional)</label><input type="file" name="photo" accept="image/jpeg,image/png,image/webp"><div class="hint">JPG, PNG or WebP, max 2 MB.</div></div>
            <button class="btn btn-primary btn-block">Add candidate</button>
          </div>
        </form>
      </dialog>

      @foreach($position->candidates as $c)
      <dialog id="edit-cand-{{ $c->id }}" class="card" style="max-width:560px;width:92%;padding:0;border:none">
        <form method="POST" action="{{ route('candidates.update', $c) }}" enctype="multipart/form-data">
          @csrf @method('PUT')
          <div class="card-head"><h2>Edit candidate</h2><button type="button" class="btn btn-sm btn-ghost" onclick="this.closest('dialog').close()">✕</button></div>
          <div class="card-body">
            <div class="field"><label>Full name</label><input type="text" name="name" value="{{ $c->name }}" required></div>
            <div class="field-row">
              <div class="field"><label>Class</label><input type="text" name="class_name" value="{{ $c->class_name }}"></div>
              <div class="field"><label>Registration no.</label><input type="text" name="registration_no" value="{{ $c->registration_no }}"></div>
            </div>
            <div class="field"><label>Campaign slogan</label><input type="text" name="slogan" value="{{ $c->slogan }}"></div>
            <div class="field"><label>Manifesto</label><textarea name="manifesto">{{ $c->manifesto }}</textarea></div>
            <div class="field"><label>Replace photo</label><input type="file" name="photo" accept="image/jpeg,image/png,image/webp"><div class="hint">Leave empty to keep the current photo.</div></div>
            <button class="btn btn-primary btn-block">Save changes</button>
          </div>
        </form>
      </dialog>
      @endforeach
      @endif
    @empty
      <div class="card"><div class="empty"><div class="icon">📋</div><h3>No positions yet</h3><p>Add positions like Head Prefect, Vice President or Sports Captain.</p></div></div>
    @endforelse
  @endif

  {{-- VOTERS & CODES --}}
  @if($tab === 'voters')
    <div class="grid g4 mb-3">
      <div class="stat"><div class="label">Total voters</div><div class="value">{{ $election->voters()->count() }}</div></div>
      <div class="stat"><div class="label">Eligible</div><div class="value">{{ $turnout['eligible'] }}</div></div>
      <div class="stat"><div class="label">Active codes</div><div class="value">{{ $election->voterCodes()->where('status','active')->count() }}</div></div>
      <div class="stat"><div class="label">Codes used</div><div class="value">{{ $election->voterCodes()->where('status','used')->count() }}</div></div>
    </div>

    @if($canManage)
    <div class="grid g2 mb-3">
      <div class="card">
        <div class="card-head"><h2>Add a voter</h2></div>
        <div class="card-body">
          <form method="POST" action="{{ route('voters.store', $election) }}">
            @csrf
            <div class="field"><label>Student name</label><input type="text" name="student_name" required></div>
            <div class="field-row">
              <div class="field"><label>Class</label><input type="text" name="class_name" placeholder="Form 4A"></div>
              <div class="field"><label>Admission no.</label><input type="text" name="admission_no"></div>
            </div>
            <button class="btn btn-primary btn-block">Add voter &amp; generate code</button>
          </form>
        </div>
      </div>
      <div class="card">
        <div class="card-head"><h2>Import voters (CSV)</h2></div>
        <div class="card-body">
          <form method="POST" action="{{ route('voters.import', $election) }}">
            @csrf
            <div class="field"><label>Paste CSV rows</label><textarea name="csv" rows="5" placeholder="Student Name,Class,Admission No&#10;Amina Juma,Form 4A,S001&#10;Baraka Mwita,Form 4B,S002" required></textarea><div class="hint">One student per line: name, class, admission number. Header row optional.</div></div>
            <button class="btn btn-ghost btn-block">Import &amp; generate codes</button>
          </form>
        </div>
      </div>
    </div>
    @endif

    <div class="card">
      <div class="card-head">
        <h2>Voter roll &amp; codes</h2>
        <div class="actions">
          @if($canManage)
          <form method="POST" action="{{ route('codes.generate', $election) }}">@csrf<button class="btn btn-sm btn-primary">Generate missing codes</button></form>
          @endif
          <a href="{{ route('elections.slips', $election) }}" class="btn btn-sm btn-ghost">🖨 Printable slips</a>
          <a href="{{ route('codes.export', $election) }}" class="btn btn-sm btn-ghost">⬇ Export CSV</a>
        </div>
      </div>
      <div class="card-body">
        @if($voters->isEmpty())
          <div class="empty"><div class="icon">🧑‍🎓</div><h3>No voters yet</h3><p>Add voters individually or import your voter roll as CSV.</p></div>
        @else
        <div class="table-wrap">
          <table>
            <thead><tr><th>Student</th><th>Class</th><th>Admission</th><th>Code status</th><th>Hint</th><th>Used</th><th></th></tr></thead>
            <tbody>
            @foreach($voters as $v)
              @php $code = $v->codes->sortByDesc('id')->first(); @endphp
              <tr>
                <td><strong>{{ $v->student_name }}</strong> @if(!$v->is_eligible)<span class="badge badge-red">Ineligible</span>@endif</td>
                <td>{{ $v->class_name ?: '—' }}</td>
                <td class="mono small">{{ $v->admission_no ?: '—' }}</td>
                <td>
                  @if(!$code)<span class="badge badge-draft">No code</span>
                  @elseif($code->status === 'active')<span class="badge badge-open">Active</span>
                  @elseif($code->status === 'used')<span class="badge badge-closed">Used</span>
                  @else<span class="badge badge-red">Revoked</span>@endif
                </td>
                <td class="mono small">{{ $code?->code_hint ? '••' . $code->code_hint : '—' }}</td>
                <td class="small muted">{{ $code?->used_at?->format('M j H:i') ?? '—' }}</td>
                <td>
                  @if($canManage)
                  <div class="flex" style="gap:4px;justify-content:flex-end">
                    @if($code?->status === 'active')
                      <form method="POST" action="{{ route('voters.revoke', $v) }}" onsubmit="return confirm('Revoke this code?')">@csrf<button class="btn btn-sm btn-ghost">Revoke</button></form>
                    @endif
                    @if($code?->status !== 'used')
                      <form method="POST" action="{{ route('voters.regenerate', $v) }}">@csrf<button class="btn btn-sm btn-ghost">New code</button></form>
                    @endif
                    <form method="POST" action="{{ route('voters.toggle', $v) }}">@csrf<button class="btn btn-sm btn-ghost">{{ $v->is_eligible ? 'Disable' : 'Enable' }}</button></form>
                    @if($code?->status !== 'used')
                      <form method="POST" action="{{ route('voters.destroy', $v) }}" onsubmit="return confirm('Remove this voter?')">@csrf @method('DELETE')<button class="btn btn-sm btn-danger">✕</button></form>
                    @endif
                  </div>
                  @endif
                </td>
              </tr>
            @endforeach
            </tbody>
          </table>
        </div>
        @endif
      </div>
    </div>
  @endif

  {{-- RESULTS --}}
  @if($tab === 'results')
    <div class="flex-between mb-2 flex-wrap">
      <div class="flex" style="gap:20px">
        <div><div class="small muted">Turnout</div><div style="font-size:22px;font-weight:800">{{ $turnout['percent'] }}%</div></div>
        <div><div class="small muted">Ballots cast</div><div style="font-size:22px;font-weight:800">{{ $turnout['voted'] }}</div></div>
        <div><div class="small muted">Eligible</div><div style="font-size:22px;font-weight:800">{{ $turnout['eligible'] }}</div></div>
      </div>
      <div class="actions">
        <a href="{{ route('results.pdf', $election) }}" class="btn btn-sm btn-primary">⬇ PDF report</a>
        <a href="{{ route('results.csv', $election) }}" class="btn btn-sm btn-ghost">⬇ CSV</a>
        @if($canManage && $election->results_published)
          <form method="POST" action="{{ route('elections.unpublish', $election) }}">@csrf<button class="btn btn-sm btn-ghost">Unpublish</button></form>
        @endif
      </div>
    </div>

    @if($st !== 'closed')
      <div class="alert alert-info">Results are provisional while the election is {{ $st }}. Close the election to finalise and publish.</div>
    @endif

    @forelse($results as $r)
      <div class="card mb-3">
        <div class="card-head">
          <div><h2>{{ $r['title'] }}</h2><div class="small muted">{{ $r['total_votes'] }} vote{{ $r['total_votes'] === 1 ? '' : 's' }} cast</div></div>
          @if($r['winners'])
            <span class="badge badge-amber">🏆 {{ $r['is_tie'] ? 'Tie: ' : 'Winner: ' }}{{ implode(', ', $r['winners']) }}</span>
          @endif
        </div>
        <div class="card-body">
          @if(empty($r['candidates']))
            <p class="muted small">No candidates.</p>
          @else
            @foreach($r['candidates'] as $c)
              <div class="res-row">
                <div class="res-name">{{ $c['name'] }} @if($c['is_winner'])<span style="color:var(--amber-500)">★</span>@endif</div>
                <div class="res-bar {{ $c['is_winner'] ? 'win' : '' }}"><span style="width:{{ $c['percent'] }}%"></span></div>
                <div class="res-val">{{ $c['votes'] }} · {{ $c['percent'] }}%</div>
              </div>
            @endforeach
          @endif
        </div>
      </div>
    @empty
      <div class="card"><div class="empty"><div class="icon">📊</div><h3>No results yet</h3><p>Add positions and candidates, then open the election for voting.</p></div></div>
    @endforelse
  @endif

  {{-- SETTINGS --}}
  @if($tab === 'settings')
    <div class="grid" style="grid-template-columns:1.4fr 1fr;gap:20px">
      <div>
        <div class="card mb-3">
          <div class="card-head"><h2>Election settings</h2></div>
          <div class="card-body">
            <form method="POST" action="{{ route('elections.update', $election) }}">
              @csrf @method('PUT')
              <div class="field"><label>Title</label><input type="text" name="title" value="{{ $election->title }}" required @disabled(!$canManage)></div>
              <div class="field"><label>Description</label><textarea name="description" @disabled(!$canManage)>{{ $election->description }}</textarea></div>
              <div class="field-row">
                <div class="field"><label>Opens</label><input type="datetime-local" name="starts_at" value="{{ $election->starts_at?->format('Y-m-d\TH:i') }}" @disabled(!$canManage)></div>
                <div class="field"><label>Closes</label><input type="datetime-local" name="ends_at" value="{{ $election->ends_at?->format('Y-m-d\TH:i') }}" @disabled(!$canManage)></div>
              </div>
              <div class="field"><label class="check"><input type="checkbox" name="allow_abstain" value="1" {{ $election->allow_abstain ? 'checked' : '' }} @disabled(!$canManage)> Allow students to abstain on a position</label></div>
              @if($canManage)<button class="btn btn-primary">Save settings</button>@endif
            </form>
          </div>
        </div>

        <div class="card">
          <div class="card-head"><h2>Backup &amp; recovery</h2></div>
          <div class="card-body">
            <p class="small muted">A backup snapshots positions, candidates, the voter roll, hashed codes and ballots. Plaintext codes are never stored, so they cannot be recovered from a backup.</p>
            @if($canManage)
            <form method="POST" action="{{ route('elections.backup', $election) }}" class="mb-2">@csrf<button class="btn btn-primary btn-sm">Create backup now</button></form>
            @endif
            @forelse($backups as $b)
              <div class="list-row" style="padding:10px 0">
                <div class="grow"><div class="title" style="font-size:13.5px">{{ $b->label ?: 'Backup #' . $b->id }}</div><div class="sub">{{ $b->created_at->format('M j, Y H:i') }} · {{ number_format($b->size_bytes / 1024, 1) }} KB</div></div>
                <a href="{{ route('elections.backup.download', [$election, $b]) }}" class="btn btn-sm btn-ghost">Download</a>
              </div>
            @empty
              <p class="small muted">No backups yet.</p>
            @endforelse
            @if($canManage)
            <div class="divider"></div>
            <form method="POST" action="{{ route('elections.restore', $election) }}" enctype="multipart/form-data" onsubmit="return confirm('Restoring replaces all positions, candidates, voters and ballots in this election. Continue?')">
              @csrf
              <div class="field"><label>Restore from backup file</label><input type="file" name="backup_file" accept="application/json" required></div>
              <button class="btn btn-danger btn-sm">Restore backup</button>
            </form>
            @endif
          </div>
        </div>
      </div>

      <div>
        <div class="card mb-3">
          <div class="card-head"><h2>Danger zone</h2></div>
          <div class="card-body">
            <p class="small muted">Deleting an election removes its positions, candidates, voters, codes and ballots permanently.</p>
            @if($canManage)
            <form method="POST" action="{{ route('elections.destroy', $election) }}" onsubmit="return confirm('Delete this election permanently?')">@csrf @method('DELETE')<button class="btn btn-danger btn-sm" @disabled($st === 'open')>Delete election</button></form>
            @endif
          </div>
        </div>
        <div class="card">
          <div class="card-head"><h2>Public results</h2></div>
          <div class="card-body">
            @if($election->results_published)
              <p class="small">Results are live at:</p>
              <p class="small mono" style="word-break:break-all"><a href="{{ route('results.public', $election->public_slug) }}" target="_blank">{{ route('results.public', $election->public_slug) }}</a></p>
            @else
              <p class="small muted">Results are private. Close the election and publish to share a public results page.</p>
            @endif
          </div>
        </div>
      </div>
    </div>
  @endif
</div>
@endsection

@push('scripts')
<script>
function downloadCodes(){
  const slips = document.querySelectorAll('#issued-slips .slip');
  let csv = 'Student,Class,Admission,Code\n';
  slips.forEach(s => {
    const who = s.querySelector('.who').textContent.trim();
    const meta = s.querySelector('.meta').textContent.trim();
    const code = s.querySelector('.code').textContent.trim();
    csv += `"${who}","${meta}","","${code}"\n`;
  });
  const blob = new Blob([csv], {type:'text/csv'});
  const a = document.createElement('a');
  a.href = URL.createObjectURL(blob);
  a.download = 'govote-codes.csv';
  a.click();
}
</script>
@endpush
