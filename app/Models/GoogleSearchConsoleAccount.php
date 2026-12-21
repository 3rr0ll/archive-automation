<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GoogleSearchConsoleAccount extends Model
{
    protected $fillable = [
        'name',
        'client_email',
        'credentials',
        'owner_email',
        'is_active',
        'property_count',
        'domain_count',
        'property_limit',
        'properties_synced_at',
        'user_id',
    ];

    protected $hidden = ['credentials'];

    protected function casts(): array
    {
        return [
            'credentials' => 'encrypted:array',
            'is_active' => 'boolean',
            'property_count' => 'integer',
            'domain_count' => 'integer',
            'property_limit' => 'integer',
            'properties_synced_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
