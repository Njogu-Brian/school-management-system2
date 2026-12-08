<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Bank extends Model
{
    protected $fillable = [
        'code',
        'name',
        'display_name',
        'category',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function branches(): HasMany
    {
        return $this->hasMany(BankBranch::class)->orderBy('name');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function isOwnBank(): bool
    {
        return $this->category === 'own' || $this->code === '57';
    }

    public function defaultPaymentMode(): string
    {
        return $this->isOwnBank() ? 'Within I&M' : 'PesaLink';
    }
}
