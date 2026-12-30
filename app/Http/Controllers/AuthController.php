<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\CustomerIdentity;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    // Menampilkan halaman Login
    public function showLogin()
    {
        return view('auth.login');
    }

    // Memproses Login
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (! Auth::attempt($credentials)) {
            return back()->withErrors([
                'email' => 'Email atau password yang kamu masukkan salah.',
            ])->onlyInput('email');
        }

        $user = Auth::user();

        // Hanya pelanggan yang boleh masuk ke area customer
        if ($user->role_akses !== 'pembeli') {
            Auth::logout();
            $request->session()->regenerate();

            return back()->withErrors([
                'email' => 'Akun ini tidak memiliki akses pelanggan.',
            ])->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('home'))
            ->with('success', 'Berhasil login. Selamat datang di StepUp!');
    }

    // Menampilkan halaman Register
    public function showRegister(Request $request)
    {
        // Menyimpan tujuan Checkout jika Register dibuka dari pop-up
        if ($request->query('checkout') == '1') {
            $request->session()->put(
                'url.intended',
                route('checkout')
            );
        }

        return view('auth.register');
    }

    // Memproses Register
    public function register(Request $request)
    {
        foreach (['nama', 'email', 'no_hp'] as $field) {
            $value = $request->input($field);

            if (\is_string($value)) {
                $request->merge([
                    $field => match ($field) {
                        'nama' => CustomerIdentity::normalizeName($value),
                        'email' => CustomerIdentity::normalizeEmail($value),
                        'no_hp' => CustomerIdentity::normalizePhone($value),
                    },
                ]);
            }
        }

        $validator = Validator::make($request->all(), [
            'nama' => [
                'required',
                'string',
                'max:100',
                Rule::unique('users', 'nama'),
            ],
            'email' => [
                'required',
                'email',
                'max:100',
                Rule::unique('users', 'email'),
            ],
            'no_hp' => [
                'nullable',
                'string',
                'max:15',
                'regex:/^[0-9]+$/',
                Rule::unique('users', 'no_hp'),
            ],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'nama.unique' => 'Nama lengkap sudah digunakan oleh akun lain.',
            'email.unique' => 'Email sudah terdaftar. Gunakan email lain.',
            'no_hp.unique' => 'Nomor HP sudah digunakan oleh akun lain.',
        ]);

        $validator->after(function ($validator) use ($request): void {
            $identityErrors = CustomerIdentity::duplicateMessages(
                $request->only('nama', 'email', 'no_hp')
            );

            foreach ($identityErrors as $field => $message) {
                if (! $validator->errors()->has($field)) {
                    $validator->errors()->add($field, $message);
                }
            }
        });

        $validated = $validator->validate();

        try {
            $user = User::create([
                'nama' => $validated['nama'],
                'email' => $validated['email'],
                'no_hp' => $validated['no_hp'] ?? null,
                'password' => Hash::make($validated['password']),
                'role_akses' => 'pembeli',
            ]);
        } catch (UniqueConstraintViolationException $exception) {
            $identityErrors = CustomerIdentity::duplicateMessages($validated);

            if ($identityErrors === []) {
                throw $exception;
            }

            throw ValidationException::withMessages($identityErrors);
        }

        Auth::login($user);

        $request->session()->regenerate();

        return redirect()->intended(route('home'))
            ->with('success', 'Akun berhasil dibuat. Selamat datang di StepUp!');
    }

    // Logout
    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')
            ->with('success', 'Kamu berhasil logout.');
    }
}
