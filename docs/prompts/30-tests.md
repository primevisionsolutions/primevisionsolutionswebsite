# Prompt 30. Tests et corrections

Les interdictions de test de `AGENTS.md` sont **levées pour ce prompt seulement**.

## Préparation

- Installe en développement `phpunit/phpunit` et `phpstan/phpstan`.
- Base dédiée aux tests. Jamais la base de travail, jamais la production.
- Reprends toutes les rubriques « Non vérifié » des rapports : chacune devient un contrôle.
- Les e-mails partent vers Mailpit, déjà présent dans Laragon.

## A. Contrôles rapides

`php -l` sur tous les fichiers, PHPStan au niveau 8, `composer audit`, puis quatre contrôles écrits dans `tests/Architecture/` :

- toutes les migrations passent sur une base vide ;
- chaque route a un contrôleur que le conteneur sait construire ; chaque route `/admin` a un rôle ;
- dans `templates/`, chaque `<?=` est suivi de `$v->`, et ni `echo` ni `print` n’existe ;
- aucune requête SQL hors de `Repository/` et de `src/Core/`, aucun module qui utilise la classe interne d’un autre.

## B. Tests unitaires

| Sujet | Cas |
|---|---|
| Estimation | Les quatre exemples `XT`, chaque palier, options comprises, prioritaire, minimum + 150 ; mêmes résultats en PHP et en JavaScript |
| Estimation mobile | Un système, deux, natif, sans publication, aucune fonction, toutes |
| Audit | Total de 100 points, chaque critère réussi, moyen et raté |
| Adresse IP | IPv4 et IPv6 privées, locales, réservées, IPv4 déguisée en IPv6, redirection vers une adresse interne |
| Contenus | Repli de langue, clé inconnue, repère de prix, HTML dangereux |
| Noyau | Routes, priorités, 405, conteneur, filtres dans l’ordre, limites d’envoi, sessions |
| Codes à six chiffres | Valeurs d’essai de la RFC 6238, code déjà servi, code périmé |
| Nettoyage HTML | `script`, `onerror`, `javascript:`, balises mal fermées, SVG |
| Export | Cellule qui commence par `=` |

## C. Tests fonctionnels

- Toutes les adresses de `01-ANALYSE-TECHNIQUE.md` : code de réponse, adresse canonique, redirections.
- Chaque formulaire : envoi correct, champ manquant, trop long, sans jeton, champ piège rempli, limite dépassée, e-mail en panne.
- CV : bon fichier, mauvais type renommé en `.pdf`, trop lourd, accès sans connexion.
- Dashboard : chaque route refusée sans connexion, chaque route « Régler » refusée à un éditeur, dernier administrateur protégé.
- Newsletter : inscription, confirmation, lien déjà utilisé, désinscription.
- **Tous les textes** : pour chaque page, modifier un champ de chaque section, vérifier l’affichage, revenir à l’origine. Chercher tout texte français resté dans les gabarits et le JavaScript.

## D. Fidélité aux maquettes

1. Page par page, captures à 1 440 et 390 px, animations figées, comparées à `reference/maquettes/<page>/captures/`.
2. Largeurs 1920, 1440, 1240, 1080, 1020, 900, 768, 700, 390 et 360 : aucun débordement horizontal.
3. Animations comparées une par une avec la fiche : durée, courbe, délai, répétition.
4. Interactions de la fiche, à la souris, au doigt et au clavier.
5. Animations réduites, bouton de pause, JavaScript désactivé, zoom à 200 %.

Un écart est corrigé, ou inscrit dans le rapport avec sa raison.

## E. Qualité

Contraste, ordre du focus, libellés. Lighthouse sur accueil, un service, contact et article : relève les notes sans en promettre. Aucune erreur dans la console, aucune violation de la CSP.

## Méthode

Une correction, un commit `fix(page): …`. Tests ajoutés par module : `test(module): …`. Le rapport donne le nombre de tests lancés, réussis, échoués et **ceux qui n’ont pas été faits**.
