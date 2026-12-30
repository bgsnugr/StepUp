<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Merk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class AdminDashboardNavigationTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    private array $credentials;

    protected function setUp(): void
    {
        parent::setUp();

        $this->credentials = [
            'email' => 'navigation-admin@example.test',
            'password' => 'AdminPassword123!',
        ];

        $this->admin = Admin::create([
            'nama_admin' => 'Navigation Admin',
            'email' => $this->credentials['email'],
            'password' => Hash::make($this->credentials['password']),
        ]);
    }

    public function test_sidebar_pages_use_the_shared_layout_and_have_valid_active_navigation(): void
    {
        $pages = [
            'admin.dashboard' => [
                'label' => 'Dashboard',
                'active_route' => 'admin.dashboard',
            ],
            'admin.products.index' => [
                'label' => 'Manajemen Produk',
                'active_route' => 'admin.products.index',
            ],
            'admin.orders.index' => [
                'label' => 'Manajemen Pesanan',
                'active_route' => 'admin.orders.index',
            ],
            'admin.shipping.index' => [
                'label' => 'Manajemen Pengiriman',
                'active_route' => 'admin.shipping.index',
            ],
            'admin.homepage.index' => [
                'label' => 'Manajemen Konten Beranda',
                'active_route' => 'admin.homepage.index',
            ],
            'admin.sales-report.index' => [
                'label' => 'Laporan Penjualan',
                'active_route' => 'admin.sales-report.index',
            ],
            'admin.payment-report.index' => [
                'label' => 'Laporan Payment Gateway',
                'active_route' => 'admin.payment-report.index',
            ],
            'admin.brands.index' => [
                'label' => 'Manajemen Merek',
                'active_route' => 'admin.products.index',
            ],
            'admin.stocks.index' => [
                'label' => 'Manajemen Stok',
                'active_route' => 'admin.products.index',
            ],
        ];

        $this->actingAs($this->admin, 'admin');

        foreach ($pages as $routeName => $page) {
            $response = $this->get(route($routeName))->assertOk();

            $response->assertSee('id="adminSidebar"', false)
                ->assertSee('admin-sidebar-toggle', false)
                ->assertSee('data-bs-toggle="offcanvas"', false)
                ->assertSee('data-bs-dismiss="offcanvas"', false)
                ->assertSee('class="admin-header"', false)
                ->assertSee('data-bs-toggle="dropdown"', false)
                ->assertDontSee('aria-label="Breadcrumb"', false)
                ->assertDontSee('breadcrumb-item', false)
                ->assertSee($page['label']);

            $this->assertActiveSidebarLink(
                $response,
                route($page['active_route'])
            );

            if (in_array($routeName, ['admin.brands.index', 'admin.stocks.index'], true)) {
                $this->assertBackButton($response, route('admin.products.index'));
            } else {
                $response->assertDontSee('admin-back-button', false);
            }

            $response->assertDontSee('data-admin-back', false);
            $this->assertStringNotContainsString('href="#"', $response->getContent());
        }
    }

    public function test_back_button_is_limited_to_brand_and_stock_pages(): void
    {
        $this->actingAs($this->admin, 'admin');

        $this->get(route('admin.products.create'))
            ->assertOk()
            ->assertDontSee('admin-back-button', false);

        $this->assertBackButton(
            $this->get(route('admin.brands.create'))->assertOk(),
            route('admin.products.index')
        );

        $merk = Merk::create(['nama_merk' => 'Navigation Test Brand']);
        $this->assertBackButton(
            $this->get(route('admin.brands.edit', $merk->id_merk))->assertOk(),
            route('admin.products.index')
        );
    }

    public function test_main_menu_links_and_product_subpage_shortcuts_use_named_routes(): void
    {
        $this->actingAs($this->admin, 'admin');

        $response = $this->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee('href="' . route('admin.dashboard') . '"', false)
            ->assertSee('href="' . route('admin.products.index') . '"', false)
            ->assertSee('href="' . route('admin.orders.index') . '"', false)
            ->assertSee('href="' . route('admin.shipping.index') . '"', false)
            ->assertSee('href="' . route('admin.homepage.index') . '"', false)
            ->assertSee('href="' . route('admin.sales-report.index') . '"', false)
            ->assertSee('href="' . route('admin.payment-report.index') . '"', false)
            ->assertSee('href="' . route('admin.brands.index') . '"', false)
            ->assertSee('href="' . route('admin.stocks.index') . '"', false)
            ->assertSee('action="' . route('admin.logout') . '"', false);

        $this->assertStringNotContainsString('href="#"', $response->getContent());
    }

    public function test_login_logout_and_relogin_complete_the_admin_session_flow(): void
    {
        $this->get(route('admin.login'))
            ->assertOk()
            ->assertSee('Login Admin')
            ->assertDontSee('id="adminSidebar"', false)
            ->assertDontSee('class="admin-header"', false)
            ->assertDontSee('href="#"', false);

        $this->post(route('admin.login.process'), $this->credentials)
            ->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($this->admin, 'admin');

        $this->get(route('admin.login'))
            ->assertRedirect(route('admin.dashboard'));

        $this->post(route('admin.logout'))
            ->assertRedirect(route('admin.login'));
        $this->assertGuest('admin');
        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.login'));

        $this->post(route('admin.login.process'), $this->credentials)
            ->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($this->admin, 'admin');
    }

    public function test_admin_pages_redirect_guests_and_block_customer_sessions(): void
    {
        $protectedPages = [
            route('admin.dashboard'),
            route('admin.products.index'),
            route('admin.products.create'),
            route('admin.products.edit', 999),
            route('admin.brands.index'),
            route('admin.brands.create'),
            route('admin.brands.edit', 999),
            route('admin.stocks.index'),
            route('admin.orders.index'),
            route('admin.orders.show', 999),
            route('admin.shipping.index'),
            route('admin.shipping.show', 999),
            route('admin.homepage.index'),
            route('admin.sales-report.index'),
            route('admin.sales-report.export'),
            route('admin.payment-report.index'),
            route('admin.payment-report.export'),
            route('admin.payment-report.show', 999),
        ];

        foreach ($protectedPages as $url) {
            $this->get($url)->assertRedirect(route('admin.login'));
        }

        $customer = User::create([
            'nama' => 'StepUp Customer',
            'email' => 'navigation-customer@example.test',
            'password' => 'CustomerPassword123!',
        ]);
        $this->actingAs($customer, 'web');

        foreach ([
            route('admin.dashboard'),
            route('admin.orders.index'),
            route('admin.payment-report.index'),
        ] as $url) {
            $this->get($url)->assertRedirect(route('admin.login'));
        }
    }

    private function assertActiveSidebarLink(
        TestResponse $response,
        string $expectedUrl
    ): void {
        $pattern = '/<a(?=[^>]*href="' . preg_quote($expectedUrl, '/') . '")'
            . '(?=[^>]*class="admin-sidebar__link is-active")'
            . '(?=[^>]*aria-current="page")[^>]*>/s';

        $this->assertMatchesRegularExpression($pattern, $response->getContent());
    }

    private function assertBackButton(
        TestResponse $response,
        string $expectedUrl
    ): void {
        $pattern = '/<a(?=[^>]*href="' . preg_quote($expectedUrl, '/') . '")'
            . '(?=[^>]*class="admin-back-button")'
            . '(?=[^>]*aria-label="Kembali")[^>]*>/s';

        $this->assertMatchesRegularExpression($pattern, $response->getContent());
        $response->assertSee('class="bi bi-arrow-left"', false);
    }
}
