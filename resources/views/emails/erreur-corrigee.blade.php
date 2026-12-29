<x-mail::message>
# Document corrigé

Bonjour {{ $reclamation->etudiant->prenom }} {{ $reclamation->etudiant->nom }},

Suite à votre réclamation **{{ $reclamation->code }}**, le document de la demande **{{ $demande->code }}** a été corrigé.

Vous trouverez le document corrigé en pièce jointe.

Cordialement,<br>
Service des étudiants - ENSA Tétouan
</x-mail::message>
