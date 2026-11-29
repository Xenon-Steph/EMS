<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Support\ActivityLog;
use App\Support\Billing;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
class EmployeeController extends Controller {
 public function index(Request $r){return User::with('department')->when($r->query('search'),fn($q,$s)=>$q->where(fn($w)=>$w->whereLike('name','%'.addcslashes(mb_substr($s,0,100),'%_\\').'%')->orWhereLike('email','%'.addcslashes(mb_substr($s,0,100),'%_\\').'%')->orWhereLike('job_title','%'.addcslashes(mb_substr($s,0,100),'%_\\').'%')))->when($r->query('department_id'),fn($q,$v)=>$q->where('department_id',$v))->orderBy('name')->paginate(min(100,max(1,(int)$r->query('per_page',20))));}
 public function show(User $employee){return $employee->load('department');}
 private function rules(?User $u=null):array{return ['name'=>'required|string|max:150','email'=>['required','email','max:255',Rule::unique('users','email')->ignore($u?->id)],'password'=>[$u?'nullable':'required','string','min:12'],'role'=>['required',Rule::in(['admin','employee'])],'job_title'=>'nullable|string|max:120','department_id'=>'nullable|exists:departments,id','phone'=>'nullable|string|max:32','hired_at'=>'nullable|date','salary'=>'required|numeric|min:0|max:9999999999','salary_currency'=>['required',Rule::in(['XAF','EUR'])],'is_active'=>'boolean'];}
 public function store(Request $r){$data=$r->validate($this->rules());if(!Billing::companySubscription() && Billing::activeEmployees()>=config('billing.free_employee_limit'))return response()->json(['message'=>'Limite du plan gratuit atteinte : abonnez l’entreprise pour ajouter des employés.','upgrade'=>true],402);$user=User::create($data);ActivityLog::record('employee.created',null,['employee_id'=>$user->id,'role'=>$user->role]);Billing::syncSeats();return response()->json($user->load('department'),201);}
 public function update(Request $r,User $employee){$data=$r->validate($this->rules($employee));if(empty($data['password']))unset($data['password']);if($employee->id===$r->user()->id && ($data['role']!=='admin' || (array_key_exists('is_active',$data) && !$data['is_active'])))return response()->json(['message'=>'Impossible de retirer votre propre accès administrateur.'],422);$employee->update($data);ActivityLog::record('employee.updated',null,['employee_id'=>$employee->id,'fields'=>array_keys(array_diff_key($data,['password'=>1])),'password_reset'=>isset($data['password'])]);if(array_key_exists('is_active',$data) && !$data['is_active'])$employee->tokens()->delete();return $employee->fresh()->load('department');}
 public function destroy(Request $r,User $employee){if($r->user()->id===$employee->id)return response()->json(['message'=>'Impossible de supprimer son propre compte.'],422);$employee->update(['is_active'=>false]);ActivityLog::record('employee.deactivated',null,['employee_id'=>$employee->id]);Billing::syncSeats();$employee->tokens()->delete();return response()->json(['message'=>'Compte désactivé (historique conservé).']);}
}
