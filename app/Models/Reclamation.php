<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class Reclamation extends Model
{
    protected $table = 'reclamation';
    protected $primaryKey = 'num_reclamation';
    public $timestamps = false;

    protected $fillable = [
        'id_etudiant',
        'num_demande',
        'motif',
        'description',
        'statut',
        'reponse',
        'date_depot',
        'date_reponse',
        'id_admin',
    ];

    protected $casts = [
        'date_depot' => 'datetime',
        'date_reponse' => 'datetime',
    ];

    public function etudiant()
    {
        return $this->belongsTo(Etudiant::class, 'id_etudiant', 'id_etudiant');
    }

    public function demande()
    {
        return $this->belongsTo(Demande::class, 'num_demande', 'num_demande');
    }

    public function admin()
    {
        return $this->belongsTo(Administrateur::class, 'id_admin', 'id_admin');
    }

    protected function code(): Attribute
    {
        return Attribute::get(function () {
            $annee = ($this->date_depot ?? now())->format('Y');

            return sprintf('REC-%s-%04d', $annee, $this->num_reclamation);
        });
    }
}
