<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Course;
use App\Models\User;

class AuthController extends Controller
{
    /**
     * A visitor who chose a course (kurs) and a start (termin) comes back to that course after signing in. The address
     * is built here from a number and a date, so it can never lead to another site.
     */
    public function login(Request $request)
    {
        $course = $request->query('kurs');
        $date = $request->query('termin');
        $back = null;
        if (is_string($course) && ctype_digit($course) && Course::whereKey($course)->exists()) {
            $chosen = is_string($date) && preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date) ? ['termin' => $date] : [];
            $back = route('courses.show', ['id' => (int) $course] + $chosen);
        }
        if (Auth::check()) {
            return redirect()->to($back ?? route('home'));
        }
        if ($back) {
            redirect()->setIntendedUrl($back);
        }

        return view('auth.login');
    }

    public function authenticate(Request $request) 
    {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        $remember = $request->boolean('remember');

        if (Auth::attempt($credentials, $remember)) {
            $request->session()->regenerate();
            return redirect()->intended(route('home'));
        } else {
            return back()->withErrors(['email' => 'Nieprawidłowe dane logowania.'])->onlyInput('email');
        }
        
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/');
    }

    public function showRegistrationForm()
    {
        return view('auth.register');
    }
    
    public function register(Request $request)
    {
        $validatedData = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => [
                'required',
                'string',
                'confirmed',
                'min:8',
                'max:72',
                'regex:/[a-z]/',
                'regex:/[A-Z]/',
                'regex:/[0-9]/',
                'regex:/[@$!%*#?&]/'
            ],
        ], [
            'name.required' => 'Imię i nazwisko jest wymagane.',
            'email.required' => 'Adres email jest wymagany.',
            'email.email' => 'Proszę podać prawidłowy adres email.',
            'email.unique' => 'Podany adres email jest już używany.',
            'password.required' => 'Hasło jest wymagane.',
            'password.confirmed' => 'Hasła nie są identyczne.',
            'password.min' => 'Hasło musi zawierać co najmniej 8 znaków.',
            'password.max' => 'Hasło może mieć najwyżej 72 znaki.',
            'password.regex' => 'Hasło musi zawierać małe i duże litery, cyfry oraz znak specjalny.',
        ]);

        $user = new User([
            'name' => $validatedData['name'],
            'email' => $validatedData['email'],
            'password' => $validatedData['password'],
        ]);
        $user->role_id = 2;
        $user->save();

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('home');
    }
}
