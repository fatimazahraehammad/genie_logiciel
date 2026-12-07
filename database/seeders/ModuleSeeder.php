<?php

namespace Database\Seeders;

use App\Models\Module;
use Illuminate\Database\Seeder;

class ModuleSeeder extends Seeder
{
    public function run(): void
    {
        $catalogue = [
            '2AP' => [
                '2AP1' => [
                    'S1' => ['Mécanique du point matériel', 'Physique 1', 'Analyse 1', 'Algèbre 1', 'Dessin technique', 'MTU', 'Langues étrangères 1'],
                    'S2' => ['Algèbre 2', 'Chimie générale', 'Algorithmique', 'Analyse 2', 'Thermodynamique et statique des fluides', 'Culture digitale', 'Anglais 1'],
                ],
                '2AP2' => [
                    'S3' => ['Analyse 3', 'Algèbre 3', 'Électronique', 'Mécanique 2', 'Anglais', 'TEC 3', 'Informatique 2', 'DAO'],
                    'S4' => ['Management', 'Analyse 4', 'Physique 3', 'Physique 4', 'Maths appliquées', 'Activités d\'ouverture', 'Anglais'],
                ],
            ],
            'GI' => [
                'GI1' => [
                    'S5' => ['Bases de données relationnelles', 'Structure de données en C', 'Théorie des graphes et recherche opérationnelle', 'Architecture des ordinateurs et assembleur', 'Réseaux informatiques 1', 'Langues étrangères 1', 'Digital Skills'],
                    'S6' => ['Théorie des langages et compilation', 'Systèmes d\'exploitation et Linux', 'Programmation orientée objet Java', 'Modélisation orientée objet', 'Développement web', 'Langues étrangères 2'],
                ],
                'GI2' => [
                    'S7' => ['Réseaux informatiques 2', 'Technologie .NET', 'Génie logiciel', 'Administration des bases de données', 'Développement web avancé', 'Espagnol', 'Propriété intellectuelle'],
                    'S8' => ['Management 2', 'Bases de données relationnelles : objet et réparties', 'Programmation web 2', 'Java avancé', 'Programmation réseaux et sécurité informatique', 'Intelligence artificielle'],
                ],
                'GI3' => [
                    'S9' => ['Système d\'information urbain et audit', 'Technologie d\'entreprise', 'Business Intelligence', 'Programmation des systèmes', 'Système d\'intégration et progiciel', 'Management 3', 'Anglais commercial'],
                ],
            ],
            'BDIA' => [
                'BDIA1' => [
                    'S5' => ['Fondamentaux des bases de données', 'Statistiques', 'Génie logiciel', 'Analyse et fouille de données', 'Systèmes d\'exploitation : introduction à Linux', 'Langues étrangères 1', 'Digital Skills'],
                    'S6' => ['Algorithmique avancée et programmation', 'Algèbre linéaire numérique pour l\'analyse de données', 'Visualisation des données', 'Apprentissage automatique', 'Fondamentaux du Big Data', 'Langues étrangères 2'],
                ],
                'BDIA2' => [
                    'S7' => ['Ingénierie des bases de données', 'Apprentissage profond', 'Management 2', 'Systèmes d\'exploitation avancés', 'Informatique décisionnelle', 'Sécurité'],
                    'S8' => ['Fondamentaux de l\'intelligence artificielle', 'Management 2', 'Théorie de l\'information', 'Analyse du web', 'Éthique et droit', 'Applications de l\'intelligence artificielle', 'Les techniques de veille'],
                ],
            ],
            'GC' => [
                'GC1' => [
                    'S5' => ['Lecture des plans et métrés, initiation au BIM', 'Méthodes numériques pour le génie civil', 'Mécanique des solides déformables', 'Sciences des matériaux', 'Résistance des matériaux 1', 'Langues étrangères 1', 'Digital Skills'],
                    'S6' => ['Topographie et urbanisme', 'Résistance des matériaux 2', 'Géologie de l\'ingénieur', 'Géotechnique 1', 'Mécanique des fluides', 'Langues étrangères 2'],
                ],
                'GC2' => [
                    'S7' => ['Hydrologie, hydrogéologie et techniques de forage', 'Matériaux de construction', 'Bases des Eurocodes', 'Géotechnique 2', 'Mécanique des sols', 'Maths et méthodes numériques', 'RDM 2 et plasticité des poutres', 'TEC', 'Anglais', 'Espagnol'],
                    'S8' => ['Management 2', 'Construction métallique', 'Calcul des structures', 'Routes', 'Béton armé', 'Hydraulique urbaine'],
                ],
                'GC3' => [
                    'S9' => ['Dynamique des structures et génie parasismique', 'Béton précontraint', 'Construction durable et efficacité énergétique', 'Thermique et acoustique du bâtiment', 'Conduite de projet BTP', 'Méthodologie des PFE / insertion professionnelle', 'Management 3', 'Anglais commercial'],
                ],
            ],
            'GCSE' => [
                'GCSE1' => [
                    'S5' => ['Analyse et traitement du signal', 'Systèmes numériques', 'Réseaux informatiques', 'Systèmes informatiques', 'Programmation orientée objet', 'Langues étrangères 1', 'Digital Skills'],
                    'S6' => ['Informatique industrielle', 'Architectures et programmation DSP', 'Introduction à la sécurité des systèmes embarqués', 'Réseaux avancés : routage et commutation', 'Architecture des systèmes embarqués', 'Langues étrangères 2'],
                ],
            ],
            'GM' => [
                'GM1' => [
                    'S5' => ['Bases de données relationnelles', 'Électronique analogique et numérique', 'Traitement du signal', 'Réseaux électriques et informatiques', 'Statistiques', 'Langues étrangères 1', 'Digital Skills'],
                    'S6' => ['Matériaux pour l\'industrie et RDM', 'Mécanique', 'Automatique', 'Énergétique et mécanique des fluides', 'Modélisation et POO', 'Langues étrangères 2'],
                ],
                'GM2' => [
                    'S7' => ['Maths et méthodes numériques', 'Automatique 2', 'Électrotechnique et électronique de puissance', 'Technologie de fabrication mécanique et production', 'Théorie des mécanismes et robotique', 'Électronique 2', 'TEC', 'Anglais', 'Espagnol'],
                    'S8' => ['Management 2', 'Conception des machines', 'Actionneurs', 'Électronique embarquée', 'Technologie de l\'automobile', 'Automatisation et instrumentation'],
                ],
                'GM3' => [
                    'S9' => ['Supervision et réseaux', 'Systèmes embarqués et prototypage', 'Qualité et maintenance', 'Outils pour la gestion de la production', 'Systèmes mécatroniques', 'Méthodologie des PFE / insertion professionnelle', 'Management 3', 'Anglais commercial'],
                ],
            ],
            'GSTR' => [
                'GSTR1' => [
                    'S5' => ['Bases de données relationnelles', 'Réseaux informatiques 1', 'Traitement du signal', 'Électronique numérique', 'Concepts fondamentaux du machine learning', 'Langues étrangères 1', 'Digital Skills'],
                    'S6' => ['Conception des circuits VLSI', 'Électronique analogique pour les télécommunications', 'Modulation numérique', 'Apprentissage automatique et applications', 'Modélisation et POO', 'Langues étrangères 2'],
                ],
                'GSTR2' => [
                    'S7' => ['Propagation radio et réseaux optiques', 'Traitement numérique du signal et modulation', 'Réseaux cellulaires et sans fil', 'Communications numériques', 'Réseaux informatiques 2', 'Antennes', 'TEC', 'Anglais', 'Espagnol'],
                    'S8' => ['Management 2', 'Systèmes embarqués et temps réel 1', 'Informatique industrielle', 'Traitement de l\'image et de la parole', 'Systèmes répartis et sécurité 1', 'C# et bases de données relationnelles'],
                ],
                'GSTR3' => [
                    'S9' => ['Systèmes de communication numérique', 'Systèmes de communication numérique avancés', 'Sécurité réseaux 2', 'Réseaux mobiles et sans fil', 'Ingénierie spatiale', 'Systèmes embarqués et Java mobile', 'Méthodologie des PFE / insertion professionnelle', 'Management 3', 'Anglais commercial'],
                ],
            ],
            'SCM' => [
                'SCM1' => [
                    'S5' => ['Bases de données relationnelles', 'Théorie des graphes et recherche opérationnelle', 'Gestion de la production', 'Théorie des organisations et IT management', 'Statistiques', 'Langues étrangères 1', 'Digital Skills'],
                    'S6' => ['Modélisation et évaluation des performances des systèmes industriels', 'Management de la qualité', 'Optimisation combinatoire', 'Techniques d\'achat et de réduction des coûts', 'Apprentissage automatique', 'Modélisation et POO', 'Langues étrangères 2'],
                ],
                'SCM2' => [
                    'S7' => ['Administration et optimisation des BD', 'Simulation des systèmes industriels', 'Management de la chaîne logistique', 'Sûreté de fonctionnement et gestion de la maintenance', 'TEC', 'Anglais', 'Espagnol'],
                    'S8' => ['Management 2', 'Analyse fonctionnelle et analyse de la valeur', 'Exploration et analyse des données', 'Ordonnancement de la production', 'Technologie entreprise', 'Théorie de l\'aide à la décision'],
                ],
                'SCM3' => [
                    'S9' => ['Logistique PFA', 'LDT', 'SI en SCM', 'Excellence industrielle', 'Méthodologie des PFE / insertion professionnelle', 'Management 3', 'Anglais commercial'],
                ],
            ],
        ];

        foreach ($catalogue as $filiere => $niveaux) {
            $prefixe = $filiere == '2AP' ? 'AP' : $filiere;

            foreach ($niveaux as $niveau => $semestres) {
                foreach ($semestres as $semestre => $modules) {
                    $numero = substr($semestre, 1);

                    foreach ($modules as $index => $intitule) {
                        Module::create([
                            'filiere' => $filiere,
                            'niveau' => $niveau,
                            'semestre' => $semestre,
                            'code' => $prefixe . $numero . ($index + 1),
                            'intitule' => $intitule,
                        ]);
                    }
                }
            }
        }
    }
}