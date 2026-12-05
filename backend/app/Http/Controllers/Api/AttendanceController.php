<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\Attendance;
use Carbon\Carbon;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class AttendanceController extends Controller {
 public function index(Request $r){Attendance::expireStale($r->user()->role==='admin'?null:$r->user()->id);$r->validate(['from'=>'nullable|date','to'=>'nullable|date','user_id'=>'nullable|integer|exists:users,id']);$admin=$r->user()->role==='admin';$uid=$admin?$r->query('user_id'):$r->user()->id;return Attendance::with('user:id,name,department_id')->when($uid,fn($q)=>$q->where('user_id',$uid))->when($r->query('from'),fn($q,$v)=>$q->whereDate('work_date','>=',$v))->when($r->query('to'),fn($q,$v)=>$q->whereDate('work_date','<=',$v))->orderByDesc('work_date')->paginate(min(100,max(1,(int)$r->query('per_page',30))));}
 public function today(Request $r){
  Attendance::expireStale($r->user()->id);
  // The active shift takes precedence, including an overnight shift.
  return Attendance::where('user_id',$r->user()->id)->whereNull('clock_out')->orderByDesc('clock_in')->first()
   ?? Attendance::where('user_id',$r->user()->id)->where('work_date',today()->toDateString())->first();
 }
 public function clockIn(Request $r){
  if(!$r->user()->is_active)return response()->json(['message'=>'Compte inactif.'],403);
  Attendance::expireStale($r->user()->id);
  $result=DB::transaction(function()use($r){
   // Serializes concurrent clock-ins per employee, including across midnight.
   \App\Models\User::whereKey($r->user()->id)->lockForUpdate()->firstOrFail();
   if(Attendance::where('user_id',$r->user()->id)->whereNull('clock_out')->exists())return null;
   if(Attendance::where('user_id',$r->user()->id)->where('work_date',today()->toDateString())->exists())return false;
   return Attendance::create(['user_id'=>$r->user()->id,'work_date'=>today()->toDateString(),'clock_in'=>now()]);
  });
  if($result===null)return response()->json(['message'=>'Une session de travail est déjà ouverte, pointez le départ avant une nouvelle arrivée.'],409);
  if($result===false)return response()->json(['message'=>'Vous avez déjà pointé aujourd’hui.'],409);
  return response()->json($result,201);
 }
 public function clockOut(Request $r){
  $expired=Attendance::expireStale($r->user()->id);
  $row=DB::transaction(function()use($r){
   $row=Attendance::where('user_id',$r->user()->id)->whereNull('clock_out')->orderByDesc('clock_in')->lockForUpdate()->first();
   if(!$row)return null;
   $out=now();
   $seconds=$row->clock_in->diffInSeconds($out,false);
   if($seconds<0||$seconds>86400)return false;
   $row->update(['clock_out'=>$out,'minutes_worked'=>(int)floor($seconds/60)]);
   return $row->fresh();
  });
  if($row===null&&$expired)return response()->json(['message'=>'Votre arrivée date de plus de 24 h sans pointage de départ : elle a été annulée et la journée est comptée comme absence. Vous pouvez pointer une nouvelle arrivée.'],422);
  if($row===null)return response()->json(['message'=>'Aucune session ouverte. Pointez votre arrivée avant le départ.'],422);
  if($row===false)return response()->json(['message'=>'Session supérieure à 24 h ou dates incohérentes : une vérification administrative est nécessaire.'],422);
  return $row;
 }
 public function summary(Request $r){$uid=$r->user()->role==='admin'?$r->query('user_id'):$r->user()->id;Attendance::expireStale($r->user()->role==='admin'?null:$r->user()->id);$q=Attendance::query()->when($uid,fn($q)=>$q->where('user_id',$uid))->whereBetween('work_date',[now()->startOfMonth()->toDateString(),now()->endOfMonth()->toDateString()]);return ['days_worked'=>(clone $q)->whereNotNull('clock_out')->count(),'minutes_worked'=>(int)(clone $q)->sum('minutes_worked'),'in_progress'=>(clone $q)->whereNull('clock_out')->count()];}
}
