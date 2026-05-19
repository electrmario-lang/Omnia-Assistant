@extends('layouts.app')

@section('content')
<section class="min-h-screen bg-slate-950 p-6 text-slate-100">

    <div class="mx-auto max-w-5xl rounded-2xl border border-slate-700 bg-slate-900 p-8 shadow-xl">

        <div class="mb-8 flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
            <div>
                <h1 class="text-3xl font-bold text-cyan-400">
                    Dispositivi disattivati
                </h1>

                <p class="mt-2 text-sm text-slate-400">
                    Qui trovi i dispositivi disabilitati manualmente dal sistema.
                </p>
            </div>

            <a href="{{ route('dashboard.devices') }}"
               class="rounded-xl border border-slate-700 px-4 py-2 text-sm font-bold text-slate-300 transition hover:bg-slate-800">
                Torna ai dispositivi
            </a>
        </div>

        @if (session('success'))
            <div class="mb-6 rounded-xl border border-green-500/40 bg-green-500/10 p-4 text-sm font-bold text-green-300">
                {{ session('success') }}
            </div>
        @endif

        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            @forelse ($devices as $device)
                <div class="rounded-2xl border border-slate-800 bg-slate-950 p-4 shadow-md">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h4 class="font-bold text-slate-100">
                                {{ $device->name }}
                            </h4>

                            <p class="mt-1 text-xs text-slate-500">
                                {{ $device->identifier }}
                            </p>
                        </div>

                        <span class="rounded-full border border-slate-600 bg-slate-800 px-3 py-1 text-xs font-bold text-slate-300">
                            disattivato
                        </span>
                    </div>

                    <div class="mt-4 space-y-2 text-sm text-slate-400">
                        <p>
                            Tipo:
                            <span class="text-slate-200">
                                {{ $device->type }}
                            </span>
                        </p>

                        <p>
                            Ultimo segnale:
                            <span class="text-slate-200">
                                {{ $device->last_seen_at?->format('d/m/Y H:i') ?? 'Mai' }}
                            </span>
                        </p>

                        <p>
                            Ultima modifica:
                            <span class="text-slate-200">
                                {{ $device->updated_at?->format('d/m/Y H:i') ?? 'Mai' }}
                            </span>
                        </p>
                    </div>

                    <div class="mt-5 flex justify-end">
                        <form method="POST" action="{{ route('devices.activate', $device) }}">
                            @csrf
                            @method('PATCH')

                            <button
                                type="submit"
                                onclick="return confirm('Vuoi riattivare questo dispositivo?')"
                                class="rounded-xl border border-cyan-500 px-4 py-2 text-xs font-bold text-cyan-300 transition hover:bg-slate-800"
                            >
                                Riattiva
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="rounded-2xl border border-slate-800 bg-slate-950 p-6 text-slate-400">
                    Non ci sono dispositivi disattivati.
                </div>
            @endforelse
        </div>

    </div>

</section>
@endsection