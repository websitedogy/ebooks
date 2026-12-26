<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PublisherSetting extends Model
{
    protected $fillable = [
        'publisher_name',
        'imprint_name',
        'publisher_website',
        'ebook_portal',
        'publisher_ringgold',
        'publisher_isni',
        'country',
        'doi_prefix',
        'default_license',
        'citation_styles',
        'export_formats',
        'seo_site_name',
        'seo_default_description',
        'seo_default_og_image',
        'google_site_verification',
        'bing_site_verification',
        'ga4_measurement_id',
    ];

    protected function casts(): array
    {
        return [
            'citation_styles' => 'array',
            'export_formats' => 'array',
        ];
    }

    public static function current(): self
    {
        return static::query()->findOrFail(1);
    }

    public function publicValues(): array
    {
        return [
            'publisher_name' => $this->publisher_name,
            'imprint_name' => $this->imprint_name,
            'publisher_website' => $this->publisher_website,
            'ebook_portal' => $this->ebook_portal,
            'publisher_ringgold' => $this->publisher_ringgold,
            'publisher_isni' => $this->publisher_isni,
            'country' => $this->country,
            'doi_prefix' => $this->doi_prefix,
            'default_license' => $this->default_license,
            'citation_styles' => $this->citation_styles,
            'export_formats' => $this->export_formats,
            'seo_site_name' => $this->seo_site_name,
        ];
    }
}
