<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reclamation', function (Blueprint $table) {
            $table->increments('num_reclamation');
            $table->unsignedInteger('id_etudiant');
            $table->unsignedInteger('num_demande');
            $table->enum('motif', ['retard', 'refus', 'erreur']);
            $table->string('description', 500)->nullable();
            $table->enum('statut', ['en_attente_traitement', 'traitee'])
                  ->default('en_attente_traitement');
            $table->text('reponse')->nullable();
            $table->dateTime('date_depot')->useCurrent();
            $table->dateTime('date_reponse')->nullable();
            $table->unsignedInteger('id_admin')->nullable();

            $table->foreign('id_etudiant')
                  ->references('id_etudiant')
                  ->on('etudiant')
                  ->onDelete('cascade');
            $table->foreign('num_demande')
                  ->references('num_demande')
                  ->on('demande')
                  ->onDelete('cascade');
            $table->foreign('id_admin')
                  ->references('id_admin')
                  ->on('administrateur')
                  ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reclamation');
    }
};