<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Proposal extends Model
{
    use HasFactory;

    protected $fillable = [
        'inquiry_id',
        'client_id',
        'title',
        'scope_summary',
        'estimated_amount',
        'currency',
        'valid_until',
        'status',
        'document_path',
    ];

    protected $casts = [
        'estimated_amount' => 'decimal:2',
        'valid_until' => 'date',
    ];

    public function inquiry(): BelongsTo
    {
        return $this->belongsTo(Inquiry::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }
}
