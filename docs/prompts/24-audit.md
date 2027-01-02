# Prompt 24. Page Audit gratuit

Adresse : `/audit-gratuit`. Branche : `feature/24-audit`.

## Objectif

Analyser un site et rendre une note sur 100. C’est la page la plus sensible pour la sécurité.

## À lire

- `AGENTS.md` et les documents `docs/02` à `docs/05`
- `reference/maquettes/20-audit/` : `FICHE.md`, `structure.html`, `propre.css`, `comportement.js`, `textes.json`, puis les captures
- `docs/05-REGLES-METIER.md`, « Audit »
- `reference/site-actuel/src/Cms/site-audit.php`, en entier, pour la méthode seulement
- `reference/site-actuel/pages/audit-run.php`, `audit-lead.php`, `audit-pdf.php`, `src/Cms/pdf-audit.php`

## Fichiers, dans l’ordre

Termine chaque fichier avant de passer au suivant.

1. `config/content/audit.php` : page, noms des 24 points, valeurs, conseils
2. `public/assets/images/audit/`
3. `src/SiteAudit/Http/PublicAddressGuard.php`, `SafeHttpFetcher.php`
4. `src/SiteAudit/Check/` : **un fichier par point**, 24 fichiers, dans l’ordre de `PT`
5. `src/SiteAudit/Dto/AuditReport.php`
6. `src/SiteAudit/Service/SiteAuditor.php`, `ReportSigner.php`, `ReportCache.php`
7. `src/SiteAudit/Service/AuditPdf.php`, `templates/pdf/audit.html.php`
8. `src/SiteAudit/Dto/AuditLeadInput.php`
9. `src/SiteAudit/Controller/Site/AuditPageController.php`, `AuditRunController.php`, `AuditLeadController.php`, `AuditPdfController.php`
10. `templates/site/pages/audit/index.html.php`, puis un fichier par section
11. `public/assets/styles/pages/audit.css`
12. `public/assets/js/modules/site-audit.js`, `audit-report.js`

## Sections à reproduire

Les textes exacts sont dans `textes.json`. Les noms entre accents graves après une flèche sont ceux des fonctions de `comportement.js`.

### 1. Votre site, noté sur 100

- classes : `ou25`
- textes relevés : 16 (`textes.json`, entrée 0)
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran
- apparition (`data-v`) : `t`
- interactions :
  - `form` submit → `m5go` : « Adresse de votre site Lancer l’audit »
  - `button` click → `m5a` : « Un site vitrine »
  - `button` click → `m5b` : « Une boutique »
  - `button` click → `fige` : « … »

### 2. Corrigez, la note monte

