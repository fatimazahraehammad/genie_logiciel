<?php

namespace Database\Seeders;

use App\Models\Administrateur;
use App\Models\Etudiant;
use App\Models\Inscription;
use App\Models\NoteSemestre;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 2 administrateurs (mot de passe de test : admin123)
        Administrateur::create([
            'login' => 'admin_scolarite',
            'mot_de_passe' => Hash::make('admin123'),
            'nom' => 'Benali',
            'prenom' => 'Karim',
            'service' => 'scolarite',
        ]);

        Administrateur::create([
            'login' => 'admin_stage',
            'mot_de_passe' => Hash::make('admin123'),
            'nom' => 'Alaoui',
            'prenom' => 'Nadia',
            'service' => 'stage',
        ]);

        // 3 étudiants
        $e1 = Etudiant::create([
            'nom' => 'Amrani',
            'prenom' => 'Sara',
            'email' => 'sara.amrani@etu.test.ma',
            'num_apogee' => '20250001',
            'cin' => 'L100001',
        ]);

        $e2 = Etudiant::create([
            'nom' => 'Idrissi',
            'prenom' => 'Youssef',
            'email' => 'youssef.idrissi@etu.test.ma',
            'num_apogee' => '20250002',
            'cin' => 'L100002',
        ]);

        $e3 = Etudiant::create([
            'nom' => 'Tazi',
            'prenom' => 'Imane',
            'email' => 'imane.tazi@etu.test.ma',
            'num_apogee' => '20250003',
            'cin' => 'L100003',
        ]);

        // Inscriptions
        Inscription::create(['id_etudiant' => $e1->id_etudiant, 'annee_universitaire' => '2025-2026', 'diplome_niveau' => 'CP2', 'resultat' => 'admis']);
        Inscription::create(['id_etudiant' => $e1->id_etudiant, 'annee_universitaire' => '2026-2027', 'diplome_niveau' => '3eme annee', 'resultat' => 'en_cours']);
        Inscription::create(['id_etudiant' => $e2->id_etudiant, 'annee_universitaire' => '2025-2026', 'diplome_niveau' => 'CP2', 'resultat' => 'non_admis']);
        Inscription::create(['id_etudiant' => $e3->id_etudiant, 'annee_universitaire' => '2025-2026', 'diplome_niveau' => '3eme annee', 'resultat' => 'admis']);

        // Notes par semestre
        NoteSemestre::create(['id_etudiant' => $e1->id_etudiant, 'annee_universitaire' => '2025-2026', 'semestre' => 'S3', 'moyenne' => 14.50, 'valide' => true]);
        NoteSemestre::create(['id_etudiant' => $e1->id_etudiant, 'annee_universitaire' => '2025-2026', 'semestre' => 'S4', 'moyenne' => 13.20, 'valide' => true]);
        NoteSemestre::create(['id_etudiant' => $e2->id_etudiant, 'annee_universitaire' => '2025-2026', 'semestre' => 'S3', 'moyenne' => 9.80, 'valide' => false]);
        NoteSemestre::create(['id_etudiant' => $e3->id_etudiant, 'annee_universitaire' => '2025-2026', 'semestre' => 'S5', 'moyenne' => 12.00, 'valide' => true]);
    }
}