<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use App\Support\ActivityLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
class AuthController extends Controller {
 public function login(Request $request) {
  $data=$request->validate(['email'=>'required|email|max:255','password'=>'required|string|max:255']);
  if(!Auth::guard('web')->attempt(['email'=>$data['email'],'password'=>$data['password'],'is_active'=>true])) throw ValidationException::withMessages(['email'=>['Identifiants invalides ou compte désactivé.']]);
  $request->session()->regenerate();
  return response()->json(['user'=>$request->user()->load('department')]);
 }
 public function me(Request $request){return $request->user()->load('department');}
 public function logout(Request $request){Auth::guard('web')->logout();$request->session()->invalidate();$request->session()->regenerateToken();return response()->json(['message'=>'Déconnecté.']);}
 public function profile(Request $request){$user=$request->user();$data=$request->validate(['name'=>'sometimes|required|string|max:150','email'=>'sometimes|required|email|max:255|unique:users,email,'.$user->id,'phone'=>'nullable|string|max:32']);$user->update($data);return $user->fresh()->load('department');}
 public function password(Request $request){$data=$request->validate(['current_password'=>'required','password'=>['required','string','confirmed',\Illuminate\Validation\Rules\Password::defaults()]]);if(!Hash::check($data['current_password'],$request->user()->password)) throw ValidationException::withMessages(['current_password'=>['Mot de passe actuel incorrect.']]);$request->user()->update(['password'=>$data['password']]);$request->user()->tokens()->delete();ActivityLog::record('auth.password_changed');Auth::guard('web')->logout();$request->session()->invalidate();$request->session()->regenerateToken();return response()->json(['message'=>'Mot de passe modifié. Reconnectez-vous.']);}
 public function avatar(Request $request){
  $request->validate(['avatar'=>'required|image|mimes:jpg,jpeg,png,webp|max:2048']);
  $user=$request->user();$disk=config('filesystems.avatars');
  // Pas d'option « visibility » : le bucket Supabase est déjà public et son API S3 refuse les ACL.
  $path=$request->file('avatar')->store('avatars',$disk);
  if(!is_string($path)||$path===''){
   \Illuminate\Support\Facades\Log::error('Échec de l\'envoi de la photo de profil', ['disk'=>$disk,'user_id'=>$user->id]);
   return response()->json(['message'=>'La photo n\'a pas pu être enregistrée sur le serveur de stockage. Réessayez plus tard.'],503);
  }
  if($user->avatar_path&&str_starts_with($user->avatar_path,'avatars/')) \Illuminate\Support\Facades\Storage::disk($disk)->delete($user->avatar_path);
  $user->update(['avatar_path'=>$path]);
  return $user->fresh();
 }
}
