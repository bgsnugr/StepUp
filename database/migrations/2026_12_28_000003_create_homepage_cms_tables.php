<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('homepage_banners', function (Blueprint $table) {
            $table->id('id_banner');
            $table->string('placement', 20);
            $table->string('title', 150)->nullable();
            $table->text('description')->nullable();
            $table->string('button_text', 80)->nullable();
            $table->string('target_url', 2048)->nullable();
            $table->string('image_path')->nullable();
            $table->boolean('is_active')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(
                ['placement', 'is_active', 'sort_order'],
                'homepage_banners_placement_active_order_index'
            );
        });

        Schema::create('homepage_sections', function (Blueprint $table) {
            $table->id('id_section');
            $table->string('section_key', 30)->unique();
            $table->string('title', 100);
            $table->boolean('is_active')->default(true);
            $table->unsignedTinyInteger('product_limit')->default(4);
            $table->timestamps();
        });

        Schema::create('homepage_section_products', function (Blueprint $table) {
            $table->id('id_section_product');
            $table->unsignedBigInteger('id_section');
            $table->unsignedBigInteger('id_produk');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->foreign('id_section')
                ->references('id_section')
                ->on('homepage_sections')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();

            $table->foreign('id_produk')
                ->references('id_produk')
                ->on('produk_sepatu')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();

            $table->unique(
                ['id_section', 'id_produk'],
                'homepage_section_products_section_product_unique'
            );
            $table->index(
                ['id_section', 'is_active', 'sort_order'],
                'homepage_section_products_visibility_order_index'
            );
        });

        DB::table('homepage_sections')->insert([
            [
                'section_key' => 'featured',
                'title' => 'Produk Unggulan',
                'is_active' => true,
                'product_limit' => 4,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'section_key' => 'arrivals',
                'title' => 'New Arrivals',
                'is_active' => true,
                'product_limit' => 4,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('homepage_section_products');
        Schema::dropIfExists('homepage_sections');
        Schema::dropIfExists('homepage_banners');
    }
};
