<?php


use App\Http\Controllers\AppSettingController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeviceController;
use App\Http\Controllers\OmniaActionController;
use App\Http\Controllers\OmniaEventController;
use App\Http\Controllers\OmniaMemoryController;
use App\Models\FaceProfile;
use App\Models\FaceProfileSample;
use App\Models\OmniaEvent;
use App\Services\OmniaBrainService;
use App\Services\OmniaMemoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rules\Password;
/*
|--------------------------------------------------------------------------
| Auth pubbliche
|--------------------------------------------------------------------------
*/

Route::get('/login', [AuthController::class, 'showLogin'])
    ->name('login');

Route::post('/login', [AuthController::class, 'login'])
    ->name('login.store');

Route::get('/register', [AuthController::class, 'showRegister'])
    ->name('register');

Route::post('/register', [AuthController::class, 'register'])
    ->name('register.store');

Route::post('/login/face/verify', function (Request $request) {
    $validated = $request->validate([
        'descriptor' => ['required', 'array', 'size:128'],
        'descriptor.*' => ['required', 'numeric'],
    ]);

    $loginDescriptor = array_map('floatval', $validated['descriptor']);

    $distance = function (array $a, array $b): float {
        $sum = 0;

        foreach ($a as $index => $value) {
            $diff = $value - (float) ($b[$index] ?? 0);
            $sum += $diff * $diff;
        }

        return sqrt($sum);
    };

    $threshold = 0.55;

    $bestProfile = null;
    $bestDistance = null;

    $profiles = FaceProfile::query()
        ->where('is_trusted', true)
        ->with('samples')
        ->get();

    foreach ($profiles as $profile) {
        $descriptors = [];

        if (is_array($profile->descriptor) && count($profile->descriptor) === 128) {
            $descriptors[] = $profile->descriptor;
        }

        foreach ($profile->samples as $sample) {
            if (is_array($sample->descriptor) && count($sample->descriptor) === 128) {
                $descriptors[] = $sample->descriptor;
            }
        }

        foreach ($descriptors as $savedDescriptor) {
            $currentDistance = $distance($loginDescriptor, $savedDescriptor);

            if ($bestDistance === null || $currentDistance < $bestDistance) {
                $bestDistance = $currentDistance;
                $bestProfile = $profile;
            }
        }
    }

    if (! $bestProfile || $bestDistance === null || $bestDistance > $threshold) {
        session()->forget('face_login_verified');

        return response()->json([
            'ok' => true,
            'recognized' => false,
            'trusted' => false,
            'message' => 'Volto non riconosciuto.',
            'distance' => $bestDistance,
        ]);
    }

    $bestProfile->update([
        'last_seen_at' => now(),
    ]);

    session()->put('face_login_verified', [
        'face_profile_id' => $bestProfile->id,
        'name' => $bestProfile->name,
        'verified_at' => now()->toISOString(),
    ]);

    return response()->json([
        'ok' => true,
        'recognized' => true,
        'trusted' => true,
        'profile' => [
            'id' => $bestProfile->id,
            'name' => $bestProfile->name,
            'label' => $bestProfile->label,
        ],
        'distance' => round($bestDistance, 4),
        'message' => "{$bestProfile->name} riconosciuto.",
    ]);
})->middleware('throttle:30,1')->name('login.face.verify'); 

