<?php
namespace Database\Seeders;
use App\Models\Department;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
class DatabaseSeeder extends Seeder {
 public function run(): void {
  foreach(['Management','Operations','Technical'] as $name) Department::firstOrCreate(['name'=>$name]);
  $password=env('ADMIN_PASSWORD');
  if (!$password || strlen($password)<12) throw new RuntimeException('Définir ADMIN_PASSWORD avec au moins 12 caractères dans .env avant db:seed');
  User::updateOrCreate(['email'=>env('ADMIN_EMAIL','admin@example.test')],['name'=>env('ADMIN_NAME','Administrateur EMS'),'password'=>Hash::make($password),'role'=>'admin','is_active'=>true,'job_title'=>'Administrateur']);
 }
}
