<x-mail::message>
# Réponse à votre réclamation

Bonjour {{ $reclamation->etudiant->prenom }} {{ $reclamation->etudiant->nom }},

Votre réclamation **{{ $reclamation->code }}** a été traitée.

{{ $reclamation->reponse }}

Vous trouverez le document en pièce jointe.

Cordialement,<br>
Service des étudiants - ENSA Tétouan
</x-mail::message>
