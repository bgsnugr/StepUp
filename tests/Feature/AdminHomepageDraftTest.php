<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\HomepageBanner;
use App\Models\HomepageSection;
use App\Models\Merk;
use App\Models\ProdukSepatu;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminHomepageDraftTest extends TestCase
{
    use RefreshDatabase;

    private ProdukSepatu $product;

    protected function setUp(): void
    {
        parent::setUp();

        $admin = Admin::create([
            'nama_admin' => 'Homepage Admin',
            'email' => 'homepage-admin@example.test',
            'password' => 'password',
        ]);

        $merk = Merk::create(['nama_merk' => 'Database Brand']);

        $this->product = ProdukSepatu::create([
            'id_merk' => $merk->id_merk,
            'id_admin' => $admin->id_admin,
            'nama_sepatu' => 'Database Shoe Preview',
            'ukuran' => '42',
            'warna' => 'Hitam',
            'harga' => 350000,
            'stok' => 8,
            'slug' => 'database-shoe-preview',
            'gambar' => null,
        ]);

        $this->actingAs($admin, 'admin');
    }

    public function test_admin_homepage_editor_uses_database_content_and_can_save_it(): void
    {
        $this->get(route('admin.homepage.index'))
            ->assertOk()
            ->assertDontSee('CMS belum terhubung ke database.')
            ->assertSee('Produk Unggulan')
            ->assertSee('New Arrivals')
            ->assertSee('Database Shoe Preview')
            ->assertSee('Simpan perubahan')
            ->assertDontSee('disabled', false);

        Storage::fake('public');
        $featured = HomepageSection::where('section_key', 'featured')->firstOrFail();

        $this->put(route('admin.homepage.update'), [
            'hero' => [
                'title' => 'StepUp database hero',
                'description' => 'Content managed in database',
                'button_text' => 'Belanja',
                'target_url' => '/products',
                'image' => UploadedFile::fake()->image('hero.jpg'),
                'is_active' => '1',
            ],
            'sections' => [
                'featured' => [
                    'is_active' => '1',
                    'product_limit' => 4,
                    'products' => [
                        $this->product->id_produk => [
                            'selected' => '1',
                            'is_active' => '1',
                            'sort_order' => 1,
                        ],
                    ],
                ],
                'arrivals' => [
                    'is_active' => '1',
                    'product_limit' => 4,
                ],
            ],
        ])->assertRedirect(route('admin.homepage.index'));

        $banner = HomepageBanner::where('placement', 'hero')->firstOrFail();
        $this->assertSame('StepUp database hero', $banner->title);
        $this->assertTrue($banner->is_active);
        Storage::disk('public')->assertExists($banner->image_path);

        $this->assertDatabaseHas('homepage_section_products', [
            'id_section' => $featured->id_section,
            'id_produk' => $this->product->id_produk,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $this->put(route('admin.homepage.update'), [
            'hero' => [
                'title' => '',
                'description' => '',
                'button_text' => '',
                'target_url' => '',
                'is_active' => '0',
            ],
            'sections' => [
                'featured' => [
                    'is_active' => '1',
                    'product_limit' => 4,
                ],
                'arrivals' => [
                    'is_active' => '1',
                    'product_limit' => 4,
                ],
            ],
        ])->assertRedirect(route('admin.homepage.index'));

        $this->assertDatabaseHas('homepage_banners', [
            'id_banner' => $banner->id_banner,
            'title' => null,
            'description' => null,
            'button_text' => null,
            'target_url' => null,
            'image_path' => $banner->image_path,
        ]);
    }

    public function test_public_homepage_reads_saved_cms_and_live_catalog_data(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Langkah Baru. Gaya Baru.')
            ->assertSee('Temukan Gayamu')
            ->assertSee('Sneakers')
            ->assertSee('Running Shoes')
            ->assertSee('Casual Shoes')
            ->assertSee('Sports Shoes')
            ->assertSee('Pilihan Sepatu Terbaik')
            ->assertSee('Find Your Everyday Comfort')
            ->assertSee('Database Shoe Preview')
            ->assertSee('New Arrivals')
            ->assertSee(route('products.show', $this->product->slug), false)
            ->assertDontSee('Adidas Hochelaga Super Spezial');

        HomepageBanner::create([
            'placement' => 'hero',
            'title' => 'Persisted StepUp Hero',
            'is_active' => true,
            'sort_order' => 0,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Persisted StepUp Hero')
            ->assertSee('Database Shoe Preview');
    }

    public function test_temukan_gayamu_category_can_be_edited_from_admin_cms(): void
    {
        $category = HomepageBanner::query()
            ->where('placement', 'category')
            ->orderBy('sort_order')
            ->firstOrFail();

        $this->put(route('admin.homepage.update'), [
            'categories' => [
                [
                    'id' => $category->id_banner,
                    'title' => 'Sneakers Edited',
                    'description' => 'Kategori sneaker dari CMS.',
                    'target_url' => '/products',
                    'is_active' => '1',
                    'sort_order' => 0,
                ],
            ],
            'sections' => [
                'featured' => [
                    'is_active' => '1',
                    'product_limit' => 4,
                ],
                'arrivals' => [
                    'is_active' => '1',
                    'product_limit' => 4,
                ],
            ],
        ])->assertRedirect(route('admin.homepage.index'));

        $this->assertDatabaseHas('homepage_banners', [
            'id_banner' => $category->id_banner,
            'placement' => 'category',
            'title' => 'Sneakers Edited',
            'description' => 'Kategori sneaker dari CMS.',
            'target_url' => '/products',
            'is_active' => true,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Sneakers Edited')
            ->assertSee('Kategori sneaker dari CMS.');
    }

    public function test_customer_header_keeps_guest_search_cart_and_navigation_routes(): void
    {
        Auth::guard('admin')->logout();
        Auth::shouldUse('web');

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('class="stepup-navbar__main"', false)
            ->assertSee('class="stepup-navbar__navigation"', false)
            ->assertSee('placeholder="Cari sepatu, merek, atau kategori..."', false)
            ->assertSee('name="search"', false)
            ->assertSee('href="' . route('cart.index') . '"', false)
            ->assertSee('href="' . route('login') . '"', false)
            ->assertSee('aria-current="page"', false);
    }

    public function test_authenticated_customer_keeps_the_account_dropdown(): void
    {
        $customer = User::create([
            'nama' => 'Customer Header Test',
            'email' => 'customer-header@example.test',
            'password' => 'password',
            'role_akses' => 'pembeli',
        ]);

        $this->actingAs($customer)
            ->get(route('products.index'))
            ->assertOk()
            ->assertSee('Akun Saya')
            ->assertSee('Customer Header Test')
            ->assertSee(route('account.orders'), false)
            ->assertDontSee('href="' . route('login') . '"', false);
    }

    public function test_homepage_product_sections_fall_back_to_the_four_latest_database_products(): void
    {
        $productIds = [$this->product->id_produk];

        for ($index = 1; $index <= 5; $index++) {
            $product = ProdukSepatu::create([
                'id_merk' => $this->product->id_merk,
                'id_admin' => $this->product->id_admin,
                'nama_sepatu' => 'Homepage Latest Shoe '.$index,
                'ukuran' => '42',
                'warna' => 'Hitam',
                'harga' => 350000 + $index,
                'stok' => 8,
                'slug' => 'homepage-latest-shoe-'.$index,
            ]);

            $productIds[] = $product->id_produk;
        }

        rsort($productIds);

        $this->get(route('home'))
            ->assertOk()
            ->assertViewHas('featuredProducts', function ($products) use ($productIds) {
                return $products->count() === 4
                    && $products->pluck('id_produk')->all() === array_slice($productIds, 0, 4);
            })
            ->assertViewHas('arrivalsProducts', function ($products) use ($productIds) {
                return $products->count() === 4
                    && $products->pluck('id_produk')->all() === array_slice($productIds, 0, 4);
            })
            ->assertSee('Homepage Latest Shoe 5')
            ->assertDontSee('Database Shoe Preview');
    }
}
