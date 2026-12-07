<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Module extends Model
{
    protected $table = 'module';
    protected $primaryKey = 'id_module';
    public $timestamps = false;

    protected $fillable = [
        'filiere',
        'niveau',
        'semestre',
        'code',
        'intitule',
    ];

    public function notes()
    {
        return $this->hasMany(NoteModule::class, 'id_module', 'id_module');
    }
}