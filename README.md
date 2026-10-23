# Prime Vision Solutions : site (PHP 8+, Apache)
Pages : `/`, `/services`, `/tarifs`, `/about`, `/contact`, `/mentions-legales`, `/confidentialite`, `/404`.

## Installation
- Déposez le contenu à la racine du domaine (chemins en `/`). Pas de base de données.
- `.htaccess` (mod_rewrite) masque `.php`. Sous Nginx : `location / { try_files $uri $uri/ $uri.php?$query_string; }` et bloquez `/includes/`.
- Le formulaire utilise `mail()` ; sinon passez à SMTP (PHPMailer).

## Modifier le contenu
- Services, **tarifs**, FAQ et réalisations : `includes/config.php`. Les tarifs sont des exemples à valider.
- À compléter avant mise en ligne : `mentions-legales.php`, `confidentialite.php`, équipe dans `about.php`.

## Blog
- Un article = un fichier dans `includes/articles/` (copiez `prix-site-internet-tpe-pme.php`, changez `slug`, titres, `desc`, `date` et le texte).
- Il apparaît tout seul dans `/blog`, dans `/sitemap.xml` et à l’adresse `/blog/<slug>`. Une date future programme la publication.
- Prix cités dans les articles : lus dans `config.php` (`$tarifs`), donc toujours identiques à `/tarifs`.

## Images et animations
- Logo : `assets/img/logo-*.png` (versions claire et sombre), favicons et `og-image.png` (aperçu de partage).
- Visuels : `assets/img/photos/` (maquettes d’appareils générées, `site-scroll.jpg` = page qui défile dans le portable). Remplacez-les par vos images avec les mêmes noms.
- Animations : `assets/js/main.js` (désactivées si « réduire les animations »). Polices : Google Fonts.

## Tableau de bord (/admin)
Gestion sans base de données : tout est enregistré en JSON dans `data/` (dossier fermé au public par `data/.htaccess`).
- **Installation** : déposer tous les fichiers (dont `admin/`, `data/`, `page.php`, `includes/cms.php`), vérifier que `data/` et `assets/img/photos/` sont accessibles en écriture par PHP, puis ouvrir `https://primevisionsolutions.fr/admin/setup.php`. Saisir le code contenu dans `data/install-key.txt` et choisir un mot de passe (10 caractères minimum). Le fichier code est supprimé automatiquement ensuite.
- **Articles** : créer, modifier, programmer (date future), mettre en brouillon, supprimer, image de couverture. Les articles écrits dans `includes/articles/*.php` apparaissent aussi : on peut les masquer ou les « convertir » pour les modifier.
- **Pages** : créer, modifier, supprimer des pages à `/<adresse>`, avec option d'affichage dans le menu. Elles sont ajoutées au sitemap.
- **Coordonnées** : e-mail, téléphone, adresse, réseaux sociaux ; répercutés dans le pied de page, le formulaire, les mentions légales, la politique de confidentialité et les données structurées.
- **Sécurité** : mot de passe haché, 5 essais puis blocage de 15 min, jetons CSRF, cookie de session `HttpOnly` + `SameSite=Strict`, HTML des contenus nettoyé (pas de script), `/admin` en `noindex` et interdit dans `robots.txt`.
- **Sauvegarde** : copiez régulièrement le dossier `data/` (et `assets/img/photos/blog-*`) : c'est tout le contenu géré depuis le tableau de bord.
- Supprimez `diagnostic.php` du serveur (fichier temporaire qui affiche des informations techniques).
