# Papeterie

Application web de gestion d’une petite papeterie à Antananarivo, construite avec PHP 8.3, FlightPHP et SQLite.

## Installation et lancement

Prérequis : PHP avec `pdo_sqlite`, Composer 2.

```bash
composer install
```

Si le port 8080 est pris, choisir un autre, par exemple `8081`, et utiliser le même numéro dans l’adresse. Arrêter le serveur avec `Ctrl+C`.

Avant de lancer le serveur, copiez `.env.example` vers `.env` à la racine du projet et remplacez la valeur par le code partagé de l’entreprise :

```bash
cp .env.example .env
# Modifier PAPETERIE_CODE_ENTREPRISE dans .env
php -S localhost:8080 -t public public/index.php
```

Ouvrir ensuite [http://localhost:8080](http://localhost:8080).

Le fichier `.env` est chargé au démarrage et ignoré par Git. Choisissez un code difficile à deviner et communiquez-le uniquement aux membres concernés. Sans valeur configurée, l’inscription reste bloquée. Chaque nouveau navigateur doit saisir le code avant d'accéder au formulaire ; les inscriptions créent toujours un compte `utilisateur`.

Avec XAMPP/Apache, placer le projet sous `htdocs`, vérifier que `mod_rewrite` est activé et autoriser les fichiers `.htaccess`. Le fichier `public/.htaccess` redirige les URL Flight comme `/clients` vers le point d’entrée.

Au démarrage, `database/schema.sql` crée les tables si elles n’existent pas. `database/seed.sql` (clients, produits et commandes de démonstration) n’est ajouté que si la base est vide. La base `database/papeterie.sqlite` est créée automatiquement. Elle est **committée** pour que le binôme partage les mêmes comptes et données : après chaque séance, committer ce fichier et faire `git pull` avant de lancer le serveur. Ne pas modifier la base en même temps que le binôme (un fichier binaire ne se fusionne pas : en cas de conflit, garder une version). Pour repartir de zéro, supprimer ce fichier.

Comptes locaux de démonstration (mot de passe `PapeterieDemo!2026`) :

| Rôle | E-mail |
|---|---|
| Utilisateur | `utilisateur@papeterie.test` |
| Gestionnaire | `gestionnaire@papeterie.test` |
| Administrateur | `admin@papeterie.test` |

Code l'entreprise : PT2026! 

## Écrans et routes

| Route | Fonction |
|---|---|
| `/connexion`, `/inscription` | Authentification ; le formulaire d’inscription est précédé du code d’entreprise (`PAPETERIE_CODE_ENTREPRISE`) |
| `/mot-de-passe-oublie`, `/reset-mdp` | Demande et saisie d'un code de réinitialisation à usage unique ; le mode simulé affiche le code pour les essais locaux |
| `/`, `/produits` | Catalogue public avec recherche, filtres, tri, pagination et liens vers les fiches |
| `/tableau-de-bord` | Tableau de bord protégé (gestionnaire et utilisateur; l’utilisateur ne voit que ses commandes), page simple pour l’administrateur |
| `/clients` | Recherche, filtre d’activité, tri et pagination |
| `/clients/nouveau`, `/clients/{id}`, `/clients/{id}/modifier` | Créer, consulter et modifier une fiche client |
| `/produits/{id}` | Fiche produit publique ; le lien de commande mène à la connexion puis revient au formulaire réservé aux employés |
| `/produits/nouveau`, `/produits/{id}/modifier` | Gestion du catalogue par le gestionnaire |
| `/categories` | Gestion des catégories par le gestionnaire |
| `/commandes` | Recherche, filtres, pagination et suivi des statuts |
| `/commandes/nouvelle`, `/commandes/{id}` | Saisir une commande, consulter ses lignes et son total |
| `/profil`, `/profil/mot-de-passe` | Modifier les coordonnées, puis changer le mot de passe (l’ancien est demandé) |
| `/administration/comptes` | Attribuer les rôles (administrateur uniquement) |

Le catalogue et les fiches produit sont publics. La commande reste réservée aux employés connectés, qui choisissent un client enregistré. Le rôle détermine les pages d'administration : `gestionnaire@papeterie.test` ouvre le tableau de bord et peut gérer le catalogue; `utilisateur@papeterie.test` peut gérer les fiches clients et saisir ses commandes; `admin@papeterie.test` gère les rôles. Les trois comptes de démonstration utilisent le mot de passe `PapeterieDemo!2026`.

Pour le mode de démonstration de la réinitialisation, ajoutez `PAPETERIE_RESET_MODE=simule` dans `.env`. Le code est alors affiché après une demande valide afin de permettre l'essai local ; ne pas activer ce mode dans un environnement accessible à des utilisateurs. Le code expire après 30 minutes, n'est stocké qu'en hachage et ne peut servir qu'une fois. Les demandes sont limitées à trois par adresse sur une heure.

Le mot de passe doit avoir au moins 8 caractères, avec une lettre et un chiffre. Les rôles sont contrôlés côté serveur sur chaque route. Une inscription publique crée toujours un compte `utilisateur`. La suppression des clients et produits est logique (réservée au gestionnaire, sans corbeille ni restauration au niveau 2; suppression définitive et journal d’audit prévus au niveau 3); la commande garde le prix unitaire enregistré lors de la vente. La création d’une commande valide et décrémente le stock dans une transaction; l’annulation remet les quantités en stock. Les formulaires de modification utilisent un jeton CSRF.

## Tests

Exécuter la suite de tests sur une base SQLite en mémoire :

```bash
php tests/run.php
```

Les scénarios de recette de l’interface sont décrits dans `docs/recherche-celina.md` et `docs/recherche/Tiavina.md`.

## Structure

- `public/` : point d’entrée FlightPHP (`index.php`), `style.css` et `app.js`
- `app/controllers/` : actions des routes
- `app/models/` : accès PDO aux entités
- `app/views/` : écrans HTML; `partials/` contient l’en-tête, le pied, la pagination et la boîte de suppression
- `app/config/routes.php` : toutes les routes (adresse, rôles autorisés, contrôleur)
- `app/helpers.php` : petites fonctions d’affichage (`e()`, `prix()`, dates, badges)
- `app/middlewares/` : jeton CSRF, connexion obligatoire et contrôle des rôles
- `tests/run.php` : tests automatiques
- `database/` : schéma et données locales de démonstration
- `docs/` : modèle, recherche, maquettes, rôles et suivi du binôme

## Travail en binôme

`main` reste stable. Partir de `develop`, utiliser une branche par fonctionnalité, faire de petits commits (`ajout: ...`, `correction: ...`) et faire relire les changements par l’autre membre avant fusion. Ne pas committer `vendor/`. La base `database/papeterie.sqlite` est committée (voir plus haut).
