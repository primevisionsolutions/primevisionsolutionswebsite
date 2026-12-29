# 6. Plan de développement et méthode

## Ordre

Le dashboard vient d’abord : il crée les données que les pages affichent ensuite. Puis l’accueil, qui pose l’en-tête, le pied de page et le moteur d’animation. Les services suivent, car ils partagent leurs blocs. Les outils viennent en dernier : ce sont les plus complexes.

### Phase 1. Structure du projet

| N° | Prompt | Branche |
|---|---|---|
| 00 | [Socle : installation et architecture](prompts/00-socle.md) | `feature/00-socle` |
| 01 | [Socle : contenus, réglages, langues, médias](prompts/01-services-communs.md) | `feature/01-services-communs` |

### Phase 2. Dashboard

| N° | Prompt | Branche |
|---|---|---|
| 02 | [Dashboard : connexion, comptes et navigation](prompts/02-dashboard-connexion.md) | `feature/02-dashboard-connexion` |
| 03 | [Dashboard : accueil, demandes, candidatures, newsletter](prompts/03-dashboard-suivi.md) | `feature/03-dashboard-suivi` |
| 04 | [Dashboard : articles, réalisations, pages, offres, équipe, logos](prompts/04-dashboard-publier.md) | `feature/04-dashboard-publier` |
| 05 | [Dashboard : textes et prix, services, langues, coordonnées, sécurité](prompts/05-dashboard-regler.md) | `feature/05-dashboard-regler` |

### Phase 3. Accueil

| N° | Prompt | Branche |
|---|---|---|
| 06 | [Page d’accueil](prompts/06-accueil.md) | `feature/06-accueil` |

### Phase 4. Services et tarifs

| N° | Prompt | Branche |
|---|---|---|
| 07 | [Page Services](prompts/07-services.md) | `feature/07-services` |
| 08 | [Service : création de site web](prompts/08-service-site-web.md) | `feature/08-service-site-web` |
| 09 | [Service : boutique en ligne](prompts/09-service-boutique.md) | `feature/09-service-boutique` |
| 10 | [Service : application sur mesure](prompts/10-service-application.md) | `feature/10-service-application` |
| 11 | [Service : application mobile](prompts/11-service-mobile.md) | `feature/11-service-mobile` |
| 12 | [Service : design UI/UX](prompts/12-service-design.md) | `feature/12-service-design` |
| 13 | [Service : assistant IA et automatisation](prompts/13-service-assistant.md) | `feature/13-service-assistant` |
| 14 | [Service : analyse de données](prompts/14-service-donnees.md) | `feature/14-service-donnees` |
| 15 | [Service : maintenance](prompts/15-service-maintenance.md) | `feature/15-service-maintenance` |
| 16 | [Page Tarifs](prompts/16-tarifs.md) | `feature/16-tarifs` |

### Phase 5. Contact et contenus

| N° | Prompt | Branche |
|---|---|---|
| 17 | [Page Contact et devis](prompts/17-contact.md) | `feature/17-contact` |
| 18 | [Page Réalisations](prompts/18-realisations.md) | `feature/18-realisations` |
| 19 | [Modèle d’une réalisation](prompts/19-realisation.md) | `feature/19-realisation` |
| 20 | [Page Blog](prompts/20-blog.md) | `feature/20-blog` |
| 21 | [Modèle d’un article](prompts/21-article.md) | `feature/21-article` |
| 22 | [Page Carrières](prompts/22-carrieres.md) | `feature/22-carrieres` |
| 23 | [Modèle d’une offre d’emploi](prompts/23-offre.md) | `feature/23-offre` |

### Phase 6. Outils

| N° | Prompt | Branche |
|---|---|---|
| 24 | [Page Audit gratuit](prompts/24-audit.md) | `feature/24-audit` |
| 25 | [Page Simulateur de budget](prompts/25-simulateur.md) | `feature/25-simulateur` |
| 26 | [Page Simulateur mobile](prompts/26-simulateur-mobile.md) | `feature/26-simulateur-mobile` |
| 27 | [Page Configurateur de style](prompts/27-configurateur.md) | `feature/27-configurateur` |

### Phase 7. Finitions

| N° | Prompt | Branche |
|---|---|---|
| 28 | [Référencement et redirections](prompts/28-referencement.md) | `feature/28-referencement` |
| 29 | [Pages en attente de maquette](prompts/29-pages-sans-maquette.md) | `feature/29-pages-restantes` |
| 30 | [Tests et corrections](prompts/30-tests.md) | `feature/30-tests` |
| 31 | [Reprise des données et mise en ligne](prompts/31-mise-en-ligne.md) | `feature/31-mise-en-ligne` |

### Plus tard

| N° | Prompt | Branche |
|---|---|---|
| 32 | [Chatbot IA, après la mise en ligne](prompts/32-chatbot.md) | `feature/32-chatbot` |

## Méthode, pour chaque prompt

1. Le client ouvre une **nouvelle session** de l’agent dans ce dossier et lui donne le message ci-dessous.
2. L’agent lit, annonce ses fichiers et pose ses questions.
3. Il développe fichier par fichier.
4. Il fait un commit, rend son rapport et s’arrête.
5. Le client relit. Il demande une correction, ou écrit « validé ».
6. Après « validé », l’agent fusionne dans `develop` et met à jour `SUIVI.md`.

Message à donner à l’agent, en changeant le nom du fichier :

```
Lis AGENTS.md, puis exécute uniquement le prompt docs/prompts/00-socle.md.
Pose tes questions avant de coder. Développe fichier par fichier.
Fais le commit prévu, rends ton rapport, puis arrête-toi.
```

## Conséquence du choix « tests à la fin »

Rien n’est exécuté ni contrôlé avant le prompt 30. Une erreur du socle peut donc se répéter dans toutes les pages. Trois précautions limitent ce risque : des contrats fixés d’avance dans `02-ARCHITECTURE.md`, une relecture après chaque commit et une rubrique « Non vérifié » dans chaque rapport. Le prompt 30 prévoit un contrôle page par page.
