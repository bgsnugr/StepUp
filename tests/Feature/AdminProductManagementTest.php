<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Merk;
use App\Models\ProdukSepatu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminProductManagementTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    private Merk $merk;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Admin::create([
            'nama_admin' => 'Test Admin',
            'email' => 'admin-products@example.test',
            'password' => 'password',
        ]);
        $this->merk = Merk::create(['nama_merk' => 'StepUp Test']);

        $this->actingAs($this->admin, 'admin');
    }

    public function test_index_shows_stock_summary_and_filters_products(): void
    {
        $available = $this->createProduct('Available Runner', 400000, 8);
        $lowStock = $this->createProduct('Low Stock Runner', 250000, 3);
        $outOfStock = $this->createProduct('Out of Stock Runner', 150000, 0);

        $this->get(route('admin.products.index', [
            'search' => 'Runner',
            'brand' => $this->merk->id_merk,
            'status' => 'low',
            'sort' => 'price_asc',
        ]))
            ->assertOk()
            ->assertSee('3')
            ->assertSee('2')
            ->assertSee('1')
            ->assertSee($lowStock->nama_sepatu)
            ->assertDontSee($available->nama_sepatu)
            ->assertDontSee($outOfStock->nama_sepatu);
    }

    public function test_index_supports_price_and_creation_sort_orders(): void
    {
        $first = $this->createProduct('First Runner', 400000, 8);
        $second = $this->createProduct('Second Runner', 250000, 3);
        $third = $this->createProduct('Third Runner', 150000, 0);

        $this->get(route('admin.products.index', ['sort' => 'price_asc']))
            ->assertOk()
            ->assertSeeInOrder([
                $third->nama_sepatu,
                $second->nama_sepatu,
                $first->nama_sepatu,
            ]);

        $this->get(route('admin.products.index', ['sort' => 'price_desc']))
            ->assertOk()
            ->assertSeeInOrder([
                $first->nama_sepatu,
                $second->nama_sepatu,
                $third->nama_sepatu,
            ]);

        $this->get(route('admin.products.index', ['sort' => 'oldest']))
            ->assertOk()
            ->assertSeeInOrder([
                $first->nama_sepatu,
                $second->nama_sepatu,
                $third->nama_sepatu,
            ]);

        $this->get(route('admin.products.index', ['sort' => 'latest']))
            ->assertOk()
            ->assertSeeInOrder([
                $third->nama_sepatu,
                $second->nama_sepatu,
                $first->nama_sepatu,
            ]);
    }

    public function test_product_create_update_and_delete_persist_supported_fields_and_photo(): void
    {
        Storage::fake('public');

        $fields = [
            'id_merk' => $this->merk->id_merk,
            'nama_sepatu' => 'StepUp Daily',
            'ukuran' => '42',
            'warna' => 'Putih',
            'harga' => 299000,
            'stok' => 5,
            'deskripsi' => 'Sepatu harian',
        ];

        $this->post(route('admin.products.store'), $fields + [
            'gambar' => UploadedFile::fake()->image('daily-shoe.jpg'),
        ])->assertRedirect(route('admin.products.index'));

        $product = ProdukSepatu::query()
            ->where('nama_sepatu', 'StepUp Daily')
            ->firstOrFail();

        Storage::disk('public')->assertExists($product->gambar);

        $this->get(route('admin.products.edit', $product->id_produk))
            ->assertOk()
            ->assertDontSee('admin-back-button', false);

        $this->put(route('admin.products.update', $product->id_produk), array_merge($fields, [
            'nama_sepatu' => 'StepUp Daily Updated',
        ]))->assertRedirect(route('admin.products.index'));

        $product->refresh();
        $this->assertSame('StepUp Daily Updated', $product->nama_sepatu);
        Storage::disk('public')->assertExists($product->gambar);

        $this->delete(route('admin.products.destroy', $product->id_produk))
            ->assertRedirect(route('admin.products.index'));

        $this->assertDatabaseMissing('produk_sepatu', [
            'id_produk' => $product->id_produk,
        ]);
        Storage::disk('public')->assertMissing($product->gambar);
    }

    public function test_s3_product_upload_uses_legacy_storage_prefix(): void
    {
        config()->set('filesystems.uploads_disk', 's3');
        config()->set('filesystems.disks.s3.driver', 's3');
        Storage::fake('s3');

        $fields = [
            'id_merk' => $this->merk->id_merk,
            'nama_sepatu' => 'Supabase Daily',
            'ukuran' => '42',
            'warna' => 'Putih',
            'harga' => 299000,
            'stok' => 5,
            'deskripsi' => 'Sepatu Supabase',
        ];

        $this->post(route('admin.products.store'), $fields + [
            'gambar' => UploadedFile::fake()->image('supabase-daily.jpg'),
        ])->assertRedirect(route('admin.products.index'));

        $product = ProdukSepatu::query()
            ->where('nama_sepatu', 'Supabase Daily')
            ->firstOrFail();

        $this->assertStringStartsWith(
            'storage/app/public/products/',
            $product->gambar
        );
        Storage::disk('s3')->assertExists($product->gambar);
    }

    public function test_s3_product_update_deletes_raw_old_object_path(): void
    {
        config()->set('filesystems.uploads_disk', 's3');
        config()->set('filesystems.disks.s3.driver', 's3');
        Storage::fake('s3');
        Storage::disk('s3')->put(
            'storage/app/public/products/old.jpg',
            'old-photo'
        );

        $product = ProdukSepatu::create([
            'id_merk' => $this->merk->id_merk,
            'id_admin' => $this->admin->id_admin,
            'nama_sepatu' => 'Supabase Update',
            'ukuran' => '42',
            'warna' => 'Hitam',
            'harga' => 300000,
            'stok' => 5,
            'slug' => 'supabase-update',
            'gambar' => 'products/old.jpg',
        ]);

        $this->put(route('admin.products.update', $product->id_produk), [
            'id_merk' => $this->merk->id_merk,
            'nama_sepatu' => 'Supabase Update',
            'ukuran' => '42',
            'warna' => 'Hitam',
            'harga' => 300000,
            'stok' => 5,
            'deskripsi' => null,
            'gambar' => UploadedFile::fake()->image('new.jpg'),
        ])->assertRedirect(route('admin.products.index'));

        Storage::disk('s3')->assertMissing(
            'storage/app/public/products/old.jpg'
        );
        $product->refresh();
        $this->assertStringStartsWith(
            'storage/app/public/products/',
            $product->gambar
        );
        Storage::disk('s3')->assertExists($product->gambar);
    }

    private function createProduct(string $name, int $price, int $stock): ProdukSepatu
    {
        return ProdukSepatu::create([
            'id_merk' => $this->merk->id_merk,
            'id_admin' => $this->admin->id_admin,
            'nama_sepatu' => $name,
            'ukuran' => '40',
            'warna' => 'Hitam',
            'harga' => $price,
            'stok' => $stock,
            'slug' => str($name)->slug() . '-' . $stock,
        ]);
    }
}
