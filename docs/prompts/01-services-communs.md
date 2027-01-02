# Prompt 01. Socle : contenus, réglages, langues, médias

## Objectif

Construire les services dont dépendent tous les écrans. Aucun écran dans ce prompt.

## À lire

- `docs/03-CONTENUS-MODIFIABLES.md` : c’est la spécification du moteur de contenu.
- `reference/site-actuel/src/Core/Router.php` et `src/Cms/i18n.php`, pour le comportement de `?lang=` et du cookie.
- `reference/site-actuel/database/multilingual_texts.sql`, pour les langues.

## Fichiers, dans l’ordre

### Localization

1. `src/Localization/Entity/Locale.php`
2. `src/Localization/Repository/LocaleRepository.php`
3. `src/Localization/Contract/LocaleProviderInterface.php` : `active(): list<Locale>`, `indexable(): list<Locale>`, `default(): Locale`.
4. `src/Localization/Service/LocaleProvider.php`
5. `src/Localization/Middleware/LocaleMiddleware.php` : `?lang=`, puis cookie `pv_lang`, puis langue par défaut. Une langue inconnue ou inactive est ignorée. Cookie écrit seulement si `?lang=` est présent.

### Settings

6. `src/Settings/Entity/Setting.php`
7. `src/Settings/Repository/SettingRepository.php`
8. `src/Settings/Enum/SettingKey.php` : `contact.phone`, `contact.email`, `contact.street`, `contact.city`, `social.facebook`, `social.instagram`, `social.linkedin`, `seo.local_address`, `links.related_articles`, `links.related_projects`, `links.trust_banner`, `links.client_logos`.
9. `src/Settings/Contract/SettingsInterface.php` : `get(SettingKey $key): string|bool`, `set(SettingKey $key, string|bool $value): void`.
10. `src/Settings/Service/Settings.php`. Valeurs de départ : celles de l’en-tête et du pied de page de `02-accueil/structure.html`, et l’état des quatre options de l’écran « Liens entre pages ».

### Media

11. `src/Media/Entity/Media.php`, `MediaTranslation.php`
12. `src/Media/Repository/MediaRepository.php`
13. `src/Media/Service/ImageInspector.php` : JPG, PNG ou WebP selon la signature réelle ; 8 000 px de côté et 36 millions de pixels au plus ; 8 Mo au plus.
14. `src/Media/Service/ImageProcessor.php` : réécriture par GD, sans métadonnées, WebP en 480, 960, 1 440 et 1 920 px, jamais plus grand que l’original.
15. `src/Media/Contract/MediaStorageInterface.php`, `src/Media/Service/MediaStorage.php` : nom tiré au hasard, dossier `public/media/AAAA/MM/`.

### Content

16. `src/Content/Enum/FieldType.php`
17. `src/Content/Schema/FieldDefinition.php`, `SectionDefinition.php`, `PageDefinition.php`
18. `src/Content/Schema/SchemaLoader.php` : lit `config/content/*.php`. Une erreur nomme le fichier et la clé. Chaque fichier est lu une seule fois par requête.
19. `src/Content/Entity/ContentValue.php`
20. `src/Content/Repository/ContentValueRepository.php` : charge toute une page en une requête.
21. `src/Content/Service/TokenReplacer.php` : repères `[prix:…]` et `[contact:…]`.
22. `src/Content/Service/ContentReader.php` : implémente `ContentReaderInterface`. Ordre de repli : langue, français, schéma. Une clé inconnue lève une exception en développement ; en production, elle est journalisée et rend une chaîne vide.
23. `src/Content/Service/ContentWriter.php` : contrôle le type et la longueur, nettoie le HTML, enregistre, journalise. Vider un champ revient au texte du schéma.
24. `src/Content/View/ContentHelper.php` : fonctions `txt`, `txt_html`, `txt_items`, `txt_json`, `site_image`, `setting`.

### Catalog

25. `src/Catalog/Entity/Service.php`, `ServicePlan.php`, `ServicePlanTranslation.php`
26. `src/Catalog/Repository/ServiceRepository.php`
27. `src/Catalog/Service/PriceProvider.php`
28. `src/Catalog/View/PriceHelper.php` : `plan_price`, `starting_price`. Prix au format français, espaces insécables.

### Activity

29. `src/Activity/Entity/ActivityLog.php`, `src/Activity/Repository/ActivityLogRepository.php`, `src/Activity/Service/ActivityLogger.php`

### Données de départ

30. Une migration pour les tables de ce prompt.
31. `src/Catalog/Command/SeedCatalogCommand.php`, commande `app:seed:catalog` : huit services et vingt-quatre formules. Noms, accroches, délais et avantages copiés de `12-tarifs/textes.json` et des sections de tarifs des pages 04 à 11. **Si les deux diffèrent, demande.** La commande peut être relancée sans créer de doublon.
32. `src/Localization/Command/SeedLocalesCommand.php` : français par défaut et proposé à Google ; anglais et italien inactifs.

## Commit

`feat(socle): ajoute les contenus modifiables, les réglages, les langues et les médias`

## Interdits

- Aucun test, aucune commande de contrôle, aucun navigateur.
- Aucun texte, chiffre, écran, champ ou effet absent des sources citées.
- Aucun fichier hors de la liste. Si un autre semble nécessaire, demande.

## Fin

Mets à jour `docs/SUIVI.md` (état « à relire »), fais le commit, rends le rapport prévu dans `AGENTS.md`, puis **arrête-toi**.
