# ReadSpace

Plateforme éditoriale en PHP, inspirée de Medium : les lecteurs découvrent et commentent des articles, les auteurs écrivent et publient, et chaque article soumis passe par une **modération automatique par IA** (API Claude d'Anthropic) avant d'être publié.

## Fonctionnalités

**Lecteurs**
- Page d'accueil, lecture des articles, navigation par catégorie et recherche
- Commentaires sur les articles
- Profil avec avatar, et notifications
- Inscription, connexion, mot de passe oublié avec lien de réinitialisation par email

**Auteurs**
- Demande de passage au statut d'auteur
- Éditeur d'articles et tableau de bord de ses publications

**Modération par IA**
- Chaque article soumis est analysé par l'API Claude, qui renvoie un score de sécurité
- Ce score décide de la publication ou du refus de l'article, et l'administration peut revoir les articles soumis

**Administration**
- Tableau de bord
- Revue des articles soumis
- Gestion des commentaires

## Sécurité

- Requêtes préparées PDO (protection contre les injections SQL)
- Jetons CSRF sur les formulaires
- Mots de passe hachés, sessions PHP
- Secrets (clé API, mot de passe SMTP) isolés dans un fichier de configuration non versionné

## Stack technique

| Élément | Technologie |
|---|---|
| Langage | PHP (sans framework) |
| Base de données | MySQL / MariaDB via PDO |
| Emails | PHPMailer (installé par Composer) |
| Modération | API Claude (Anthropic) |
| Interface | HTML, CSS |

## Structure du projet

```
ReadSpace/
├── admin/            Administration : tableau de bord, revue des articles, commentaires
├── author/           Espace auteur : tableau de bord, rédaction
├── config/           Connexion à la base et secrets (secrets.php non versionné)
├── css/              Feuille de style
├── services/         MailService (emails) et ModerationService (API Claude)
├── uploads/avatars/  Avatars des utilisateurs (non versionnés)
├── database.sql      Schéma de la base
└── *.php             Pages publiques (accueil, article, catégorie, recherche, profil...)
```

## Installation

**Prérequis :** PHP 8, MySQL ou MariaDB, Composer, une clé API Anthropic et un compte SMTP.

```bash
# 1. Récupérer le projet et ses dépendances
git clone https://github.com/amdy-22/ReadSpace.git
cd ReadSpace
composer install

# 2. Créer la base de données puis importer le schéma
mysql -u root -p nom_de_la_base < database.sql

# 3. Créer le fichier des secrets à partir du modèle, puis le remplir
cp config/secrets.example.php config/secrets.php
```

Renseigne ensuite dans `config/secrets.php` la clé API Anthropic, les paramètres SMTP et les accès à la base, puis ouvre le site dans ton navigateur (par exemple via WAMP ou `php -S localhost:8000`).

### Créer le premier administrateur

Inscris-toi normalement sur le site, puis donne-toi le rôle d'administrateur dans MySQL :

```sql
UPDATE users SET role = 'admin' WHERE email = 'ton@email.com';
INSERT INTO admins (user_id, is_super) SELECT id, 1 FROM users WHERE email = 'ton@email.com';
```

Déconnecte-toi puis reconnecte-toi pour que le rôle soit pris en compte.

## Tests

Le plan de tests fonctionnels est décrit dans [`readspace-tests.md`](readspace-tests.md).

## Auteur

**Alexandre Yavoedji** : ingénieur réseaux et télécoms, Cotonou (Bénin).
