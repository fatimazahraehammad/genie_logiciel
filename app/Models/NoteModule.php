<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NoteModule extends Model
{
    protected $table = 'note_module';
    protected $primaryKey = 'id_note_module';
    public $timestamps = false;

    protected $fillable = [
        'id_etudiant',
        'id_module',
        'annee_universitaire',
        'note',
        'session',
    ];

    protected $casts = [
        'note' => 'decimal:2',
    ];

    public function etudiant()
    {
        return $this->belongsTo(Etudiant::class, 'id_etudiant', 'id_etudiant');
    }

    public function module()
    {
        return $this->belongsTo(Module::class, 'id_module', 'id_module');
    }
}