<x-mail::message>
# Réponse à votre réclamation

Bonjour {{ $reclamation->etudiant->prenom }} {{ $reclamation->etudiant->nom }},

Votre réclamation **{{ $reclamation->code }}** a été traitée.

**Réponse :** {{ $reclamation->reponse }}

@if ($avecDocumentCorrige)
Le document corrigé est joint à cet email.
@endif

Cordialement,<br>
Service des étudiants - ENSA Tétouan
</x-mail::message>