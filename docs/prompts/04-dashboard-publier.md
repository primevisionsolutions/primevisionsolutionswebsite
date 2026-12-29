# Prompt 04. Dashboard : publier

## Objectif

Gérer articles, réalisations, pages ajoutées, offres d’emploi, équipe et logos. Les entités créées ici alimentent les pages publiques.

## Maquette

`reference/maquettes/01-dashboard/`, captures `ordinateur-articles`, `ordinateur-editeur`, `telephone-articles`, `telephone-editeur`. Deux modèles seulement : la **liste** et l’**éditeur**. Colonnes, titres, aides et boutons de chaque rubrique : constante `D` de `comportement.js`, champs `t`, `a`, `i`, `h`, `v`. Les lignes `r` sont des exemples.

Les champs que la maquette ne montre pas suivent la proposition P1 de `QUESTIONS.md`.

## À lire

Pour savoir quels champs prévoir : `structure.html` de `15-realisation-restopilot` et de `15-realisation-b`, `-c`, `-d`, de `17-article-a`, `-b`, `-c`, de `19-offre-a`, `-b`, `-c`. Règles actuelles : `reference/site-actuel/public/admin/articles.php`, `realisations.php`, `careers.php`, `pages.php`.

## Entités et champs

**Article** : `slug`, `topic` (les neuf sujets du filtre de `16-blog`), `status`, `publishedAt`, `coverMedia`, `author` facultatif, `serviceCode`, `isIndexable`, `relatedArticles` (3 au plus).
Traduction : `title`, `summary`, `body` (blocs), `seoTitle`.
`readingMinutes` : calculé, 200 mots par minute, au moins 1.

**Blocs d’un article**, relevés dans les trois exemples : titre 2, titre 3, paragraphe, liste, encadré « Notre conseil », liste de termes et d’explications, tableau, questions et réponses. Si un exemple contient un autre bloc, demande. Stockage JSON : liste de `{type, data}`, contrôlée par une classe par type.

**Project** : `slug`, `serviceCode`, `kind` (`prototype` ou `client`), `year`, `sector`, `duration`, `technologies`, `status`, `position`, `isIndexable`, `demoKey` facultatif (démonstration dessinée en code, voir prompt 19), `gallery` d’images, `relatedProjects`, `relatedArticles`.
Traduction : `name`, `title`, `summary`, `context`, `approach` et ses points, `solution` en blocs titre et texte, `contents`, `disclaimer`.

**JobOffer** : champs de `career_offers`, `reference/site-actuel/database/careers.sql`, avec une table de traduction.

**CustomPage** : `slug`, `status`, `isIndexable` ; traduction `title`, `summary`, `body`. Un `slug` déjà pris par une page du site est refusé. Les pages principales apparaissent dans la liste et ouvrent « Textes et prix ».

**TeamMember** : `slug`, photo, position, visible ; traduction `role`, `bio`. **ClientLogo** : nom, lien, logo, position, visible.

## Règles

- Statuts : Brouillon, Programmé, Publié. « Programmé » : publié avec une date future. Le filtre public compare la date, aucune tâche planifiée.
- Une offre a trois états : publiée, brouillon, fermée. Fermée, elle n’accepte plus de candidature.
- « Publier », « Enregistrer », « Remettre en brouillon », « Supprimer » avec confirmation. « Supprimer » est réservé à `AccountRole::Admin`.
- Onglets Français, Anglais, Italien, avec la mention « Traduction à écrire… » de la maquette.
- Aperçu Google et conseils de longueur : seuils de `e_gn` (60, 155, 50).
- 20 versions gardées par article. Aucun écran de restauration dans la maquette : enregistre-les, sans plus.
- Changer l’adresse d’un contenu publié crée une redirection 301.
- Une modification simultanée par deux comptes est détectée (colonne `version`, comparée dans le `UPDATE`) et signalée, sans écraser.
- Éditeur : la maquette utilise `document.execCommand`. Reprends le même aspect et les mêmes quatre boutons. Le serveur nettoie toujours le HTML.

## Fichiers, dans l’ordre

1. `src/Shared/Enum/PublicationStatus.php`
2. `src/Seo/Entity/Redirect.php`, `src/Seo/Repository/RedirectRepository.php`, `src/Seo/Contract/RedirectRecorderInterface.php`, `src/Seo/Service/RedirectRecorder.php`
3. `src/Blog/` : `Enum/ArticleTopic.php`, `Entity/`, `Repository/`, `Block/` (une classe par type), `Service/ArticleManager.php`, `Service/ReadingTime.php`, `Dto/`, `Form/`, `Controller/Admin/ArticleController.php`
4. `templates/admin/publish/list.html.php`, `editor.html.php`, `_publication.html.php`, `_google.html.php`, `_languages.html.php` : partagés par toutes les rubriques.
5. `public/assets/js/admin/rich-editor.js`, `google-preview.js`, `list-filter.js`, `media-picker.js`, `sortable.js`
6. `src/Media/Controller/Admin/MediaController.php` : envoi d’une image, texte alternatif obligatoire.
7. `src/Portfolio/`, mêmes sous-dossiers que `Blog`
8. `src/Career/` : `Entity/JobOffer.php`, `JobOfferTranslation.php`, `Repository/`, `Service/JobOfferManager.php`, `Dto/`, `Form/`, `Controller/Admin/JobOfferController.php`
9. `src/Page/` : `Entity/CustomPage.php` et sa traduction, `Repository/`, `Service/`, `Form/`, `Controller/Admin/CustomPageController.php`
10. `src/Team/`, `src/ClientLogo/` : même découpage.
11. Une migration.
12. Compteurs de l’accueil du dashboard branchés sur ces modules, par des interfaces de `Contract/`.

## Commits

Un par rubrique : `feat(dashboard): ajoute la gestion des articles`, puis `des réalisations`, `des offres d’emploi`, `des pages`, `de l’équipe et des logos`.

## Interdits

- Aucun test, aucune commande de contrôle, aucun navigateur.
- Aucun texte, chiffre, écran, champ ou effet absent des sources citées.
- Aucun fichier hors de la liste. Si un autre semble nécessaire, demande.

## Fin

Mets à jour `docs/SUIVI.md` (état « à relire »), fais le commit, rends le rapport prévu dans `AGENTS.md`, puis **arrête-toi**.
