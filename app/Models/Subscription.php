<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Subscription extends Model
{
    protected $fillable = ['user_id','plan','status','payment_method','amount','transaction_id','payment_proof','starts_at','expires_at','notes','approved_by','approved_at'];
    protected $casts = ['starts_at'=>'datetime','expires_at'=>'datetime','approved_at'=>'datetime'];

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function approvedBy(): BelongsTo { return $this->belongsTo(User::class,'approved_by'); }
    public function isActive(): bool { return $this->status==='active' && ($this->expires_at===null || $this->expires_at->isFuture()); }

    public static function plansWithPrices(): array
    {
        return [
            'monthly'   => ['label'=>'1 сар',    'price'=>9900,   'months'=>1],
            'quarterly' => ['label'=>'3 сар',    'price'=>24900,  'months'=>3],
            'biannual'  => ['label'=>'6 сар',    'price'=>44900,  'months'=>6],
            'yearly'    => ['label'=>'1 жил',    'price'=>79900,  'months'=>12],
            'lifetime'  => ['label'=>'Бүх цаг', 'price'=>149900, 'months'=>null],
        ];
    }
    public function getPlanLabelAttribute(): string { return self::plansWithPrices()[$this->plan]['label'] ?? $this->plan; }
}
