# monprojet : CRUD PHP + MariaDB

Application web pour gérer une liste d'élèves : ajouter, lister, modifier, supprimer, rechercher. Chaque élève a un nom, une classe et une note, et la page affiche la moyenne.

## Technologies
PHP, MariaDB, HTML, CSS, Git, tmux (sous WSL/Ubuntu)

## Installation

1. Copier le fichier de configuration et y mettre ses identifiants :
   ```bash
   cp config.example.php config.php
   ```

2. Démarrer MariaDB, puis créer la base et la table :
   ```sql
   CREATE DATABASE monprojet;
   USE monprojet;
   CREATE TABLE eleves (
     id INT AUTO_INCREMENT PRIMARY KEY,
     nom VARCHAR(50),
     classe VARCHAR(30) DEFAULT '',
     note DECIMAL(4,2) DEFAULT NULL
   );
   ```

3. Lancer le serveur :
   ```bash
   php -S localhost:8000
   ```

4. Ouvrir http://localhost:8000

## Fonctionnalités
- Ajout, modification et suppression d'un élève
- Recherche par nom ou par classe
- Moyenne de la classe
- Note en vert (10 ou plus) ou en rouge (moins de 10)
- Requêtes préparées (PDO) contre l'injection SQL
