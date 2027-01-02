# Prompt 37. Le site en français et en anglais

À faire depuis `develop` à jour. Branche : `feature/37-anglais`.

Règles d’`AGENTS.md` inchangées. Tu t’arrêtes au moindre doute. Tu peux lancer PHPStan et PHPUnit (base `refonte_primevision_test`).

## Décision du client (2027-01-02)

Le site sort en **français et en anglais**. L’italien reste désactivé : ne le traduis pas, ne supprime pas ses données déjà importées. Le français reste la langue par défaut.

Comme en production, l’anglais est **actif mais hors Google** (`is_active = 1`, `is_indexable = 0`). Le choix se fait par `?lang=en` et par le sélecteur de l’en-tête.

## But

Avec `?lang=en`, un visiteur ne lit **aucun mot français**, sur aucune page publique, e-mail, PDF ou message d’erreur (noms propres et adresse exceptés). Avec le français, rien ne change.

## Ce qui existe déjà

- `ContentReader` replie : langue demandée, français, puis valeur du schéma.
- Articles (10) et offres (7) ont leur traduction anglaise en base.
- `config/content/` contient environ 4 900 textes, soit 23 500 mots, sans traduction anglaise.

Travaille en **quatre lots**, dans l’ordre, **d’un seul tenant** (décision du client) : un commit à la fin de chaque lot, puis enchaîne sur le suivant sans attendre. Un rapport unique à la fin, détaillé lot par lot. Tu ne t’arrêtes qu’au moindre doute. Ne passe pas au lot suivant tant que PHPStan et PHPUnit ne sont pas verts.

## Lot 1. La mécanique

1. Les textes anglais livrés avec le site sont dans des fichiers versionnés, un par page : `config/content/en/<page>.php`, avec les mêmes clés que le schéma. Repli pour l’anglais : valeur enregistrée en anglais, **fichier anglais**, français enregistré, schéma français.
2. Le dashboard affiche ce texte anglais dans l’onglet de la langue, permet de le modifier et de revenir à la valeur livrée. Vérifie `ContentWriter` : enregistrer sans rien changer ne doit rien écrire en base.
3. Fais l’inventaire, puis corrige **tout le français écrit en dur** dans le chemin public : gabarits, services, énumérations, validateurs, modules JavaScript, dates, délais, unités, libellés d’accessibilité, données structurées.
4. Passe en revue chaque `'fr'` figé et chaque `$locale = 'fr'` par défaut hors dashboard. Ce que lit le visiteur suit sa langue ; **les e-mails destinés à l’équipe restent en français**.
5. Active l’anglais (sans l’indexer) par la commande de peuplement des langues, et vérifie le sélecteur, le cookie, `<html lang>`, les liens internes et les formulaires.

Rends l’inventaire du point 3 dans ton rapport.

## Lot 2. Les textes des pages

Traduis chaque fichier de `config/content/`, page par page.

- Traduction fidèle : même sens, mêmes promesses, mêmes chiffres. Rien d’ajouté ni de retiré.
- Anglais britannique, simple et direct, sur le ton du français.
- Conserve les repères `[prix:…]`, `[contact:…]`, `{n}`, `{title}` et les balises HTML.
- Aucun mot sur des « commissions » concernant notre offre. Les forfaits sont « excl. VAT », « per month ».
- Respecte les longueurs maximales du schéma et vérifie qu’aucun titre ou bouton ne casse la mise en page à 375 px.
- Les animations qui découpent un titre en mots ou en lettres doivent rester correctes avec le texte anglais.
- Les textes anglais de l’ancien site (dump, `site_texts`) servent seulement à garder le même vocabulaire : le contenu a été réécrit.
- Pages légales : traduis-les et ajoute en tête qu’en cas de différence, la version française fait foi.

Ajoute un glossaire des termes retenus dans `docs/`, et liste dans ton rapport les phrases dont la traduction te laisse un doute.

## Lot 3. Les données et les échanges

- Formules (`service_plan_translation`), réalisations (`project_translation`), textes alternatifs (`media_translation`), noms des sujets et des équipes. Pour les quatre réalisations, reprends de préférence l’anglais de production (`site_article_translations`, `entity_type = 'realisation'`) **seulement là où le français actuel dit la même chose** ; sinon traduis.
- Livre ces traductions par des fichiers versionnés et une commande idempotente, qui n’écrase jamais une modification du dashboard. Ajoute-la à `docs/MISE-EN-LIGNE.md`.
- E-mails envoyés au visiteur, PDF (estimation, audit), messages des formulaires.
- Chatbot : il répond en anglais à un visiteur anglophone, à partir du contenu anglais du site.
- Horaires des offres (point C17) : « 35 h / week », sans « par semaine » en français ; corrige aussi le mot ajouté par la page.

## Lot 4. La vérification

- Écris un test fonctionnel qui appelle **chaque adresse publique** avec l’anglais actif et échoue si le HTML visible, les attributs lisibles (`alt`, `aria-label`, `title`, `placeholder`) ou les métadonnées contiennent du français. Établis la liste des mots recherchés et des exceptions, et montre-la.
- Vérifie que le test échoue bien quand on retire un texte anglais.
- Vérifie que les pages françaises sont inchangées.
- Dans un navigateur, à 375 px et à 1440 px : formulaires, simulateurs, configurateur, audit, démonstration, chatbot, candidature.

## Interdits

Aucun push, aucune fusion sans accord, aucune traduction automatique par un service externe, aucune donnée personnelle du dump.
