<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    public function showLoginForm()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();

            $user = Auth::user();


            if (!$user->is_active) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                throw ValidationException::withMessages([
                    'email' => 'Your account is inactive. Please contact the administrator.',
                ]);
            }

            if ($user->role === 'student') {
                return redirect()->intended(route('student.dashboard'));
            }

            if (in_array($user->role, ['admin', 'super_admin'])) {
                return redirect()->intended(route('admin.dashboard'));
            }

            if ($user->role === 'instructor') {
                return redirect()->intended(route('instructor.dashboard'));
            }

            if ($user->role === 'customer_service') {
                return redirect()->intended(route('customer-service.dashboard'));
            }

            Auth::logout();

            throw ValidationException::withMessages([
                'email' => 'Your account role is not recognised. Please contact support.',
            ]);
        }

        throw ValidationException::withMessages([
            'email' => 'The email address or password you entered is incorrect.',
        ]);
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')
            ->with('success', 'You have successfully logged out.');
    }
}
