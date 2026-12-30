<?php

namespace App\Http\Controllers;

use App\Models\HomepageBanner;
use App\Models\HomepageSection;
use App\Models\HomepageSectionProduct;
use App\Models\ProdukSepatu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class AdminHomepageController extends Controller
{
    public function index()
    {
        $products = ProdukSepatu::with('merk')
            ->orderByDesc('created_at')
            ->orderByDesc('id_produk')
            ->get();

        $heroBanner = HomepageBanner::query()
            ->where('placement', 'hero')
            ->orderBy('id_banner')
            ->first();

        $promotionBanners = HomepageBanner::query()
            ->where('placement', 'promotion')
            ->orderBy('sort_order')
            ->orderBy('id_banner')
            ->get();

        $categoryBanners = HomepageBanner::query()
            ->where('placement', 'category')
            ->orderBy('sort_order')
            ->orderBy('id_banner')
            ->get();

        $sections = HomepageSection::query()
            ->get()
            ->keyBy('section_key');

        $sectionProductSettings = HomepageSectionProduct::query()
            ->get()
            ->keyBy(fn (HomepageSectionProduct $item) => $item->id_section
                .':'.$item->id_produk);

        return view('admin.homepage.index', compact(
            'products',
            'heroBanner',
            'promotionBanners',
            'categoryBanners',
            'sections',
            'sectionProductSettings'
        ));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'hero.title' => ['nullable', 'string', 'max:150'],
            'hero.description' => ['nullable', 'string', 'max:5000'],
            'hero.button_text' => ['nullable', 'string', 'max:80'],
            'hero.target_url' => [
                'nullable',
                'string',
                'max:2048',
                'regex:/^(?:\/(?!\/)|https?:\/\/)/i',
            ],
            'hero.image' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],
            'hero.remove_image' => ['nullable', 'boolean'],
            'hero.is_active' => ['nullable', 'boolean'],
            'promotions' => ['nullable', 'array', 'max:20'],
            'promotions.*.id' => ['nullable', 'integer'],
            'promotions.*.title' => ['nullable', 'string', 'max:150'],
            'promotions.*.description' => ['nullable', 'string', 'max:5000'],
            'promotions.*.button_text' => ['nullable', 'string', 'max:80'],
            'promotions.*.target_url' => [
                'nullable',
                'string',
                'max:2048',
                'regex:/^(?:\/(?!\/)|https?:\/\/)/i',
            ],
            'promotions.*.image' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],
            'promotions.*.is_active' => ['nullable', 'boolean'],
            'promotions.*.sort_order' => [
                'nullable',
                'integer',
                'min:0',
                'max:99999',
            ],
            'categories' => ['nullable', 'array', 'max:12'],
            'categories.*.id' => ['nullable', 'integer'],
            'categories.*.title' => ['nullable', 'string', 'max:150'],
            'categories.*.description' => ['nullable', 'string', 'max:5000'],
            'categories.*.target_url' => [
                'nullable',
                'string',
                'max:2048',
                'regex:/^(?:\/(?!\/)|https?:\/\/)/i',
            ],
            'categories.*.image' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],
            'categories.*.is_active' => ['nullable', 'boolean'],
            'categories.*.sort_order' => [
                'nullable',
                'integer',
                'min:0',
                'max:99999',
            ],
            'sections' => ['required', 'array'],
            'sections.featured.is_active' => ['nullable', 'boolean'],
            'sections.featured.product_limit' => [
                'required',
                'integer',
                'min:1',
                'max:24',
            ],
            'sections.featured.products' => ['nullable', 'array'],
            'sections.featured.products.*.selected' => ['nullable', 'boolean'],
            'sections.featured.products.*.is_active' => ['nullable', 'boolean'],
            'sections.featured.products.*.sort_order' => [
                'nullable',
                'integer',
                'min:0',
                'max:99999',
            ],
            'sections.arrivals.is_active' => ['nullable', 'boolean'],
            'sections.arrivals.product_limit' => [
                'required',
                'integer',
                'min:1',
                'max:24',
            ],
            'sections.arrivals.products' => ['nullable', 'array'],
            'sections.arrivals.products.*.selected' => ['nullable', 'boolean'],
            'sections.arrivals.products.*.is_active' => ['nullable', 'boolean'],
            'sections.arrivals.products.*.sort_order' => [
                'nullable',
                'integer',
                'min:0',
                'max:99999',
            ],
        ], [
            'hero.target_url.regex' => 'URL hero harus berupa URL HTTP(S) atau path lokal.',
            'promotions.*.target_url.regex' => 'URL promosi harus berupa URL HTTP(S) atau path lokal.',
            'sections.*.product_limit.min' => 'Jumlah produk minimal 1.',
            'sections.*.product_limit.max' => 'Jumlah produk maksimal 24.',
        ]);

        $hero = HomepageBanner::query()
            ->where('placement', 'hero')
            ->orderBy('id_banner')
            ->first();

        $promotionBanners = HomepageBanner::query()
            ->where('placement', 'promotion')
            ->get()
            ->keyBy('id_banner');

        $categoryBanners = HomepageBanner::query()
            ->where('placement', 'category')
            ->get()
            ->keyBy('id_banner');

        $promotions = $validated['promotions'] ?? [];
        $categories = $validated['categories'] ?? [];
        $promotionIds = [];
        $heroData = $validated['hero'] ?? [];

        $heroTitle = array_key_exists('title', $heroData)
            ? $heroData['title']
            : $hero?->title;

        foreach ($promotions as $promotion) {
            if (empty($promotion['id'])) {
                continue;
            }

            $id = (int) $promotion['id'];

            if (! $promotionBanners->has($id)) {
                throw ValidationException::withMessages([
                    'promotions' => 'Banner promosi yang dipilih tidak valid.',
                ]);
            }

            $promotionIds[] = $id;
        }

        foreach ($categories as $category) {
            if (empty($category['id'])) {
                continue;
            }

            $id = (int) $category['id'];

            if (! $categoryBanners->has($id)) {
                throw ValidationException::withMessages([
                    'categories' => 'Kategori yang dipilih tidak valid.',
                ]);
            }
        }

        $heroImageIsBeingRemoved = (bool) ($validated['hero']['remove_image'] ?? false)
            && ! $request->hasFile('hero.image');

        $heroHasImage = $request->hasFile('hero.image')
            || ($hero?->image_path && ! $heroImageIsBeingRemoved);

        if (
            ($heroData['is_active'] ?? false) &&
            (
                blank($heroTitle) ||
                ! $heroHasImage
            )
        ) {
            throw ValidationException::withMessages([
                'hero.title' => 'Hero aktif wajib memiliki judul dan gambar.',
            ]);
        }

        foreach ($promotions as $index => $promotion) {
            $existing = ! empty($promotion['id'])
                ? $promotionBanners->get((int) $promotion['id'])
                : null;

            $active = (bool) ($promotion['is_active'] ?? false);

            $hasImage = $request->hasFile("promotions.{$index}.image")
                || (bool) ($existing?->image_path);

            $title = array_key_exists('title', $promotion)
                ? $promotion['title']
                : $existing?->title;

            if (
                $active &&
                (
                    blank($title) ||
                    ! $hasImage
                )
            ) {
                throw ValidationException::withMessages([
                    "promotions.{$index}.title" => 'Banner promosi aktif wajib memiliki judul dan gambar.',
                ]);
            }
        }

        $newImagePaths = [];
        $obsoleteImagePaths = [];

        try {
            $heroImagePath = $hero?->image_path;

            if ($request->hasFile('hero.image')) {
                $heroImagePath = $this->storeBannerImage(
                    $request->file('hero.image'),
                    $newImagePaths
                );

                if ($hero?->image_path) {
                    $obsoleteImagePaths[] = $hero->image_path;
                }
            } elseif ($heroImageIsBeingRemoved) {
                if ($hero?->image_path) {
                    $obsoleteImagePaths[] = $hero->image_path;
                }

                $heroImagePath = null;
            }

            $promotionData = [];

            foreach ($promotions as $index => $promotion) {
                $existing = ! empty($promotion['id'])
                    ? $promotionBanners->get((int) $promotion['id'])
                    : null;

                $imagePath = $existing?->image_path;

                if ($request->hasFile("promotions.{$index}.image")) {
                    $imagePath = $this->storeBannerImage(
                        $request->file("promotions.{$index}.image"),
                        $newImagePaths
                    );

                    if ($existing?->image_path) {
                        $obsoleteImagePaths[] = $existing->image_path;
                    }
                }

                if (
                    ! $existing &&
                    blank($promotion['title'] ?? null) &&
                    ! $imagePath &&
                    ! ($promotion['is_active'] ?? false)
                ) {
                    continue;
                }

                $promotionData[] = [
                    'id' => $existing?->id_banner,
                    'title' => array_key_exists('title', $promotion)
                        ? $promotion['title']
                        : $existing?->title,
                    'description' => $promotion['description'] ?? null,
                    'button_text' => $promotion['button_text'] ?? null,
                    'target_url' => $promotion['target_url'] ?? null,
                    'image_path' => $imagePath,
                    'is_active' => (bool) ($promotion['is_active'] ?? false),
                    'sort_order' => (int) ($promotion['sort_order'] ?? $index),
                ];
            }

            $categoryData = [];

            foreach ($categories as $index => $category) {
                $existing = ! empty($category['id'])
                    ? $categoryBanners->get((int) $category['id'])
                    : null;

                if (! $existing) {
                    continue;
                }

                $imagePath = $existing->image_path;

                if ($request->hasFile("categories.{$index}.image")) {
                    $imagePath = $this->storeBannerImage(
                        $request->file("categories.{$index}.image"),
                        $newImagePaths
                    );

                    if (
                        $existing->image_path &&
                        ! str_starts_with($existing->image_path, 'images/')
                    ) {
                        $obsoleteImagePaths[] = $existing->image_path;
                    }
                }

                $categoryData[] = [
                    'id' => $existing->id_banner,
                    'title' => $category['title'] ?? $existing->title,
                    'description' => $category['description'] ?? null,
                    'target_url' => $category['target_url'] ?? null,
                    'image_path' => $imagePath,
                    'is_active' => (bool) ($category['is_active'] ?? false),
                    'sort_order' => (int) ($category['sort_order'] ?? $index),
                ];
            }

            $retainedPromotionIds = array_values(array_filter(
                array_column($promotionData, 'id')
            ));

            DB::transaction(function () use (
                $validated,
                $heroData,
                $hero,
                $heroImagePath,
                $promotionData,
                $categoryData,
                $retainedPromotionIds,
                $promotionBanners,
                $categoryBanners
            ) {
                $heroAttributes = [
                    'placement' => 'hero',
                    'title' => array_key_exists('title', $heroData)
                        ? $heroData['title']
                        : $hero?->title,
                    'description' => $heroData['description'] ?? null,
                    'button_text' => $heroData['button_text'] ?? null,
                    'target_url' => $heroData['target_url'] ?? null,
                    'image_path' => $heroImagePath,
                    'is_active' => (bool) ($heroData['is_active'] ?? false),
                    'sort_order' => 0,
                ];

                $heroHasContent = $hero
                    || filled($heroAttributes['title'])
                    || filled($heroAttributes['description'])
                    || $heroImagePath;

                if ($heroHasContent) {
                    if ($hero) {
                        $hero->update($heroAttributes);
                    } else {
                        HomepageBanner::create($heroAttributes);
                    }
                }

                foreach ($promotionData as $promotion) {
                    $id = $promotion['id'];
                    unset($promotion['id']);

                    if ($id) {
                        $promotionBanners->get($id)->update($promotion);
                    } else {
                        HomepageBanner::create([
                            'placement' => 'promotion',
                            ...$promotion,
                        ]);
                    }
                }

                foreach ($categoryData as $category) {
                    $id = $category['id'];
                    unset($category['id']);
                    $categoryBanners->get($id)->update($category);
                }

                $removedPromotions = HomepageBanner::query()
                    ->where('placement', 'promotion');

                if ($retainedPromotionIds) {
                    $removedPromotions->whereNotIn(
                        'id_banner',
                        $retainedPromotionIds
                    );
                }

                $removedPromotions->get()->each(
                    function (HomepageBanner $banner) use (&$obsoleteImagePaths) {
                        if ($banner->image_path) {
                            $obsoleteImagePaths[] = $banner->image_path;
                        }

                        $banner->delete();
                    }
                );

                foreach (['featured', 'arrivals'] as $sectionKey) {
                    $sectionData = $validated['sections'][$sectionKey];

                    $section = HomepageSection::where(
                        'section_key',
                        $sectionKey
                    )->firstOrFail();

                    $section->update([
                        'is_active' => (bool) ($sectionData['is_active'] ?? false),
                        'product_limit' => $sectionData['product_limit'],
                    ]);

                    foreach ($sectionData['products'] ?? [] as $productId => $settings) {
                        $productId = (int) $productId;

                        if (! ProdukSepatu::whereKey($productId)->exists()) {
                            throw ValidationException::withMessages([
                                "sections.{$sectionKey}.products.{$productId}" => 'Produk yang dipilih tidak ditemukan.',
                            ]);
                        }

                        if (! ($settings['selected'] ?? false)) {
                            HomepageSectionProduct::query()
                                ->where('id_section', $section->id_section)
                                ->where('id_produk', $productId)
                                ->delete();

                            continue;
                        }

                        HomepageSectionProduct::updateOrCreate(
                            [
                                'id_section' => $section->id_section,
                                'id_produk' => $productId,
                            ],
                            [
                                'sort_order' => (int) ($settings['sort_order'] ?? 0),
                                'is_active' => (bool) ($settings['is_active'] ?? false),
                            ]
                        );
                    }
                }
            });
        } catch (Throwable $exception) {
            if ($newImagePaths) {
                Storage::disk(config('filesystems.uploads_disk'))
                    ->delete($newImagePaths);
            }

            throw $exception;
        }

        foreach (array_unique($obsoleteImagePaths) as $path) {
            if (! Storage::disk(config('filesystems.uploads_disk'))->delete($path)) {
                Log::warning('Unable to delete replaced homepage banner image.', [
                    'path' => $path,
                ]);
            }
        }

        return redirect()
            ->route('admin.homepage.index')
            ->with('success', 'Konten homepage berhasil disimpan.');
    }

    private function storeBannerImage($file, array &$newImagePaths): string
    {
        $path = $file->store(
            'homepage/banners',
            config('filesystems.uploads_disk')
        );

        if (! is_string($path) || $path === '') {
            throw new RuntimeException('Gambar banner gagal disimpan.');
        }

        $newImagePaths[] = $path;

        return $path;
    }
}
