<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title', 'Sign in') — GoVote</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;850&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<div class="auth-wrap">
  <div class="auth-side">
    <a href="{{ route('home') }}" class="brand" style="margin-bottom:40px"><span class="brand-mark">G</span> GoVote</a>
    <h2>Run your school election with confidence.</h2>
    <p>One-time voting codes, anonymous ballots, and results you can trust — all from one dashboard.</p>
    <ul>
      <li>Separate voter identity from ballot choices</li>
      <li>One-time codes that cannot be reused</li>
      <li>Live turnout and printable code slips</li>
      <li>Publish results only when you are ready</li>
    </ul>
  </div>
  <div class="auth-main">
    <div class="auth-box">
      @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
      @if($errors->any())<div class="alert alert-error"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
      @yield('content')
    </div>
  </div>
</div>
</body>
</html>
