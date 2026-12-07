<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('module', function (Blueprint $table) {
            $table->increments('id_module');
            $table->string('filiere', 10);
            $table->string('niveau', 10);
            $table->string('semestre', 5);
            $table->string('code', 10)->unique();
            $table->string('intitule', 150);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('module');
    }
};