# 3. Textes et images modifiables

Règle du client : **tous les textes du site se modifient depuis le dashboard.**

## Fonctionnement

1. Chaque page a un schéma `config/content/<page>.php`. Il liste ses sections, ses champs et le texte français de la maquette.
2. Le site affiche la valeur enregistrée en base. Sans valeur en base, il affiche le texte du schéma.
3. L’écran « Textes et prix » du dashboard se construit à partir du schéma. Ajouter un champ au schéma suffit à le rendre modifiable.

```php
<?php
declare(strict_types=1);

return [
    'page' => 'accueil',
    'label' => 'Accueil',
    'url' => '/',
    'sections' => [
        'ouverture' => [
            'label' => 'Ouverture',
            'fields' => [
                'titre' => ['type' => 'text', 'label' => 'Titre', 'max' => 90,
                    'default' => 'Votre vision prend vie sur le web'],
                'photo' => ['type' => 'image', 'label' => 'Photo',
                    'default' => ['file' => 'accueil/ia01.webp', 'alt' => '…']],
            ],
        ],
        'questions' => [
            'label' => 'Questions fréquentes',
            'fields' => [
                'liste' => ['type' => 'list', 'label' => 'Questions',
                    'of' => [
                        'question' => ['type' => 'text', 'label' => 'Question', 'max' => 140],
                        'reponse' => ['type' => 'textarea', 'label' => 'Réponse', 'max' => 900],
                    ],
                    'default' => [['question' => '…', 'reponse' => '…']]],
            ],
        ],
    ],
];
```

Ces fichiers ne contiennent que des données : aucune fonction, aucun calcul.

La clé d’un texte est `page.section.champ`, en minuscules et sans accent.

## Types autorisés

`text`, `textarea`, `richtext`, `image`, `link` (libellé et adresse), `number`, `flag`, `select`, `list`. Un autre type demande un accord.

## Ce qui va où

| Contenu | Emplacement |
|---|---|
| Titres, paragraphes, boutons, légendes, textes alternatifs, textes des démonstrations | `config/content/<page>.php` |
| Menu, pied de page, bouton de pause, cookies | `config/content/commun.php` |
| Libellés, aides, erreurs et confirmations des formulaires | `config/content/formulaires.php` |
| Objets et textes des e-mails | `config/content/emails.php` |
| Titre et description Google | section `referencement` de chaque page |
| Noms, avantages, délais et prix des formules | tables `service_plan`, écran « Services et tarifs » |
| Articles, réalisations, offres, équipe, logos | leurs tables |
| Téléphone, e-mail, adresse, réseaux | `setting`, écran « Coordonnées » |
| Interface du dashboard lui-même | `translations/admin.fr.php`, non modifiable depuis le dashboard |

## Prix et coordonnées dans une phrase

Un prix n’est jamais écrit en chiffres dans un texte. Il est remplacé par un repère :

- `[prix:maint.essentiel]` pour une formule, `[prix:app]` pour le prix de départ d’un service ;
- `[contact:telephone]`, `[contact:email]`.

Le code d’une formule est son nom en minuscules, sans accent ni signe, avec des tirets : « Complète » donne `complete`, « Audit Data & BI » donne `audit-data-bi`.

Ainsi, un prix changé une fois l’est partout. Un repère inconnu est refusé à l’enregistrement.

## Origine des textes

- `reference/maquettes/<page>/textes.json` donne les textes affichés, section par section, dans l’ordre.
- Il ne contient que l’état de départ. Les textes des autres états (erreurs, réponses, options, résultats) sont dans les constantes et les fonctions de `comportement.js`.
- Les textes sont copiés **au caractère près**, apostrophes typographiques comprises.
- Les phrases qui commencent par « Maquette : » ne vont jamais sur le site. Leur remplacement est donné dans `05-REGLES-METIER.md`.

## Langues

Le schéma ne contient que le français. L’anglais et l’italien se saisissent dans le dashboard. Tant qu’une traduction est vide, le français s’affiche. L’agent ne traduit rien de lui-même.
