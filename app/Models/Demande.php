<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class Demande extends Model
{
    public const TYPES = [
        'attestation_scolarite',
        'attestation_reussite',
        'releve_notes',
        'convention_stage',
    ];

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

    public static function anneeUniversitaireCourante(): string
    {
        $maintenant = now();
        $debut = $maintenant->month >= 9 ? $maintenant->year : $maintenant->year - 1;

        return $debut . '-' . ($debut + 1);
    }

    public function verifierConditions(): bool
    {
        return $this->erreurConditions() === null;
    }

    public function erreurConditions(?array $convention = null): ?string
    {
        $erreur = match ($this->type_document) {
            'attestation_scolarite' => $this->erreurScolarite(),
            'attestation_reussite' => $this->erreurReussite(),
            'releve_notes' => $this->erreurReleve(),
            'convention_stage' => $this->erreurConvention($convention),
            default => 'Type de document inconnu.',
        };

        // Les doublons ne concernent qu'une nouvelle demande
        if ($erreur || $this->exists) {
            return $erreur;
        }

        return $this->erreurDoublon($convention);
    }

    // Refuse une demande identique déjà en attente ou acceptée
    private function erreurDoublon(?array $convention): ?string
    {
        $requete = self::where('id_etudiant', $this->id_etudiant)
            ->where('type_document', $this->type_document)
            ->whereIn('statut', ['en_attente', 'acceptee']);

        match ($this->type_document) {
            'attestation_scolarite' => $requete->where('annee_universitaire', $this->annee_universitaire),
            'attestation_reussite' => $requete->where('annee_universitaire', $this->annee_universitaire)
                ->where('diplome_niveau', $this->diplome_niveau),
            'releve_notes' => $requete->where('annee_universitaire', $this->annee_universitaire)
                ->where('semestre', $this->semestre),
            'convention_stage' => $requete->whereHas('convention', fn ($q) => $q
                ->whereDate('date_debut', '<=', $convention['date_fin'])
                ->whereDate('date_fin', '>=', $convention['date_debut'])),
        };

        $existante = $requete->first();

        if (! $existante) {
            return null;
        }

        $debut = $this->type_document === 'convention_stage'
            ? 'Vous avez déjà une convention de stage sur cette période'
            : 'Vous avez déjà fait cette demande';

        return $debut . ' (' . $existante->code . ').';
    }

    private function erreurScolarite(): ?string
    {
        $inscrit = Inscription::where('id_etudiant', $this->id_etudiant)
            ->where('annee_universitaire', $this->annee_universitaire)
            ->exists();

        return $inscrit ? null : "Vous n'êtes pas inscrit(e) pour l'année universitaire choisie.";
    }

    private function erreurReussite(): ?string
    {
        $admis = Inscription::where('id_etudiant', $this->id_etudiant)
            ->where('annee_universitaire', $this->annee_universitaire)
            ->where('diplome_niveau', $this->diplome_niveau)
            ->where('resultat', 'admis')
            ->exists();

        return $admis ? null : "Votre résultat n'est pas « admis » pour l'année et le niveau choisis.";
    }

    private function erreurReleve(): ?string
    {
        $valide = NoteSemestre::where('id_etudiant', $this->id_etudiant)
            ->where('annee_universitaire', $this->annee_universitaire)
            ->where('semestre', $this->semestre)
            ->where('valide', true)
            ->exists();

        return $valide ? null : "Les notes du semestre choisi ne sont pas validées ou ne sont pas disponibles.";
    }

    private function erreurConvention(?array $convention): ?string
    {
        $convention ??= $this->convention?->only(['date_debut', 'date_fin', 'type_stage']);

        $inscription = Inscription::where('id_etudiant', $this->id_etudiant)
            ->where('annee_universitaire', self::anneeUniversitaireCourante())
            ->first();

        if (! $inscription) {
            return "Vous n'êtes pas inscrit(e) pour l'année en cours.";
        }

        if (empty($convention['date_debut']) || empty($convention['date_fin'])
            || ! Carbon::parse($convention['date_fin'])->gt(Carbon::parse($convention['date_debut']))) {
            return 'La date de fin du stage doit être postérieure à la date de début.';
        }

        $debut = Carbon::parse($convention['date_debut'])->startOfDay();
        $fin = Carbon::parse($convention['date_fin'])->startOfDay();

        if (! $this->exists && $debut->lt(today())) {
            return 'La date de début du stage ne peut pas être passée.';
        }

        $estPfe = ($convention['type_stage'] ?? null) === 'PFE';

    
        if ($estPfe && ! preg_match('/^(?!CP)[A-Z]+3$/', $inscription->diplome_niveau)) {
            return 'Le PFE est réservé aux étudiants de dernière année.';
        }

        [$min, $max] = $estPfe ? [4, 6] : [1, 3];

        if ($fin->copy()->addDay()->lt($debut->copy()->addMonthsNoOverflow($min))
            || $fin->gt($debut->copy()->addMonthsNoOverflow($max))) {
            return "La durée de ce stage doit être de $min à $max mois.";
        }

        return null;
    }
}
