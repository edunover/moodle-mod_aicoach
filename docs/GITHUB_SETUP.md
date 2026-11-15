# Dépôt GitHub privé

Dépôt : https://github.com/edunover/moodle-mod_aicoach

Propriétaire : `edunover` · visibilité vérifiée : **private** · branche principale : `main`.

## Développement local

```sh
git clone https://github.com/edunover/moodle-mod_aicoach.git
cd moodle-mod_aicoach
git switch -c feature/nom-du-changement
```

Le clonage exige un accès au dépôt privé. Ne pas enregistrer de jeton d'accès dans les fichiers ou l'URL Git. Utiliser l'authentification du gestionnaire d'identifiants ou GitHub CLI.

Le workflow se déclenche lors des push vers `main` et des pull requests. Il peut aussi être lancé manuellement depuis Actions. Aucun secret IA n'est requis pour les tests.

Les droits du workflow sont limités à la lecture des contenus. Les dépendances GitHub Actions sont suivies par Dependabot. Le dépôt ne contient pas de clé de fournisseur IA.
