<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Partner extends Model
{
    protected $fillable = [
        'name',
        'logo',
        'website',
        'address',
        'sort_order',
        'is_active',
    ];

    public function cooperationDocuments(): HasMany
    {
        return $this->hasMany(PartnerCooperationDocument::class);
    }
}
