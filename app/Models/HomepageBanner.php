<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HomepageBanner extends Model
{
    protected $table = 'homepage_banners';

    protected $primaryKey = 'id_banner';

    protected $fillable = [
        'placement',
        'title',
        'description',
        'button_text',
        'target_url',
        'image_path',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}
