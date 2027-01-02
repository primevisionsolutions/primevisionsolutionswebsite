# Prompt 36. Reprendre les offres d’emploi en ligne de la production

À faire depuis `develop` à jour. Branche : `feature/36-import-offres`.

Règles d’`AGENTS.md` inchangées. Tu t’arrêtes au moindre doute. Pour ce prompt, tu peux lancer PHPStan et PHPUnit (base `refonte_primevision_test`).

## But

La production publie **sept offres**. Le nouveau site doit publier les mêmes, avec leurs textes et leurs dates, aux mêmes adresses. C’est une exception à la règle « tout le contenu est à refaire », comme le prompt 35.

## Source, en lecture seule

`C:\Users\hamdi\Desktop\db5021729016_hosting-data_io.sql`, table `career_offers` **uniquement** (et `audit_logs` n’est pas nécessaire). Mêmes interdits qu’au prompt 35 : le dump n’entre ni dans le dépôt ni dans la base, aucune donnée personnelle (`career_applications` en particulier) n’est lue ni recopiée.

## Les sept offres

`developpeur-full-stack-java-angular`, `developpeur-senior-php-symfony`, `chef-de-projet-digital`, `commercial-b2b-solutions-digitales`, `teleconseiller-relation-client`, `designer-ui-ux-product`, `data-engineer-ia-automatisation`.

Toutes sont `published`. Si ton inventaire diffère, arrête-toi.

## Correspondance

| Production | Nouveau site |
|---|---|
| `slug`, `reference`, `skills`, `is_featured` | mêmes champs (`skills` : 450 caractères au plus) |
| `published_at` | à 12:00 heure de Paris, en UTC ; publié ; `ever_published = 1` |
| `title`, `summary`, `department`, `contract_type`, `location`, `remote_policy`, `work_hours`, `salary`, `experience` | traduction `fr` |
| `description` | `description_html`, assainie comme le fait le dashboard |
| `missions_json`, `profile_json`, `benefits_json` | mêmes champs |
| `meta_title` | `seo_title` |
| `translations_json` (`en`, `it`) | traductions `en` et `it`, champ par champ ; rien d’inventé |

## Pièges à vérifier

- **Horaires** : la production écrit « 35h / semaine » et la page ajoute « par semaine » quand ces mots manquent. Évite « 35h / semaine par semaine » : enregistre « 35 h » (espace insécable), dans les trois langues selon leur formule, et vérifie le rendu.
- **Lieu** : « Paris (75008) » doit bien s’afficher sur `/carrieres`, la page de l’offre et dans les données structurées `JobPosting`.
- **Montants, unités et pourcentages** : espace insécable (`U+00A0`) avant `h`, `%`, `€`.
- **« Commissions déplafonnées »** (offre commerciale, trois langues) : c’est la rémunération du salarié, pas une commission sur notre offre. Conserve-le tel quel.
- **Avantages** : reprends ceux de la production, pas ceux des maquettes.
- Compare le texte avant et après, dans les trois langues : aucune phrase ne doit manquer.

## Comment faire

1. Écris le contenu extrait dans `data/offres-prod/<slug>.json` (versionné).
2. Crée la commande `app:import:job-offers` dans `src/Career/Command/`, sur le modèle d’`app:import:articles` : transaction, repositories du module, idempotente.
3. Les sept slugs peuvent déjà exister (`app:seed:job-offers`) : mets-les à jour. Une offre **modifiée depuis le dashboard** ne doit jamais être écrasée : si son contenu diffère et que sa `version` est supérieure à 1, signale-la et passe à la suivante. Si `version` ne permet pas de le savoir avec certitude, arrête-toi et demande.
4. Sauvegarde les tables `job_offer` et `job_offer_translation` hors du dépôt avant le premier lancement.
5. Ajoute la commande à `docs/MISE-EN-LIGNE.md`, après `app:seed:job-offers`, à lancer **uniquement à la première mise en ligne**.
6. Les docblocks ont un `@param` par ligne.

## Vérifications à rapporter

- `/carrieres` affiche les sept offres, filtres et compteur compris.
- Chaque `/carrieres/{slug}` répond 200, sans défilement horizontal à 375 px, formulaire de candidature présent.
- Le second lancement de la commande annonce « inchangé » partout.
- PHPStan sans erreur, PHPUnit vert.

## Commit

`feat(carrieres): reprend les offres en ligne de la production`. Aucun push, aucune fusion.
