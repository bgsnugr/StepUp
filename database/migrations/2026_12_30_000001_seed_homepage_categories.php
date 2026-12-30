<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('homepage_banners')
            ->where('placement', 'category')
            ->exists()) {
            return;
        }

        $categories = [
            [
                'title' => 'Sneakers',
                'description' => 'Gaya ikonis untuk setiap hari.',
                'image_path' => 'images/products/Adidas Putih.jpeg',
                'sort_order' => 0,
            ],
            [
                'title' => 'Running Shoes',
                'description' => 'Ringan untuk terus bergerak.',
                'image_path' => 'images/products/Puma Kuning.jpeg',
                'sort_order' => 1,
            ],
            [
                'title' => 'Casual Shoes',
                'description' => 'Nyaman dari pagi hingga malam.',
                'image_path' => 'images/products/Puma Hitam.jpeg',
                'sort_order' => 2,
            ],
            [
                'title' => 'Sports Shoes',
                'description' => 'Temani setiap aktivitasmu.',
                'image_path' => 'images/products/Spezial Biru.jpeg',
                'sort_order' => 3,
            ],
        ];

        $nextId = (int) DB::table('homepage_banners')
            ->max('id_banner') + 1;

        foreach ($categories as $category) {
            DB::table('homepage_banners')->insert([
                'id_banner' => $nextId,
                'placement' => 'category',
                'title' => $category['title'],
                'description' => $category['description'],
                'button_text' => null,
                'target_url' => '/products',
                'image_path' => $category['image_path'],
                'is_active' => true,
                'sort_order' => $category['sort_order'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $nextId++;
        }
    }

    public function down(): void
    {
        DB::table('homepage_banners')
            ->where('placement', 'category')
            ->delete();
    }
};
