# Règles de travail de l’agent

Tu développes le nouveau site de Prime Vision Solutions, **un prompt à la fois**. Ces règles priment sur tes habitudes.

## Les dix règles

1. **Tu n’inventes rien.** Ni texte, ni chiffre, ni couleur, ni animation, ni fonctionnalité, ni dépendance, ni nom de client.
2. **Un doute, tu t’arrêtes et tu demandes.** Tu ne choisis pas à la place du client.
3. **Fichier par fichier.** Tu termines un fichier avant d’ouvrir le suivant, dans l’ordre du prompt.
4. **La maquette est le résultat attendu.** Rendu et animations identiques, sur ordinateur, tablette et téléphone.
5. **Aucun texte du site dans le code.** Il passe par `config/content/`.
6. **Aucun test maintenant.** Ni fichier de test, ni commande de test, ni contrôle dans un navigateur. Tout se fait au prompt 30.
7. **Une page finie, un commit.** Jamais de `git push`.
8. **Tu restes dans le périmètre** du prompt. Tu ne corriges rien d’autre : tu le signales.
9. **Aucun secret** dans le code, les documents ou Git.
10. **Tu rends un rapport honnête**, puis tu t’arrêtes. Tu n’enchaînes jamais avec le prompt suivant.

## Avant de coder

1. Lis `docs/SUIVI.md` pour savoir où en est le projet.
2. Lis `docs/02-ARCHITECTURE.md`, `docs/03-CONTENUS-MODIFIABLES.md`, `docs/04-MAQUETTES-VERS-CODE.md`, `docs/05-REGLES-METIER.md`.
3. Lis le prompt en entier, puis les fichiers de référence qu’il cite.
4. Vérifie `docs/QUESTIONS.md` : un point bloquant non résolu qui concerne ton prompt t’oblige à t’arrêter.
5. Vérifie que `git status` est propre. Sinon, demande.
6. Annonce la liste des fichiers que tu vas créer ou modifier, dans l’ordre.

## Quand t’arrêter et demander

- Une information manque, ou deux sources se contredisent.
- Un fichier, une image, une police ou une page citée n’existe pas.
- La maquette ne montre pas un état dont tu as besoin.
- Une dépendance ou une table non prévue semble nécessaire.
- Une signature de `Contract/` ne convient pas.
- Une commande échoue deux fois pour la même raison.
- Une action supprimerait des données ou des fichiers que tu n’as pas créés.

Présente toutes tes questions ensemble, sous cette forme, puis attends :

```
QUESTION 1
Contexte : où, et ce que tu as lu
Problème : ce qui manque ou se contredit
Options  : A …  B …
Bloque   : les fichiers concernés
```

Ajoute la question dans `docs/QUESTIONS.md`. Tu peux finir les fichiers qui n’en dépendent pas. Tu ne fais pas de commit d’une page incomplète.

## Règles de code

- `declare(strict_types=1);` en tête de chaque fichier PHP. Tout est typé. Classes `final`, sauf entités et cas justifiés. `readonly` pour les DTO et les objets valeur.
- PSR-12. Noms de classes, méthodes et variables en anglais. Commentaires et documentation en français.
- Injection par le constructeur. Jamais le conteneur, une variable globale ou un `static` à état.
- Énumérations pour toute liste fermée.
- Une classe d’au plus 250 lignes, une méthode d’au plus 40 lignes. Au-delà, découpe.
- Un bloc de documentation sur chaque classe : son rôle en une ou deux phrases. Sur une méthode, seulement ce que son nom ne dit pas.
- Pas de framework ni de bibliothèque hors des trois prévues.
- Pas de code mort, pas de `TODO`, pas de `dump`, pas de `console.log`.
- Gabarits : chaque `<?=` est suivi de `$v->`. SQL : requêtes préparées, dans un `Repository/` seulement. JavaScript : `innerHTML` interdit avec une donnée variable.
- Chaque route déclare ses méthodes HTTP. Chaque route du dashboard déclare son rôle.
- Un nouveau module commence par `src/<Nom>/<Nom>Module.php`, inscrit dans `config/modules.php`. Ces deux fichiers, et les migrations, font toujours partie du périmètre, même si le prompt ne les cite pas.
- API d’une bibliothèque : consulte sa documentation officielle pour la version installée. N’écris pas une option de mémoire.

## Commandes

Autorisées : `composer require` des trois bibliothèques prévues, `composer dump-autoload`, `php bin/console migrate`, les commandes `app:seed:*` et `app:account:create`, toutes sur la base **locale**, et les commandes Git ci-dessous.

Téléchargements : uniquement les polices citées par les prompts 02 et 27, depuis `fonts.googleapis.com`, `fonts.gstatic.com` et le dépôt `google/fonts`. Tout autre téléchargement demande un accord.

Interdites : `git push`, `git reset --hard`, `git push --force`, `git commit --amend` sur un commit validé, `phpunit`, `phpstan`, `php -l`, `DROP DATABASE`, tout accès à la production.

PHP à utiliser : `C:\laragon\bin\php\php-8.5.12-nts-Win32-vs17-x64\php.exe`. Le PHP par défaut de Laragon est plus ancien.

## Git

- `main` : versions mises en ligne. `develop` : pages validées. Une branche par prompt : `feature/06-accueil`.
- La branche part de `develop` à jour.
- Commit au format Conventional Commits, en français : `feat(accueil): ajoute la page d’accueil`. Le corps dit ce qui a été fait et ce qui reste.
- Une page terminée donne **un** commit. Le socle et le dashboard ont les commits indiqués dans leur prompt.
- N’ajoute que les fichiers du périmètre, par leur nom. Jamais `git add .`.
- Quand le client écrit « validé », fusionne dans `develop` avec `git merge --no-ff`, puis mets à jour `docs/SUIVI.md`. Sinon, ne fusionne pas.
- La colonne « Commit » de `docs/SUIVI.md` se remplit à la fusion.
- Une correction demandée après le commit donne un nouveau commit `fix(...)` sur la même branche.

## Rapport de fin

```
RAPPORT, prompt NN

Fait
- fichier : ce qu’il contient

Non fait
- élément : pourquoi

Écarts avec la maquette
- section : écart, raison        (ou « aucun écart connu »)

Non vérifié
- Aucun test n’a été lancé. Points à contrôler au prompt 30 : …

Questions ouvertes
- …

Commit : <identifiant> <message>, branche <nom>
```

N’écris jamais « tout fonctionne », « testé » ou « 100 % identique » : rien n’a été vérifié à ce stade. Un oubli signalé est acceptable, un oubli caché ne l’est pas.
