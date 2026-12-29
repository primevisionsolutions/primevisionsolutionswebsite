# Prompt 03. Dashboard : accueil, demandes, candidatures, newsletter

## Objectif

Suivre ce qui arrive du site. Les entités créées ici serviront aux formulaires publics.

## Maquette

`reference/maquettes/01-dashboard/`, captures `ordinateur-accueil`, `ordinateur-demandes`, `ordinateur-candidatures`, `telephone-accueil`, `telephone-demandes`.
Logique : `comportement.js`. Énumérations `SQ` (demandes), `SC` (candidatures), `TC` (couleurs). Les listes `Q`, `C` et `D` sont des **données d’exemple** : elles ne vont ni dans le code, ni en base.

## Comportement exact

**Accueil**
- Phrase d’ouverture : accords et cas « Tout est à jour. Aucune réponse en attente. » de `h_txt`.
- « À traiter » : six lignes au plus, statuts Nouvelle, En cours, À appeler. Les nouvelles d’abord, puis les plus récentes.
- « Demandes reçues » : huit semaines glissantes, indésirables exclues. Au survol ou au focus d’une barre, le nombre et la légende changent.
- « Où en sont vos demandes » : cinq statuts, chacun ouvre la liste filtrée.
- « En ligne aujourd’hui » : articles, réalisations, offres publiés et abonnés confirmés. Les compteurs sans module répondent zéro jusqu’au prompt 04.
- « État du site » : quatre contrôles **réels** : Turnstile configuré, coordonnées remplies, double authentification du compte, équipe et logos.

**Demandes et candidatures**
- Filtres par statut avec nombre, recherche sur le nom, l’entreprise, l’e-mail, le service et le message. Filtre et recherche dans l’adresse de la page.
- Sur ordinateur : liste et détail côte à côte. Sur téléphone : l’un puis l’autre, avec « Retour à la liste ».
- Changer un statut l’enregistre aussitôt. « Enregistrer la note » enregistre la note interne. Sans JavaScript, un bouton envoie le formulaire.
- 50 lignes par page. Pagination : si la maquette ne la montre pas, demande.
- « Exporter en CSV » : lignes filtrées, UTF-8 avec BOM, séparateur `;`. Une cellule qui commence par `=`, `+`, `-`, `@`, tabulation ou retour chariot est précédée d’une apostrophe.
- « Ouvrir le CV » : téléchargement contrôlé et journalisé.

**Newsletter**
- Modèle `liste` : adresse, source, date, état. « Désinscrire » et « Réinscrire ». Une réinscription renvoie un e-mail de confirmation : elle ne confirme pas à la place de la personne.

## Fichiers, dans l’ordre

1. `src/Lead/Enum/LeadStatus.php`
2. `src/Lead/Entity/Lead.php`, `src/Lead/Repository/LeadRepository.php`
3. `src/Lead/Service/LeadRecorder.php`, `LeadMailer.php` : enregistrement puis e-mail.
4. `config/content/emails.php`, `templates/email/layout.html.php`, `lead_notification.html.php`, `lead_notification.txt.php`. Ces e-mails n’ont pas de maquette : texte simple, sans décor.
5. `src/Career/Enum/ApplicationStatus.php`, `src/Career/Entity/JobApplication.php`, `src/Career/Repository/JobApplicationRepository.php`
6. `src/Career/Contract/CvStorageInterface.php`, `src/Career/Service/CvStorage.php`
7. `src/Newsletter/Enum/SubscriberStatus.php`, `src/Newsletter/Entity/NewsletterSubscriber.php`, `src/Newsletter/Repository/NewsletterSubscriberRepository.php`
8. `src/Shared/Export/CsvExporter.php`
9. `src/Dashboard/Dto/` puis `src/Dashboard/Service/ActivityOverview.php`, `SiteHealth.php`
10. `src/Dashboard/Controller/Admin/HomeController.php`, `templates/admin/home.html.php`
11. `src/Lead/Controller/Admin/LeadController.php`, `templates/admin/follow-up/index.html.php`, `_list.html.php`, `_detail.html.php` : partagés avec les candidatures.
12. `src/Career/Controller/Admin/JobApplicationController.php`
13. `src/Newsletter/Controller/Admin/SubscriberController.php`, `templates/admin/newsletter/index.html.php`
14. `public/assets/js/admin/weekly-chart.js`, `public/assets/js/admin/follow-up.js`
15. Une migration.

## Adresses

`/admin`, `/admin/demandes`, `/admin/demandes/export`, `/admin/demandes/{id}`, `/admin/candidatures`, `/admin/candidatures/{id}`, `/admin/candidatures/{id}/cv`, `/admin/newsletter`.

## Commit

`feat(dashboard): ajoute l’accueil, les demandes, les candidatures et la newsletter`

## Interdits

- Aucun test, aucune commande de contrôle, aucun navigateur.
- Aucun texte, chiffre, écran, champ ou effet absent des sources citées.
- Aucun fichier hors de la liste. Si un autre semble nécessaire, demande.

## Fin

Mets à jour `docs/SUIVI.md` (état « à relire »), fais le commit, rends le rapport prévu dans `AGENTS.md`, puis **arrête-toi**.
