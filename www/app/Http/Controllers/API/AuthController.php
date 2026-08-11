<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['email', 'required'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($credentials)){
            $request->session()->regenerate();
            return response()->json(['success' => 'true']);
        }

        throw ValidationException::withMessages([
            
            'email' => 'Wrong credentials',
        ]);
    }

    public function logout(Request $request)
    {
        //Auth::guard('web')->logout();
        //$request->session()->invalidate();
        //$request->session()->regenerateToken();
        $request->user()->currentAccessToken()->delete();
        return response()->json(['done' => true]);
        // ou return response()->noContent();
    }
}
