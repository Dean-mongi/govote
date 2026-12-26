<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title', 'GoVote') — GoVote</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;850&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/app.css') }}">
@stack('head')
</head>
<body>
<header class="topbar no-print">
  <div class="wrap">
    <a href="{{ route('home') }}" class="brand"><span class="brand-mark">G</span> GoVote</a>
    @auth
    <nav class="topnav">
      <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">Dashboard</a>
      <a href="{{ route('vote.entry') }}" class="{{ request()->routeIs('vote.*') ? 'active' : '' }}">Vote</a>
      @if(auth()->user()->isAdmin())
      <a href="{{ route('admin.index') }}" class="{{ request()->routeIs('admin.*') ? 'active' : '' }}">Admin</a>
      @endif
    </nav>
    @endauth
    <div class="topbar-right">
      @auth
        <div class="user-chip"><span class="avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span> {{ auth()->user()->name }}</div>
        <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-sm btn-ghost">Sign out</button></form>
      @else
        <a href="{{ route('login') }}" class="btn btn-sm btn-ghost">Sign in</a>
        <a href="{{ route('signup') }}" class="btn btn-sm btn-amber">Get started</a>
      @endauth
    </div>
  </div>
</header>

<main>
  @if(session('success'))
    <div class="wrap mt-2"><div class="alert alert-success">{{ session('success') }}</div></div>
  @endif
  @if($errors->any())
    <div class="wrap mt-2"><div class="alert alert-error"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div></div>
  @endif
  @yield('content')
</main>

<footer class="no-print">
  <div class="wrap">
    <div><strong style="color:#fff">GoVote</strong> — Secure online voting for schools.</div>
    <div>Built for fair, transparent student elections.</div>
  </div>
</footer>
@stack('scripts')
</body>
</html>
