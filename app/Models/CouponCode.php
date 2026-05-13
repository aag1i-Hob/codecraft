<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class CouponCode extends Model
{
    protected $fillable = ['code','plan','discount_percent','max_uses','used_count','expires_at','is_active'];
    protected $casts = ['expires_at'=>'datetime','is_active'=>'boolean'];
    public function isValid(): bool { return $this->is_active && $this->used_count < $this->max_uses && ($this->expires_at===null || $this->expires_at->isFuture()); }
}
