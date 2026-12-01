<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NoteSemestre extends Model
{
    protected $table = 'note_semestre';
    protected $primaryKey = 'id_note';
    public $timestamps = false;

    protected $fillable = [
        'id_etudiant',
        'annee_universitaire',
        'semestre',
        'moyenne',
        'valide',
    ];

    protected $casts = [
        'moyenne' => 'decimal:2',
        'valide' => 'boolean',
    ];

    public function etudiant()
    {
        return $this->belongsTo(Etudiant::class, 'id_etudiant', 'id_etudiant');
    }
}