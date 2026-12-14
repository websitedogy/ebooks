<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SeoRedirect extends Model
{
    protected $fillable = [
        'source_path',
        'target_path',
        'status_code',
        'is_active',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'status_code' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public static function normalizePath(string $path): string
    {
        $trimmed = '/'.ltrim(trim($path), '/');

        return $trimmed === '/' ? '/' : rtrim($trimmed, '/');
    }
}
