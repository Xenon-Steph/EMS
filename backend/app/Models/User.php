<?php
namespace App\Models;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Cashier\Billable;
use Laravel\Sanctum\HasApiTokens;
class User extends Authenticatable {
    use Billable, HasApiTokens, Notifiable;
    protected $fillable = ['name','email','password','role','job_title','department_id','phone','hired_at','salary','salary_currency','is_active','avatar_path'];
    protected $hidden = ['password','remember_token','stripe_id','pm_type','pm_last_four','trial_ends_at'];
    protected $casts = ['password'=>'hashed','hired_at'=>'date:Y-m-d','salary'=>'decimal:2','is_active'=>'boolean'];
    protected $appends = ['avatar_url'];
    public function getAvatarUrlAttribute(): ?string { return ($this->avatar_path && str_starts_with($this->avatar_path, 'avatars/')) ? \Illuminate\Support\Facades\Storage::disk(config('filesystems.avatars'))->url($this->avatar_path) : null; }
    public function department() { return $this->belongsTo(Department::class); }
    public function attendances() { return $this->hasMany(Attendance::class); }
    public function leaveRequests() { return $this->hasMany(LeaveRequest::class); }
    public function payrolls() { return $this->hasMany(Payroll::class); }
}
