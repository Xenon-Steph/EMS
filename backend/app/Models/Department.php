<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Department extends Model {
    protected $fillable = ['name','description','head_id'];
    public function employees() { return $this->hasMany(User::class); }
    public function head() { return $this->belongsTo(User::class,'head_id'); }
}
