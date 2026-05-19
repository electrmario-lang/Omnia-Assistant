<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $faceLogin= session('face_login_verified');

        if(! $faceLogin){
            return back()
            ->withInput($request->only('email'))
            ->withErrors([
                'email'=> 'Prima devi completare il riconoscimento faccialle.',
            ]);
        }
        $verifiedAt = data_get($faceLogin, 'verified_at');

        if(! $verifiedAt){
            session()->forget('face_login_verified');

            return back()
            ->withInput($request->only('email'))
            ->withErrors([
                'email'=> 'Verifica facciale non valida. Riprova.',
            ]);
        }

        $verifiedAtDate= \Carbon\Carbon::parse($verifiedAt);

        if($verifiedAtDate->lt(now()->subMinutes(2))){
            session()->forget('face_login_verified');

            return back()
            ->withInput($request->only('email'))
            ->withErrors([
                'email'=> 'Verifica facciale scaduta. Riprova.',
            ]);
        }

        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $remember = $request->boolean('remember');

        if (! Auth::attempt($credentials, $remember)) {
            return back()
                ->withErrors([
                    'email' => 'Credenziali non valide.',
                ])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        session()->forget('face_login_verified');

        return redirect()->intended(route('dashboard.index'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function showRegister()
{
    if (Auth::check()) {
        return redirect()->route('dashboard.index');
    }

    return view('auth.register');
}

    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role'=> 'user',
        ]);

        Auth::login($user);

        $request->session()->regenerate();

        return response()->json([
            'ok' => true,
            'message' => 'Account creato correttamente.',
            'redirect' => route('dashboard.index'),
        ]);
    }
}