<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CategorySeo extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'description',
        'seo_title',
        'meta_description',
        'focus_keyword',
        'canonical_url',
        'og_image',
        'meta_robots',
    ];
}
