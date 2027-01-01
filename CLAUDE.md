# Refonte Prime Vision Solutions

Refonte complète, technique et graphique, du site de l'entreprise.

## Sources

- Site actuel : https://primevisionsolutions.fr/
- Dépôt du site actuel : https://github.com/primevisionsolutions/primevisionsolutionswebsite
- Nouveau design et nouvelle identité graphique : `design-elements/`

## Périmètre

À conserver du site actuel, et rien d'autre :

- les liens (URL) des pages ;
- les fonctionnalités présentes sur le site.

À refaire entièrement :

- tout le contenu ;
- le design, selon la nouvelle identité graphique ;
- les images.

## Exigences techniques

- PHP 8.5
- Bonnes pratiques du développement et principes SOLID
- Architecture solide et extensible
- Code bien documenté
- Site sécurisé

## État

- Brief enregistré le 2026-12-28.
- Page d'accueil validée le 2026-12-29 : version 15 de la maquette,
  https://claude.ai/artifact/Mj39GzwqxTLNTXffiTqvho. Elle sert de référence
  graphique pour les autres pages.
- Page de service « Création de site web » : maquette validée le
  2026-12-29, dans le même canevas que l’accueil (page « Page de service ») ;
  modèle des autres services. Images 28, 29, 30, 33 et 34 encore à remplacer
  (`images-ia/SUIVI.md`).
- Page générale `/services` : maquette validée le 2026-12-29, dans le même canevas
  (page « Page Services »).
- Page de service « Boutique en ligne » : maquette validée le 2026-12-29, dans le même
  canevas (page « Page Boutique en ligne »).
- Page de service « Application sur mesure » : maquette validée le 2026-12-29, dans le même
  canevas (page « Page Application sur mesure »).
- Page de service « Application mobile » : maquette validée le 2026-12-29, dans le même
  canevas (page « Page Application mobile »).
- Page de service « Design UI/UX » : maquette validée le 2026-12-29, dans le même
  canevas (page « Page Design UI/UX »).
- Page de service « Assistant IA et automatisation » : maquette validée le
  2026-12-29, dans le même canevas (page « Page Assistant IA »).
- Page de service « Analyse de données » : maquette validée le 2026-12-29, dans le même
  canevas (page « Page Analyse de données »).
- Page de service « Maintenance » : maquette validée le 2026-12-29, dans le même
  canevas (page « Page Maintenance »).
- Offre : solutions clés en main et forfaits de suivi mensuels, jamais de texte sur
  des commissions.
- Ne jamais réutiliser une image déjà présente ailleurs sur le site.
- La grande image principale d’une page montre l’agence web au travail, jamais
  l’exemple d’un client ou d’un métier précis.
- Autres pages, une par une, dans cet ordre fixé par l'utilisateur le 2026-12-29 :
  1. audit ; 2. simulateurs de budget ; 3. configurateurs de styles ; 4. réalisations ;
  5. une réalisation ; 6. tarifs ; 7. blog ; 8. un article ; 9. carrières ;
  10. une offre d'emploi ; 11. contact et devis ; 12. dashboard du site.
- Page « Audit gratuit » (`/audit-gratuit`) : maquette validée le 2026-12-29, dans le même
  canevas (page « Page Audit gratuit »).
- Pages « Simulateur de budget » (`/simulateur`) et « Simulateur mobile »
  (`/simulateur-mobile`) : maquettes validées le 2026-12-29, dans le même canevas.
- Page « Configurateur de style » (`/configurateur-style`) : maquette validée le 2026-12-29
  (six questions en images, puis le site), dans le même canevas.
- Page « Réalisations » (`/realisations`) : maquette validée le 2026-12-29, dans le même
  canevas.
- Page d'une réalisation (`/realisations/…`) : la page propre à Restopilot est refusée.
  Demande de l'utilisateur : un seul modèle générique pour toutes les réalisations.
  Modèle validé le 2026-12-29 et appliqué aux quatre projets, dans le même canevas ;
  aucune image à générer.
- Même principe pour les articles du blog : un seul modèle générique (étape 8).
- Page « Tarifs » (`/tarifs`) : maquette validée le 2026-12-29, dans le même
  canevas. Formules identiques à celles des pages de service.
- Page « Blog » (`/blog`) : maquette validée le 2026-12-29, image 65, dans le même
  canevas. Aucune vignette à générer : chaque article apporte sa propre image.
- Page d'un article (`/blog/…`) : un seul modèle générique, validé le 2026-12-29 et
  appliqué à trois articles, dans le même canevas. L'image vient de l'article.
- Page « Carrières » (`/carrieres`) : maquette validée le 2026-12-29, image 69, dans le même
  canevas. Sept postes, repris du site actuel.
- Page d'une offre d'emploi (`/carrieres/…`) : un seul modèle générique, validé le 2026-12-29 et
  appliqué à trois postes, dans le même canevas ; aucune image à générer.
- Page « Contact et devis » (`/contact`) : maquette validée le 2026-12-29, image 70, dans le
  même canevas.
- Dashboard du site (`/admin/`) : maquette validée le 2026-12-29, dans le même
  canevas. Cinq modèles d'écran pour les rubriques du dashboard actuel ; aucune image.
- Double authentification du dashboard (code à six chiffres, activation, désactivation,
  réinitialisation d’un collègue) : maquette validée le 2026-12-29, dans le même canevas, page
  « Dashboard ». Le code est demandé sur un second écran ; l’ancien champ de la page de connexion
  est retiré.
- Les douze étapes de maquette sont terminées (2026-12-29).
- Page « L’agence » (`/about`) : maquette validée le 2027-01-01 (deuxième version, sans aucune partie
  sur les membres), image 71, dans le même canevas. page PHP
  développée et fusionnée dans `develop` le 2027-01-01.
- Pages restantes sans maquette : l’utilisateur a décidé le 2027-01-01 de les faire directement en PHP, en
  pages simples. Mentions légales, confidentialité, erreurs, newsletter, pages ajoutées et cookies :
  validées et fusionnées dans `develop` le 2027-01-01 (`13d102a`). `/demo-ia` : validée et fusionnée dans
  `develop` le 2027-01-01 (`b20f941`). `/equipe/…` : non faite, l’entreprise n’a pas d’équipe pour le moment.
- Identité légale : SIREN 130 493 570. Ne jamais reprendre le SIRET ni la TVA de l’ancien site, faux.
- Plan technique et prompts rédigés le 2026-12-29, à la demande de l'utilisateur, dans
  `docs/` et `AGENTS.md`. PHP natif sans
  framework (décision de l'utilisateur, 2026-12-29), 33 prompts dans
  `docs/prompts/`, avancement dans `docs/SUIVI.md`, points ouverts dans `docs/QUESTIONS.md`.
- Méthode fixée par l'utilisateur : un agent développe page par page et fichier par fichier,
  le dashboard d'abord, puis l'accueil ; un commit par page finie ; aucun test avant la fin ;
  il s'arrête et demande au moindre doute ; rapport honnête ; maquettes et animations
  respectées à 100 % ; tous les textes modifiables depuis le dashboard ; chatbot IA après.
- Polices : l'utilisateur autorise l'agent à télécharger Outfit, Manrope, Playfair Display,
  Space Grotesk et Nunito (2026-12-29). Base : SQL compatible MySQL 8 et MariaDB.
- `reference/` : maquettes exportées et ancien code, lecture seule, hors Git.
- Développement PHP : commencé le 2026-12-29 par un autre agent, avancement dans `docs/SUIVI.md`.
