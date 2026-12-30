<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HomepageSectionProduct extends Model
{
    protected $table = 'homepage_section_products';

    protected $primaryKey = 'id_section_product';

    protected $fillable = [
        'id_section',
        'id_produk',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function section()
    {
        return $this->belongsTo(
            HomepageSection::class,
            'id_section',
            'id_section'
        );
    }

    public function product()
    {
        return $this->belongsTo(
            ProdukSepatu::class,
            'id_produk',
            'id_produk'
        );
    }
}
