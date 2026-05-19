@extends('layouts.app')

@section('content')
<section class="min-h-screen bg-slate-950 p-6 text-slate-100">

    <div class="mx-auto max-w-3xl rounded-2xl border border-slate-700 bg-slate-900 p-8 shadow-xl">

        <div class="mb-8 flex items-center justify-between gap-4">
            <div>
                <h1 class="text-3xl font-bold text-cyan-400">
                    Aggiungi dispositivo
                </h1>

                <p class="mt-2 text-sm text-slate-400">
                    Registra un nuovo dispositivo nel sistema OmnIa.
                </p>
            </div>

            <a href="{{ route('dashboard.devices') }}"
               class="rounded-xl border border-slate-700 px-4 py-2 text-sm font-bold text-slate-300 transition hover:bg-slate-800">
                Torna indietro
            </a>
        </div>

        @if ($errors->any())
            <div class="mb-6 rounded-xl border border-red-500/40 bg-red-500/10 p-4 text-sm text-red-300">
                <p class="font-bold">Ci sono errori nel form:</p>

                <ul class="mt-2 list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('devices.store') }}" class="space-y-5">
            @csrf

            <div>
                <label for="name" class="mb-2 block text-sm font-bold text-slate-300">
                    Nome dispositivo
                </label>

                <input
                    id="name"
                    name="name"
                    type="text"
                    value="{{ old('name') }}"
                    placeholder="Es. Raspberry Pi Centrale"
                    class="w-full rounded-xl border border-slate-700 bg-slate-950 px-4 py-3 text-slate-100 outline-none transition focus:border-cyan-500"
                >
            </div>

            <div>
                <label for="type" class="mb-2 block text-sm font-bold text-slate-300">
                    Tipo
                </label>

                <select
                    id="type"
                    name="type"
                    class="w-full rounded-xl border border-slate-700 bg-slate-950 px-4 py-3 text-slate-100 outline-none transition focus:border-cyan-500"
                >
                    <option value="generic" @selected(old('type') === 'generic')>Generico</option>
                    <option value="hub" @selected(old('type') === 'hub')>Hub</option>
                    <option value="sensor" @selected(old('type') === 'sensor')>Sensore</option>
                    <option value="light" @selected(old('type') === 'light')>Luce</option>
                    <option value="display" @selected(old('type') === 'display')>Display</option>
                    <option value="speaker" @selected(old('type') === 'speaker')>Speaker</option>
                    <option value="microphone" @selected(old('type') === 'microphone')>Microfono</option>
                </select>
            </div>

            <div>
                <label for="identifier" class="mb-2 block text-sm font-bold text-slate-300">
                    Identificativo tecnico
                </label>

                <input
                    id="identifier"
                    name="identifier"
                    type="text"
                    value="{{ old('identifier') }}"
                    placeholder="Es. living_room_temp_01"
                    class="w-full rounded-xl border border-slate-700 bg-slate-950 px-4 py-3 text-slate-100 outline-none transition focus:border-cyan-500"
                >

                <p class="mt-2 text-xs text-slate-500">
                    Deve essere unico. Usalo come codice tecnico del dispositivo.
                </p>
            </div>

            <div>
                <label for="status" class="mb-2 block text-sm font-bold text-slate-300">
                    Stato iniziale
                </label>

                <select
                    id="status"
                    name="status"
                    class="w-full rounded-xl border border-slate-700 bg-slate-950 px-4 py-3 text-slate-100 outline-none transition focus:border-cyan-500"
                >
                    <option value="offline" @selected(old('status') === 'offline')>Offline</option>
                    <option value="online" @selected(old('status') === 'online')>Online</option>
                    <option value="maintenance" @selected(old('status') === 'maintenance')>Manutenzione</option>
                </select>
            </div>

            <label class="flex items-center gap-3 rounded-xl border border-slate-800 bg-slate-950 p-4">
                <input
                    type="checkbox"
                    name="active"
                    value="1"
                    checked
                    class="h-4 w-4 rounded border-slate-700 bg-slate-950"
                >

                <span class="text-sm font-bold text-slate-300">
                    Dispositivo attivo
                </span>
            </label>

            <div class="flex justify-end gap-3 pt-4">
                <a href="{{ route('dashboard.devices') }}"
                   class="rounded-xl border border-slate-700 px-5 py-3 text-sm font-bold text-slate-300 transition hover:bg-slate-800">
                    Annulla
                </a>

                <button
                    type="submit"
                    class="rounded-xl border border-cyan-500 px-5 py-3 text-sm font-bold text-cyan-300 transition hover:bg-slate-800"
                >
                    Salva dispositivo
                </button>
            </div>
        </form>

    </div>

</section>
@endsection