<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CpmTier extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'publisher_cpm_rate',
        'advertiser_cpm_rate',
    ];

    protected $casts = [
        'publisher_cpm_rate' => 'decimal:4',
        'advertiser_cpm_rate' => 'decimal:4',
    ];

    public function getDefaultPublisherCpmRateAttribute(): float
    {
        return (float) ($this->publisher_cpm_rate ?? 0);
    }

    public function getDefaultAdvertiserCpmRateAttribute(): float
    {
        return (float) ($this->advertiser_cpm_rate ?? 0);
    }

    public function countries()
    {
        return $this->hasMany(Country::class);
    }

    public function cpmRates()
    {
        return $this->hasMany(CpmRate::class);
    }
}
