<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Etudiant extends Model
{
    protected $table = 'etudiant';
    protected $primaryKey = 'id_etudiant';
    public $timestamps = false;

    protected $fillable = [
        'nom',
        'prenom',
        'email',
        'num_apogee',
        'cin',
    ];

    public function inscriptions()
    {
        return $this->hasMany(Inscription::class, 'id_etudiant', 'id_etudiant');
    }

    public function notes()
    {
        return $this->hasMany(NoteSemestre::class, 'id_etudiant', 'id_etudiant');
    }

    public function demandes()
    {
        return $this->hasMany(Demande::class, 'id_etudiant', 'id_etudiant');
    }

    public function reclamations()
    {
        return $this->hasMany(Reclamation::class, 'id_etudiant', 'id_etudiant');
    }
}