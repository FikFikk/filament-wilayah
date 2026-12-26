<?php

namespace FikFikk\FilamentWilayah\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Customer extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'addresses' => 'array',
    ];

    public function address(): HasOne
    {
        return $this->hasOne(Address::class);
    }
}
