# 5. Règles métier

Reprises du code actuel et des maquettes validées. L’agent n’en ajoute pas et n’en change pas.

## Interdits de contenu

- Ne jamais parler de commission. L’offre : solutions clés en main et forfaits mensuels de 49, 99 et 199 € HT.
- Aucun chiffre, client, avis, label ou membre d’équipe inventé.
- Un exemple ne doit jamais passer pour un service de l’agence.
- Les quatre réalisations sont des **prototypes de démonstration** et sont présentées comme telles.

## Services

| Code | Adresse | Formules et prix HT |
|---|---|---|
| `web` | `/creation-site-web` | Essentiel 790, Professionnel 1 490, Sur mesure 2 900 |
| `shop` | `/creation-boutique-en-ligne` | Démarrage 1 900, Complète 3 900, Avancée 6 900 |
| `app` | `/application-sur-mesure` | Prototype 2 900, Application 7 900, Plateforme 14 900 |
| `mobile` | `/developpement-application-mobile-ios-android` | Première version 3 900, Application complète 7 900, Application avancée 14 900 |
| `ai` | `/chatbot-ia-et-automatisation` | Chatbot 990, Assistant connecté 2 490, Automatisation 1 500 |
| `data` | `/analyse-ingenierie-donnees-data-science` | Audit Data & BI 1 900, Ingénierie & ETL 4 500, Data Science & IA 8 900 |
| `ux` | `/design-ui-ux` | Audit 690, Maquettes 1 900, Design system 3 900 |
| `maint` | `/maintenance-site-web` | Essentiel 49, Équilibre 99, Premium 199, par mois |

La formule du milieu est mise en avant, sauf indication contraire de la maquette. Noms, avantages et délais exacts : `12-tarifs` et la page du service.

## Demandes : règles communes

- Statuts : `new` Nouvelle, `in_progress` En cours, `quote_sent` Devis envoyé, `won` Gagnée, `lost` Perdue, `closed` Clôturée, `spam` Indésirable.
- La demande est **enregistrée d’abord**, puis l’e-mail part. Si l’e-mail échoue, la demande reste, `mail_sent` vaut faux, l’erreur est journalisée et le visiteur voit la confirmation.
- E-mail à l’adresse de contact des réglages, `Reply-To` du visiteur.
- Consentement obligatoire, daté dans `consent_at`.
- Protection : CSRF, champ piège `website`, Turnstile, limitation. Une demande qui remplit le champ piège reçoit une réponse normale et n’est pas enregistrée.
- Réponse JSON : `{ "ok": bool, "message": string, "field"?: string, "ref"?: string }`.

| Envoi | Référence | Limites | Particularités |
|---|---|---|---|
| Formulaire `/contact` | `DEV-AAAAMMJJ-XXXX` | 6 en 10 min | POST, redirection vers `/contact?envoye=1` |
| Formulaire de bas de page | `DEV-AAAAMMJJ-XXXX` | 6 en 10 min, commun avec `/contact` | Même traitement, source `page`, service de la page |
| `/simulateur-lead` | `EST-AAAAMMJJ-XXXX` | 6 par session et 8 par IP, par heure | Corps ≤ 64 Ko, note ≤ 1 200, prix recalculé par le serveur |
| `/audit-lead` | `AUD-AAAAMMJJ-XXXX` | 6 par session et 8 par IP, par heure | Signature du rapport vérifiée |
| `/atelier-lead` | `STY-`, `MOB-`, `IA-` | 8 par session et 10 par IP, par heure | Sources `style_config`, `mobile_sim`, `demo_ia` |
| `/simulateur-pdf` | aucune | 25 par session et 35 par IP, en 10 min | Corps ≤ 128 Ko, prix recalculé |

`XXXX` : quatre caractères hexadécimaux en majuscules, tirés par `random_bytes`. Une référence déjà prise est tirée de nouveau.

### Champs

| Champ | Règle |
|---|---|
| Nom | obligatoire, 190 caractères au plus |
| E-mail | obligatoire, valide, 254 au plus |
| Téléphone | facultatif, `/^[0-9 +().\-]{6,25}$/` |
| Entreprise | facultative, 190 au plus |
| Projet | obligatoire, de 10 à 3 000 caractères |
| Site | facultatif, 200 au plus, `http` ou `https` |

### Listes de `/contact`

- Service : les huit codes, plus `autre`, « Je ne sais pas encore ».
- Type, budget, délai : libellés exacts dans `13-contact/structure.html` ; valeurs enregistrées `new|refonte|evol|nsp`, `s|m|l|xl|nsp`, `asap|court|long|flex` dans la colonne JSON `lead.details` sous les clés `type`, `budget` et `delai`.
- Adresse préremplie : `?service=&offre=&budget=&delai=&msg=`. Toute valeur hors liste est ignorée. `offre` et `msg` sont tronqués et échappés.

## Messages qui remplacent ceux des maquettes

