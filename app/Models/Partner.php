<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Partner extends Model
{
    protected $fillable = [
        'name',
        'logo',
        'cooperation_document',
        'website',
        'address',
        'sort_order',
        'is_active',
    ];
}
