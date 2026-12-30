# Prompt 05. Dashboard : textes et prix, services, langues, coordonnées, sécurité

## Objectif

Rendre tout le site modifiable. C’est la demande principale du client pour le dashboard.

## Maquette

`reference/maquettes/01-dashboard/`, capture `ordinateur-coordonnees` et sections « Liens entre pages » et « Sécurité » de `structure.html`. Listes « Textes et prix », « Services et tarifs », « Langues » : constantes `D.txt`, `D.cat`, `D.lan`. Éditeur : proposition P1 de `QUESTIONS.md`.

Page « Sécurité » : `reference/maquettes/01b-double-authentification/`, avec sa `FICHE.md` et ses captures. Elle remplace la section « Sécurité » de `01-dashboard`.

## Écran « Textes et prix »

- Liste : une ligne par fichier de `config/content/`, avec la page, le résumé de contenu et les langues. Ajoute « Commun au site », « Formulaires » et « E-mails ».
- Édition : construite **à partir du schéma**. Une section du schéma donne un bloc de champs avec son libellé. Aucun champ n’est écrit à la main dans un gabarit.
- Chaque type de `FieldType` a un champ : texte, texte long, texte riche, image avec texte alternatif, lien, nombre, option, choix, liste que l’on peut ajouter, retirer et ordonner.
- Onglets de langue. En anglais et en italien, le texte français s’affiche en aide sous le champ.
- Longueur maximale affichée et contrôlée par le serveur.
- « Revenir au texte d’origine » par champ : efface la valeur enregistrée.
- Un repère `[prix:…]` ou `[contact:…]` inconnu bloque l’enregistrement avec un message précis.
- Enregistrement journalisé avec les clés modifiées, sans les textes. Effet immédiat sur le site.

## Écran « Services et tarifs »

Pour chaque formule : prix HT entier positif, délai, accroche, avantages, mise en avant. Le prix de départ du service est le plus petit prix de ses formules. Si le minimum d’un palier du simulateur dépasse son maximum après un changement, un avertissement le dit.

## Autres écrans

- **Langues** : visible, dans Google. La langue par défaut ne peut pas être masquée. L’ajout d’une langue suit la norme ISO 639-1.
- **Coordonnées** : champs de la maquette, clés de `SettingKey`. Adresses web en `https`.
- **Liens entre pages** : quatre interrupteurs. Le bloc des logos reste masqué tant qu’aucun logo n’existe.
- **Sécurité** : mot de passe actuel exigé, 12 caractères au moins, confirmation, autres sessions fermées. Voir la section suivante pour la double authentification.

## Double authentification, dans « Sécurité »

- L’interrupteur ouvre un panneau. Il ne change d’état qu’après l’enregistrement par le serveur. Un second appui ferme le panneau.
- **Activation** : clé et QR code créés sur le serveur, jamais envoyés à un service externe. La clé en attente reste dans la session et n’est enregistrée, chiffrée, qu’après un code correct. Ce premier code compte comme déjà utilisé. Émetteur : « Prime Vision Solutions », compte : l’adresse e-mail.
- « Ouvrir l’application sur ce téléphone » est un lien `otpauth://` vers la même clé, visible sous 861 px de large.
- **Désactivation** : mot de passe actuel et code. Un seul message d’erreur : « Mot de passe ou code incorrect. »
- **Réinitialisation** : bloc « Téléphone perdu dans l’équipe », pour le rôle administrateur seulement, affichage et route. Il liste les autres comptes, jamais le sien. Le mot de passe de l’administrateur est exigé. La clé du collègue est effacée.
- Ces trois actions sont journalisées, sans clé, mot de passe ni code. Leurs échecs comptent dans `LoginLimiter`.
- Pages concernées : réponse avec `Cache-Control: no-store`, car elles montrent la clé.

## Fichiers, dans l’ordre

1. `src/Content/Dto/SectionInput.php`
2. `src/Content/Form/FieldFormMapper.php`, `ContentSectionForm.php`, `ContentListForm.php`
3. `src/Content/Controller/Admin/ContentController.php`
4. `templates/admin/content/index.html.php`, `edit.html.php`, `_field.html.php`
5. `public/assets/js/admin/content-list.js`
6. `src/Catalog/Dto/PlanInput.php`, `Form/PlanForm.php`, `Service/CatalogManager.php`, `Controller/Admin/CatalogController.php`, `templates/admin/catalog/`
7. `src/Localization/Form/LocaleForm.php`, `Service/LocaleManager.php`, `Controller/Admin/LocaleController.php`, `templates/admin/locale/`
8. `src/Settings/Form/ContactDetailsForm.php`, `Controller/Admin/ContactDetailsController.php`, `LinksController.php`, `templates/admin/settings/`
9. `src/Account/Dto/PasswordChange.php`, `Form/PasswordChangeForm.php`, `Service/PasswordChanger.php`, `Service/TwoFactorManager.php`, `Controller/Admin/SecurityController.php`, `templates/admin/security/`, `public/assets/js/admin/two-factor.js` (panneaux, copie de la clé)
10. `config/content/commun.php`, `formulaires.php` : textes de l’en-tête, du pied de page et de `05-REGLES-METIER.md`.

## Adresses

`/admin/textes`, `/admin/textes/{page}`, `/admin/services`, `/admin/langues`, `/admin/coordonnees`, `/admin/liens`, `/admin/securite`.

## Commits

`feat(dashboard): rend les textes du site modifiables`, puis `feat(dashboard): ajoute les services, les langues et les réglages`.

## Interdits

- Aucun test, aucune commande de contrôle, aucun navigateur.
- Aucun texte, chiffre, écran, champ ou effet absent des sources citées.
- Aucun fichier hors de la liste. Si un autre semble nécessaire, demande.

## Fin

Mets à jour `docs/SUIVI.md` (état « à relire »), fais le commit, rends le rapport prévu dans `AGENTS.md`, puis **arrête-toi**.
