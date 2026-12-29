<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('envoi_document', function (Blueprint $table) {
            $table->increments('id_envoi');
            $table->unsignedInteger('num_demande');
            $table->dateTime('date_envoi');
            $table->boolean('reussi');
            $table->longText('contenu');

            $table->foreign('num_demande')
                  ->references('num_demande')
                  ->on('demande')
                  ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('envoi_document');
    }
};
