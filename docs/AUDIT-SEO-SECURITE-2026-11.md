# Corrections de l'audit SEO et sécurité (novembre 2026)

## Ce qui a changé

| Domaine | Correction |
|---|---|
| Redirections | `www.`, `http://`, `/index.php`, slash final et `/public/...` redirigent en **une seule 301** vers `https://primevisionsolutions.fr/...` (fin de la boucle `/public` ↔ `/public/`). Testé sous Apache 2.4 avec le domaine pointé sur la racine du dépôt **et** sur `public/`. |
| Admin | Double authentification TOTP (menu « Double authentification »), limite d'essais par compte en plus de la limite par IP, Turnstile sur la connexion si les clés sont configurées. |
| En-têtes | CSP sans `'unsafe-inline'` pour les scripts (nonce par requête), `upgrade-insecure-requests`, HSTS 2 ans + `preload`. |
| Fichiers | `/.well-known/security.txt` publié. Les 403 Apache affichent la page 404 du site. |
| Images | Logos clients (480 px) et visuels de réalisations (1600 px) redimensionnés à l'envoi, avec une copie WebP. |
| SEO | Titles de 65 caractères maximum, suffixe « \| Prime Vision », méta-descriptions coupées à 158 caractères. Champs LCEN dans les mentions légales. Données structurées : `hasMap` et RCS. |

## À faire après le déploiement

1. **Images déjà en ligne** : `/admin/clients.php` → bouton **« Optimiser les images existantes »**. Ou en SSH :
   ```bash
   php scripts/optimize-images.php
   ```
   Les dossiers `assets/img/clients` et `assets/img/realisations` sont exclus du déploiement automatique : seule cette étape traite les fichiers de production.
2. **Mentions légales** : `/admin/settings.php` → renseigner la forme juridique, le capital, le RCS et le directeur de la publication.
3. **Double authentification** : chaque compte l'active dans `/admin/security.php`. Un super-admin peut la réinitialiser pour un collègue qui a perdu son téléphone.
4. **Textes modifiés depuis l'admin** : si un title ou une description a déjà été enregistré dans « Textes & prix du site », la valeur en base prime sur les nouvelles valeurs par défaut. Vérifiez les longueurs indiquées dans l'éditeur.
5. **Recommandé** (IONOS → Domaines → Utilisation → Espace web) : faire pointer `primevisionsolutions.fr` et `www` sur le dossier `public/`. Les deux configurations fonctionnent, mais `public/` comme racine n'expose rien d'autre.
6. **HSTS preload** : une fois tous les sous-domaines en HTTPS, inscrire le domaine sur https://hstspreload.org.
7. **Facultatif** : restreindre `/admin` par IP ou par mot de passe HTTP (blocs commentés dans `public/admin/.htaccess`).

## Vérifications rapides après la mise en ligne

```bash
curl -sI https://www.primevisionsolutions.fr/ | grep -i location        # -> https://primevisionsolutions.fr/
curl -sI https://primevisionsolutions.fr/creation-site-web/ | grep -i location   # -> /creation-site-web
curl -s https://primevisionsolutions.fr/.well-known/security.txt
curl -sI https://primevisionsolutions.fr/ | grep -i content-security    # doit contenir 'nonce-' et pas 'unsafe-inline' dans script-src
```

## Non traité dans cette branche

- **Cache HTML** : chaque page embarque des jetons CSRF propres au visiteur (chatbot, newsletter) et la barre d'admin. Mettre le HTML en cache demande d'abord de charger ces jetons en JavaScript. C'est un chantier à part, utile surtout avec un CDN.
- **DNS** (SPF, DKIM, DMARC, CAA) : à vérifier et configurer chez IONOS, en dehors du code.
- **Contenu** (pages services plus longues, rythme du blog, fiche Google Business, avis) : travail éditorial.
