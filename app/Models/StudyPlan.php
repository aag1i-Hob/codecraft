<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class StudyPlan extends Model
{
    protected $fillable = ['user_id','title','ai_analysis','plan_data','start_date','end_date','is_active'];
    protected $casts = ['plan_data'=>'array','generated_at'=>'datetime','expires_at'=>'datetime'];
    public function getTodayTaskAttribute() { return collect($this->plan_data['days'] ?? [])->firstWhere('date', today()->toDateString()); }
    public function getProgressPercentAttribute() {
        $days = collect($this->plan_data['days'] ?? []);
        if ($days->isEmpty()) return 0;
        return round($days->where('completed', true)->count() / $days->count() * 100);
    }
}
