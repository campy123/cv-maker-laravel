<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Administration') · CV Maker</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />
    <style>[x-cloak] { display: none !important; }</style>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-900 antialiased">
    <div x-data="{ mobileNavOpen: false }" class="min-h-screen lg:flex">
        <aside class="hidden w-64 shrink-0 border-r border-slate-200 bg-white lg:flex lg:flex-col">
            <a href="{{ route('admin.dashboard') }}" class="flex h-20 items-center gap-3 border-b border-slate-100 px-6">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-600 text-sm font-bold text-white">CV</span>
                <span>
                    <span class="block text-sm font-semibold tracking-tight">CV Maker</span>
                    <span class="block text-xs text-slate-500">Administration</span>
                </span>
            </a>

            <nav aria-label="Navigation administrative" class="flex-1 space-y-1 px-3 py-6">
                @php
                    $adminNavigation = [
                        ['label' => 'Dashboard', 'icon' => '▦', 'route' => 'admin.dashboard', 'activeRoute' => 'admin.dashboard'],
                        ['label' => 'Utilisateurs', 'icon' => '♙', 'route' => 'admin.users.index', 'activeRoute' => 'admin.users.*'],
                        ['label' => 'CV', 'icon' => '▤', 'route' => 'admin.resumes.index', 'activeRoute' => 'admin.resumes.*'],
                        ['label' => 'Versions', 'icon' => '▱'],
                        ['label' => 'Paiements', 'icon' => '◈', 'route' => 'admin.payments.index', 'activeRoute' => 'admin.payments.*'],
                        ['label' => 'Analytics', 'icon' => '▥', 'route' => 'admin.analytics.index', 'activeRoute' => 'admin.analytics.*'],
                        ['label' => 'Paramètres', 'icon' => '⚙'],
                    ];
                @endphp
                @foreach ($adminNavigation as $item)
                    @if (isset($item['route']))
                        @php($isActive = request()->routeIs($item['activeRoute']))
                        <a href="{{ route($item['route']) }}" @if($isActive) aria-current="page" @endif class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold {{ $isActive ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-50' }}">
                            <span aria-hidden="true" class="w-5 text-center text-base">{{ $item['icon'] }}</span>
                            {{ $item['label'] }}
                        </a>
                    @else
                        <div aria-disabled="true" title="Bientôt disponible" class="flex cursor-not-allowed items-center gap-3 rounded-xl px-3 py-2.5 text-sm text-slate-400">
                            <span aria-hidden="true" class="w-5 text-center text-base">{{ $item['icon'] }}</span>
                            <span class="flex-1">{{ $item['label'] }}</span>
                            <span class="text-[10px] font-medium uppercase tracking-wide">Bientôt</span>
                        </div>
                    @endif
                @endforeach
            </nav>

            <div class="border-t border-slate-100 p-4">
                <div class="truncate text-sm font-medium">{{ $admin->name }}</div>
                <div class="mt-0.5 text-xs font-medium text-indigo-600">Administrateur</div>
            </div>
        </aside>

        <div class="min-w-0 flex-1">
            <header class="sticky top-0 z-20 border-b border-slate-200 bg-white/95 backdrop-blur">
                <div class="flex h-16 items-center justify-between px-4 sm:px-6 lg:px-8">
                    <div class="flex items-center gap-3">
                        <button type="button" @click="mobileNavOpen = !mobileNavOpen" :aria-expanded="mobileNavOpen.toString()" aria-controls="admin-mobile-nav" class="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 lg:hidden">
                            <span class="sr-only">Ouvrir la navigation</span>
                            <svg x-show="!mobileNavOpen" xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16" /></svg>
                            <svg x-cloak x-show="mobileNavOpen" xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" d="m6 6 12 12M18 6 6 18" /></svg>
                        </button>
                        <div>
                            <p class="text-xs font-medium uppercase tracking-[0.14em] text-slate-400">CV Maker</p>
                            <p class="text-sm font-semibold">Administration</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-3 sm:gap-5">
                        <div class="hidden text-right sm:block">
                            <p class="max-w-48 truncate text-sm font-medium">{{ $admin->name }}</p>
                            <p class="text-xs text-slate-500">Administrateur</p>
                        </div>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-600 transition hover:border-slate-300 hover:bg-slate-50 sm:px-4 sm:text-sm">Déconnexion</button>
                        </form>
                    </div>
                </div>

                <div id="admin-mobile-nav" x-cloak x-show="mobileNavOpen" x-transition class="border-t border-slate-100 bg-white px-3 py-3 lg:hidden">
                    <nav aria-label="Navigation administrative mobile" class="grid grid-cols-2 gap-1 sm:grid-cols-3">
                        @foreach ($adminNavigation as $item)
                            @if (isset($item['route']))
                                @php($isActive = request()->routeIs($item['activeRoute']))
                                <a href="{{ route($item['route']) }}" @if($isActive) aria-current="page" @endif class="flex items-center gap-2 rounded-lg px-3 py-2.5 text-sm font-semibold {{ $isActive ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-50' }}">
                                    <span aria-hidden="true">{{ $item['icon'] }}</span>{{ $item['label'] }}
                                </a>
                            @else
                                <div aria-disabled="true" class="flex items-center gap-2 rounded-lg px-3 py-2.5 text-sm text-slate-400">
                                    <span aria-hidden="true">{{ $item['icon'] }}</span><span class="min-w-0 flex-1 truncate">{{ $item['label'] }}</span><span class="text-[9px] uppercase tracking-wide">Bientôt</span>
                                </div>
                            @endif
                        @endforeach
                    </nav>
                </div>
            </header>

            <main class="mx-auto w-full max-w-[1600px] px-4 py-6 sm:px-6 sm:py-8 lg:px-8 lg:py-10">
                @yield('content')
            </main>
        </div>
    </div>
</body>
</html>
