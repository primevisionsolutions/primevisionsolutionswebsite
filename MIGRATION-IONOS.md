# Migration MySQL — Prime Vision Solutions (IONOS)

## Contenu
- `database/pvs_site.sql` : schéma SQL à importer dans la base IONOS.
- `config/app.example.php` : modèle de configuration.
- `config/app.php` : configuration locale à remplir après import (ne pas publier dans un dépôt).
- `app/Core/Database.php` : connexion PDO centralisée.
- `includes/cms.php` : adaptateur CMS MySQL. Tant que `config/app.php` n'est pas renseigné, le site reste en mode JSON historique.
- `scripts/import-json.php` : import initial des contenus JSON existants vers `cms_records`.

## 1. Créer la base IONOS
Dans le panneau IONOS, créer une base MySQL/MariaDB et noter l'hôte, le nom de base, l'utilisateur et le mot de passe. Importer `database/pvs_site.sql` avec phpMyAdmin ou l'outil d'import IONOS.

## 2. Configurer l'accès
Copier les valeurs IONOS dans `config/app.php` :
- `db.host` : hôte exact fourni par IONOS (pas forcément `localhost`)
- `db.port` : généralement `3306`
- `db.name` : nom de la base
- `db.user` : utilisateur SQL
- `db.password` : mot de passe SQL
- `turnstile.site_key` : clé publique du widget Cloudflare
- `turnstile.secret_key` : clé secrète Cloudflare, privée

Ne mettez jamais les identifiants SQL dans `includes/config.php`, dans un fichier JavaScript, dans un dépôt Git ou dans un document public. Si possible, placez `config/app.php` en dehors du document root. Si IONOS impose ce dossier sous la racine du site, la règle `.htaccess` fournie bloque son accès HTTP.

Tester la connexion avec `php scripts/check-db.php`.

## 3. Importer les données existantes
Avant de passer en MySQL, conserver une copie complète du dossier `data/` et des fichiers du site. Depuis une console PHP CLI disponible, exécuter :

```bash
php scripts/import-json.php --dry-run
php scripts/import-json.php --execute
```

Le script importe les paramètres, les clients, les pages, les articles JSON, les articles masqués et les tentatives. Il ne migre pas les mots de passe administrateur existants : utiliser le mécanisme d'installation sécurisé pour créer un nouvel accès, puis retirer `admin/setup.php` après installation. Les articles PHP sont conservés comme source de transition et peuvent être convertis depuis le dashboard.

Si l'offre mutualisée ne donne pas accès à CLI, exécuter le script localement contre la base IONOS si les connexions distantes sont autorisées, ou importer les contenus via l'outil d'import dédié. Ne rendez pas le script d'import accessible par URL.

## 4. Vérifications après activation
- Tester `/`, `/services`, `/tarifs`, `/about`, `/contact`, `/blog` et les six URL de service.
- Tester une page et un article depuis `/admin`.
- Vérifier les coordonnées, les logos et les prix.
- Tester le formulaire de contact et le mail.
- Vérifier `/sitemap.xml`, les canoniques et les codes HTTP.
- Faire une sauvegarde SQL et tester une restauration.

## Remarques importantes
- Le site conserve ses URL et son rendu. Le catalogue est éditable depuis `/admin/catalog.php` et stocké dans `cms_records` sous la clé `legacy:catalog.json`. Les demandes de devis sont enregistrées dans `contact_requests` et suivies depuis `/admin/contact-requests.php`.
- Les clés Turnstile précédemment présentes dans `includes/config.php` ont été retirées. Révoquer/renouveler l'ancienne clé secrète dans Cloudflare et renseigner les nouvelles clés dans `config/app.php`.
- La table `cms_records` assure la compatibilité avec les écrans d'administration existants. Les tables relationnelles complémentaires sont disponibles pour une évolution progressive.
