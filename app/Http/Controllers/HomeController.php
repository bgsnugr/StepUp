<?php

namespace App\Http\Controllers;

use App\Models\HomepageBanner;
use App\Models\HomepageSection;
use App\Models\ProdukSepatu;
use Illuminate\Support\Facades\Storage;

class HomeController extends Controller
{
    public function index()
    {
        $heroBanner = HomepageBanner::query()
            ->where('placement', 'hero')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id_banner')
            ->first();

        $promotionBanners = HomepageBanner::query()
            ->where('placement', 'promotion')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id_banner')
            ->get();

        $categoryBanners = HomepageBanner::query()
            ->where('placement', 'category')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id_banner')
            ->get();

        $categories = $categoryBanners->map(function (HomepageBanner $category) {
            $imagePath = $category->image_path;
            $imageUrl = str_starts_with($imagePath ?? '', 'images/')
                ? asset($imagePath)
                : ($imagePath
                    ? Storage::disk(config('filesystems.uploads_disk'))
                        ->url($imagePath)
                    : asset('images/placeholder.jpg'));

            return [
                'name' => $category->title,
                'description' => $category->description,
                'target_url' => $category->target_url ?: route('products.index'),
                'image_url' => $imageUrl,
            ];
        });

        $sections = HomepageSection::query()
            ->get()
            ->keyBy('section_key');

        $featuredSection = $sections->get('featured');
        $featuredProducts = collect();
        $featuredLimit = max(
            1,
            min(4, (int) ($featuredSection?->product_limit ?? 4))
        );

        if ($featuredSection && $featuredSection->is_active) {
            $curatedFeaturedProducts = $featuredSection->products()
                ->where('is_active', true);

            $featuredProducts = $curatedFeaturedProducts->exists()
                ? $curatedFeaturedProducts
                    ->with('product.merk')
                    ->orderBy('sort_order')
                    ->orderBy('id_section_product')
                    ->limit($featuredLimit)
                    ->get()
                    ->pluck('product')
                    ->filter()
                : ProdukSepatu::with('merk')
                    ->orderByDesc('created_at')
                    ->orderByDesc('id_produk')
                    ->limit($featuredLimit)
                    ->get();
        }

        $arrivalsSection = $sections->get('arrivals');
        $arrivalsProducts = collect();

        if ($arrivalsSection && $arrivalsSection->is_active) {
            $arrivalsLimit = max(
                1,
                min(4, (int) $arrivalsSection->product_limit)
            );

            $arrivalsProducts = ProdukSepatu::with('merk')
                ->orderByDesc('created_at')
                ->orderByDesc('id_produk')
                ->limit($arrivalsLimit)
                ->get();
        }

        return view('customer.home', compact(
            'heroBanner',
            'promotionBanners',
            'categories',
            'featuredSection',
            'featuredProducts',
            'arrivalsSection',
            'arrivalsProducts'
        ));
    }
}
