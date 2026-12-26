@extends('layouts.app')
@section('title', 'Your ballot')
@section('content')
<div class="wrap-narrow" style="padding-top:30px;padding-bottom:40px">
  <div class="page-head" style="margin-top:0">
    <div>
      <div class="eyebrow">{{ $election->school->name }}</div>
      <h1>{{ $election->title }}</h1>
      <p>Select one candidate for each position. You can review your choices before submitting.</p>
    </div>
  </div>

  <form method="POST" action="{{ route('vote.review') }}" id="ballot-form">
    @csrf
    @foreach($election->positions as $position)
      <div class="ballot-pos">
        <h2>{{ $position->title }}</h2>
        @if($position->description)<div class="desc">{{ $position->description }}</div>@endif
        @foreach($position->candidates as $c)
          <label class="opt" data-pos="{{ $position->id }}">
            <input type="radio" name="selections[{{ $position->id }}]" value="{{ $c->id }}">
            <div class="opt-photo">
              @if($c->photoUrl())<img src="{{ $c->photoUrl() }}" alt="{{ $c->name }}">@else{{ $c->initials() }}@endif
            </div>
            <div class="opt-info">
              <div class="name">{{ $c->name }}</div>
              <div class="meta">{{ $c->class_name ?: '—' }}</div>
              @if($c->slogan)<div class="slogan">“{{ $c->slogan }}”</div>@endif
              @if($c->manifesto)<div class="meta mt-1">{{ \Illuminate\Support\Str::limit($c->manifesto, 140) }}</div>@endif
            </div>
            <div class="opt-check">✓</div>
          </label>
        @endforeach
        @if($election->allow_abstain)
          <label class="opt opt-abstain" data-pos="{{ $position->id }}">
            <input type="radio" name="selections[{{ $position->id }}]" value="">
            <div class="opt-photo" style="background:#eef0f7;color:var(--muted)">—</div>
            <div class="opt-info"><div class="name">Abstain</div><div class="meta">Do not vote for this position</div></div>
            <div class="opt-check">✓</div>
          </label>
        @endif
      </div>
    @endforeach
    <button class="btn btn-primary btn-block btn-lg">Review my choices →</button>
  </form>
</div>
@endsection
@push('scripts')
<script>
document.querySelectorAll('.opt').forEach(opt => {
  opt.addEventListener('click', () => {
    const pos = opt.dataset.pos;
    document.querySelectorAll(`.opt[data-pos="${pos}"]`).forEach(o => o.classList.remove('selected'));
    opt.classList.add('selected');
  });
});
</script>
@endpush
