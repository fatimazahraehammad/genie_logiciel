<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('administrateur', function (Blueprint $table) {
            $table->increments('id_admin');
            $table->string('login', 50)->unique();
            $table->string('mot_de_passe', 255);
            $table->string('nom', 50);
            $table->string('prenom', 50);
            $table->enum('service', ['scolarite', 'stage']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('administrateur');
    }
};