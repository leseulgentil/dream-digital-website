@php
use Illuminate\Support\Facades\Auth;

$user = Auth::user();
$initials = collect(explode(' ', trim((string) ($user?->name ?? 'Admin'))))
  ->filter()
  ->map(fn ($part) => mb_substr($part, 0, 1))
  ->take(2)
  ->implode('');
$initials = $initials !== '' ? mb_strtoupper($initials) : 'DD';
$admPending = rescue(fn () => $user ? array_sum(array_intersect_key(app(\App\Services\Inbox\Inbox::class)->counts($user), ['open_leads' => 1, 'open_deletions' => 1])) : 0, 0, false);
$admTitle = trim(\Illuminate\Support\Facades\View::yieldContent('title'));
$admTitle = trim(preg_split('/\s+(?:--|—|–|-|\|)\s+/u', $admTitle)[0] ?? '');
@endphp

@if (isset($navbarFull))
<div class="navbar-brand dd-app-brand demo d-none d-xl-flex py-0 me-6">
  <a href="{{ route('admin.dashboard') }}" class="dd-app-brand-link gap-2">
    <span class="dd-app-brand-logo demo">@include('_partials.macros')</span>
    <span class="dd-app-brand-text demo dd-menu-text fw-bold text-heading">{{ config('variables.templateName') }}</span>
  </a>
</div>
@endif

@if (!isset($navbarHideToggle))
<div class="dd-layout-menu-toggle navbar-nav align-items-xl-center me-4 me-xl-0{{ isset($menuHorizontal) ? ' d-xl-none ' : '' }} {{ isset($contentNavbar) ? ' d-xl-none ' : '' }}">
  <button type="button" class="nav-item nav-link btn btn-link px-0 me-xl-6" aria-label="Ouvrir le menu admin">
    <i class="icon-base bx bx-menu icon-md"></i>
  </button>
</div>
@endif

<nav class="adm-crumbs" aria-label="Fil d’Ariane">
  <a href="{{ route('admin.dashboard') }}">Administration</a>
  @if ($admTitle !== '' && ! request()->routeIs('admin.dashboard'))
  <span aria-hidden="true">›</span><b aria-current="page">{{ $admTitle }}</b>
  @endif
</nav>

<div class="navbar-nav-right d-flex align-items-center justify-content-end" id="navbar-collapse">
  <ul class="navbar-nav flex-row align-items-center ms-md-auto gap-2">
    <li class="nav-item d-none d-sm-flex">
      <a class="adm-top-btn" href="{{ url('/fr') }}" target="_blank" rel="noopener">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12zM12 9a3 3 0 1 0 0 6a3 3 0 1 0 0-6"></path></svg>
        Voir le site
      </a>
    </li>
    @if (\Illuminate\Support\Facades\Route::has('admin.inbox.index') && $user?->hasPermission(\App\Models\RoleProfile::PERMISSION_CONTACT_LEADS_VIEW))
    <li class="nav-item d-none d-sm-flex">
      <a class="adm-top-bell" href="{{ route('admin.inbox.index') }}" aria-label="Demandes en attente : {{ $admPending }}">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9M10 21h4"></path></svg>
        @if ($admPending > 0)<span>{{ $admPending }}</span>@endif
      </a>
    </li>
    @endif

    <li class="nav-item dropdown-style-switcher dropdown me-2 me-xl-0">
      <button type="button" class="nav-link dropdown-toggle hide-arrow" data-bs-toggle="dropdown" aria-label="Theme" aria-expanded="false">
        <i class="icon-base bx bx-sun icon-md theme-icon-active"></i>
      </button>
      <ul class="dropdown-menu dropdown-menu-end dropdown-styles">
        <li>
          <button type="button" class="dropdown-item" data-theme="light">
            <span class="align-middle"><i class="icon-base bx bx-sun icon-md me-3"></i>Light</span>
          </button>
        </li>
        <li>
          <button type="button" class="dropdown-item" data-theme="dark">
            <span class="align-middle"><i class="icon-base bx bx-moon icon-md me-3"></i>Dark</span>
          </button>
        </li>
        <li>
          <button type="button" class="dropdown-item" data-theme="system">
            <span class="align-middle"><i class="icon-base bx bx-desktop icon-md me-3"></i>System</span>
          </button>
        </li>
      </ul>
    </li>

    <li class="nav-item navbar-dropdown dropdown-user dropdown">
      <button type="button" class="adm-account dropdown-toggle hide-arrow" data-bs-toggle="dropdown" aria-label="Menu utilisateur" aria-expanded="false">
        <span class="adm-avatar">{{ $initials }}</span>
        <span class="d-none d-md-inline">{{ $user?->name ?? 'Admin' }}</span>
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"></path></svg>
      </button>
      <ul class="dropdown-menu dropdown-menu-end">
        <li>
          <div class="dropdown-item-text">
            <div class="d-flex align-items-center">
              <div class="avatar avatar-online me-3">
                <span class="avatar-initial rounded-circle bg-label-primary">{{ $initials }}</span>
              </div>
              <div>
                <h6 class="mb-0">{{ $user?->name ?? 'Admin Dream Digital' }}</h6>
                <small class="text-body-secondary">{{ $user?->roleLabel() ?? 'Admin' }}</small>
              </div>
            </div>
          </div>
        </li>
        <li><div class="dropdown-divider my-1"></div></li>
        <li class="d-sm-none">
          <a class="dropdown-item" href="{{ url('/fr') }}" target="_blank" rel="noopener">
            <i class="icon-base bx bx-world icon-md me-3"></i><span>Voir le site</span>
          </a>
        </li>
        @if ($user?->canManageUsers())
        <li>
          <a class="dropdown-item" href="{{ route('admin.users.edit', $user) }}">
            <i class="icon-base bx bx-user icon-md me-3"></i><span>Mon compte</span>
          </a>
        </li>
        @endif
        <li>
          <a class="dropdown-item" href="{{ route('logout') }}"
            onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
            <i class="icon-base bx bx-power-off icon-md me-3"></i><span>Se déconnecter</span>
          </a>
        </li>
      </ul>
      <form method="POST" id="logout-form" action="{{ route('logout') }}">
        @csrf
      </form>
    </li>
  </ul>
</div>
