@extends('layouts.app')

@section('content')
<section class="flex min-h-screen items-center justify-center bg-slate-950 p-6 text-slate-100">

    <div class="w-full max-w-md rounded-2xl border border-slate-700 bg-slate-900 p-8 shadow-xl">

        <div class="mb-8 text-center">
            <h1 class="text-3xl font-bold text-cyan-400">
                OmnIa Login
            </h1>

            <p class="mt-2 text-sm text-slate-400">
                Accedi al pannello di controllo.
            </p>
        </div>

        @if ($errors->any())
            <div class="mb-6 rounded-xl border border-red-500/40 bg-red-500/10 p-4 text-sm text-red-300">
                Credenziali non valide.
            </div>
        @endif

        <div id="face-login-gate" class="mb-6 rounded-2xl border border-cyan-500/30 bg-slate-950/80 p-4">
            <div class="relative overflow-hidden rounded-xl border border-slate-800 bg-black">
                <video
                    id="face-login-video"
                    class="aspect-video w-full object-cover"
                    autoplay
                    muted
                    playsinline
                ></video>

                <canvas
                    id="face-login-canvas"
                    class="pointer-events-none absolute inset-0 h-full w-full"
                ></canvas>
            </div>

            <div class="mt-4 space-y-2 text-center">
                <p id="face-login-status" class="text-sm font-bold text-cyan-300">
                    Avvio riconoscimento facciale...
                </p>

                <p id="face-login-timer" class="text-xs text-slate-400">
                    Mantieni il volto visibile per 2 secondi.
                </p>
            </div>

            <button
                type="button"
                id="face-login-retry-btn"
                class="mt-4 hidden w-full rounded-xl border border-cyan-500/60 px-4 py-3 text-sm font-bold text-cyan-300 transition hover:bg-slate-800"
            >
                Riprova riconoscimento
            </button>
        </div>

        <div id="login-auth-panel" class="hidden">
        <form method="POST" action="{{ route('login.store') }}" class="space-y-5">
            @csrf

            <div>
                <label for="email" class="mb-2 block text-sm font-bold text-slate-300">
                    Email
                </label>

                <input
                    id="email"
                    name="email"
                    type="email"
                    value="{{ old('email') }}"
                    required
                    autofocus
                    class="w-full rounded-xl border border-slate-700 bg-slate-950 px-4 py-3 text-slate-100 outline-none transition focus:border-cyan-500"
                >
            </div>

            <div>
                <label for="password" class="mb-2 block text-sm font-bold text-slate-300">
                    Password
                </label>

                <input
                    id="password"
                    name="password"
                    type="password"
                    required
                    class="w-full rounded-xl border border-slate-700 bg-slate-950 px-4 py-3 text-slate-100 outline-none transition focus:border-cyan-500"
                >
            </div>

            <label class="flex items-center gap-3 rounded-xl border border-slate-800 bg-slate-950 p-4">
                <input
                    type="checkbox"
                    name="remember"
                    value="1"
                    class="h-4 w-4 rounded border-slate-700 bg-slate-950"
                >

                <span class="text-sm font-bold text-slate-300">
                    Ricordami
                </span>
            </label>

            <button
                type="submit"
                class="w-full rounded-xl border border-cyan-500 px-5 py-3 text-sm font-bold text-cyan-300 transition hover:bg-slate-800"
            >
                Accedi
            </button>
            <button
                type="button"
                id="passkey-login-btn"
                class="group w-full rounded-xl border border-cyan-500/60 bg-slate-950/70 px-5 py-3 text-sm font-bold text-cyan-300 shadow-lg shadow-cyan-950/20 transition hover:bg-slate-800 hover:text-cyan-200 disabled:cursor-not-allowed disabled:opacity-60"
            >
                <span class="inline-flex items-center justify-center gap-2">
                    <span class="text-base">🔐</span>
                    <span>Accedi con Passkey</span>
                </span>
            </button>

            <p class="mt-2 text-center text-xs text-slate-400">
                Usa Windows Hello, impronta, volto o una passkey salvata.
            </p>
            <p class="mt-2 text-center text-xs text-slate-400">
                Usa Windows Hello, impronta o volto se hai già registrato una passkey.
            </p>
        </form>
</div>
        <div class="mt-6 text-center text-sm text-slate-400">
            Non hai un account?

            <a href="{{ route('register') }}" class="font-bold text-cyan-300 transition hover:text-cyan-200">
                Registrati
            </a>
        </div>
    </div>

</section>

@vite(['resources/js/login.js', 'resources/js/face-login.js'])
@endsection