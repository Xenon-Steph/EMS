<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('departments', function(Blueprint $t){$t->id();$t->string('name')->unique();$t->text('description')->nullable();$t->unsignedBigInteger('head_id')->nullable();$t->timestamps();});
  Schema::create('users', function(Blueprint $t){$t->id();$t->string('name');$t->string('email')->unique();$t->string('password');$t->enum('role',['admin','employee'])->default('employee');$t->string('job_title')->nullable();$t->foreignId('department_id')->nullable()->constrained()->nullOnDelete();$t->string('phone',32)->nullable();$t->date('hired_at')->nullable();$t->decimal('salary',12,2)->default(0);$t->boolean('is_active')->default(true);$t->string('avatar_path')->nullable();$t->rememberToken();$t->timestamps();});
  Schema::table('departments',function(Blueprint $t){$t->foreign('head_id')->references('id')->on('users')->nullOnDelete();});
  Schema::create('attendances',function(Blueprint $t){$t->id();$t->foreignId('user_id')->constrained()->cascadeOnDelete();$t->date('work_date');$t->dateTime('clock_in');$t->dateTime('clock_out')->nullable();$t->unsignedInteger('minutes_worked')->nullable();$t->text('note')->nullable();$t->timestamps();$t->unique(['user_id','work_date']);$t->index('work_date');});
  Schema::create('leave_requests',function(Blueprint $t){$t->id();$t->foreignId('user_id')->constrained()->cascadeOnDelete();$t->date('start_date');$t->date('end_date');$t->string('type',40);$t->text('reason')->nullable();$t->enum('status',['pending','approved','rejected'])->default('pending');$t->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();$t->timestamp('reviewed_at')->nullable();$t->timestamps();$t->index(['user_id','status']);});
  Schema::create('payrolls',function(Blueprint $t){$t->id();$t->foreignId('user_id')->constrained()->cascadeOnDelete();$t->char('period',7);$t->decimal('basic_salary',12,2);$t->decimal('bonuses',12,2)->default(0);$t->decimal('deductions',12,2)->default(0);$t->decimal('net_salary',12,2);$t->char('currency',3)->default('XAF');$t->enum('status',['pending','paid'])->default('pending');$t->timestamp('paid_at')->nullable();$t->timestamps();$t->unique(['user_id','period']);});
  Schema::create('personal_access_tokens',function(Blueprint $t){$t->id();$t->morphs('tokenable');$t->string('name');$t->string('token',64)->unique();$t->text('abilities')->nullable();$t->timestamp('last_used_at')->nullable();$t->timestamp('expires_at')->nullable();$t->timestamps();});
 }
 public function down(): void {Schema::dropIfExists('personal_access_tokens');Schema::dropIfExists('payrolls');Schema::dropIfExists('leave_requests');Schema::dropIfExists('attendances');Schema::table('departments',fn(Blueprint $t)=>$t->dropForeign(['head_id']));Schema::dropIfExists('users');Schema::dropIfExists('departments');}
};
