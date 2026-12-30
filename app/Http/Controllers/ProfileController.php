<?php

namespace App\Http\Controllers;

use App\Support\CustomerIdentity;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class ProfileController extends Controller
{
    /**
     * Menampilkan halaman profil pelanggan.
     */
    public function index()
    {
        $user = Auth::user();

        $alamatPengiriman = $user->alamatPengiriman()
            ->orderByDesc('is_utama')
            ->latest()
            ->get();

        return view('customer.account', compact(
            'user',
            'alamatPengiriman'
        ));
    }

    /**
     * Memperbarui informasi pribadi dan foto profil.
     */
    public function updateProfile(Request $request)
    {
        $user = Auth::user();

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
                Rule::unique('users', 'nama')
                    ->ignore($user->getKey(), $user->getKeyName()),
            ],

            'email' => [
                'required',
                'email',
                'max:100',
                Rule::unique('users', 'email')
                    ->ignore($user->getKey(), $user->getKeyName()),
            ],

            'no_hp' => [
                'nullable',
                'string',
                'max:15',
                'regex:/^[0-9]+$/',
                Rule::unique('users', 'no_hp')
                    ->ignore($user->getKey(), $user->getKeyName()),
            ],

            'jenis_kelamin' => [
                'nullable',
                'in:Laki-laki,Perempuan',
            ],

            'tanggal_lahir' => [
                'nullable',
                'date',
                'before_or_equal:today',
            ],

            'foto_profil' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
            ],
        ], [
            'nama.unique' => 'Nama lengkap sudah digunakan oleh akun lain.',
            'email.unique' => 'Email sudah terdaftar. Gunakan email lain.',
            'no_hp.unique' => 'Nomor HP sudah digunakan oleh akun lain.',
        ]);

        $validator->after(function ($validator) use ($request, $user): void {
            $identityErrors = CustomerIdentity::duplicateMessages(
                $request->only('nama', 'email', 'no_hp'),
                $user->getKey()
            );

            foreach ($identityErrors as $field => $message) {
                if (!$validator->errors()->has($field)) {
                    $validator->errors()->add($field, $message);
                }
            }
        });

        $validated = $validator->validate();

        $fotoLama = $user->foto_profil;
        $fotoBaru = null;

        // Diagnostik penerimaan file oleh server.
        Log::info('Profile photo upload diagnostic', [
            'has_file' => $request->hasFile('foto_profil'),
            'file_valid' => $request->file('foto_profil')?->isValid(),
            'content_length' => $request->server('CONTENT_LENGTH'),
            'disk' => config('filesystems.uploads_disk'),
        ]);

        // Diagnostik konfigurasi S3.
        Log::info('S3 configuration diagnostic', [
            'disk' => config('filesystems.uploads_disk'),
            'driver' => config('filesystems.disks.s3.driver'),
            'key_loaded' => !empty(config('filesystems.disks.s3.key')),
            'secret_loaded' => !empty(config('filesystems.disks.s3.secret')),
            'region_loaded' => !empty(config('filesystems.disks.s3.region')),
            'bucket_loaded' => !empty(config('filesystems.disks.s3.bucket')),
            'endpoint_loaded' => !empty(config('filesystems.disks.s3.endpoint')),
        ]);

        if ($request->hasFile('foto_profil')) {
            $disk = config('filesystems.uploads_disk');
            $directory = $this->profileUploadDirectory($disk);

            $fotoBaru = $request->file('foto_profil')
                ->store($directory, $disk);

            // Diagnostik hasil penyimpanan ke Supabase.
            Log::info('Profile photo storage result', [
                'stored' => $fotoBaru !== false && $fotoBaru !== null,
                'path' => $fotoBaru,
                'disk' => $disk,
                'directory' => $directory,
            ]);

            $validated['foto_profil'] = $fotoBaru;
        }

        try {
            $user->update($validated);

            // Diagnostik hasil penyimpanan ke database.
            Log::info('Profile photo database result', [
                'user_id' => $user->getKey(),
                'foto_profil' => $user->fresh()->foto_profil,
            ]);

        } catch (UniqueConstraintViolationException $exception) {
            if ($fotoBaru !== null) {
                $disk = config('filesystems.uploads_disk');

                if (!Storage::disk($disk)->delete($fotoBaru)) {
                    Log::warning(
                        'Unable to delete uploaded profile photo after update failure.',
                        [
                            'disk' => $disk,
                            'path' => $fotoBaru,
                        ]
                    );
                }
            }

            $identityErrors = CustomerIdentity::duplicateMessages(
                $validated,
                $user->getKey()
            );

            if ($identityErrors === []) {
                throw $exception;
            }

            throw ValidationException::withMessages($identityErrors);
        }

        if ($fotoBaru !== null && $fotoLama) {
            $disk = config('filesystems.uploads_disk');

            $oldPath = $this->normalizeProfilePathForDisk(
                $fotoLama,
                $disk
            );

            if (!Storage::disk($disk)->delete($oldPath)) {
                Log::warning(
                    'Unable to delete replaced profile photo.',
                    [
                        'disk' => $disk,
                        'path' => $oldPath,
                    ]
                );
            }
        }

        return back()->with(
            'success',
            'Informasi profil berhasil diperbarui.'
        );
    }

    private function profileUploadDirectory(string $disk): string
    {
        $driver = config(
            'filesystems.disks.' . $disk . '.driver',
            'local'
        );

        return $driver === 's3'
            ? 'storage/app/public/profile'
            : 'profile';
    }

    private function normalizeProfilePathForDisk(
        string $path,
        string $disk
    ): string {
        $driver = config(
            'filesystems.disks.' . $disk . '.driver',
            'local'
        );

        $prefix = 'storage/app/public/';
        $path = ltrim($path, '/');

        if ($driver === 's3') {
            return str_starts_with($path, $prefix)
                ? $path
                : $prefix . $path;
        }

        return str_starts_with($path, $prefix)
            ? substr($path, strlen($prefix))
            : $path;
    }

    /**
     * Menambahkan alamat pengiriman.
     */
    public function storeAddress(Request $request)
    {
        $validated = $request->validate([
            'nama_penerima' => ['required', 'string', 'max:255'],
            'no_hp' => ['required', 'string', 'max:15'],
            'alamat_lengkap' => ['required', 'string'],
            'provinsi' => ['required', 'string', 'max:100'],
            'kota' => ['required', 'string', 'max:100'],
            'kecamatan' => ['required', 'string', 'max:100'],
            'desa' => ['required', 'string', 'max:100'],
            'kode_pos' => ['required', 'string', 'max:10'],
            'is_utama' => ['nullable', 'boolean'],
        ]);

        $user = Auth::user();

        DB::transaction(function () use ($validated, $user) {
            $belumPunyaAlamat = !$user->alamatPengiriman()->exists();

            $jadikanUtama = (bool) ($validated['is_utama'] ?? false);

            $isUtama = $jadikanUtama || $belumPunyaAlamat;

            if ($isUtama) {
                $user->alamatPengiriman()
                    ->update(['is_utama' => false]);
            }

            $alamat = $user->alamatPengiriman()->create([
                'nama_penerima' => $validated['nama_penerima'],
                'no_hp' => $validated['no_hp'],
                'alamat_lengkap' => $validated['alamat_lengkap'],
                'provinsi' => $validated['provinsi'],
                'kota' => $validated['kota'],
                'kecamatan' => $validated['kecamatan'],
                'desa' => $validated['desa'],
                'kode_pos' => $validated['kode_pos'],
                'is_utama' => $isUtama,
            ]);

            if ($isUtama) {
                $this->syncPrimaryAddress($user, $alamat);
            }
        });

        return back()->with(
            'success',
            'Alamat pengiriman berhasil ditambahkan.'
        );
    }

    /**
     * Memperbarui alamat pengiriman.
     */
    public function updateAddress(Request $request, $id)
    {
        $validated = $request->validate([
            'nama_penerima' => ['required', 'string', 'max:255'],
            'no_hp' => ['required', 'string', 'max:15'],
            'alamat_lengkap' => ['required', 'string'],
            'provinsi' => ['required', 'string', 'max:100'],
            'kota' => ['required', 'string', 'max:100'],
            'kecamatan' => ['required', 'string', 'max:100'],
            'desa' => ['required', 'string', 'max:100'],
            'kode_pos' => ['required', 'string', 'max:10'],
            'is_utama' => ['nullable', 'boolean'],
        ]);

        $user = Auth::user();

        DB::transaction(function () use ($validated, $user, $id) {
            $alamat = $user->alamatPengiriman()
                ->where('id_alamat', $id)
                ->lockForUpdate()
                ->firstOrFail();

            $jadikanUtama = (bool) ($validated['is_utama'] ?? false);

            if ($jadikanUtama) {
                $user->alamatPengiriman()
                    ->update(['is_utama' => false]);
            }

            $alamat->update([
                'nama_penerima' => $validated['nama_penerima'],
                'no_hp' => $validated['no_hp'],
                'alamat_lengkap' => $validated['alamat_lengkap'],
                'provinsi' => $validated['provinsi'],
                'kota' => $validated['kota'],
                'kecamatan' => $validated['kecamatan'],
                'desa' => $validated['desa'],
                'kode_pos' => $validated['kode_pos'],
                'is_utama' => $jadikanUtama,
            ]);

            if ($jadikanUtama) {
                $this->syncPrimaryAddress($user, $alamat);
            } elseif ($alamat->wasChanged('is_utama')) {
                $alamatPengganti = $user->alamatPengiriman()
                    ->latest('created_at')
                    ->first();

                if ($alamatPengganti) {
                    $alamatPengganti->update([
                        'is_utama' => true,
                    ]);

                    $this->syncPrimaryAddress($user, $alamatPengganti);
                } else {
                    $user->update([
                        'alamat' => null,
                        'no_hp' => null,
                    ]);
                }
            }
        });

        return back()->with(
            'success',
            'Alamat pengiriman berhasil diperbarui.'
        );
    }

    /**
     * Menghapus alamat pengiriman.
     */
    public function deleteAddress($id)
    {
        $user = Auth::user();

        DB::transaction(function () use ($user, $id) {
            $alamat = $user->alamatPengiriman()
                ->where('id_alamat', $id)
                ->lockForUpdate()
                ->firstOrFail();

            $alamatUtama = $alamat->is_utama;

            $alamat->delete();

            if ($alamatUtama) {
                $alamatPengganti = $user->alamatPengiriman()
                    ->latest('created_at')
                    ->first();

                if ($alamatPengganti) {
                    $alamatPengganti->update([
                        'is_utama' => true,
                    ]);

                    $this->syncPrimaryAddress($user, $alamatPengganti);
                } else {
                    $user->update([
                        'alamat' => null,
                        'no_hp' => null,
                    ]);
                }
            }
        });

        return back()->with(
            'success',
            'Alamat pengiriman berhasil dihapus.'
        );
    }

    /**
     * Mengubah password pelanggan.
     */
    public function updatePassword(Request $request)
    {
        $validated = $request->validate([
            'password_lama' => [
                'required',
                'current_password',
            ],

            'password_baru' => [
                'required',
                'confirmed',
                Password::min(8),
            ],
        ], [
            'password_lama.current_password' => 'Password lama yang kamu masukkan tidak sesuai.',
            'password_baru.confirmed' => 'Konfirmasi password baru tidak sama.',
        ]);

        Auth::user()->update([
            'password' => Hash::make($validated['password_baru']),
        ]);

        return back()->with(
            'success',
            'Password berhasil diperbarui.'
        );
    }

    /**
     * Sinkronisasi alamat utama ke tabel users.
     */
    private function syncPrimaryAddress($user, $alamat)
    {
        $identity = [
            'no_hp' => CustomerIdentity::normalizePhone($alamat->no_hp),
        ];

        $identityErrors = CustomerIdentity::duplicateMessages(
            $identity,
            $user->getKey()
        );

        if ($identityErrors !== []) {
            throw ValidationException::withMessages($identityErrors);
        }

        try {
            $user->update([
                'alamat' => $alamat->alamat_lengkap . ', ' .
                    $alamat->desa . ', ' .
                    $alamat->kecamatan . ', ' .
                    $alamat->kota . ', ' .
                    $alamat->provinsi . ' ' .
                    $alamat->kode_pos,

                'no_hp' => $identity['no_hp'],
            ]);
        } catch (UniqueConstraintViolationException $exception) {
            $identityErrors = CustomerIdentity::duplicateMessages(
                $identity,
                $user->getKey()
            );

            if ($identityErrors === []) {
                throw $exception;
            }

            throw ValidationException::withMessages($identityErrors);
        }
    }
}
