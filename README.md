# Projet Billetterie — Évaluation Symfony 8

**Auteurs :** Sasha Passas Youssi et Leo Murça

## Installation du projet

1. Cloner le dépôt :
   `git clone https://github.com/sashadlp/rendu_billetterie_symphony.git`
2. Aller dans le dossier :
   `cd rendu_billetterie_symphony`
3. Installer les dépendances :
   `composer install`
4. Dupliquer le fichier `.env` en `.env.local` et y mettre à jour les accès à la base de données (`billeterie_ozzy`)
5. Créer la base de données :
   `php bin/console d:d:c`
6. Exécuter les migrations :
   `php bin/console d:m:m`