@extends('layouts.app')
@section('title', 'Printable code slips')
@section('content')
<div class="wrap" style="padding-top:24px;padding-bottom:40px">
  <div class="flex-between no-print mb-2">
    <div><h1 style="font-size:24px">Printable voter code slips</h1><p class="muted small">Cut along the dashed lines and distribute to students. Codes are shown as hints only — plaintext codes are never stored.</p></div>
    <div class="actions"><a href="{{ route('elections.show', [$election, 'tab' => 'voters']) }}" class="btn btn-ghost">← Back</a><button class="btn btn-primary" onclick="window.print()">🖨 Print</button></div>
  </div>
  <div class="slips-grid">
    @forelse($voters as $v)
      @php $code = $v->codes->sortByDesc('id')->first(); @endphp
      <div class="slip">
        <div class="school">{{ $election->school->name }} · {{ $election->title }}</div>
        <div class="who">{{ $v->student_name }}</div>
        <div class="meta">{{ $v->class_name ?: '—' }}{{ $v->admission_no ? ' · ' . $v->admission_no : '' }}</div>
        <div class="code">{{ $code?->status === 'active' ? '••••-••••-' . $code->code_hint : ($code?->status === 'used' ? 'USED' : 'NO ACTIVE CODE') }}</div>
        <div class="meta">Vote at {{ url('/vote') }} · one use only</div>
      </div>
    @empty
      <div class="empty"><p>No voters yet.</p></div>
    @endforelse
  </div>
</div>
@endsection
