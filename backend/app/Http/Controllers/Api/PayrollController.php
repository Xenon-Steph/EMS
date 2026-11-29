<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Support\ActivityLog;
use App\Models\Payroll;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
class PayrollController extends Controller {
 public function index(Request $r){return Payroll::with('user:id,name')->when($r->user()->role!=='admin',fn($q)=>$q->where('user_id',$r->user()->id))->orderByDesc('period')->paginate(30);}
 public function store(Request $r){
  $data=$r->validate(['user_id'=>'required|exists:users,id','period'=>['required','date_format:Y-m'],'basic_salary'=>'required|numeric|min:0|max:9999999999','bonuses'=>'required|numeric|min:0|max:9999999999','deductions'=>'required|numeric|min:0|max:9999999999','currency'=>['required',Rule::in(['XAF','EUR'])]]);
  $employee=User::findOrFail($data['user_id']);
  if(!$employee->is_active)return response()->json(['message'=>'Le compte employé est désactivé.'],422);
  if($data['currency']!==$employee->salary_currency)return response()->json(['message'=>'La devise doit correspondre à celle du salaire de référence de cet employé. Aucun taux de conversion automatique n’est appliqué.'],422);
  $net=round((float)$data['basic_salary']+(float)$data['bonuses']-(float)$data['deductions'],2);
  if($net<0)return response()->json(['message'=>'Le salaire net ne peut pas être négatif.'],422);
  try {$payroll=Payroll::create($data+['net_salary'=>$net,'status'=>'pending']);ActivityLog::record('payroll.created',null,['payroll_id'=>$payroll->id,'employee_id'=>$payroll->user_id,'period'=>$payroll->period]);return response()->json($payroll,201);}
  catch(UniqueConstraintViolationException $e){return response()->json(['message'=>'Une paie existe déjà pour cet employé et ce mois.'],409);}
 }
 public function markPaid(Payroll $payroll){if($payroll->status==='paid')return response()->json(['message'=>'Cette paie est déjà réglée.'],409);$payroll->update(['status'=>'paid','paid_at'=>now()]);ActivityLog::record('payroll.paid',null,['payroll_id'=>$payroll->id,'employee_id'=>$payroll->user_id]);return $payroll->fresh();}
}
