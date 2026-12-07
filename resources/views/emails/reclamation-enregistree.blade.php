<x-mail::message>
# Réclamation enregistrée

Bonjour {{ $reclamation->etudiant->prenom }} {{ $reclamation->etudiant->nom }},

Votre réclamation concernant la demande **{{ $reclamation->demande->code }}** a bien été enregistrée.

Code de suivi : **{{ $reclamation->code }}**

Cordialement,<br>
Service des étudiants - ENSA Tétouan
</x-mail::message>