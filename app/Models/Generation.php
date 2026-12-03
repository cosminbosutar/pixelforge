<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Generation extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['reference_images' => 'array', 'usage' => 'array', 'rates' => 'array', 'completed_at' => 'datetime'];
    }
}
