# Git — méthode de travail du projet Papeterie

## Branches

| Branche | Usage |
|---|---|
| `main` | Version stable à garder lançable |
| `develop` | Intégration des fonctionnalités du binôme |
| `feature/<sujet>` | Une fonctionnalité, créée depuis `develop` |

Les noms actuels incluent `feature/clients`, `feature/bdd` et `feature/checklist`. Éviter de coder directement sur `main`; fusionner une branche de fonctionnalité dans `develop` après relecture.

## Démarrer une fonctionnalité

```bash
git switch develop
git pull origin develop
git switch -c feature/nom-de-la-fonction
```

Si la branche existe déjà localement, se placer dessus avec `git switch feature/nom-de-la-fonction` au lieu de la recréer.

## Enregistrer et partager

```bash
git status
git diff
git add chemin/des/fichiers
git commit -m "ajout: description courte"
git push -u origin feature/nom-de-la-fonction
```

Pour les commits suivants sur la branche :

```bash
git add chemin/des/fichiers
git commit -m "correction: description courte"
git push
```

Créer ensuite une Pull Request de `feature/...` vers `develop`; l’autre membre relit avant la fusion.

## Mettre à jour sa branche avec develop

Pour intégrer le travail récent de `develop` dans une branche fonctionnalité :

```bash
git switch feature/nom-de-la-fonction
git fetch origin
git merge origin/develop
```

Résoudre les conflits en conservant les deux changements compatibles, vérifier le diff, puis :

```bash
git add fichiers-resolus
git commit
git push
```

Ne pas confondre les directions : `git merge feature/clients` depuis `develop` prend les commits clients dans `develop`; `git merge develop` depuis `feature/clients` met cette branche à jour avec les commits de `develop`.

## Après la fusion

```bash
git switch develop
git pull origin develop
git branch -d feature/nom-de-la-fonction
```

Ne supprimer une branche locale que lorsque le travail est fusionné et publié.

## Contrôles utiles

```bash
git status
git branch -vv
git log --oneline --graph --decorate -12
git diff --check
```


## Créer un tag localement

1. Tag annoté (recommandé) : enregistre l'auteur, la date et un message dans un objet
```bash
git tag -a v1.0 -m "Release version 1.0"
```

2. Tag léger : crée un simple pointeur vers le commit actuel sans métadonnées
```bash
git tag v1.0
```

Ne jamais committer `vendor/`, secrets ou les fichiers locaux ignorés. Garder les changements ciblés; éviter de reformater un fichier partagé entier.

## Envoyer le tag vers le dépôt distant
```bash
git push origin tagName
```