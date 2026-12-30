<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class OrderHistoryPaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_pending_midtrans_order_shows_payment_button_in_history(): void
    {
        $customer = $this->createCustomer();
        $orderId = $this->createOrder($customer, 'Pending');

        $this->actingAs($customer)
            ->get(route('account.orders'))
            ->assertOk()
            ->assertSee('Bayar Sekarang')
            ->assertSee(route('checkout.pay', $orderId), false);
    }

    public function test_pending_midtrans_order_shows_payment_button_in_detail(): void
    {
        $customer = $this->createCustomer();
        $orderId = $this->createOrder($customer, 'Pending');

        $this->actingAs($customer)
            ->get(route('account.orders.show', $orderId))
            ->assertOk()
            ->assertSee('Bayar Sekarang')
            ->assertSee(route('checkout.pay', $orderId), false);
    }

    public function test_paid_order_does_not_show_payment_button(): void
    {
        $customer = $this->createCustomer();
        $orderId = $this->createOrder($customer, 'Lunas');

        $this->actingAs($customer)
            ->get(route('account.orders.show', $orderId))
            ->assertOk()
            ->assertDontSee('Bayar Sekarang');
    }

    public function test_existing_snap_token_redirects_to_payment_success_page(): void
    {
        $customer = $this->createCustomer();
        $orderId = $this->createOrder($customer, 'Pending', 'snap-token-test');

        $this->actingAs($customer)
            ->post(route('checkout.pay', $orderId))
            ->assertRedirect(route('checkout.success', $orderId));
    }

    private function createCustomer(): User
    {
        $id = DB::table('users')->insertGetId([
            'nama' => 'History Payment Customer',
            'email' => 'history-payment@example.test',
            'password' => 'password',
            'no_hp' => '081234567890',
            'alamat' => 'Jl. History Payment',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return User::query()->findOrFail($id);
    }

    private function createOrder(
        User $customer,
        string $status,
        ?string $snapToken = null
    ): int {
        return DB::table('pesanan')->insertGetId([
            'id_user' => $customer->id_user,
            'alamat_pengiriman' => $customer->alamat,
            'tgl_pesanan' => now(),
            'total_harga' => 100000,
            'status_pengiriman' => 'Diproses',
            'resi' => null,
            'metode_bayar' => 'transfer_bank',
            'status_bayar' => $status,
            'midtrans_order_id' => 'STEPUP-TEST',
            'snap_token' => $snapToken,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
