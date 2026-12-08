<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('etudiant', function (Blueprint $table) {
            $table->string('cne', 20)->nullable();
            $table->date('date_naissance')->nullable();
            $table->string('lieu_naissance', 150)->nullable();
        });

        Schema::table('inscription', function (Blueprint $table) {
            $table->string('diplome', 150)->nullable();
            $table->string('filiere', 150)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('etudiant', function (Blueprint $table) {
            $table->dropColumn(['cne', 'date_naissance', 'lieu_naissance']);
        });

        Schema::table('inscription', function (Blueprint $table) {
            $table->dropColumn(['diplome', 'filiere']);
        });
    }
};