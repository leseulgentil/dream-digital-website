@php
use Illuminate\Support\Facades\Route;
$configData = Helper::appClasses();
// Icônes de la maquette admin (Proposition C · style Dialo).
$admIcons = [
  'chart' => 'M4 20V10M10 20V4M16 20v-7M22 20H2', 'mail' => 'M3 6h18v12H3zM3 7l9 6 9-6',
  'inbox' => 'M3 13l3-8h12l3 8v6H3zM3 13h5l1 3h6l1-3h5', 'trash' => 'M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3',
  'doc' => 'M6 2h9l4 4v16H6zM14 2v5h5M9 13h7M9 17h7', 'book' => 'M4 5a2 2 0 0 1 2-2h12v16H6a2 2 0 0 0-2 2zM4 21V5',
  'list' => 'M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01', 'layers' => 'M12 3l9 5-9 5-9-5zM3 13l9 5 9-5',
  'image' => 'M3 5h18v14H3zM3 16l5-5 4 4 3-3 6 6M15.5 9.5a1.5 1.5 0 1 0 0-.01', 'search' => 'M11 4a7 7 0 1 0 0 14a7 7 0 1 0 0-14M20 20l-3.5-3.5',
  'tag' => 'M3 5v6l9 9 8-8-9-9H5zM7.5 7.5h.01', 'pulse' => 'M3 12h4l3-8 4 16 3-8h4',
  'pin' => 'M12 21s-7-6.2-7-11a7 7 0 0 1 14 0c0 4.8-7 11-7 11zM12 12.5a2.5 2.5 0 1 0 0-5a2.5 2.5 0 0 0 0 5',
  'users' => 'M16 20v-1a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v1M9 11a4 4 0 1 0 0-8a4 4 0 0 0 0 8M22 20v-1a4 4 0 0 0-3-3.9',
  'shield' => 'M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z', 'wa' => 'M20 12a8 8 0 0 1-11.6 7.1L4 20l1-4.2A8 8 0 1 1 20 12z',
  'star' => 'M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9z', 'clock' => 'M12 3a9 9 0 1 0 0 18a9 9 0 1 0 0-18M12 7v5l3 2',
  'lock' => 'M5 11h14v10H5zM8 11V7a4 4 0 0 1 8 0v4', 'eye' => 'M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12zM12 9a3 3 0 1 0 0 6a3 3 0 1 0 0-6',
];
$admCounts = rescue(fn () => auth()->check() ? app(\App\Services\Inbox\Inbox::class)->counts() : [], [], false);
@endphp

