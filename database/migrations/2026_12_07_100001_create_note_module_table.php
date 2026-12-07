<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('note_module', function (Blueprint $table) {
            $table->increments('id_note_module');
            $table->unsignedInteger('id_etudiant');
            $table->unsignedInteger('id_module');
            $table->string('annee_universitaire', 9);
            $table->decimal('note', 4, 2);
            $table->enum('session', ['normale', 'rattrapage'])->default('normale');

            $table->foreign('id_etudiant')
                  ->references('id_etudiant')
                  ->on('etudiant')
                  ->onDelete('cascade');
            $table->foreign('id_module')
                  ->references('id_module')
                  ->on('module')
                  ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('note_module');
    }
};