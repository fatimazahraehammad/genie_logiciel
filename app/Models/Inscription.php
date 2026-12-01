<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Inscription extends Model
{
    protected $table = 'inscription';
    protected $primaryKey = 'id_inscription';
    public $timestamps = false;

    protected $fillable = [
        'id_etudiant',
        'annee_universitaire',
        'diplome_niveau',
        'resultat',
    ];

    public function etudiant()
    {
        return $this->belongsTo(Etudiant::class, 'id_etudiant', 'id_etudiant');
    }
}