<aside id="dd-layout-menu" class="dd-layout-menu dd-menu-vertical menu dd-bg-menu-theme"
    @foreach ($configData['menuAttributes'] as $attribute => $value)
  {{ $attribute }}="{{ $value }}" @endforeach>

  <!-- ! Hide app brand if navbar-full -->
  @if (!isset($navbarFull))
  <div class="dd-app-brand demo adm-brand">
    <a href="{{ route('admin.dashboard') }}" class="dd-app-brand-link">
      <span class="adm-brand-mark" aria-hidden="true"><img src="{{ asset('img/brand/logo-dd-icon.svg') }}" alt="" width="22" height="24"></span>
      <span class="adm-brand-text"><b>Dream Digital</b><span>Administration</span></span>
    </a>

    <button type="button" class="dd-layout-menu-toggle dd-menu-link text-large ms-auto border-0 bg-transparent" aria-label="Fermer le menu admin">
      <i class="icon-base bx bx-chevron-left"></i>
    </button>
  </div>
  @endif

  <div class="dd-menu-inner-shadow"></div>

  <ul class="dd-menu-inner py-1">
    @foreach ($menuData[0]->menu as $menu)
    {{-- adding active and open class if child is active --}}

    {{-- menu headers --}}
    @if (isset($menu->menuHeader))
    <li class="dd-menu-header small">
      <span class="dd-menu-header-text">{{ __($menu->menuHeader) }}</span>
    </li>
    @else
    @continue((isset($menu->hidden) && $menu->hidden) || (isset($menu->enabled) && ! $menu->enabled))
    @continue(isset($menu->ability) && ! (auth()->user()?->{$menu->ability}() ?? false))
    {{-- permission : une chaine, ou une liste (l'une ou l'autre suffit) --}}
    @continue(isset($menu->permission) && ! (auth()->user()?->hasAnyPermission((array) $menu->permission) ?? false))

    {{-- active menu method --}}
    @php
    $activeClass = null;
    $currentRouteName = Route::currentRouteName();
    $menuUrl = isset($menu->url) ? (string) $menu->url : '';
    $menuUrlPath = trim((string) (parse_url($menuUrl, PHP_URL_PATH) ?? ''), '/');
    $menuUrlQuery = (string) (parse_url($menuUrl, PHP_URL_QUERY) ?? '');
    $menuQueryParams = [];
    parse_str($menuUrlQuery, $menuQueryParams);
    $menuHasQuery = $menuQueryParams !== [];
    $menuQueryMatches = collect($menuQueryParams)->every(
      fn ($value, $key) => (string) request()->query($key) === (string) $value
    );
    $currentPath = trim(request()->path(), '/');
    $blogFilterIsActive = $currentPath === 'admin/pages' && request()->query('section') === 'blog';
    $menuSlug = $menu->slug ?? null;
    $routeName = (string) $currentRouteName;
    $slugMatches = is_string($menuSlug) && (
      $routeName === $menuSlug
      || str_starts_with($routeName, $menuSlug . '.')
    );

    if ($menuHasQuery) {
      if ($menuUrlPath === $currentPath && $menuQueryMatches) {
        $activeClass = 'active';
      }
    } elseif (! $blogFilterIsActive && $slugMatches) {
      $activeClass = 'active';
    } elseif (isset($menu->submenu)) {
      if (is_array($menuSlug)) {
        foreach ($menuSlug as $slug) {
          if (str_starts_with($routeName, (string) $slug)) {
            $activeClass = 'active open';
          }
        }
      } elseif (is_string($menuSlug) && str_starts_with($routeName, $menuSlug)) {
        $activeClass = 'active open';
      }
    }
    @endphp

    {{-- main menu --}}
    <li class="dd-menu-item {{ $activeClass }}">
      <a href="{{ isset($menu->url) ? url($menu->url) : 'javascript:void(0);' }}"
        class="{{ isset($menu->submenu) ? 'dd-menu-link dd-menu-toggle' : 'dd-menu-link' }}" @if ($activeClass === 'active') aria-current="page" @endif @if (isset($menu->target) and
        !empty($menu->target)) target="_blank" @endif>
        @if (isset($menu->svg) && isset($admIcons[$menu->svg]))
        <svg class="adm-ico" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $admIcons[$menu->svg] }}"></path></svg>
        @elseif (isset($menu->icon))
        <i class="{{ $menu->icon }}"></i>
        @endif
        <div>{{ isset($menu->name) ? __($menu->name) : '' }}</div>
        @if (isset($menu->count) && ($admCounts[$menu->count] ?? 0) > 0)
        <span class="adm-count" aria-label="{{ $admCounts[$menu->count] }} en attente">{{ $admCounts[$menu->count] }}</span>
        @endif
        @isset($menu->badge)
        <div class="badge bg-{{ $menu->badge[0] }} rounded-pill ms-auto">{{ $menu->badge[1] }}</div>
        @endisset
      </a>

      {{-- submenu --}}
      @isset($menu->submenu)
      @include('layouts.sections.menu.submenu', ['menu' => $menu->submenu])
      @endisset
    </li>
    @endif
    @endforeach
  </ul>

  @auth
  <div class="adm-side-foot">Rôle : <b>{{ auth()->user()->roleLabel() }}</b></div>
  @endauth
</aside>
