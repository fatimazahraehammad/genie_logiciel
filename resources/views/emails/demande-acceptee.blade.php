<x-mail::message>
# Demande acceptée

Bonjour {{ $demande->etudiant->prenom }} {{ $demande->etudiant->nom }},

Votre demande **{{ $demande->code }}** a été acceptée.

Vous trouverez le document en pièce jointe.

Cordialement,<br>
Service des étudiants - ENSA Tétouan
</x-mail::message>