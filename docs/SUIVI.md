# Suivi du développement

États : à faire, en cours, à relire, validé, bloqué.

| N° | Prompt | État | Commit | Remarque |
|---|---|---|---|---|
| 00 | Socle : installation et architecture | validé | `285fd54` |  |
| 01 | Socle : contenus, réglages, langues, médias | validé | `ed013ef` |  |
| 02 | Dashboard : connexion, comptes et navigation | validé | `e3eeace` |  |
| 03 | Dashboard : accueil, demandes, candidatures, newsletter | validé | `9949b30` |  |
| 04 | Dashboard : articles, réalisations, pages, offres, équipe, logos | validé | `137b0cc` |  |
| 05 | Dashboard : textes et prix, services, langues, coordonnées, sécurité | validé | `61c5c8f` | les pages publiques devront reprendre le français champ par champ pour les traductions partielles de formules |
| 06 | Page d’accueil | validé | `204dcb3` | Lot 1 et Lot 2 validés |
| 07 | Page Services | validé | `3d3692f` |  |
| 08 | Service : création de site web | validé | `74dc00f` |  |
| 09 | Service : boutique en ligne | validé | `0208c7a` |  |
| 10 | Service : application sur mesure | validé | `aab2fa4` |  |
| 11 | Service : application mobile | validé | `a5d3bac` |  |
| 12 | Service : design UI/UX | validé | `1dbc30b` |  |
| 13 | Service : assistant IA et automatisation | validé | `dea56cb` |  |
| 14 | Service : analyse de données | validé | `7d2efba` |  |
| 15 | Service : maintenance | validé | `9545afc` |  |
| 16 | Page Tarifs | validé | `a78952f` |  |
| 17 | Page Contact et devis | validé | `fe73cb8` |  |
| 18 | Page Réalisations | validé | `03c3006` |  |
| 19 | Modèle d’une réalisation | validé | `0dacc37` | liens des articles des 4 réalisations : validés (`12c5402`) |
| 20 | Page Blog | validé | `33d1aee` | lancer `app:seed:articles` en local ; `/blog/{slug}` attendu au prompt 21 |
| 21 | Modèle d’un article | validé | `415e775` | liens des 4 réalisations : validés (`12c5402`) |
| 22 | Page Carrières | validé | `f0ed60c` | lancer `app:seed:job-offers` en local ; `/carrieres/{slug}` attendu au prompt 23 ; avantages à confirmer (C1) |
| 23 | Modèle d’une offre d’emploi | validé | `bfdeaa0` | vérifier `upload_max_filesize = 8M`, `post_max_size = 10M` (`public/.user.ini`) et l’extension `zip` en local et chez IONOS |
| 24 | Page Audit gratuit | validé | `485c949` | avant mise en ligne (IONOS) : créer `AUDIT_SIGNING_KEY`, vérifier les connexions sortantes sur les ports 80 et 443 et `max_execution_time ≥ 30 s` |
| 25 | Page Simulateur de budget | validé | `a5af772` | `PdfRenderer` partagé avec `AuditPdf` |
| 26 | Page Simulateur mobile | validé | `edb749d` | `/atelier-lead` prêt pour les prompts 27 et 29 (`WorkshopSourceInterface`) |
| 27 | Page Configurateur de style | validé | `e9f366a` | `style_config` branché sur `/atelier-lead` ; photos de 4 pages rendues modifiables |
| 28 | Référencement et redirections | validé | `3e210e7` | à confirmer : image de partage, date de `security.txt`, petites icônes (C12 à C14) |
| 29 | Pages en attente de maquette | validé | | `/about` : validé (`0882ba2`) ; mentions légales, confidentialité, erreurs, newsletter, pages ajoutées et cookies : validés (`13d102a`) ; `/demo-ia` : validée (`b20f941`) ; `/equipe/{slug}` : non faite, pas d’équipe pour le moment (décision du 2027-01-01) |
| 30 | Tests et corrections | à relire | `73f8b32` | tests fusionnés dans `develop` le 2027-01-02 : 448 tests, couverture des lignes PHP de `src/` à 100 % (JavaScript non mesuré) |
| 31 | Reprise des données et mise en ligne | validé | | `app:export:production` (copie locale nettoyée + liste `public/media/`), `app:import:legacy` (lecture seule, à blanc/`--execute`, CV + jetons newsletter hachés), `.github/workflows/deploy.yml` (manuel SFTP), `docs/MISE-EN-LIGNE.md` complété (0–9) ; 484 tests (8 150 assertions), PHPStan sans erreur ; workflow corrigé (`f743a7b`) et fusionné dans `develop` le 2027-01-02. Envoi réel et reprise sur les vraies données non essayés |
| 32 | Chatbot IA | à relire | `73f8b32` | lots 1 à 3 fusionnés dans `develop` le 2027-01-02, pas encore validés ni mis en service ; créer `AI_ENCRYPTION_KEY` (64 caractères hexadécimaux) dans `.env.local` puis en production |
| 33 | Corrections avant la mise en ligne | validé | `aca8f11` | 448 tests, PHPStan sans erreur, 9 redirections 301 vérifiées |
| 34 | Chatbot : une vraie conversation | validé | `31d8144` | Conversation naturelle et suivie, mots ignorés, détail des totaux et boutons |
| 35 | Reprendre les articles en ligne de la production | validé | `9f06315` | 10 articles (FR/EN/IT), commande `app:import:articles` (usage unique à la 1re mise en ligne) ; 457 tests, PHPStan sans erreur |
| 36 | Reprendre les offres d’emploi en ligne de la production | validé | `6b81d91` | 7 offres (FR/EN/IT), commande `app:import:job-offers` (usage unique à la 1re mise en ligne) ; 460 tests, PHPStan sans erreur |
| 37 | Le site en français et en anglais | validé | `eb40540` | 32 fichiers `config/content/en/`, glossaire, `app:import:english-data`, compétences d’offres traduisibles (migration 0013), chatbot/e-mails/PDF EN ; 469 tests, PHPStan sans erreur |
| 38 | Référencement et poids | validé | `5cb3668` | 8 lots + 2 retouches (`accueil.ouverture.sous_titre`, `tarifs.ouverture.introduction`) : titres/descriptions FR/EN, expressions lot 2 + surtitre `h1` accueil, `og:image` + `og-defaut.png` (C12 résolu), JSON-LD enrichi, WebP optimisés (`10,03 Mo → 5,99 Mo`, 57 variantes 800 px, 0 > 250 Ko, accueil mobile 885 Ko), cache `/media/` et `/assets/`, redirections 301 anciennes images, alerte `APP_URL` prod ; 474 tests (7 816 assertions), PHPStan sans erreur |
| 39 | Ancres des articles et expressions recherchées | validé | `818a276` | Suite des exports Search Console : ancres tirées des titres (comme l’ancien site), « audit de site web gratuit », « application métier », « chatbot IA pour PME », « business intelligence pour PME » ; fait sans prompt ; 485 tests, PHPStan sans erreur |
