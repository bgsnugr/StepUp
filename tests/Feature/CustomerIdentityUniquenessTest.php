<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerIdentityUniquenessTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_rejects_normalized_identity_values_used_by_another_customer(): void
    {
        $customer = $this->createCustomer('Current Customer', 'current@example.test', '081111111111');

        $this->createCustomer('Existing Customer', 'existing@example.test', '081234567890');

        $this->actingAs($customer)
            ->put(route('account.profile.update'), [
                'nama' => ' existing   customer ',
                'email' => ' EXISTING@EXAMPLE.TEST ',
                'no_hp' => '+62 0812-3456-7890',
            ])
            ->assertSessionHasErrors(['nama', 'email', 'no_hp']);

        $this->assertDatabaseHas('users', [
            'id_user' => $customer->id_user,
            'nama' => 'Current Customer',
            'email' => 'current@example.test',
            'no_hp' => '081111111111',
        ]);
    }

    public function test_profile_allows_the_current_customer_to_keep_identity_values_and_normalizes_them(): void
    {
        $customer = $this->createCustomer(
            'Current Customer',
            'current@example.test',
            '081234567890'
        );

        $this->actingAs($customer)
            ->put(route('account.profile.update'), [
                'nama' => ' Current   Customer ',
                'email' => ' CURRENT@EXAMPLE.TEST ',
                'no_hp' => '+62 0812-3456-7890',
            ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'id_user' => $customer->id_user,
            'nama' => 'Current Customer',
            'email' => 'current@example.test',
            'no_hp' => '081234567890',
        ]);
    }

    public function test_registration_rejects_normalized_identity_values_used_by_another_customer(): void
    {
        $this->createCustomer('Existing Customer', 'existing@example.test', '081234567890');

        $this->post(route('register.process'), [
            'nama' => ' existing   customer ',
            'email' => ' EXISTING@EXAMPLE.TEST ',
            'no_hp' => '+62 812-3456-7890',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors(['nama', 'email', 'no_hp']);

        $this->assertDatabaseCount('users', 1);
    }

    public function test_registration_normalizes_new_identity_values(): void
    {
        $this->post(route('register.process'), [
            'nama' => ' New   Customer ',
            'email' => ' NEW@EXAMPLE.TEST ',
            'no_hp' => '+62 812-3456-7890',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('home'));

        $this->assertDatabaseHas('users', [
            'nama' => 'New Customer',
            'email' => 'new@example.test',
            'no_hp' => '081234567890',
            'role_akses' => 'pembeli',
        ]);
    }

    public function test_database_indexes_reject_duplicate_normalized_names_and_phone_numbers(): void
    {
        $this->createCustomer('Unique Customer', 'first@example.test', '081234567890');

        try {
            User::create([
                'nama' => ' unique   customer ',
                'email' => 'second@example.test',
                'password' => 'password123',
            ]);

            $this->fail('The normalized name should be protected by a unique index.');
        } catch (UniqueConstraintViolationException) {
            $this->assertDatabaseCount('users', 1);
        }

        try {
            User::create([
                'nama' => 'Another Customer',
                'email' => 'third@example.test',
                'no_hp' => '+62 812-3456-7890',
                'password' => 'password123',
            ]);

            $this->fail('The normalized phone number should be protected by a unique index.');
        } catch (UniqueConstraintViolationException) {
            $this->assertDatabaseCount('users', 1);
        }
    }

    public function test_checkout_rejects_a_phone_number_owned_by_another_customer(): void
    {
        $customer = $this->createCustomer('Checkout Customer', 'checkout@example.test', null);
        $this->createCustomer('Phone Owner', 'phone-owner@example.test', '081234567890');

        $this->actingAs($customer)
            ->post(route('checkout.customer.update'), [
                'no_hp' => '+62 812-3456-7890',
                'alamat' => 'Alamat pelanggan',
            ])
            ->assertSessionHasErrors('no_hp');

        $this->assertDatabaseHas('users', [
            'id_user' => $customer->id_user,
            'no_hp' => null,
        ]);
    }

    public function test_primary_address_cannot_sync_a_phone_owned_by_another_customer(): void
    {
        $customer = $this->createCustomer('Address Customer', 'address@example.test', null);
        $this->createCustomer('Phone Owner', 'phone-owner@example.test', '081234567890');

        $this->actingAs($customer)
            ->post(route('account.address.store'), [
                'nama_penerima' => 'Penerima',
                'no_hp' => '+62 812-3456-7890',
                'alamat_lengkap' => 'Jalan Contoh 1',
                'provinsi' => 'Jawa Barat',
                'kota' => 'Bandung',
                'kecamatan' => 'Coblong',
                'desa' => 'Dago',
                'kode_pos' => '40135',
                'is_utama' => '1',
            ])
            ->assertSessionHasErrors('no_hp');

        $this->assertDatabaseCount('alamat_pengiriman', 0);
        $this->assertDatabaseHas('users', [
            'id_user' => $customer->id_user,
            'no_hp' => null,
        ]);
    }

    private function createCustomer(string $name, string $email, ?string $phone): User
    {
        return User::create([
            'nama' => $name,
            'email' => $email,
            'no_hp' => $phone,
            'password' => 'password123',
            'role_akses' => 'pembeli',
        ]);
    }
}
