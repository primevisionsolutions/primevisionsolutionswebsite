<?php

declare(strict_types=1);

// Mots sans valeur de recherche, mots qui annoncent une question de prix, et longueurs des extraits.
return [
    'stopwords' => [
        'alors', 'aussi', 'autre', 'avec', 'avez', 'avoir', 'bien', 'bonjour', 'bonsoir', 'ça', 'cela', 'ces', 'cette', 'chez',
        'comme', 'comment', 'coup', 'dans', 'des', 'donc', 'elle', 'elles', 'encore', 'est', 'et', 'être', 'faire', 'fait', 'faites', 'faut',
        'ils', 'les', 'leur', 'leurs', 'mais', 'merci', 'mes', 'moi', 'mon', 'nos', 'notre', 'nous', 'par', 'pas', 'peut',
        'peux', 'plus', 'pour', 'pourquoi', 'pouvez', 'quand', 'que', 'quel', 'quelle', 'quels', 'quelles', 'qui', 'quoi',
        'sans', 'sera', 'serait', 'ses', 'son', 'sont', 'sous', 'suis', 'sur', 'tes', 'toi', 'ton', 'tous', 'tout', 'toute', 'très', 'une',
        'veux', 'veut', 'voici', 'voila', 'voilà', 'vos', 'votre', 'vous', 'voudrais',
        'the', 'and', 'you', 'for', 'what', 'how', 'can', 'are', 'your', 'with',
        'this', 'that', 'these', 'those', 'have', 'has', 'had', 'from', 'when', 'where', 'which', 'who',
        'does', 'did', 'will', 'would', 'could', 'should', 'want', 'need', 'like', 'know', 'tell',
        'hello', 'hi', 'hey', 'good', 'please', 'thanks', 'thank', 'about', 'into', 'much', 'many',
        'more', 'some', 'any', 'but', 'not', 'our', 'all', 'also', 'just', 'very',
    ],
    'price_words' => [
        'prix', 'coût', 'cout', 'coûte', 'coute', 'tarif', 'combien', 'budget', 'formule', 'devis', 'cher',
        'price', 'prices', 'pricing', 'cost', 'costs', 'rate', 'rates', 'quote', 'plan', 'plans',
        'package', 'packages', 'fee', 'fees', 'expensive', 'cheap', 'monthly', 'euro', 'euros',
    ],
];
