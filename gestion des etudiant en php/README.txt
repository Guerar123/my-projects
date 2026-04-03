==========================================================
SISTÈME DE GESTION DES INSCRIPTIONS - KEYCE ACADEMY
==========================================================

1. INFORMATIONS GÉNÉRALES
-------------------------
Ce projet est une application web CRUD complète permettant la 
gestion numérique des inscriptions des étudiants.

2. ENVIRONNEMENT TECHNIQUE
--------------------------
* Serveur Web : Apache 2.4 (via XAMPP)
* Serveur de BD : MySQL / MariaDB
* Langage : PHP 8.x Natif
* Interface : HTML5 / CSS3
* Éditeur de code : Visual Studio Code (VS Code)

3. CONFIGURATION DE LA BASE DE DONNÉES
--------------------------------------
* Nom du serveur : localhost (127.0.0.1)
* Nom de la base de données : Keyce_inscriptions
* Utilisateur : root
* Mot de passe : (vide par défaut sur XAMPP)

Structure de la table 'inscription' :
- id (INT, PK, AI)
- matricule (VARCHAR, UNIQUE)
- nom, prenom (VARCHAR)
- date_naissance (DATE)
- email, telephone (VARCHAR)
- filiere, niveau, annee_scolaire (VARCHAR)
- statut (VARCHAR)

4. PROCÉDURE D'INSTALLATION
---------------------------
1. Démarrez les modules Apache et MySQL depuis le panneau XAMPP.
2. Créez la base de données "Keyce_inscriptions" dans phpMyAdmin.
3. Exécutez le script SQL fourni pour générer la table et les colonnes.
4. Placez le dossier du projet dans : C:\xampp\htdocs\
5. Accédez à l'application via : http://localhost/NOM_DU_DOSSIER/

5. FONCTIONNALITÉS DU SYSTÈME
-----------------------------
- Enregistrement des nouveaux étudiants (CREATE)
- Affichage de la liste des inscrits (READ)
- Mise à jour des dossiers étudiants (UPDATE)
- Suppression d'enregistrements (DELETE)

==========================================================