- classes : `r25` ; ancre `#rapport`
- textes relevés : 48 (`textes.json`, entrée 1)
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran
- apparition (`data-v`) : `t`
- interactions :
  - `button` click → `m5xa` : « Site vitrine »
  - `button` click → `m5xb` : « Boutique »
  - `button` click → `m5jj` : « Revenir au départ »
  - `button` click → `m5o0` : « Priorités … »
  - `button` click → `m5o1` : « Vitesse … »
  - `button` click → `m5o2` : « Google … »
  - `button` click → `m5o3` : « Sécurité … »
  - `button` click → `m5o4` : « Téléphone … »
  - `button` click → `m5o5` : « Contacts … »
  - `button` click → `m5f0` : « Réponse du serveur Un hébergement adapté et un cache bien ré »
  - `button` click → `m5f1` : « Compression des textes Les fichiers voyagent plus légers. {{ »
  - `button` click → `m5f2` : « Poids de la page Le code inutile est retiré. … {{ m »
  - `button` click → `m5f3` : « Mémoire du navigateur La deuxième visite devient presque imm »
  - `button` click → `m5f4` : « Images et scripts Des formats récents, chargés au bon moment »
  - `button` click → `m5f5` : « Titre de la page Il s’affiche en entier dans Google. {{ m5w5 »
  - `button` click → `m5f6` : « Description Une phrase qui donne envie de cliquer. {{ m5w6 } »
  - `button` click → `m5f7` : « Ordre des titres Google comprend mieux le sujet de la page.  »
  - `button` click → `m5f8` : « Adresse et langue Une seule adresse par contenu. …  »
  - `button` click → `m5f9` : « Données structurées Votre fiche s’enrichit dans les résultat »
  - `button` click → `m5f10` : « Plan du site Google connaît toutes vos pages. … {{ »
  - `button` click → `m5f11` : « Connexion sécurisée Le cadenas s’affiche partout. {{ m5w11 } »
  - `button` click → `m5f12` : « Protections du serveur Des réglages qui bloquent les attaque »
  - `button` click → `m5f13` : « Versions masquées On ne renseigne pas les robots malveillant »
  - `button` click → `m5f14` : « Pages légales Mentions légales et confidentialité accessible »
  - `button` click → `m5f15` : « Affichage sur téléphone Rien à agrandir pour lire. {{ m5w15  »
  - `button` click → `m5f16` : « Images décrites Utile aux personnes aveugles, et à Google Im »
  - `button` click → `m5f17` : « Page stable Les boutons ne se déplacent plus sous le doigt.  »
  - `button` click → `m5f18` : « Structure lisible La page se parcourt aussi au clavier. {{ m »
  - `button` click → `m5f19` : « Icône du site On vous retrouve parmi les onglets. {{ m5w19 } »
  - `button` click → `m5f20` : « Demande de contact Un bouton clair, au bon endroit. {{ m5w20 »
  - `button` click → `m5f21` : « Contact en un geste On vous appelle d’un simple appui. {{ m5 »
  - `button` click → `m5f22` : « Accueil hors horaires Une question posée le soir reçoit une  »
  - `button` click → `m5f23` : « Lecture par les IA ChatGPT et Google savent décrire votre of »

### 3. Ce que les autres voient de vous

- classes : `v25`
- textes relevés : 40 (`textes.json`, entrée 2)
- apparition (`data-v`) : `t`

### 4. Ensuite, une personne le relit

- classes : `h25` ; ancre `#relecture`
- textes relevés : 9 (`textes.json`, entrée 3)
- images : `sv52.webp`
- apparition (`data-v`) : `m`, `t`

### 5. Que dit votre note ?

- classes : `p20 p25`
- textes relevés : 8 (`textes.json`, entrée 4)
- images : `sv53.webp`
- apparition (`data-v`) : `m`, `t`

### 6. Vos questions, avant même le premier appel

- classes : `sec fl8`
- textes relevés : 13 (`textes.json`, entrée 5)
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran
- apparition (`data-v`) : `t`
- interactions :
  - `button` click → `x.f` : « … »

### 7. Et après l’audit ?

- classes : `u16`
- textes relevés : 16 (`textes.json`, entrée 6)
- apparition (`data-v`) : `t`

### 8. Faites relire votre rapport.

- classes : `aucune`
- textes relevés : 14 (`textes.json`, entrée 7)
- défilement (`data-p`) : `mi`, progression pendant toute la traversée de l’écran
- apparition (`data-v`) : `t`
- interactions :
  - `form` submit → `envoi` : « Adresse de votre site Votre nom Votre e-mail Entreprise, fac »

## Comportement et données

- **Départ** : exemples « Un site vitrine » et « Une boutique », données `PT`. Ils sont présentés comme des exemples.
- **Analyse réelle** : l’animation de la goutte avance point par point, 150 ms chacun après 700 ms. Elle attend la réponse du serveur sans afficher de faux résultat.
- **Rapport** : six onglets `m5o0` à `m5o5`. « Priorités » montre les six points qui font gagner le plus.
- Toucher un point montre la note une fois corrigé. « Revenir au départ » annule. C’est une simulation, elle le dit.
- Seuils de commentaire : 80 et 55, textes `m5y` et `m5yy`.
- **Erreurs** : adresse invalide, site injoignable, délai dépassé, trop d’analyses. Pour les textes, cherche dans la maquette, puis dans `audit-run.php`. Sinon, demande.
- `/audit-gratuit?url=…` remplit le champ, sans lancer l’analyse.
- Le contenu du site analysé n’est jamais affiché sans échappement. Rien de ce qu’il contient n’est exécuté.
- PDF : reproduis la feuille « Rapport d’audit » de la section « Ce que les autres voient de vous » (nom, date, note, cinq domaines, « À faire en premier »), avec les vraies données. La maquette en montre le début seulement : demande ce que contient la suite.

## Animations

Animations communes, déjà en place : `goutte8`, `lame`, `lame7`, `lettre8`, `nage12`, `orbite11`, `ouvre`, `pose8`, `pousse11`, `quart12`, `saut8`, `saute11`, `signe11`, `tourne11`, `vogue11`, `zoom11`.

Animations propres à cette page. Durées, courbes et délais exacts dans `propre.css` :

- `monte` : `.anim .he .mo i` → `monte .95s cubic-bezier(.2,.8,.2,1) backwards`
- `relais12` : `.li10b a` → `relais12 9s ease-in-out infinite`
- `zoom20` : `.pi20>img` → `zoom20 16s ease-in-out infinite alternate` ; `.ph23>img` → `zoom20 16s ease-in-out infinite alternate`
- `mp24` : `.d4ko .g16` → `mp24 1.1s ease-in-out infinite alternate`
- `wv25` : `.wv25` → `wv25 5s linear infinite`
- `fl25` : `.dg25 .gt25` → `fl25 7s ease-in-out infinite alternate`
- `pu25` : `.d5ur:not(.d5no) .pt25` → `pu25 2.2s ease-in-out infinite` ; `.im25 .g16` → `pu25 3s ease-in-out infinite`
- `ba25` : `.sc25 li u` → `ba25 6s ease-in-out infinite alternate`

## Référencement

- Titre et description : section `referencement` du schéma. La maquette ne les donne pas. Titre : titre principal de la page, suivi de « Prime Vision Solutions ». Description : texte d’introduction de la page, sans ajout.
- Données structurées : `BreadcrumbList`, `WebApplication`, `FAQPage`.
- Un seul `h1`, adresse canonique, fil d’Ariane si la maquette en montre un.

## Interdits

- Aucun test, aucune commande de contrôle, aucun navigateur.
- Aucun texte, chiffre, image, couleur ou effet absent de la maquette.
- Aucun texte visible écrit dans un gabarit, une classe ou un fichier JavaScript.
- Aucun attribut `style` dans un gabarit. Aucune bibliothèque ajoutée.
- Aucun fichier hors de la liste. Si un autre semble nécessaire, demande.

## Avant le commit, relis ton code

- [ ] Toutes les sections sont présentes, dans l’ordre.
- [ ] Chaque texte de `textes.json` et chaque texte des états interactifs a sa clé.
- [ ] Chaque interaction et chaque `@keyframes` de ce prompt existe.
- [ ] Tous les points de rupture de la fiche sont repris.
- [ ] Prix et coordonnées viennent du catalogue et des réglages.
- [ ] Les écarts et les oublis sont écrits dans le rapport.

## Fin

Mets à jour `docs/SUIVI.md` (état « à relire »), fais **un** commit :

`feat(audit): ajoute l’audit gratuit`

Rends le rapport prévu dans `AGENTS.md`, puis **arrête-toi**.
