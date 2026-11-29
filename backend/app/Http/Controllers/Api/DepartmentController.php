<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Support\ActivityLog;
use App\Models\Department;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
class DepartmentController extends Controller {
 public function index(){return Department::with('head:id,name')->withCount('employees')->orderBy('name')->get();}
 public function show(Department $department){return $department->load(['head:id,name','employees:id,name,email,job_title,department_id'])->loadCount('employees');}
 private function rules(?Department $d=null){return ['name'=>['required','string','max:100',Rule::unique('departments','name')->ignore($d?->id)],'description'=>'nullable|string|max:3000','head_id'=>'nullable|exists:users,id'];}
 public function store(Request $r){$d=Department::create($r->validate($this->rules()));ActivityLog::record('department.created',null,['department_id'=>$d->id]);return response()->json($d,201);}
 public function update(Request $r,Department $department){$department->update($r->validate($this->rules($department)));ActivityLog::record('department.updated',null,['department_id'=>$department->id]);return $department->fresh()->loadCount('employees');}
 public function destroy(Department $department){if($department->employees()->exists())return response()->json(['message'=>'Réaffectez les employés avant de supprimer ce département.'],422);ActivityLog::record('department.deleted',null,['department_id'=>$department->id]);$department->delete();return response()->noContent();}
}
