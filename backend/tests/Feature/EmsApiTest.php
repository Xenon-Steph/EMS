<?php
namespace Tests\Feature;
use App\Models\User;
use App\Models\Attendance;
use App\Models\Payroll;
use Illuminate\Support\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;
class EmsApiTest extends TestCase {
 use RefreshDatabase;
 private function employee(string $role='employee'):User {
  return User::create(['name'=>'Test Employé','email'=>uniqid('user'). '@example.test','password'=>'ValidPassword123!','role'=>$role,'salary'=>0,'is_active'=>true]);
 }
 public function test_anonymous_cannot_view_dashboard():void {$this->getJson('/api/dashboard')->assertUnauthorized();}
 public function test_employee_cannot_create_other_employee():void {Sanctum::actingAs($this->employee());$this->postJson('/api/employees',['name'=>'Demo'])->assertForbidden();}
 public function test_employee_can_clock_in_only_once():void {Sanctum::actingAs($this->employee());$this->postJson('/api/attendance/clock-in')->assertCreated();$this->postJson('/api/attendance/clock-in')->assertStatus(409);}
 public function test_employee_cannot_clock_out_before_clock_in():void {Sanctum::actingAs($this->employee());$this->postJson('/api/attendance/clock-out')->assertUnprocessable();}
 public function test_admin_can_create_employee():void {Sanctum::actingAs($this->employee('admin'));$this->postJson('/api/employees',['name'=>'Nouvel employé','email'=>'new@example.test','password'=>'SecurePassword123!','role'=>'employee','salary'=>10000,'salary_currency'=>'EUR'])->assertCreated()->assertJsonPath('name','Nouvel employé');}
 public function test_employee_cannot_create_payroll():void {Sanctum::actingAs($this->employee());$this->postJson('/api/payroll',[])->assertForbidden();}
 public function test_payroll_rejects_mismatched_currency():void {
  $admin=$this->employee('admin');$worker=$this->employee();
  Sanctum::actingAs($admin);
  $this->postJson('/api/payroll',['user_id'=>$worker->id,'period'=>'2026-11','basic_salary'=>1000,'bonuses'=>0,'deductions'=>0,'currency'=>'EUR'])->assertUnprocessable();
  $this->postJson('/api/payroll',['user_id'=>$worker->id,'period'=>'2026-11','basic_salary'=>1000,'bonuses'=>0,'deductions'=>0,'currency'=>'XAF'])->assertCreated();
  $this->postJson('/api/payroll',['user_id'=>$worker->id,'period'=>'2026-11','basic_salary'=>1000,'bonuses'=>0,'deductions'=>0,'currency'=>'XAF'])->assertStatus(409);
 }
 public function test_overnight_shift_can_clock_out_after_midnight():void {
  $worker=$this->employee();Sanctum::actingAs($worker);
  Carbon::setTestNow('2026-11-13 23:30:00');
  $this->postJson('/api/attendance/clock-in')->assertCreated();
  Carbon::setTestNow('2026-11-14 00:30:00');
  $this->getJson('/api/attendance/today')->assertJsonPath('work_date','2026-11-13');
  $this->postJson('/api/attendance/clock-in')->assertStatus(409);
  $this->postJson('/api/attendance/clock-out')->assertOk()->assertJsonPath('minutes_worked',60);
  Carbon::setTestNow();
 }
}
