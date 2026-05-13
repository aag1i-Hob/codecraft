<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name'       => ['required', 'string', 'max:255'],
            'email'      => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password'   => ['required', 'confirmed', Rules\Password::defaults()],
            'role'       => ['nullable', 'in:student,teacher'],
            'school'     => ['nullable', 'string', 'max:255'],
            'grade'      => ['nullable', 'integer', 'min:10', 'max:12'],
            'exam_date'  => ['nullable', 'date', 'after:today'],
            'city'       => ['nullable', 'string', 'max:100'],
        ]);

        $role = $request->role === 'teacher' ? 'teacher' : 'student';

        $user = User::create([
            'name'      => $request->name,
            'email'     => $request->email,
            'password'  => Hash::make($request->password),
            'school'    => $request->school,
            'grade'     => $role === 'student' ? $request->grade : null,
            'exam_date' => $role === 'student' ? $request->exam_date : null,
            'city'      => $request->city,
            'role'      => $role,
        ]);

        event(new Registered($user));

        Auth::login($user);

        // Redirect based on role
        if ($role === 'teacher') {
            return redirect(route('teacher.dashboard', absolute: false));
        }

        return redirect(route('dashboard', absolute: false));
    }
}
