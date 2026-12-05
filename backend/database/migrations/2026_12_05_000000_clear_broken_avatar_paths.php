<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Les envois de photo ratés avaient enregistré « 0 » comme chemin : on les remet à vide.
return new class extends Migration {
    public function up(): void
    {
        DB::table('users')->whereNotNull('avatar_path')->where('avatar_path', 'not like', 'avatars/%')->update(['avatar_path' => null]);
    }

    public function down(): void {}
};
