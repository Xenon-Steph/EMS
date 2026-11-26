<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Payroll extends Model {
    protected $table = 'payrolls';
    protected $fillable = ['user_id','period','basic_salary','bonuses','deductions','net_salary','currency','status','paid_at'];
    protected $casts = ['paid_at'=>'datetime','basic_salary'=>'decimal:2','bonuses'=>'decimal:2','deductions'=>'decimal:2','net_salary'=>'decimal:2'];
    public function user() { return $this->belongsTo(User::class); }
}
