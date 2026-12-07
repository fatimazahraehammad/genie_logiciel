<x-mail::message>
# Demande refusée

Bonjour {{ $demande->etudiant->prenom }} {{ $demande->etudiant->nom }},

Votre demande **{{ $demande->code }}** a été refusée.

**Raison :** {{ $demande->raison_refus }}

Cordialement,<br>
Service des étudiants - ENSA Tétouan
</x-mail::message>