/*
|--------------------------------------------------------------------------
| Dashboard protetta - utenti loggati
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])
        ->name('logout');

    Route::get('/', [DashboardController::class, 'show'])
        ->name('dashboard.index');

    Route::get('/dispositivi', [DashboardController::class, 'show'])
        ->name('dashboard.devices');

    Route::get('/sensori', [DashboardController::class, 'show'])
        ->name('dashboard.sensors');

    Route::get('/comandi', [DashboardController::class, 'show'])
        ->name('dashboard.commands');

    Route::get('/jobs', [DashboardController::class, 'show'])
        ->name('dashboard.jobs');
});

/*
|--------------------------------------------------------------------------
| Area admin
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'admin'])->group(function () {
    Route::get('/impostazioni', [DashboardController::class, 'show'])
        ->name('dashboard.settings');

    Route::put('/impostazioni', [AppSettingController::class, 'update'])
        ->name('settings.update');

    Route::put('/impostazioni/password', function (Request $request) {
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        if (! Hash::check($validated['current_password'], $request->user()->password)) {
            return response()->json([
                'message' => 'La password attuale non è corretta.',
                'errors' => [
                    'current_password' => ['La password attuale non è corretta.'],
                ],
            ], 422);
        }

        $request->user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        return response()->json([
            'ok' => true,
            'message' => 'Password aggiornata correttamente.',
        ]);
    })->name('settings.password.update');

    Route::get('/dispositivi/crea', [DeviceController::class, 'create'])
        ->name('devices.create');

    Route::post('/dispositivi', [DeviceController::class, 'store'])
        ->name('devices.store');

    Route::get('/dispositivi/disattivati', [DeviceController::class, 'inactive'])
        ->name('devices.inactive');

    Route::get('/dispositivi/{device}/modifica', [DeviceController::class, 'edit'])
        ->name('devices.edit');

    Route::put('/dispositivi/{device}', [DeviceController::class, 'update'])
        ->name('devices.update');

    Route::patch('/dispositivi/{device}/disattiva', [DeviceController::class, 'deactivate'])
        ->name('devices.deactivate');

    Route::patch('/dispositivi/{device}/riattiva', [DeviceController::class, 'activate'])
        ->name('devices.activate');

    Route::get('/memorie', [DashboardController::class, 'show'])
    ->name('omnia.memories.index');

    Route::put('/memorie/{memory}', [OmniaMemoryController::class, 'update'])
        ->name('omnia.memories.update');

    Route::delete('/memorie/{memory}', [OmniaMemoryController::class, 'destroy'])
        ->name('omnia.memories.destroy');
    
    Route::get('/eventi', [DashboardController::class, 'show'])
    ->name('omnia.events.index');

    Route::get('/azioni', [DashboardController::class, 'show'])
    ->name('omnia.actions.index');

    Route::post('/azioni/{action}/approve', [OmniaActionController::class, 'approve'])
        ->name('omnia.actions.approve');

    Route::post('/azioni/{action}/cancel', [OmniaActionController::class, 'cancel'])
        ->name('omnia.actions.cancel');
});

/*
|--------------------------------------------------------------------------
| Passkey route custom
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->get('/user/passkeys/list', function (Request $request) {
    return response()->json([
        'passkeys' => $request->user()
            ->passkeys()
            ->latest()
            ->get()
            ->map(fn ($passkey) => [
                'id' => $passkey->id,
                'name' => $passkey->name,
                'last_used_at' => $passkey->last_used_at?->format('d/m/Y H:i'),
                'created_at' => $passkey->created_at?->format('d/m/Y H:i'),
            ]),
    ]);
})->name('passkeys.list');

Route::middleware('auth')->patch('/user/passkeys/{passkey}/rename', function (Request $request, $passkey) {
    $validated = $request->validate([
        'name' => ['required', 'string', 'max:255'],
    ]);

    $userPasskey = $request->user()
        ->passkeys()
        ->whereKey($passkey)
        ->firstOrFail();

    $userPasskey->update([
        'name' => $validated['name'],
    ]);

    return response()->json([
        'ok' => true,
        'passkey' => [
            'id' => $userPasskey->id,
            'name' => $userPasskey->name,
        ],
    ]);
})->name('passkeys.rename');

/*
|--------------------------------------------------------------------------
| Face profiles route
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'admin'])
    ->prefix('face-profiles')
    ->name('face-profiles.')
    ->group(function () {
        Route::get('/', function () {
            return response()->json([
                'profiles' => FaceProfile::query()
                    ->with('samples')
                    ->latest()
                    ->get()
                    ->map(fn (FaceProfile $profile) => [
                        'id' => $profile->id,
                        'name' => $profile->name,
                        'label' => $profile->label,
                        'notes' => $profile->notes,
                        'descriptor' => $profile->descriptor,

                        'samples' => $profile->samples->map(fn (FaceProfileSample $sample) => [
                            'id' => $sample->id,
                            'name' => $sample->name,
                            'descriptor' => $sample->descriptor,
                            'detection_score' => $sample->detection_score,
                            'created_at' => $sample->created_at?->format('d/m/Y H:i'),
                        ]),

                        'samples_count' => $profile->samples->count(),
                        'is_trusted' => $profile->is_trusted,
                        'last_seen_at' => $profile->last_seen_at?->format('d/m/Y H:i'),
                        'created_at' => $profile->created_at?->format('d/m/Y H:i'),
                    ]),
            ]);
        })->name('index');

        Route::post('/', function (Request $request) {
            $validated = $request->validate([
                'name' => ['required', 'string', 'max:255'],
                'label' => ['nullable', 'string', 'max:255'],
                'notes' => ['nullable', 'string', 'max:2000'],
                'descriptor' => ['required', 'array', 'size:128'],
                'descriptor.*' => ['required', 'numeric'],
                'is_trusted' => ['nullable', 'boolean'],
                'detection_score' => ['nullable', 'numeric'],
            ]);

            $profile = FaceProfile::create([
                'created_by' => $request->user()->id,
                'name' => $validated['name'],
                'label' => $validated['label'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'descriptor' => $validated['descriptor'],
                'is_trusted' => $request->boolean('is_trusted', true),
            ]);

            $profile->samples()->create([
                'name' => 'Campione principale',
                'descriptor' => $validated['descriptor'],
                'detection_score' => $validated['detection_score'] ?? null,
            ]);

            return response()->json([
                'ok' => true,
                'message' => 'Volto registrato correttamente.',
                'profile' => [
                    'id' => $profile->id,
                    'name' => $profile->name,
                    'label' => $profile->label,
                    'notes' => $profile->notes,
                    'descriptor' => $profile->descriptor,
                    'samples_count' => $profile->samples()->count(),
                    'is_trusted' => $profile->is_trusted,
                ],
            ]);
        })->name('store');

        Route::post('/{faceProfile}/samples', function (Request $request, FaceProfile $faceProfile) {
            $validated = $request->validate([
                'descriptor' => ['required', 'array', 'size:128'],
                'descriptor.*' => ['required', 'numeric'],
                'name' => ['nullable', 'string', 'max:255'],
                'detection_score' => ['nullable', 'numeric'],
            ]);

            $sample = $faceProfile->samples()->create([
                'name' => $validated['name'] ?? 'Campione volto',
                'descriptor' => $validated['descriptor'],
                'detection_score' => $validated['detection_score'] ?? null,
            ]);

            return response()->json([
                'ok' => true,
                'message' => 'Nuovo campione volto aggiunto.',
                'sample' => [
                    'id' => $sample->id,
                    'name' => $sample->name,
                    'detection_score' => $sample->detection_score,
                ],
            ]);
        })->name('samples.store');

        Route::patch('/{faceProfile}/trusted', function (Request $request, FaceProfile $faceProfile) {
            $validated = $request->validate([
                'is_trusted' => ['required', 'boolean'],
            ]);

            $faceProfile->update([
                'is_trusted' => $validated['is_trusted'],
            ]);

            return response()->json([
                'ok' => true,
                'message' => $faceProfile->is_trusted
                    ? 'Persona impostata come fidata.'
                    : 'Persona impostata come non fidata.',
                'profile' => [
                    'id' => $faceProfile->id,
                    'name' => $faceProfile->name,
                    'is_trusted' => $faceProfile->is_trusted,
                ],
            ]);
        })->name('trusted.update');

        Route::patch('/{faceProfile}/seen', function (FaceProfile $faceProfile) {
            $faceProfile->update([
                'last_seen_at' => now(),
            ]);

            return response()->json([
                'ok' => true,
            ]);
        })->name('seen');

        Route::delete('/{faceProfile}', function (FaceProfile $faceProfile) {
            $faceProfile->delete();

            return response()->json([
                'ok' => true,
                'message' => 'Profilo volto eliminato correttamente.',
            ]);
        })->name('destroy');
    });

    /*
|--------------------------------------------------------------------------
| OmnIa events route
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'admin'])
    ->prefix('omnia-events')
    ->name('omnia-events.')
    ->group(function () {
        Route::get('/', function () {
            return response()->json([
                'events' => OmniaEvent::query()
                    ->with('faceProfile:id,name,label,is_trusted')
                    ->latest()
                    ->limit(50)
                    ->get()
                    ->map(fn (OmniaEvent $event) => [
                        'id' => $event->id,
                        'type' => $event->type,
                        'level' => $event->level,
                        'message' => $event->message,
                        'metadata' => $event->metadata,
                        'face_profile' => $event->faceProfile ? [
                            'id' => $event->faceProfile->id,
                            'name' => $event->faceProfile->name,
                            'label' => $event->faceProfile->label,
                            'is_trusted' => $event->faceProfile->is_trusted,
                        ] : null,
                        'created_at' => $event->created_at?->format('d/m/Y H:i:s'),
                    ]),
            ]);
        })->name('index');

        Route::post('/', function (Request $request) {
            $validated = $request->validate([
                'type' => ['required', 'string', 'max:255'],
                'level' => ['required', 'string', 'in:info,success,warning,error'],
                'message' => ['required', 'string', 'max:2000'],
                'face_profile_id' => ['nullable', 'exists:face_profiles,id'],
                'metadata' => ['nullable', 'array'],
            ]);

            $event = OmniaEvent::create([
                'user_id' => $request->user()->id,
                'face_profile_id' => $validated['face_profile_id'] ?? null,
                'type' => $validated['type'],
                'level' => $validated['level'],
                'message' => $validated['message'],
                'metadata' => $validated['metadata'] ?? null,
            ]);

            return response()->json([
                'ok' => true,
                'event' => [
                    'id' => $event->id,
                    'type' => $event->type,
                    'level' => $event->level,
                    'message' => $event->message,
                    'created_at' => $event->created_at?->format('d/m/Y H:i:s'),
                ],
            ]);
        })->name('store');

        Route::delete('/clear', function () {
            OmniaEvent::query()->delete();

            return response()->json([
                'ok' => true,
                'message' => 'Eventi OmnIa eliminati correttamente.',
            ]);
        })->name('clear');
    });

    /*
|--------------------------------------------------------------------------
| OmnIa AI Brain route
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'admin'])
    ->prefix('omnia')
    ->name('omnia.')
    ->group(function () {
        Route::post('/think', function (Request $request, OmniaBrainService $brain) {
        $validated = $request->validate([
            'event_type' => ['nullable', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:2000'],
            'person_name' => ['nullable', 'string', 'max:255'],
            'is_trusted' => ['nullable', 'boolean'],
            'metadata' => ['nullable', 'array'],
        ]);

        $quotaBlockedUntilRaw = \Illuminate\Support\Facades\Cache::get('omnia_ai_quota_blocked_until');
        $quotaBlockedUntil = null;

        if (is_string($quotaBlockedUntilRaw)) {
            try {
                $quotaBlockedUntil = \Carbon\Carbon::parse($quotaBlockedUntilRaw);
            } catch (\Throwable $exception) {
                \Illuminate\Support\Facades\Cache::forget('omnia_ai_quota_blocked_until');
                $quotaBlockedUntil = null;
            }
        }

        if ($quotaBlockedUntil && now()->lt($quotaBlockedUntil)) {
            return response()->json([
                'ok' => false,
                'message' => 'Gemini è temporaneamente in pausa per limite quota. Riprova dopo le ' . $quotaBlockedUntil->format('H:i:s') . '.',
                'error' => config('app.debug') ? 'AI cloud temporarily blocked after quota limit.' : null,
            ], 429);
        }

        $message = trim($validated['message']);
        $eventType = $validated['event_type'] ?? 'manual_command';

        $isMemoryCommand = preg_match('/^(omnia|omnìa)?\s*,?\s*(ricorda|ricordati|dimentica|dimenticati)\b/iu', $message);

        $cacheKey = 'omnia_ai_response:' . sha1(
            auth()->id() . '|' . $eventType . '|' . mb_strtolower($message)
        );

        if (! $isMemoryCommand && \Illuminate\Support\Facades\Cache::has($cacheKey)) {
            $cachedResponse = \Illuminate\Support\Facades\Cache::get($cacheKey);

            return response()->json([
                ...$cachedResponse,
                'cached' => true,
            ]);
        }

        try {
            $result = $brain->think($validated);

            if (! $isMemoryCommand && ($result['ok'] ?? false)) {
                \Illuminate\Support\Facades\Cache::put($cacheKey, $result, now()->addSeconds(60));
            }

            return response()->json($result);

        } catch (\Throwable $exception) {
        report($exception);

        $errorMessage = $exception->getMessage();

        $isQuotaError = str_contains($errorMessage, '429')
            || str_contains($errorMessage, 'RESOURCE_EXHAUSTED')
            || str_contains($errorMessage, 'quota')
            || str_contains($errorMessage, 'Quota');

        if ($isQuotaError) {
        $blockedUntil = now()->addMinutes(10);

        \Illuminate\Support\Facades\Cache::put(
            'omnia_ai_quota_blocked_until',
            $blockedUntil->toISOString(),
            now()->addMinutes(10)
        );

        $quotaAlreadyReported = OmniaEvent::query()
            ->where('type', 'system.ai.quota_limited')
            ->where('created_at', '>=', now()->subMinutes(10))
            ->exists();

        if (! $quotaAlreadyReported) {
            OmniaEvent::query()->create([
                'user_id' => auth()->id(),
                'type' => 'system.ai.quota_limited',
                'level' => 'warning',
                'message' => 'Limite AI Gemini raggiunto temporaneamente.',
                'metadata' => [
                    'provider' => 'gemini',
                    'error' => $errorMessage,
                    'blocked_until' => $blockedUntil->toDateTimeString(),
                ],
            ]);
        }

        return response()->json([
            'ok' => false,
            'message' => 'Limite AI temporaneo raggiunto. Ho messo Gemini in pausa fino alle ' . $blockedUntil->format('H:i:s') . '.',
            'error' => config('app.debug') ? $errorMessage : null,
        ], 429);
    }

        return response()->json([
            'ok' => false,
            'message' => 'Errore durante il ragionamento AI.',
            'error' => config('app.debug') ? $errorMessage : null,
        ], 500);
    }
    })->name('think');

        Route::get('/ai/status', function () {
        $blockedUntilRaw = \Illuminate\Support\Facades\Cache::get('omnia_ai_quota_blocked_until');
        $blockedUntil = null;

        if (is_string($blockedUntilRaw)) {
            try {
                $blockedUntil = \Carbon\Carbon::parse($blockedUntilRaw);
            } catch (\Throwable $exception) {
                \Illuminate\Support\Facades\Cache::forget('omnia_ai_quota_blocked_until');
                $blockedUntil = null;
            }
        }

        if ($blockedUntil && now()->lt($blockedUntil)) {
            return response()->json([
                'ok' => true,
                'status' => 'paused',
                'label' => 'AI in pausa quota',
                'message' => 'Gemini è temporaneamente in pausa per limite quota.',
                'blocked_until' => $blockedUntil->toISOString(),
                'blocked_until_label' => $blockedUntil->format('H:i:s'),
                'provider' => config('omnia.ai.provider', 'gemini'),
            ]);
        }

        if ($blockedUntil && now()->gte($blockedUntil)) {
            \Illuminate\Support\Facades\Cache::forget('omnia_ai_quota_blocked_until');
        }

        $recentQuotaEvent = OmniaEvent::query()
            ->where('type', 'system.ai.quota_limited')
            ->where('created_at', '>=', now()->subMinutes(10))
            ->latest()
            ->first();

        if ($recentQuotaEvent) {
            $fallbackBlockedUntil = $recentQuotaEvent->created_at->copy()->addMinutes(10);

            if (now()->lt($fallbackBlockedUntil)) {
                \Illuminate\Support\Facades\Cache::put(
                    'omnia_ai_quota_blocked_until',
                    $fallbackBlockedUntil->toISOString(),
                    now()->addMinutes(10)
                );

                return response()->json([
                    'ok' => true,
                    'status' => 'paused',
                    'label' => 'AI in pausa quota',
                    'message' => 'Gemini è temporaneamente in pausa per limite quota.',
                    'blocked_until' => $fallbackBlockedUntil->toISOString(),
                    'blocked_until_label' => $fallbackBlockedUntil->format('H:i:s'),
                    'provider' => config('omnia.ai.provider', 'gemini'),
                ]);
            }
        }

        return response()->json([
            'ok' => true,
            'status' => 'active',
            'label' => 'AI disponibile',
            'message' => 'Il provider AI non risulta in pausa.',
            'blocked_until' => null,
            'blocked_until_label' => null,
            'provider' => config('omnia.ai.provider', 'gemini'),
        ]);
    })->name('ai.status');

        Route::post('/memory/remember', function (Request $request, OmniaMemoryService $memory) {
            $validated = $request->validate([
                'key' => ['required', 'string', 'max:120'],
                'value' => ['required', 'string', 'max:5000'],
                'type' => ['nullable', 'string', 'max:50'],
                'importance' => ['nullable', 'integer', 'min:1', 'max:5'],
            ]);

            $saved = $memory->remember(
                key: $validated['key'],
                value: $validated['value'],
                type: $validated['type'] ?? 'general',
                importance: $validated['importance'] ?? 1,
                source: 'user'
            );

            return response()->json([
                'ok' => true,
                'memory' => $saved,
            ]);
        })->name('memory.remember');
    });