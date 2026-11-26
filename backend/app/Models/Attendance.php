<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Attendance extends Model {
    protected $fillable = ['user_id','work_date','clock_in','clock_out','minutes_worked','note'];
    protected $casts = ['work_date'=>'date:Y-m-d','clock_in'=>'datetime','clock_out'=>'datetime'];
    public function user() { return $this->belongsTo(User::class); }
}
