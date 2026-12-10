<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('administrateur', function (Blueprint $table) {
            $table->enum('service', ['scolarite', 'stage', 'super_admin'])->change();
            $table->string('email', 100)->nullable()->unique();
            $table->boolean('actif')->default(true);
        });
    }

    public function down(): void
    {
        // La valeur super_admin disparaît : on supprime d'abord ces comptes
        DB::table('administrateur')->where('service', 'super_admin')->delete();

        Schema::table('administrateur', function (Blueprint $table) {
            $table->dropUnique(['email']);
            $table->dropColumn(['email', 'actif']);
        });

        Schema::table('administrateur', function (Blueprint $table) {
            $table->enum('service', ['scolarite', 'stage'])->change();
        });
    }
};
