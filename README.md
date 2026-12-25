# 🎓 Portail scolaire

Application web de gestion scolaire développée en **PHP et MariaDB**, sans framework. Chaque élève consulte ses notes, son emploi du temps, ses absences, les annonces et ses devoirs. L'administration gère les comptes, les classes, les notes et les documents depuis le navigateur.

## Démo en ligne

**https://portail-sall.freedev.app**

Compte de démonstration (élève, données fictives) : `demo.eleve` / `test_123`

## Aperçu

| Connexion | Tableau de bord |
|---|---|
| ![Connexion](docs/connexion.png) | ![Tableau de bord](docs/tableau-de-bord.png) |

| Bulletin de notes | Emploi du temps |
|---|---|
| ![Notes](docs/notes.png) | ![Emploi du temps](docs/emploi-du-temps.png) |

![Administration](docs/administration.png)

## Fonctionnalités

**Espace élève**
- Tableau de bord : moyenne générale, mention, absences, cours du jour, annonces
- Bulletin de notes par matière et par trimestre, avec moyennes pondérées par coefficient
- Bulletin imprimable en PDF
- Emploi du temps hebdomadaire par classe
- Suivi des absences (justifiées ou non)
- Annonces de l'école ou de la classe
- Documents et devoirs à télécharger, avec échéance
- Profil et changement de mot de passe

**Espace administration (admin et enseignants)**
- Création des comptes et affectation aux classes
- Gestion des classes et des matières
- Saisie des notes et des absences
- Saisie de l'emploi du temps, avec détection des chevauchements
- Publication d'annonces et de documents

## Sécurité

- Mots de passe hachés avec `password_hash` (bcrypt)
- Requêtes préparées PDO contre l'injection SQL
- Échappement systématique des sorties contre les failles XSS
- Jetons CSRF sur tous les formulaires
- Limitation des tentatives de connexion (5 échecs en 15 minutes par compte)
- Contrôle des rôles côté serveur (admin, enseignant, élève)
- Fichiers envoyés stockés hors du dossier public, avec noms aléatoires, extensions autorisées et téléchargement contrôlé
- Identifiants de base de données dans un fichier ignoré par git

## Technologies

PHP 8, MariaDB, HTML, CSS, JavaScript minimal, Git, tmux. Développé sous WSL (Ubuntu).

## Installation

1. Cloner le projet :

        git clone https://github.com/OusmaneSALL22/monprojet.git
        cd monprojet

2. Créer la base de données dans MariaDB :

        CREATE DATABASE monprojet;

3. Copier la configuration et y mettre ses identifiants :

        cp config.example.php config.php

4. Créer les tables :

        mysql -u UTILISATEUR -p monprojet < schema.sql

5. Créer un premier compte administrateur (le script affiche aussi un compte élève de démonstration avec un mot de passe aléatoire) :

        mysql -u UTILISATEUR -p monprojet -e "INSERT INTO utilisateurs (identifiant, mot_de_passe, role, nom_complet) VALUES ('admin', '$(php -r 'echo password_hash("CHANGER_MOI_123", PASSWORD_DEFAULT);')', 'admin', 'Administrateur');"
        php seed.php

6. Lancer le serveur :

        php -S localhost:8000

7. Ouvrir http://localhost:8000 et se connecter avec `admin` et `CHANGER_MOI_123`, puis changer le mot de passe depuis « Mon profil ».

## Structure

| Fichier | Rôle |
|---|---|
| `index.php` | Tableau de bord |
| `notes.php`, `bulletin.php` | Bulletin et version imprimable |
| `emploi_du_temps.php`, `absences.php`, `annonces.php`, `documents.php` | Pages élève |
| `admin_*.php` | Pages d'administration |
| `auth.php` | Session, rôles, CSRF, fonctions communes |
| `db.php`, `config.example.php` | Connexion à la base |
| `schema.sql`, `seed.php` | Structure et données de démonstration |

## Auteur

**Ousmane Amadou Sall** · projet réalisé dans le cadre d'une formation en développement web.
