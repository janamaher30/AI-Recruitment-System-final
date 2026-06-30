<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Providers\RouteServiceProvider;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
public function create()
{
    return response()->file(public_path('Login/login.html'));
}

    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

      
        $user = Auth::user();


        if ($user->role === 'hr_admin' || $user->role === 'admin') {

            return redirect()->intended('/admin/dashboard');
        } 
        
        if ($user->role === 'candidate') {
        
            return redirect()->intended('/dashboard');
        }

      
        return redirect()->intended(RouteServiceProvider::HOME);
    }

      public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}

