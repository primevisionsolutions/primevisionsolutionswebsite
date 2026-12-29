# Prompt 02. Dashboard : connexion, comptes et navigation

## Objectif

Ouvrir `/admin` de façon sûre, avec la coque du dashboard : menu, barre du haut, messages, version téléphone.

**Bloquant :** B3 concerne la saisie du code et l’activation de la double authentification : développe leur logique, mais pas leurs écrans.

## Maquette

`reference/maquettes/01-dashboard/` : `FICHE.md`, `structure.html`, `styles.css`, `comportement.js`.
Captures : `ordinateur-connexion`, `ordinateur-accueil` pour la coque, `telephone-accueil`.

## À lire

- `reference/site-actuel/public/admin/login.php`, `security.php`, `users.php` pour les règles.
- RFC 6238 pour les codes à six chiffres, et la documentation de `endroid/qr-code`.

## Règles

- Connexion par e-mail et mot de passe. Message d’erreur unique, qui ne dit pas si le compte existe.
- 5 échecs par IP et 10 par compte en 15 minutes. Turnstile sur le formulaire.
- Session renouvelée à la connexion, 2 heures sans activité, pas de « rester connecté ».
- Double authentification TOTP : 6 chiffres, 30 secondes, SHA-1, une période de tolérance avant et après, comparaison par `hash_equals`, secret chiffré avec `TOTP_ENCRYPTION_KEY`, code refusé s’il a déjà servi, étape valable 5 minutes.
- Rôles : `AccountRole::Editor` pour « Suivre » et « Publier », `AccountRole::Admin` en plus pour « Régler ». « Sécurité » est ouverte à chacun pour son propre compte. Une entrée interdite n’apparaît pas dans le menu, et sa route est refusée.
- Un compte désactivé est déconnecté à la requête suivante.
- Impossible de désactiver ou de rétrograder le dernier administrateur, ou de désactiver son propre compte.
- Connexions, échecs et changements de compte sont journalisés, sans mot de passe ni code.

## Fichiers, dans l’ordre

1. `public/assets/fonts/` : Outfit 400, 500, 600 et Public Sans 400, 600, en WOFF2. Public Sans : `reference/site-actuel/public/assets/fonts/`. Outfit : à télécharger, le client l’a autorisé.
   - Feuille à lire : `https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600&display=swap`, demandée avec l’identité d’un navigateur récent pour obtenir du WOFF2.
   - Télécharger **seulement** les fichiers `fonts.gstatic.com` des blocs `latin` et `latin-ext`. Un même fichier variable peut servir aux trois graisses : une seule copie.
   - Noms : `outfit-latin.woff2`, `outfit-latin-ext.woff2`. Ajouter la licence `OFL.txt` d’Outfit, depuis le dépôt `google/fonts`.
   - Règles `@font-face` dans `tokens.css`, avec les mêmes `unicode-range` et `font-display: swap`. Le site n’appelle jamais Google.
2. `public/assets/styles/tokens.css`
3. `src/Account/AccountModule.php`
4. `src/Account/Entity/Account.php`
5. `src/Account/Repository/AccountRepository.php`
6. `src/Account/Service/SecretCipher.php` : libsodium.
7. `src/Account/Security/PasswordHasher.php`, `LoginLimiter.php`, `TotpGenerator.php`, `TotpReplayGuard.php`, `Authenticator.php` (connexion en deux étapes, déconnexion, changement d’identifiant de session), `CurrentAccount.php`
8. `src/Account/Middleware/AccessMiddleware.php` : compte connecté, actif, rôle suffisant pour la route. Sans connexion : renvoi vers `/admin/connexion`. Rôle insuffisant : 403.
9. `src/Account/Command/CreateAccountCommand.php` : `app:account:create`, mot de passe saisi en masqué. C’est la seule façon de créer le premier compte : la page `setup` de l’ancien site n’est pas reprise.
10. `src/Account/Controller/Admin/LoginController.php`
11. `src/Dashboard/Contract/MenuEntry.php`, `src/Dashboard/Service/AdminMenu.php` : trois groupes « Suivre », « Publier », « Régler », même ordre et mêmes libellés que la maquette. Pastilles de nombre sur « Demandes » et « Candidatures », masquées à zéro.
12. `translations/admin.fr.php` : textes de l’interface.
13. `public/assets/styles/admin/admin.css` : styles de `01-dashboard/styles.css`, classes renommées.
14. `public/assets/js/admin.js`, `public/assets/js/admin/navigation.js` (menu du téléphone, touche Échap), `public/assets/js/admin/toast.js` (message pendant 4,2 s)
15. `templates/admin/layout.html.php`, `templates/admin/login.html.php`
16. `templates/admin/components/` : `button`, `field`, `status`, `switch`, `empty`, `confirm`, d’après la maquette.
17. `src/Account/Dto/AccountInput.php`, `src/Account/Form/AccountForm.php`, `src/Account/Service/AccountManager.php`
18. `src/Account/Controller/Admin/AccountController.php`, `templates/admin/account/` : liste et fiche « Comptes », selon les modèles `liste` et `éditeur simple` de la maquette.
19. Une migration.

La mention « Données d’exemple » de la barre du haut n’est pas reprise.

## Adresses

`/admin`, `/admin/connexion`, `/admin/deconnexion`, `/admin/comptes`, `/admin/comptes/nouveau`, `/admin/comptes/{id}`.

## Commit

`feat(dashboard): ajoute la connexion, les comptes et la navigation`

## Interdits

- Aucun test, aucune commande de contrôle, aucun navigateur.
- Aucun texte, chiffre, écran, champ ou effet absent des sources citées.
- Aucun fichier hors de la liste. Si un autre semble nécessaire, demande.

## Fin

Mets à jour `docs/SUIVI.md` (état « à relire »), fais le commit, rends le rapport prévu dans `AGENTS.md`, puis **arrête-toi**.
