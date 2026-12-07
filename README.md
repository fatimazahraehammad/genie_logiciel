# Services pour les étudiants

Application web de gestion des services pour les étudiants de l'ENSA Tétouan (année 2026-2027) : demande de documents administratifs, réclamations, suivi par code et espace d'administration.


## Fonctionnalités

- Demande de documents : attestation de scolarité, attestation de réussite, relevé de notes, convention de stage
- Réclamations (retard, refus, erreur dans le document)
- Suivi d'une demande ou d'une réclamation avec un code
- Espace administration (services scolarité et stage) : dashboard, demandes, historique, réclamations
- Envoi des documents et des notifications par email

## Technologies

- Laravel 13 (PHP 8.3, vues Blade)
- MySQL (XAMPP)
- Laravel Mail + Mailtrap
- DomPDF (génération des PDF)
- Bootstrap 5, Chart.js

## Installation

Prérequis : XAMPP (PHP 8.3 et MySQL démarré), Composer, Git.

1. Créer une base de données vide nommée `services_etudiants` (phpMyAdmin ou ligne de commande).
2. Cloner le dépôt et se placer dans le dossier :
```
git clone https://github.com/fatimazahraehammad/genie_logiciel.git
cd genie_logiciel
```
3. Installer les dépendances :
```
composer install
```
4. Créer le fichier d'environnement et la clé :
```
copy .env.example .env
php artisan key:generate
```
5. Configurer Mailtrap dans `.env` : `MAIL_MAILER=smtp`, puis `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME` et `MAIL_PASSWORD` (valeurs fournies par Mailtrap).
6. Créer les tables et les données de test :
```
php artisan migrate:fresh --seed
```
7. Lancer l'application :
```
php artisan serve
```

## Tests

```
php artisan test
```

## Règles Git

- `main` : version stable, présentée à la fin du projet.
- `develop` : branche d'intégration du travail de l'équipe.
- Chaque tâche se fait sur une branche `feature/nom-de-la-tache`, créée depuis `develop`.
- Aucun push direct sur `main`. La fusion dans `develop` se fait en local, après `php artisan test`.
- Avant de commencer : `git checkout develop` puis `git pull`.
- Messages de commit clairs, par exemple : `feat: formulaire de demande`, `fix: erreur de validation`.
- Ne jamais commiter le fichier `.env` ni le dossier `vendor/`.

## Équipe

| Membre | Rôle |
|---|---|
| Salma RAHEL | Cheffe de projet / Scrum Master |
| Fatima-Zahrae HAMMAD | GitHub / qualité, base de données |
| Siham SABAOUI | Backend, espace étudiant |
| Ahlame EL FETTAHI | Backend, espace administration |
| Sihame EN-NASSIRI | Frontend / UI |