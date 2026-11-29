<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Support\ActivityLog;
use App\Models\LeaveRequest;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
class LeaveController extends Controller {
 public function index(Request $r){return LeaveRequest::with('user:id,name')->when($r->user()->role!=='admin',fn($q)=>$q->where('user_id',$r->user()->id))->orderByDesc('created_at')->paginate(30);}
 public function store(Request $r){$data=$r->validate(['start_date'=>'required|date','end_date'=>'required|date|after_or_equal:start_date','type'=>['required',Rule::in(['paid','sick','personal','other'])],'reason'=>'nullable|string|max:2000']);if(LeaveRequest::where('user_id',$r->user()->id)->where('status','!=','rejected')->where('start_date','<=',$data['end_date'])->where('end_date','>=',$data['start_date'])->exists())return response()->json(['message'=>'Une demande couvre déjà cette période.'],422);return response()->json(LeaveRequest::create($data+['user_id'=>$r->user()->id]),201);}
 public function review(Request $r,LeaveRequest $leave){$data=$r->validate(['status'=>['required',Rule::in(['approved','rejected'])]]);if($leave->status!=='pending')return response()->json(['message'=>'Cette demande a déjà été traitée.'],409);$leave->update(['status'=>$data['status'],'reviewed_by'=>$r->user()->id,'reviewed_at'=>now()]);ActivityLog::record('leave.'.$data['status'],null,['leave_id'=>$leave->id,'employee_id'=>$leave->user_id]);return $leave->fresh()->load('user:id,name');}
}
