<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Department;
use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Http\Request;
class DashboardController extends Controller {
 public function __invoke(Request $r){$admin=$r->user()->role==='admin';Attendance::expireStale($admin?null:$r->user()->id);$today=today()->toDateString();$base=Attendance::query()->when(!$admin,fn($q)=>$q->where('user_id',$r->user()->id));$recent=Attendance::with('user:id,name')->when(!$admin,fn($q)=>$q->where('user_id',$r->user()->id))->orderByDesc('work_date')->limit(6)->get();return ['total_employees'=>$admin?User::where('role','employee')->where('is_active',true)->count():null,'total_departments'=>$admin?Department::count():null,'present_today'=>(clone $base)->where(fn($q)=>$q->where('work_date',$today)->orWhereNull('clock_out'))->distinct('user_id')->count('user_id'),'finished_today'=>(clone $base)->where('work_date',$today)->whereNotNull('clock_out')->count(),'pending_leaves'=>LeaveRequest::when(!$admin,fn($q)=>$q->where('user_id',$r->user()->id))->where('status','pending')->count(),'monthly_minutes'=>(clone $base)->whereBetween('work_date',[now()->startOfMonth()->toDateString(),now()->endOfMonth()->toDateString()])->sum('minutes_worked'),'recent_attendance'=>$recent];}
}
