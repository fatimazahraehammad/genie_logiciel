<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class Demande extends Model
{
    protected $table = 'demande';
    protected $primaryKey = 'num_demande';
    public $timestamps = false;

    protected $fillable = [
        'id_etudiant',
        'type_document',
        'annee_universitaire',
        'diplome_niveau',
        'semestre',
        'statut',
        'raison_refus',
        'date_demande',
        'date_traitement',
        'id_admin',
    ];

    protected $casts = [
        'date_demande' => 'datetime',
        'date_traitement' => 'datetime',
    ];

    // Filtre par service admin : scolarité = 3 documents, stage = convention
    public function scopeDuService($query, string $service)
    {
        return $query->whereIn(
            'type_document',
            $service === 'stage'
                ? ['convention_stage']
                : ['attestation_scolarite', 'attestation_reussite', 'releve_notes']
        );
    }

    public function etudiant()
    {
        return $this->belongsTo(Etudiant::class, 'id_etudiant', 'id_etudiant');
    }

    public function admin()
    {
        return $this->belongsTo(Administrateur::class, 'id_admin', 'id_admin');
    }

    public function convention()
    {
        return $this->hasOne(ConventionStage::class, 'num_demande', 'num_demande');
    }

    public function reclamations()
    {
        return $this->hasMany(Reclamation::class, 'num_demande', 'num_demande');
    }

    protected function code(): Attribute
    {
        return Attribute::get(function () {
            $annee = ($this->date_demande ?? now())->format('Y');

            return sprintf('DEM-%s-%04d', $annee, $this->num_demande);
        });
    }

    public function verifierConditions(): bool
    {
        return true;
    }
}
