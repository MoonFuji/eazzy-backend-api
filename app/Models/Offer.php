<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Offer extends Model
{
    use HasFactory;

    public const TYPE_SEMESTER = 'semester';
    public const TYPE_ANNUAL   = 'annual';

    public const SEMESTER_FIRST  = 'first';
    public const SEMESTER_SECOND = 'second';

    protected $fillable = [
        'name',
        'level',
        'offer_type',
        'semester',
        'price_cents',
    ];

    protected $casts = [
        'price_cents' => 'integer',
    ];

    public function modules()
    {
        return $this->belongsToMany(Module::class, 'offer_module')->withTimestamps();
    }
}
