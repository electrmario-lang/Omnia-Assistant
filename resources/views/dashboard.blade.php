@extends('layouts.app')

@section('content')
<section class="min-h-screen overflow-y-auto bg-slate-950 p-4 text-slate-100 md:p-6">

    {{-- Header --}}
    <header class="rounded-2xl">
        <div class="flex flex-col gap-4 rounded-2xl border border-slate-700 bg-slate-900 p-6 shadow-xl md:flex-row md:items-center md:justify-between md:p-8">
            <div>
                <h1 class="text-2xl font-bold text-cyan-400 md:text-4xl">
                    {{ $assistantName ?? 'OmnIa' }} Control Center
                </h1>

                @auth
                    <p class="mt-2 text-sm text-slate-400">
                        Accesso:
                        <span class="font-bold text-slate-200">
                            {{ auth()->user()->name }}
                        </span>

                        <span class="mx-2 text-slate-600">|</span>

                        Ruolo:
                        <span class="font-bold {{ auth()->user()->isAdmin() ? 'text-cyan-300' : 'text-slate-300' }}">
                            {{ auth()->user()->role }}
                        </span>
                    </p>
                @endauth
            </div>

            @auth
                <form method="POST" action="{{ route('logout') }}">
                    @csrf

                    <button
                        type="submit"
                        class="rounded-xl border border-red-500 px-4 py-2 text-sm font-bold text-red-300 transition hover:bg-red-500/10"
                    >
                        Logout
                    </button>
                </form>
            @endauth
        </div>
    </header>

    {{-- Main --}}
    <main class="mt-6 rounded-3xl p-4 shadow-md md:p-6">
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-12 lg:items-stretch">

            {{-- Sidebar --}}
            <aside class="col-span-1 flex lg:col-span-2">
                <div class="flex w-full flex-col rounded-2xl border border-slate-700 bg-slate-900 p-4 shadow-xl">

                    {{-- Dashboard OmnIa / Home --}}
                    <a href="{{ route('dashboard.index') }}"
                       wire:navigate
                       class="mb-6 flex items-center justify-center rounded-2xl border p-3 shadow-md transition
                              {{ request()->routeIs('dashboard.index')
                                    ? 'border-cyan-500 bg-slate-800 shadow-blue-200'
                                    : 'border-slate-800 shadow-blue-400 hover:bg-slate-800 hover:shadow-blue-200'
                              }}">
                        <span class="font-bold {{ request()->routeIs('dashboard.index') ? 'text-cyan-300' : 'text-cyan-400' }}">
                            Dashboard OmnIa
                        </span>
                    </a>

                    {{-- Menu dinamico --}}
                    <nav class="flex flex-col gap-4">
                        @foreach ($menuItems as $item)
                            @continue($item->route_name === 'dashboard.index')

                            @php
                                $isAdminOnly = $item->route_name === 'dashboard.settings';
                                $canSeeItem = ! $isAdminOnly || auth()->user()?->isAdmin();
                                $isActive = request()->routeIs($item->route_name);
                            @endphp

                            @if ($canSeeItem)
                                <a href="{{ route($item->route_name) }}"
                                        wire:navigate
                                        class="grid grid-cols-[2rem_1fr] items-center rounded-xl border px-4 py-3 shadow-md transition
                                                {{ $isActive
                                                        ? 'border-cyan-500 bg-slate-800 shadow-blue-200'
                                                        : 'border-slate-800 shadow-blue-400 hover:bg-slate-800 hover:shadow-blue-200'
                                                }}">

                                        @php
                                        $iconMap = [
                                            'home' => '🏠',
                                            'dashboard' => '🧭',

                                            'devices' => '💡',
                                            'device' => '💡',

                                            'sensors' => '🌡️',
                                            'sensor' => '🌡️',

                                            'commands' => '⌨️',
                                            'command' => '⌨️',

                                            'jobs' => '⚙️',
                                            'settings' => '🔐',

                                            'database' => '🗄️',
                                            'archive' => '🗃️',
                                            'hard-drive' => '💾',
                                            'book-open' => '📖',

                                            'radar' => '📡',
                                            'activity' => '📈',
                                            'bell-ring' => '🔔',
                                            'calendar-clock' => '🕒',
                                            'list-timeline' => '📋',

                                            'bolt' => '⚡',
                                            'terminal' => '🖥️',
                                            'play' => '▶️',
                                            'wand' => '🪄',
                                        ];

                                        $icon = $iconMap[$item->icon] ?? $item->icon ?? '✦';
                                    @endphp

                                    <span class="flex justify-center text-lg">
                                        {{ $icon }}
                                    </span>

                                    <span class="font-bold {{ $isActive ? 'text-cyan-300' : 'text-blue-300' }}">
                                        {{ $item->label }}
                                    </span>
                                </a>
                            @endif
                        @endforeach
                    </nav>

                </div>
            </aside>

            {{-- Visualizer --}}
            <section class="col-span-1 lg:col-span-10">
                <div class="rounded-2xl border border-slate-800 p-4 shadow-md shadow-blue-400 transition hover:shadow-blue-200">

                    <h2 class="text-center font-bold text-cyan-400">
                        {{ $pageTitle ?? 'Dashboard' }}
                    </h2>

                    <div class="mt-6 rounded-2xl border border-slate-800 bg-slate-950/60 p-4 md:p-6">
                        @if (! empty($contentView) && view()->exists($contentView))
                            @include($contentView)
                        @else
                            <div class="rounded-2xl border border-yellow-500/40 bg-yellow-500/10 p-6 text-yellow-200">
                                Contenuto non disponibile.
                            </div>
                        @endif
                    </div>

                </div>
            </section>

        </div>
    </main>

</section>
@vite([
    'resources/js/passkeys-settings.js',
    'resources/js/settings-password.js',
    'resources/js/facial-check.js',
    'resources/js/omnia-events.js',
    'resources/js/omnia-ai.js',
    'resources/js/custom-select.js',
    'resources/js/omnia-system-analysis.js',
    'resources/js/omnia-ai-status.js',
])
@endsection