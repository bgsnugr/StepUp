<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CheckoutAutoSaveTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_details_can_be_saved_as_json(): void
    {
        $customer = $this->createCustomer();

        $this->actingAs($customer)
            ->postJson(route('checkout.customer.update'), [
                'no_hp' => '081234567890',
                'alamat' => 'Jl. Auto Save No. 1',
            ])
            ->assertOk()
            ->assertJson([
                'message' => 'Data pengiriman berhasil diperbarui.',
            ]);

        $this->assertDatabaseHas('users', [
            'id_user' => $customer->id_user,
            'no_hp' => '081234567890',
            'alamat' => 'Jl. Auto Save No. 1',
        ]);
    }

    public function test_payment_method_can_be_saved_as_json(): void
    {
        $customer = $this->createCustomer();

        $this->actingAs($customer)
            ->postJson(route('checkout.payment.update'), [
                'metode_bayar' => 'cod',
            ])
            ->assertOk()
            ->assertJson([
                'message' => 'Metode pembayaran berhasil dipilih.',
            ])
            ->assertSessionHas(
                'checkout.metode_bayar',
                'cod'
            );
    }

    private function createCustomer(): User
    {
        $id = DB::table('users')->insertGetId([
            'nama' => 'Auto Save Customer',
            'email' => 'auto-save@example.test',
            'password' => 'password',
            'no_hp' => null,
            'alamat' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return User::query()->findOrFail($id);
    }
}
