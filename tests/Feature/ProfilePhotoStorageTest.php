<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfilePhotoStorageTest extends TestCase
{
    use RefreshDatabase;

    public function test_local_profile_url_strips_legacy_storage_prefix(): void
    {
        config()->set('filesystems.uploads_disk', 'public');
        config()->set('filesystems.disks.public.driver', 'local');
        Storage::fake('public');

        $customer = $this->createCustomer(
            'storage/app/public/profile/old.jpg'
        );

        $this->assertSame(
            Storage::disk('public')->url('profile/old.jpg'),
            $customer->foto_profil_url
        );
    }

    public function test_s3_profile_url_prefixes_legacy_profile_path(): void
    {
        config()->set('filesystems.uploads_disk', 's3');
        config()->set('filesystems.disks.s3.driver', 's3');
        Storage::fake('s3');

        $customer = $this->createCustomer('profile/old.jpg');

        $this->assertSame(
            Storage::disk('s3')->url(
                'storage/app/public/profile/old.jpg'
            ),
            $customer->foto_profil_url
        );
    }

    public function test_s3_profile_url_does_not_repeat_legacy_prefix(): void
    {
        config()->set('filesystems.uploads_disk', 's3');
        config()->set('filesystems.disks.s3.driver', 's3');
        Storage::fake('s3');

        $customer = $this->createCustomer(
            'storage/app/public/profile/old.jpg'
        );

        $this->assertSame(
            Storage::disk('s3')->url(
                'storage/app/public/profile/old.jpg'
            ),
            $customer->foto_profil_url
        );
    }

    public function test_s3_profile_upload_uses_legacy_storage_prefix(): void
    {
        config()->set('filesystems.uploads_disk', 's3');
        config()->set('filesystems.disks.s3.driver', 's3');
        Storage::fake('s3');

        $customer = $this->createCustomer(null);

        $this->actingAs($customer)
            ->put(route('account.profile.update'), [
                'nama' => $customer->nama,
                'email' => $customer->email,
                'no_hp' => $customer->no_hp,
                'foto_profil' => UploadedFile::fake()->image(
                    'profile.jpg'
                ),
            ])
            ->assertRedirect();

        $storedPath = DB::table('users')
            ->where('id_user', $customer->id_user)
            ->value('foto_profil');

        $this->assertStringStartsWith(
            'storage/app/public/profile/',
            $storedPath
        );
        Storage::disk('s3')->assertExists($storedPath);
    }

    public function test_local_old_profile_is_deleted_from_normalized_path(): void
    {
        config()->set('filesystems.uploads_disk', 'public');
        config()->set('filesystems.disks.public.driver', 'local');
        Storage::fake('public');
        Storage::disk('public')->put(
            'profile/old.jpg',
            'old-photo'
        );

        $customer = $this->createCustomer(
            'storage/app/public/profile/old.jpg'
        );

        $this->actingAs($customer)
            ->put(route('account.profile.update'), [
                'nama' => $customer->nama,
                'email' => $customer->email,
                'no_hp' => $customer->no_hp,
                'foto_profil' => UploadedFile::fake()->image(
                    'new-profile.jpg'
                ),
            ])
            ->assertRedirect();

        Storage::disk('public')->assertMissing('profile/old.jpg');
    }

    public function test_s3_old_profile_is_deleted_from_legacy_storage_path(): void
    {
        config()->set('filesystems.uploads_disk', 's3');
        config()->set('filesystems.disks.s3.driver', 's3');
        Storage::fake('s3');
        Storage::disk('s3')->put(
            'storage/app/public/profile/old.jpg',
            'old-photo'
        );

        $customer = $this->createCustomer(
            'storage/app/public/profile/old.jpg'
        );

        $this->actingAs($customer)
            ->put(route('account.profile.update'), [
                'nama' => $customer->nama,
                'email' => $customer->email,
                'no_hp' => $customer->no_hp,
                'foto_profil' => UploadedFile::fake()->image(
                    'new-profile.jpg'
                ),
            ])
            ->assertRedirect();

        Storage::disk('s3')->assertMissing(
            'storage/app/public/profile/old.jpg'
        );
    }

    private function createCustomer(?string $photo): User
    {
        $id = DB::table('users')->insertGetId([
            'nama' => 'Profile Storage Customer',
            'email' => 'profile-storage@example.test',
            'password' => 'password',
            'role_akses' => 'pembeli',
            'no_hp' => '081234567890',
            'foto_profil' => $photo,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return User::query()->findOrFail($id);
    }
}
