<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Merk;
use App\Models\ProdukSepatu;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CartDatabaseSyncTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    private Merk $brand;

    private ProdukSepatu $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Admin::create([
            'nama_admin' => 'Cart Sync Admin',
            'email' => 'cart-sync-admin@example.test',
            'password' => 'password',
        ]);
        $this->brand = Merk::create(['nama_merk' => 'Original Brand']);
        $this->product = ProdukSepatu::create([
            'id_merk' => $this->brand->id_merk,
            'id_admin' => $this->admin->id_admin,
            'nama_sepatu' => 'Original Shoe',
            'ukuran' => '40-44',
            'warna' => 'Hitam, Putih',
            'harga' => 100000,
            'stok' => 10,
            'slug' => 'original-shoe',
            'gambar' => 'shoes/original.jpg',
        ]);
    }

    public function test_cart_refreshes_product_details_and_total_from_database(): void
    {
        $this->product->update([
            'nama_sepatu' => 'Updated Shoe',
            'harga' => 250000,
            'stok' => 6,
            'gambar' => 'shoes/updated.jpg',
        ]);
        $this->brand->update(['nama_merk' => 'Updated Brand']);

        $cartItem = [
            'product_id' => $this->product->id_produk,
            'name' => 'Stale Shoe',
            'brand' => 'Stale Brand',
            'price' => 100000,
            'size' => '42',
            'color' => 'Hitam',
            'quantity' => 2,
        ];

        $this->withSession(['cart' => ['shoe-42-Hitam' => $cartItem]])
            ->get(route('cart.index'))
            ->assertOk()
            ->assertSee('Updated Shoe')
            ->assertSee('Updated Brand')
            ->assertSee('Rp 250.000')
            ->assertDontSee('Stale Shoe')
            ->assertSessionHas('cart.shoe-42-Hitam.price', 250000)
            ->assertSessionHas('cart.shoe-42-Hitam.image', 'shoes/updated.jpg');
    }

    public function test_catalog_brand_options_and_filter_use_database_brands(): void
    {
        Merk::create(['nama_merk' => 'Other Database Brand']);

        $this->get(route('products.index', ['brand' => 'Original Brand']))
            ->assertOk()
            ->assertSee('Original Brand')
            ->assertSee('Original Shoe')
            ->assertViewHas('brands', function ($brands) {
                return $brands->pluck('nama_merk')->all() === [
                    'Original Brand',
                    'Other Database Brand',
                ];
            });
    }

    public function test_checkout_rejects_a_variant_that_is_no_longer_available(): void
    {
        $customerId = DB::table('users')->insertGetId([
            'nama' => 'Cart Sync Customer',
            'email' => 'cart-sync-customer@example.test',
            'password' => 'password',
            'no_hp' => '081234567890',
            'alamat' => 'Jl. StepUp No. 1',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $customer = User::query()->findOrFail($customerId);
        $this->product->update(['ukuran' => '40-41']);

        $this->actingAs($customer)
            ->withSession([
                'cart' => [[
                    'product_id' => $this->product->id_produk,
                    'price' => 100000,
                    'quantity' => 1,
                    'size' => '42',
                    'color' => 'Hitam',
                ]],
                'checkout.metode_bayar' => 'transfer_bank',
            ])
            ->post(route('checkout.place'))
            ->assertRedirect(route('checkout'))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('pesanan', 0);
        $this->assertDatabaseHas('produk_sepatu', [
            'id_produk' => $this->product->id_produk,
            'stok' => 10,
        ]);
    }

    public function test_checkout_saves_the_default_payment_method_to_session(): void
    {
        $customerId = DB::table('users')->insertGetId([
            'nama' => 'Default Payment Customer',
            'email' => 'default-payment@example.test',
            'password' => 'password',
            'no_hp' => '081234567891',
            'alamat' => 'Jl. StepUp No. 2',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $customer = User::query()->findOrFail($customerId);

        $this->actingAs($customer)
            ->withSession([
                'cart' => [[
                    'product_id' => $this->product->id_produk,
                    'price' => 100000,
                    'quantity' => 1,
                    'size' => '42',
                    'color' => 'Hitam',
                ]],
            ])
            ->get(route('checkout'))
            ->assertOk()
            ->assertSessionHas(
                'checkout.metode_bayar',
                'transfer_bank'
            );
    }

    public function test_checkout_displays_server_error_flash(): void
    {
        $customerId = DB::table('users')->insertGetId([
            'nama' => 'Checkout Error Customer',
            'email' => 'checkout-error@example.test',
            'password' => 'password',
            'no_hp' => '081234567892',
            'alamat' => 'Jl. StepUp No. 3',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $customer = User::query()->findOrFail($customerId);

        $this->actingAs($customer)
            ->withSession([
                'cart' => [[
                    'product_id' => $this->product->id_produk,
                    'price' => 100000,
                    'quantity' => 1,
                    'size' => '42',
                    'color' => 'Hitam',
                ]],
                'error' => 'Stok produk tidak mencukupi.',
            ])
            ->get(route('checkout'))
            ->assertOk()
            ->assertSee('Stok produk tidak mencukupi.');
    }
}
