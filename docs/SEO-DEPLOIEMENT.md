# SEO — Prime Vision Solutions

## Modifications intégrées
- Titres et descriptions uniques sur les 7 pages publiques.
- URL canonique, Open Graph et Twitter Cards dans le header partagé.
- JSON-LD `Organization` et `WebPage`.
- `robots.txt` et `sitemap.xml` à la racine.
- Redirection 301 vers HTTPS et domaine sans www.

## Blog (ajouté)
- Pages `/blog` et `/blog/<article>` : balisage `BlogPosting`, fil d’Ariane, sommaire, canonical, Open Graph `article`, ajout automatique au sitemap.
- Lien « Blog » ajouté au menu et au pied de page (maillage interne vers toutes les pages).
- Premier article : « Combien coûte un site internet pour une TPE ou une PME en 2026 ? ». Objectif : 1 à 2 articles utiles par mois, chacun sur une vraie question de client, avec des liens vers les pages de services.
- Après mise en ligne : soumettre `/blog/prix-site-internet-tpe-pme` dans Search Console (Inspection d’URL > Demander une indexation).

## Après publication
1. Sauvegarder la version actuelle du site et déployer tous les fichiers de cette archive à la racine IONOS.
2. Vérifier que `/`, `/services`, `/tarifs`, `/about`, `/contact` répondent 200 et que les variantes HTTP, www et .php redirigent en 301.
3. Vérifier `/robots.txt` et `/sitemap.xml`.
4. Ajouter et valider la propriété du domaine dans Google Search Console et Bing Webmaster Tools, puis soumettre `https://primevisionsolutions.fr/sitemap.xml`.
5. Mesurer les performances et l'accessibilité avec PageSpeed Insights sur mobile ; optimiser images et polices selon les résultats.
6. Publier des pages de services détaillées et originales (site vitrine, e-commerce, chatbot IA, application métier), des réalisations vérifiables et des réponses utiles aux questions clients.
7. Si vous avez une présence physique éligible et vérifiable, créer une fiche Google Business Profile ; ne pas inventer de bureau ou d'avis.
8. Surveiller l'indexation, les impressions et les requêtes pendant plusieurs semaines. Aucun classement n'est garanti.

## Notes
- Les pages légales doivent être vérifiées indépendamment avant publication.
- Les données structurées ne contiennent pas de faux avis, prix ou adresse non vérifiée.
- Les URL et fichiers ont été préparés à partir de l'archive fournie ; le fonctionnement du serveur IONOS doit être testé après déploiement.
