<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HomepageSection extends Model
{
    protected $table = 'homepage_sections';

    protected $primaryKey = 'id_section';

    protected $fillable = [
        'section_key',
        'title',
        'is_active',
        'product_limit',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'product_limit' => 'integer',
        ];
    }

    public function products()
    {
        return $this->hasMany(
            HomepageSectionProduct::class,
            'id_section',
            'id_section'
        );
    }
}
