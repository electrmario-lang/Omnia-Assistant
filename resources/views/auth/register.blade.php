@extends('layouts.app')

@section('content')
<section class="flex min-h-screen items-center justify-center bg-slate-950 px-4 py-10 text-white">
    <div class="w-full max-w-md rounded-2xl border border-slate-800 bg-slate-900 p-6 shadow-2xl">
        <div class="mb-6 text-center">
            <h1 class="text-2xl font-black text-cyan-300">
                Crea account
            </h1>

            <p class="mt-2 text-sm text-slate-400">
                Registrati per accedere alla dashboard OmnIa.
            </p>
        </div>

        <form id="register-form" class="grid gap-4">
            @csrf

            <div>
                <label for="name" class="mb-2 block text-sm font-bold text-slate-300">
                    Nome
                </label>

                <input
                    type="text"
                    id="name"
                    name="name"
                    autocomplete="name"
                    class="w-full rounded-xl border border-slate-700 bg-slate-950 px-4 py-3 text-sm text-white outline-none transition placeholder:text-slate-500 focus:border-cyan-400"
                    placeholder="Il tuo nome"
                >

                <p data-error-for="name" class="mt-2 hidden text-xs font-semibold text-red-300"></p>
            </div>

            <div>
                <label for="email" class="mb-2 block text-sm font-bold text-slate-300">
                    Email
                </label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    autocomplete="email"
                    class="w-full rounded-xl border border-slate-700 bg-slate-950 px-4 py-3 text-sm text-white outline-none transition placeholder:text-slate-500 focus:border-cyan-400"
                    placeholder="email@example.com"
                >

                <p data-error-for="email" class="mt-2 hidden text-xs font-semibold text-red-300"></p>
            </div>

            <div>
                <label for="password" class="mb-2 block text-sm font-bold text-slate-300">
                    Password
                </label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    autocomplete="new-password"
                    class="w-full rounded-xl border border-slate-700 bg-slate-950 px-4 py-3 text-sm text-white outline-none transition placeholder:text-slate-500 focus:border-cyan-400"
                    placeholder="Minimo 8 caratteri"
                >

                <p data-error-for="password" class="mt-2 hidden text-xs font-semibold text-red-300"></p>
            </div>

            <div>
                <label for="password_confirmation" class="mb-2 block text-sm font-bold text-slate-300">
                    Conferma password
                </label>

                <input
                    type="password"
                    id="password_confirmation"
                    name="password_confirmation"
                    autocomplete="new-password"
                    class="w-full rounded-xl border border-slate-700 bg-slate-950 px-4 py-3 text-sm text-white outline-none transition placeholder:text-slate-500 focus:border-cyan-400"
                    placeholder="Ripeti la password"
                >

                <p data-error-for="password_confirmation" class="mt-2 hidden text-xs font-semibold text-red-300"></p>
            </div>

            <button
                type="submit"
                id="register-btn"
                class="mt-2 rounded-xl bg-cyan-500 px-5 py-3 text-sm font-bold text-slate-950 transition hover:bg-cyan-400 disabled:cursor-not-allowed disabled:opacity-50"
            >
                Crea account
            </button>
        </form>

        <div class="mt-6 text-center text-sm text-slate-400">
            Hai già un account?

            <a href="{{ route('login') }}" class="font-bold text-cyan-300 hover:text-cyan-200">
                Accedi
            </a>
        </div>
    </div>
</section>

@vite(['resources/js/register.js'])
@endsection