<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('note_semestre', function (Blueprint $table) {
            $table->increments('id_note');
            $table->unsignedInteger('id_etudiant');
            $table->string('annee_universitaire', 9);
            $table->string('semestre', 5);
            $table->decimal('moyenne', 4, 2);
            $table->boolean('valide')->default(false);

            $table->foreign('id_etudiant')
                  ->references('id_etudiant')
                  ->on('etudiant')
                  ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('note_semestre');
    }
};