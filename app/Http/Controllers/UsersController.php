<?php

namespace App\Http\Controllers;

use App\Models\Enrollment;
use App\Support\Timetable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class UsersController extends Controller
{
    /** Uploaded avatars live apart from the pictures that belong to the project. */
    private const AVATARS = 'uploads/avatars';

    public function showSettings()
    {
        return view('user.settings');
    }

    public function showProfile()
    {
        $user = Auth::user();
        $enrollments = $user->enrollments()->with('lessons.course.teacher')->latest('lesson_date')->latest('id')->paginate(10);
        $plans = $enrollments->getCollection()->mapWithKeys(fn (Enrollment $enrollment) => [$enrollment->id => $enrollment->plan()]);
        $upcoming = $user->enrollments()->open()->with('lessons.course')->latest('id')->limit(30)->get()
            ->flatMap(fn (Enrollment $enrollment) => array_map(fn (array $entry) => $entry + ['enrollment' => $enrollment], $enrollment->plan()))
            ->filter(fn (array $entry) => $entry['end']->gt(Timetable::now()))
            ->sortBy(fn (array $entry) => $entry['start']->getTimestamp())->take(6)->values();

        return view('user.profile', compact('user', 'enrollments', 'plans', 'upcoming'));
    }

    public function updateName(Request $request)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:100', 'regex:/^[\pL\pM \'-]+$/u'],
        ], [
            'name.required' => 'Imię i nazwisko jest wymagane.',
            'name.regex' => 'Imię i nazwisko może zawierać tylko litery, spacje, łącznik i apostrof.',
        ]);

        $user = Auth::user();
        $user->name = $request->name;
        $user->save();

        return back()->with('success', 'Imię i nazwisko zostało zaktualizowane.');
    }

    public function changePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required|string',
            'new_password' => ['required', 'string', 'min:8', 'max:72', 'confirmed', 'different:current_password',
                'regex:/[a-z]/', 'regex:/[A-Z]/', 'regex:/[0-9]/', 'regex:/[@$!%*#?&]/'],
        ], [
            'new_password.min' => 'Hasło musi zawierać co najmniej 8 znaków.',
            'new_password.max' => 'Hasło może mieć najwyżej 72 znaki.',
            'new_password.different' => 'Nowe hasło musi różnić się od obecnego.',
            'new_password.confirmed' => 'Potwierdzenie hasła nie zgadza się.',
            'new_password.regex' => 'Hasło musi zawierać co najmniej jedną wielką literę, jedną małą literę, jedną cyfrę i jeden znak specjalny.',
        ]);

        $user = Auth::user();
        if (!Hash::check($request->current_password, $user->password)) {
            return back()->withErrors(['current_password' => 'Obecne hasło jest nieprawidłowe']);
        }

        /* A new remember token and session: whoever was signed in elsewhere has to sign in again. */
        $user->password = $request->new_password;
        $user->setRememberToken(Str::random(60));
        $user->save();
        Auth::login($user);

        return back()->with('success', 'Hasło zostało zmienione.');
    }

    public function updateAvatar(Request $request)
    {
        $request->validate([
            'avatar' => 'bail|required|file|image|mimes:jpeg,png,webp|max:2048|dimensions:max_width=4000,max_height=4000',
        ], [
            'avatar.required' => 'Musisz wybrać plik.',
            'avatar.image' => 'Plik musi być obrazem.',
            'avatar.mimes' => 'Dozwolone są pliki JPG, PNG i WEBP.',
            'avatar.max' => 'Plik może mieć najwyżej 2 MB.',
            'avatar.dimensions' => 'Obraz może mieć najwyżej 4000 na 4000 pikseli.',
        ]);

        $user = Auth::user();
        $previous = Str::after((string) $user->avatar, 'storage/');
        $user->avatar = 'storage/' . $request->file('avatar')->store(self::AVATARS, 'public');
        $user->save();
        if (str_starts_with($previous, self::AVATARS . '/')) {
            Storage::disk('public')->delete($previous);
        }

        return back()->with('success', 'Awatar został zaktualizowany.');
    }
}
