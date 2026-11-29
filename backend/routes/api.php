<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\{AuthController,BillingController,DashboardController,EmployeeController,DepartmentController,AttendanceController,LeaveController,PayrollController};
Route::post('/login',[AuthController::class,'login'])->middleware('throttle:5,1');
Route::middleware('auth:sanctum')->group(function(){
 Route::get('/me',[AuthController::class,'me']);Route::post('/logout',[AuthController::class,'logout']);
 Route::put('/profile',[AuthController::class,'profile']);Route::put('/profile/password',[AuthController::class,'password']);Route::post('/profile/avatar',[AuthController::class,'avatar']);
 Route::get('/dashboard',DashboardController::class);
 Route::get('/departments',[DepartmentController::class,'index']);Route::get('/departments/{department}',[DepartmentController::class,'show']);
 Route::get('/attendance',[AttendanceController::class,'index']);Route::get('/attendance/today',[AttendanceController::class,'today']);Route::get('/attendance/summary',[AttendanceController::class,'summary']);Route::post('/attendance/clock-in',[AttendanceController::class,'clockIn']);Route::post('/attendance/clock-out',[AttendanceController::class,'clockOut']);
 Route::get('/leaves',[LeaveController::class,'index']);Route::post('/leaves',[LeaveController::class,'store']);
 Route::get('/payroll',[PayrollController::class,'index']);
 Route::middleware('admin')->group(function(){
  Route::apiResource('employees',EmployeeController::class);
  Route::get('/billing',[BillingController::class,'show']);Route::post('/billing/checkout',[BillingController::class,'checkout'])->middleware('throttle:5,1');Route::post('/billing/portal',[BillingController::class,'portal'])->middleware('throttle:5,1');
  Route::post('/departments',[DepartmentController::class,'store']);Route::put('/departments/{department}',[DepartmentController::class,'update']);Route::delete('/departments/{department}',[DepartmentController::class,'destroy']);
  Route::patch('/leaves/{leave}/review',[LeaveController::class,'review']);Route::post('/payroll',[PayrollController::class,'store']);Route::patch('/payroll/{payroll}/paid',[PayrollController::class,'markPaid']);
 });
});
