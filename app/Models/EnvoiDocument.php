<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EnvoiDocument extends Model
{
    protected $table = 'envoi_document';
    protected $primaryKey = 'id_envoi';
    public $timestamps = false;

    protected $fillable = [
        'num_demande',
        'date_envoi',
        'reussi',
        'contenu',
    ];

    protected $casts = [
        'date_envoi' => 'datetime',
        'reussi' => 'boolean',
        'contenu' => 'array',
    ];
}