| Maquette | Site |
|---|---|
| « Maquette : aucun message n’est envoyé. » | « Votre demande est envoyée. Nous vous répondons par e-mail. » |
| « Votre demande est complète. Maquette : … » | « Votre demande est envoyée. Référence : {ref}. Nous vous répondons par e-mail. » |
| « Maquette : aucune candidature n’est envoyée. » | « Votre candidature est envoyée. Référence : {ref}. Un e-mail vous le confirme. » |
| « Maquette : inscription non enregistrée. » | « Vérifiez votre boîte : un lien confirme votre inscription. » |
| « Maquette : l’audit s’ouvrira ici. » | Le visiteur est conduit à `/audit-gratuit?url=…` |
| « Maquette : voici un rapport d’exemple, … » | « Analyse terminée. » |
| « Maquette : le site créera ici votre PDF. » | « Votre PDF est téléchargé. » |
| Échec d’envoi | « L’envoi n’a pas abouti. Réessayez, ou appelez-nous au [contact:telephone]. » |
| Trop d’envois | « Vous avez envoyé plusieurs demandes. Réessayez dans quelques minutes. » |
| Session expirée | « La page est restée ouverte trop longtemps. Rechargez-la, puis envoyez de nouveau. » |

Ces textes sont dans `formulaires.php`, donc modifiables.

## Estimation : `/simulateur`

Les nombres de `21-simulateur/comportement.js` font foi (`CT`, `OT`, `XT`, `MT6`, fonction `cal`). Les anciens tarifs ne servent pas.

1. Départ : minimum, maximum et délai du palier choisi.
2. Éléments au-delà du nombre inclus : `min = supplément × prix unitaire`, `max = arrondi à 10 de (min × 1,25)`. Six éléments en plus ou davantage : délai +1 et +2 semaines. De trois à cinq : maximum +1.
3. Option : montants ajoutés, sauf si elle est comprise dans le service. Semaines d’options `q` : minimum + partie entière de `q / 2`, maximum + `q`.
4. Créneau prioritaire : +15 % arrondis à 10, délais × 0,75 (minimum arrondi en dessous, jamais moins de 1 ; maximum arrondi au-dessus).
5. Arrondi à 10. Le maximum vaut au moins le minimum + 150.
6. TTC : × 1,20, à l’affichage seulement.

Quand un palier correspond à une formule du catalogue, son minimum vient de `service_plan`. Le navigateur calcule pour l’affichage. **Le serveur recalcule tout** et ignore les montants reçus.

## Estimation : `/simulateur-mobile`

Constantes `M7`, `B7` de `22-simulateur-mobile/comportement.js`.

- Coefficient : 1,35 pour deux applications natives, 1 pour une base commune sur deux systèmes, 0,88 pour un seul système.
- `base = (palier + somme des fonctions) × coefficient + (450 si publication)`.
- Fourchette : `base × 0,94` et `base × 1,08`, arrondis à 50.
- Délai : `max(3, semaines du palier + arrondi(nombre de fonctions × 0,6) + a)`, avec `a` = 3 en natif, 0 pour deux systèmes, −1 pour un seul. Maximum : + 2 semaines.

## Audit : `/audit-gratuit`

- `/audit-run` : 15 analyses en 5 min par IP, adresse ≤ 400 caractères, 7 s d’attente, 1,5 Mo au plus, 4 redirections, cache de 5 min.
- Adresse IP publique vérifiée **avant chaque connexion et chaque redirection**, puis imposée à cURL. Ports 80 et 443 seulement.
- Rapport signé par HMAC-SHA-256. `/audit-lead` et `/audit-pdf` refusent un rapport modifié.
- 24 points, cinq domaines, 100 points au total. Points maximum : tableau `PT` de `20-audit/comportement.js`. Méthode de mesure : `reference/site-actuel/src/Cms/site-audit.php`, lignes 546 à 1125.

| Domaine | Points |
|---|---|
| Vitesse | 20 |
| Google | 25 |
| Sécurité | 20 |
| Téléphone | 20 |
| Contacts | 15 |

## Candidatures

- Civilité facultative ; prénom et nom obligatoires, 100 au plus ; e-mail et téléphone obligatoires ; message facultatif, 2 500 au plus.
- CV : PDF, DOC ou DOCX, 5 Mo au plus. Extension, type MIME et signature vérifiés ensemble.
- Stockage : `var/storage/cv/cv-AAAAMMJJ-<24 hex>.<ext>`. Téléchargement par le dashboard seulement, avec contrôle du rôle et `Content-Disposition: attachment`.
- Référence `CAND-AAAAMMJJ-XXXX`. Limite : 6 en 15 min.
- Deux e-mails : un à l’agence, un au candidat.
- Offre fermée ou masquée : aucune candidature acceptée.
- Statuts, d’après `01-dashboard` : `new` Nouvelle, `to_call` À appeler, `interview` Entretien prévu, `accepted` Retenue, `rejected` Refusée. Reprise des anciennes données : `shortlisted` → `to_call`, `offer` et `hired` → `accepted`, `spam` → `rejected`.

## Newsletter

- Double confirmation. Jeton de 48 caractères hexadécimaux, dont seule l’empreinte est enregistrée.
- Nouvel envoi du lien : pas avant 10 minutes. Inscription non confirmée : supprimée après 7 jours (calculés depuis `last_sent_at`, ou depuis `updated_at` s’il est vide, et non `created_at`, afin qu’un ancien abonné réinscrit ne soit pas effacé aussitôt), au passage d’une nouvelle inscription.
- Limites : 5 par session et 8 par IP, par heure.
- La réponse est la même que l’adresse soit déjà inscrite ou non.
- Adresses conservées : `/newsletter?a=confirm&t=…` et `/newsletter?a=unsub&t=…`.
- Confirmation et désinscription se font par un bouton (POST) sur cette page : un antivirus qui ouvre le lien ne doit rien valider.

## Cookies

Nécessaires seulement : session, `pv_consent` (180 jours), `pv_lang`. Aucune mesure d’audience.
