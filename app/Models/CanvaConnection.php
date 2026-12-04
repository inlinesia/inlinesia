<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CanvaConnection extends Model
{
    protected $fillable = [
        'connection_key',
        'access_token',
        'refresh_token',
        'token_expires_at',
        'brand_template_id',
        'brand_template_name',
        'brand_template_dataset',
        'connected_by_user_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'access_token' => 'encrypted',
            'refresh_token' => 'encrypted',
            'token_expires_at' => 'datetime',
            'brand_template_dataset' => 'array',
        ];
    }

    public static function shared(): ?self
    {
        return self::query()->where('connection_key', 'shared')->first();
    }
}
