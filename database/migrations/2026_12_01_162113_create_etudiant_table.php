<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('etudiant', function (Blueprint $table) {
            $table->increments('id_etudiant');
            $table->string('nom', 50);
            $table->string('prenom', 50);
            $table->string('email', 100)->unique();
            $table->string('num_apogee', 20)->unique();
            $table->string('cin', 20)->unique();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('etudiant');
    }
};

