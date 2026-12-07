<x-mail::message>
# Demande enregistrée

Bonjour {{ $demande->etudiant->prenom }} {{ $demande->etudiant->nom }},

Votre demande a bien été enregistrée.

Code de suivi : **{{ $demande->code }}**

Elle sera traitée dans un délai maximum de 7 jours.

Cordialement,<br>
Service des étudiants - ENSA Tétouan
</x-mail::message>