<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConventionStage extends Model
{
    protected $table = 'convention_stage';
    protected $primaryKey = 'num_demande';
    public $incrementing = false; // la clé vient de la demande, elle n'est pas auto-incrémentée
    public $timestamps = false;

    protected $fillable = [
        'num_demande',
        'entreprise_nom',
        'entreprise_adresse',
        'tuteur_nom',
        'tuteur_fonction',
        'tuteur_email',
        'sujet_stage',
        'type_stage',
        'type_stage_autre',
        'date_debut',
        'date_fin',
        'encadrant_pedagogique',
    ];

    protected $casts = [
        'date_debut' => 'date',
        'date_fin' => 'date',
    ];

    public function demande()
    {
        return $this->belongsTo(Demande::class, 'num_demande', 'num_demande');
    }
}