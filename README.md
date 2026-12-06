# Projet Billetterie — Évaluation Symfony 8

**Auteurs :** Sasha Passas Youssi et Leo Murça

## Installation du projet

1. Cloner le dépôt :
   `git clone https://github.com/sashadlp/rendu_billetterie_symphony.git`
2. Aller dans le dossier :
   `cd rendu_billetterie_symphony`
3. Installer les dépendances :
   `composer install`
4. Démarrer MySQL, puis dupliquer le fichier `.env` en `.env.local` et y mettre à jour `DATABASE_URL` (utilisateur, mot de passe et version de MySQL)
5. Créer la base de données :
   `php bin/console d:d:c`
6. Exécuter les migrations :
   `php bin/console d:m:m`
7. Lancer le site :
   `symfony serve`
8. Ouvrir l'adresse affichée dans le terminal (par défaut http://127.0.0.1:8000)

## Créer un super administrateur

Un compte créé depuis le site a toujours le rôle `ROLE_USER`. Les autres rôles se donnent en base de données.

1. Créer un compte sur la page `/register`
2. Lui donner le rôle, en remplaçant l'adresse par celle du compte :
   `php bin/console dbal:run-sql "UPDATE utilisateur SET roles = JSON_ARRAY('ROLE_SUPER_ADMIN') WHERE email = 'compte@exemple.fr'"`
3. Se déconnecter puis se reconnecter

Pour un simple administrateur, mettre `ROLE_ADMIN` à la place de `ROLE_SUPER_ADMIN`.

| Rôle | Accès |
|------|-------|
| `ROLE_USER` | Réserver et gérer ses réservations |
| `ROLE_ADMIN` | Gérer les catégories et les événements (`/admin/categorie`, `/admin/evenement`) |
| `ROLE_SUPER_ADMIN` | Voir les réservations et les inscrits du jour (`/super-admin`) |

Chaque rôle a aussi les accès des rôles précédents.

## Langue

Le site est en français par défaut. Pour le passer en anglais, remplacer `fr` par `en` à la ligne `default_locale` du fichier `config/packages/translation.yaml`.
