<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('convention_stage', function (Blueprint $table) {
            $table->unsignedInteger('num_demande')->primary();
            $table->string('entreprise_nom', 100);
            $table->string('entreprise_adresse', 255);
            $table->string('tuteur_nom', 100);
            $table->string('tuteur_fonction', 100);
            $table->string('tuteur_email', 100);
            $table->string('sujet_stage', 255);
            $table->enum('type_stage', ['PFE', 'PFA', 'initiation', 'autre']);
            $table->string('type_stage_autre', 100)->nullable();
            $table->date('date_debut');
            $table->date('date_fin');
            $table->string('encadrant_pedagogique', 100);

            $table->foreign('num_demande')
                  ->references('num_demande')
                  ->on('demande')
                  ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('convention_stage');
    }
};