<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('demande', function (Blueprint $table) {
            $table->increments('num_demande');
            $table->unsignedInteger('id_etudiant');
            $table->enum('type_document', [
                'attestation_scolarite',
                'attestation_reussite',
                'releve_notes',
                'convention_stage',
            ]);
            $table->string('annee_universitaire', 9)->nullable();
            $table->string('diplome_niveau', 50)->nullable();
            $table->string('semestre', 5)->nullable();
            $table->enum('statut', ['en_attente', 'acceptee', 'refusee'])
                  ->default('en_attente');
            $table->string('raison_refus', 255)->nullable();
            $table->dateTime('date_demande')->useCurrent();
            $table->dateTime('date_traitement')->nullable();
            $table->unsignedInteger('id_admin')->nullable();

            $table->foreign('id_etudiant')
                  ->references('id_etudiant')
                  ->on('etudiant')
                  ->onDelete('cascade');
            $table->foreign('id_admin')
                  ->references('id_admin')
                  ->on('administrateur')
                  ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('demande');
    }
};