<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'offer_id',
        'amount_cents',
        'provider',
        'reference',
        'status',
        'paid_at',
        'meta',
    ];

    protected $casts = [
        'amount_cents' => 'integer',
        'paid_at'      => 'datetime',
        'meta'         => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function offer()
    {
        return $this->belongsTo(Offer::class);
    }
}
