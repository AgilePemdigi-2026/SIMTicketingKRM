<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterController extends Controller
{
    public function create()
    {
        return view('auth.register');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                'regex:/^(?=.*\p{L})[\p{L}\s\'-]+$/u',
            ],

            'visitor_type' => [
                'required',
                'string',
                Rule::in(['domestik', 'mancanegara']),
            ],

            'identity_number' => [
                'required',
                'string',
                'max:50',
                Rule::unique('users', 'identity_number'),
                $request->input('visitor_type') === 'domestik'
                    ? 'regex:/^[0-9]{16}$/'
                    : 'regex:/^[A-Za-z0-9]+$/',
            ],

            'phone' => [
                'required',
                'string',
                'min:10',
                'max:15',
                'regex:/^[0-9]+$/',
                'unique:users,phone',
            ],

            'email' => [
                'required',
                'email',
                'max:255',
                'unique:users,email',
            ],

            'password' => [
                'required',
                'string',
                Password::min(8)
                    ->mixedCase()
                    ->numbers()
                    ->symbols(),
                'confirmed',
            ],
        ], [
            'name.regex' => 'Nama lengkap harus berupa nama yang mengandung huruf.',
            'identity_number.regex' => 'NIK harus terdiri dari tepat 16 digit angka.',
            'identity_number.unique' => 'Nomor identitas sudah terdaftar.',
            'email.email' => 'Format email tidak valid.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.mixed' => 'Password harus memiliki huruf besar dan kecil.',
            'password.numbers' => 'Password harus mengandung minimal satu angka.',
            'password.symbols' => 'Password harus mengandung minimal satu simbol.',
            'phone.required' => 'Nomor telepon wajib diisi.',
            'phone.min' => 'Nomor telepon minimal 10 digit.',
            'phone.max' => 'Nomor telepon maksimal 15 digit.',
            'phone.regex' => 'Nomor telepon hanya boleh berisi angka.',
        ]);

        User::create([
            'name' => $validated['name'],
            'identity_number' => $validated['identity_number'],
            'phone' => $validated['phone'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'visitor_type' => $validated['visitor_type'],
        ]);

        return redirect()->route('login')
            ->with('success', 'Pendaftaran berhasil! Silakan login.');
    }
}
