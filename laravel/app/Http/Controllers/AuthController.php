<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    /** Valida credenciales, autentica el modelo Eloquent y regenera la sesión. */
    public function store(Request $request)
    {
        $credentials = $request->validate(['email' => ['required','email','max:190'],'password' => ['required','string','max:72']]);
        if (!Auth::attempt($credentials)) {
            return back()->withErrors(['email' => 'Correo o contraseña incorrectos.'])->onlyInput('email');
        }
        $request->session()->regenerate();
        return redirect()->route('categories.index');
    }
    /** Termina la sesión independiente de Laravel e invalida su token CSRF. */
    public function destroy(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }
}
