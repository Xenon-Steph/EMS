<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class LeaveRequest extends Model {
    protected $fillable = ['user_id','start_date','end_date','type','reason','status','reviewed_by','reviewed_at'];
    protected $casts = ['start_date'=>'date:Y-m-d','end_date'=>'date:Y-m-d','reviewed_at'=>'datetime'];
    public function user() { return $this->belongsTo(User::class); }
}
