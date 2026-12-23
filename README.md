# Services pour les étudiants

Application web pour les services aux étudiants de l'ENSA Tétouan (année 2026-2027) : demande de documents administratifs, réclamations, suivi par code et espace administrateur.

## Fonctionnalités

- Demande de documents : attestation de scolarité, attestation de réussite, relevé de notes, convention de stage
- Réclamations (retard, refus, erreur dans le document)
- Suivi d'une demande ou d'une réclamation avec son code
- Espace administrateur (service scolarité et service stage) : dashboard, demandes, historique, réclamations
- Envoi des documents et des notifications par email

## Technologies

- Laravel 13 (PHP 8.3, vues Blade)
- MySQL (XAMPP)
- PHPMailer + SMTP Gmail (envoi des emails)
- DomPDF (génération des PDF)
- Bootstrap 5, Chart.js

## Installation

Il faut avoir XAMPP (PHP 8.3 et MySQL démarré), Composer et Git.

1. Créer une base de données vide qui s'appelle `services_etudiants` (avec phpMyAdmin par exemple).
2. Cloner le dépôt :
```
git clone https://github.com/fatimazahraehammad/genie_logiciel.git
cd genie_logiciel
```
3. Installer les dépendances :
```
composer install
```
4. Créer le fichier `.env` et la clé :
```
copy .env.example .env
php artisan key:generate
```
5. Configurer l'envoi des emails dans `.env` (voir la partie « Envoi des emails » plus bas).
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
- `develop` : branche où on rassemble le travail de l'équipe.
- Chaque tâche se fait sur une branche `feature/nom-de-la-tache`, créée depuis `develop`.
- Pas de push direct sur `main`. La fusion dans `develop` se fait après `php artisan test`.
- Avant de commencer : `git checkout develop` puis `git pull`.
- Messages de commit clairs, par exemple `feat: formulaire de demande` ou `fix: erreur de validation`.
- Ne jamais commiter le fichier `.env` ni le dossier `vendor/`.

## Équipe

| Membre | Rôle |
|---|---|
| Salma RAHEL | Cheffe de projet / Scrum Master |
| Fatima-Zahrae HAMMAD | GitHub / qualité, base de données |
| Siham SABAOUI | Backend, espace étudiant |
| Ahlame EL FETTAHI | Backend, espace administration |
| Sihame EN-NASSIRI | Frontend / UI |

## Envoi des emails

Les emails (demande enregistrée, acceptée, refusée, réclamation enregistrée, réponse à une réclamation) sont envoyés avec PHPMailer et le SMTP de Gmail, dans le fichier `app/Services/MailService.php`.

### Configuration

Ajouter ces lignes dans le `.env` (le `.env` reste sur son ordinateur, il n'est pas sur GitHub) :

```
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_ENCRYPTION=tls
MAIL_USERNAME=adresse.gmail@gmail.com
MAIL_PASSWORD=mot-de-passe-d-application
MAIL_FROM_ADDRESS=adresse.gmail@gmail.com
MAIL_FROM_NAME="ENSA Tétouan - Services étudiants"
```

`MAIL_PASSWORD` n'est pas le mot de passe Gmail normal : c'est un mot de passe d'application. Pour le créer :

1. Activer la validation en 2 étapes sur le compte Google.
2. Aller sur `myaccount.google.com/apppasswords` et créer un mot de passe d'application.
3. Copier le code de 16 lettres (sans espaces) dans `MAIL_PASSWORD`.

Ne jamais mettre ce mot de passe dans `.env.example` ni sur GitHub.

### Si l'envoi ne marche pas

Si l'email n'est pas envoyé (pas d'internet, mauvais mot de passe...), la demande ou la réclamation est quand même enregistrée et l'utilisateur est prévenu. L'erreur est écrite dans `storage/logs/laravel.log`.

Pendant les tests (`php artisan test`), aucun vrai email n'est envoyé.