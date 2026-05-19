<?php

namespace App\Http\Middleware;

use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureFaceLoginVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        $faceLogin = $request->session()->get('face_login_verified');

        if (! $faceLogin) {
            return $this->deny($request, 'Prima devi completare il riconoscimento facciale.');
        }

        $verifiedAt = data_get($faceLogin, 'verified_at');

        if (! $verifiedAt) {
            $request->session()->forget('face_login_verified');

            return $this->deny($request, 'Verifica facciale non valida. Riprova.');
        }

        if (Carbon::parse($verifiedAt)->lt(now()->subMinutes(2))) {
            $request->session()->forget('face_login_verified');

            return $this->deny($request, 'Verifica facciale scaduta. Riprova.');
        }

        return $next($request);
    }

    private function deny(Request $request, string $message): Response
    {
        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
            ], 403);
        }

        return redirect()
            ->route('login')
            ->withErrors([
                'email' => $message,
            ]);
    }
}