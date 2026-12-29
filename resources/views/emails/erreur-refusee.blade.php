<x-mail::message>
# Réclamation refusée

Bonjour {{ $reclamation->etudiant->prenom }} {{ $reclamation->etudiant->nom }},

Votre réclamation **{{ $reclamation->code }}** a été refusée.

**Raison :** {{ $reclamation->reponse }}

Cordialement,<br>
Service des étudiants - ENSA Tétouan
</x-mail::message>
