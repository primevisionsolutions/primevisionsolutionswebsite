# Prompt 29. Pages en attente de maquette

> **BLOQUÉ.** Ne commence pas ce prompt. Ces pages n’ont pas de maquette validée. L’agent ne doit pas les dessiner lui-même.

| Page | Fonction à conserver | Source des règles |
|---|---|---|
| `/about` | Présentation de l’agence, équipe si elle existe | `pages/about.php` |
| `/equipe/{slug}` | Fiche d’un auteur et ses articles | `pages/equipe.php` |
| `/demo-ia` | Démonstration d’assistant, envoi `/atelier-lead`, source `demo_ia` | `pages/demo-ia.php` |
| `/mentions-legales` | Obligation légale | `pages/mentions-legales.php` |
| `/confidentialite` | Obligation légale | `pages/confidentialite.php` |
| `/newsletter` | Confirmation et désinscription | `pages/newsletter.php` |
| `/{slug}` | Pages ajoutées par le dashboard | `pages/page.php`, `content/pages/` |
| 404 et 500 | Orienter le visiteur | `pages/404.php` |
| Cookies | Information, `pv_consent` pendant 180 jours | `templates/cookies.php` |
| Code à six chiffres | Connexion et activation dans le dashboard | `public/admin/login.php`, `security.php` |

En attendant :

- les liens de la maquette vers ces pages sont conservés ;
- les routes ne sont pas créées ;
- le site **ne peut pas être mis en ligne** sans les pages légales, la 404 et `/newsletter`.

Chaque page recevra son propre prompt, au format des prompts 06 à 27, une fois sa maquette validée.
