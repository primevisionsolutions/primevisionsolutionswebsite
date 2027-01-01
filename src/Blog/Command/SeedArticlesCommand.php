<?php

declare(strict_types=1);

namespace App\Blog\Command;

use App\Blog\Block\ArticleBlockCodec;
use App\Blog\Block\ArticleBlockFactory;
use App\Blog\Block\ArticleBlockInterface;
use App\Blog\Repository\ArticleRepository;
use App\Blog\Repository\ArticleTranslationRepository;
use App\Blog\Repository\PublishedArticleRepository;
use App\Blog\Service\ReadingTime;
use App\Core\Console\CommandInterface;
use App\Core\Console\ConsoleOutput;
use App\Core\Database\Database;
use App\Media\Contract\MediaStorageInterface;
use App\Shared\Enum\PublicationStatus;
use DateTimeImmutable;
use DateTimeZone;
use Throwable;

/**
 * Ajoute les dix articles de la maquette 16 (trois publiés complets, sept brouillons vides), sans modifier l'existant.
 *
 * @phpstan-type SeedArticle array{slug: string, topic: string, service: ?string, date: string, title: string, summary: string, published: bool, cover?: string, related?: list<string>, blocks?: list<ArticleBlockInterface>}
 */
final class SeedArticlesCommand implements CommandInterface
{
    private const string COVER_REL_PATH = '/public/assets/images/blog/sv65.webp';
    private const string COVER_ALT = 'Un développeur de l’agence note les mises à jour du mois sur un calendrier mural';

    public function __construct(
        private readonly Database $database,
        private readonly ArticleRepository $articles,
        private readonly ArticleTranslationRepository $translations,
        private readonly PublishedArticleRepository $published,
        private readonly ArticleBlockFactory $factory,
        private readonly ArticleBlockCodec $codec,
        private readonly ReadingTime $readingTime,
        private readonly MediaStorageInterface $media,
    ) {
    }

    public function name(): string
    {
        return 'app:seed:articles';
    }

    public function description(): string
    {
        return 'Ajoute les 10 articles du blog s’ils manquent (3 publiés, 7 brouillons, idempotent).';
    }

    /**
     * @param list<string> $arguments
     */
    public function run(array $arguments, ConsoleOutput $output): int
    {
        $this->database->transaction(function () use ($output): void {
            $importedMediaIds = [];
            try {
                $entries = $this->entries();
                $created = [];
                foreach ($entries as $entry) {
                    if ($this->articles->slugExists($entry['slug'])) {
                        $output->info(sprintf('Article %s : déjà présent', $entry['slug']));
                        continue;
                    }
                    $coverId = $this->importCoverIfNeeded($entry, $importedMediaIds);
                    $created[$this->insert($entry, $coverId)] = ['entry' => $entry, 'coverId' => $coverId];
                    $output->info(sprintf('Article %s : ajouté', $entry['slug']));
                }
                $this->linkRelated($created, array_column($entries, 'slug'));
            } catch (Throwable $exception) {
                foreach ($importedMediaIds as $mediaId) {
                    $this->media->delete($mediaId);
                }
                throw $exception;
            }
        });

        return 0;
    }

    /**
     * @param SeedArticle $entry
     * @param list<int> $importedMediaIds
     */
    private function importCoverIfNeeded(array $entry, array &$importedMediaIds): ?int
    {
        if (!isset($entry['cover'])) {
            return null;
        }
        $media = $this->media->importFile(dirname(__DIR__, 3) . $entry['cover'], 'fr', self::COVER_ALT);
        $importedMediaIds[] = $media->id;

        return $media->id;
    }

    /**
     * @param SeedArticle $entry
     */
    private function insert(array $entry, ?int $coverMediaId): int
    {
        $blocks = $entry['blocks'] ?? [];
        $bodyJson = $this->codec->encode($blocks);
        $articleId = $this->articles->insert($this->articleRow($entry, $coverMediaId, $this->readingTime->fromBlocks($blocks), []));
        $this->translations->upsertTranslation($articleId, 'fr', $entry['title'], $entry['summary'], $bodyJson, null);

        return $articleId;
    }

    /**
     * @param array<int, array{entry: SeedArticle, coverId: ?int}> $created
     * @param list<string> $allSlugs
     */
    private function linkRelated(array $created, array $allSlugs): void
    {
        $idsBySlug = $this->published->findIdsBySlugs($allSlugs);
        foreach ($created as $articleId => $data) {
            $relatedSlugs = $data['entry']['related'] ?? [];
            if ($relatedSlugs === []) {
                continue;
            }
            $relatedIds = array_values(array_filter(array_map(static fn (string $s): int => $idsBySlug[$s] ?? 0, $relatedSlugs)));
            $minutes = $this->readingTime->fromBlocks($data['entry']['blocks'] ?? []);
            $this->articles->updateWithVersion($articleId, 1, $this->articleRow($data['entry'], $data['coverId'], $minutes, $relatedIds));
        }
    }

    /**
     * @param SeedArticle $entry
     * @param list<int> $relatedIds
     * @return array<string, mixed>
     */
    private function articleRow(array $entry, ?int $coverMediaId, int $readingMinutes, array $relatedIds): array
    {
        $isPublished = $entry['published'];

        return [
            'slug' => $entry['slug'],
            'topic' => $entry['topic'],
            'status' => ($isPublished ? PublicationStatus::Published : PublicationStatus::Draft)->value,
            'published_at' => $this->parisNoonToUtc($entry['date']),
            'cover_media_id' => $coverMediaId,
            'service_code' => $entry['service'],
            'author_id' => null,
            'related_article_ids' => (string) json_encode($relatedIds, JSON_THROW_ON_ERROR),
            'is_indexable' => 1,
            'ever_published' => $isPublished ? 1 : 0,
            'reading_minutes' => $readingMinutes,
        ];
    }

    private function parisNoonToUtc(string $date): string
    {
        return (new DateTimeImmutable($date . ' 12:00:00', new DateTimeZone('Europe/Paris')))
            ->setTimezone(new DateTimeZone('UTC'))
            ->format('Y-m-d H:i:s');
    }

    /**
     * @return list<SeedArticle>
     */
    private function entries(): array
    {
        return [
            ['slug' => 'maintenance-site-web-pourquoi-combien', 'topic' => 'maint', 'service' => 'maint', 'date' => '2026-11-27', 'title' => 'Ce que coûte un site sans suivi', 'summary' => "Mises à jour, sauvegardes, sécurité\u{00A0}: ce que comprend un forfait, et ce que l’on risque sans lui.", 'published' => true, 'cover' => self::COVER_REL_PATH, 'related' => ['audit-seo-performance-site-web-guide', 'prix-site-internet-tpe-pme', 'agence-web-paris-choisir-son-agence'], 'blocks' => $this->articleA()],
            ['slug' => 'design-ui-ux-site-application', 'topic' => 'ux', 'service' => 'ux', 'date' => '2026-11-20', 'title' => "À quoi servent un audit et des maquettes\u{00A0}?", 'summary' => 'Un dessin se corrige bien plus vite qu’un site terminé.', 'published' => false],
            ['slug' => 'application-sur-mesure-entreprise', 'topic' => 'app', 'service' => 'app', 'date' => '2026-11-13', 'title' => "Quand remplacer vos tableurs par un outil métier\u{00A0}?", 'summary' => 'Les signes qui ne trompent pas, et la façon de commencer petit.', 'published' => false],
            ['slug' => 'creer-boutique-en-ligne-etapes-budget', 'topic' => 'shop', 'service' => 'shop', 'date' => '2026-10-26', 'title' => "Créer une boutique en ligne\u{00A0}: étapes, budget et pièges", 'summary' => 'Du catalogue aux mentions obligatoires, tout ce qu’il faut prévoir avant d’ouvrir.', 'published' => true, 'related' => ['prix-site-internet-tpe-pme', 'audit-seo-performance-site-web-guide', 'chatbot-ia-automatisation-pme'], 'blocks' => $this->articleC()],
            ['slug' => 'audit-seo-performance-site-web-guide', 'topic' => 'seo', 'service' => null, 'date' => '2026-10-25', 'title' => 'Pourquoi un site attire peu de contacts', 'summary' => "Vitesse, contenu, sécurité, parcours\u{00A0}: quatre endroits où regarder en premier.", 'published' => false],
            ['slug' => 'tableaux-de-bord-bi-pme-piloter-activite', 'topic' => 'data', 'service' => 'data', 'date' => '2026-10-25', 'title' => 'Piloter sa marge sans tableur', 'summary' => 'Relier la facturation, les ventes et la trésorerie dans un seul tableau de bord.', 'published' => false],
            ['slug' => 'application-mobile-pme-cout-etapes', 'topic' => 'mobile', 'service' => 'mobile', 'date' => '2026-10-24', 'title' => "Application mobile\u{00A0}: quel budget pour une PME\u{00A0}?", 'summary' => 'Les technologies, les délais et la mise en ligne sur les stores, expliqués simplement.', 'published' => false],
            ['slug' => 'agence-web-paris-choisir-son-agence', 'topic' => 'web', 'service' => 'web', 'date' => '2026-10-23', 'title' => "Comment choisir son agence web à Paris\u{00A0}?", 'summary' => 'Sept points à comparer avant de signer un devis.', 'published' => false],
            ['slug' => 'chatbot-ia-automatisation-pme', 'topic' => 'ai', 'service' => 'ai', 'date' => '2026-10-23', 'title' => "Que peut faire l’IA pour une PME\u{00A0}?", 'summary' => "Répondre, trier, relancer\u{00A0}: les usages utiles, et leurs limites.", 'published' => false],
            ['slug' => 'prix-site-internet-tpe-pme', 'topic' => 'web', 'service' => 'web', 'date' => '2026-10-23', 'title' => "Combien coûte un site internet pour une petite entreprise\u{00A0}?", 'summary' => 'Ce qui compte dans un devis, et ce qui fait monter la note.', 'published' => true, 'related' => ['agence-web-paris-choisir-son-agence', 'creer-boutique-en-ligne-etapes-budget', 'maintenance-site-web-pourquoi-combien'], 'blocks' => $this->articleB()],
        ];
    }

    /** @return list<ArticleBlockInterface> */
    private function articleA(): array
    {
        return $this->blocks([
            ['paragraph', ['html' => "Un site sans suivi continue de s’afficher, mais il se fragilise. Mises à jour, sauvegardes et surveillance\u{00A0}: un forfait démarre à [prix:maint] HT par mois."]],
            ['heading2', ['text' => 'Pourquoi un site s’use']],
            ['paragraph', ['html' => 'Un site n’est pas une affiche que l’on pose une fois pour toutes. Il repose sur des logiciels, un serveur et des services extérieurs. Chacun évolue de son côté.']],
            ['paragraph', ['html' => 'Une version récente corrige souvent une faille connue de tous. Tant que vous ne l’installez pas, la porte reste ouverte.']],
            ['heading2', ['text' => 'Ce qui arrive sans suivi']],
            ['paragraph', ['html' => 'Les problèmes sont rarement spectaculaires. Ils passent plutôt inaperçus.']],
            ['list', ['items' => ['Un formulaire n’envoie plus rien, et personne ne le remarque.', 'Le certificat de sécurité expire, et le navigateur affiche une alerte.', 'Les pages ralentissent et les visiteurs repartent.', 'Après un piratage, aucune copie récente ne permet de repartir.']]],
            ['heading2', ['text' => 'Ce que comprend un bon suivi']],
            ['heading3', ['text' => 'Tous les mois']],
            ['paragraph', ['html' => 'Les mises à jour sont installées, puis les pages importantes et les formulaires sont vérifiés.']],
            ['heading3', ['text' => 'En permanence']],
            ['paragraph', ['html' => 'Une surveillance prévient dès que le site ne répond plus. Les sauvegardes partent sur un autre serveur.']],
            ['callout', ['title' => 'Notre conseil', 'text' => 'Demandez à voir le dernier compte rendu d’intervention. S’il n’existe pas, le suivi n’existe sans doute pas non plus.']],
            ['heading2', ['text' => 'Vérifier ses sauvegardes']],
            ['paragraph', ['html' => 'Une sauvegarde ne vaut que si elle fonctionne le jour où l’on en a besoin.']],
            ['terms', ['items' => [['term' => 'La date', 'description' => 'La dernière copie correspond au rythme de votre activité.'], ['term' => 'Le contenu', 'description' => 'Elle comprend les fichiers et la base de données.'], ['term' => 'L’endroit', 'description' => 'Elle se trouve ailleurs que sur le serveur du site.'], ['term' => 'Le test', 'description' => 'Une remise en route a déjà été essayée.']]]],
            ['heading2', ['text' => 'Combien prévoir chaque mois']],
            ['paragraph', ['html' => 'Nos trois forfaits sont sans durée minimale.']],
            ['table', ['headers' => ['Formule', 'HT par mois', 'Ce qui est compris'], 'rows' => [['Essentiel', '[prix:maint.essentiel]', 'Mises à jour de sécurité, sauvegardes, surveillance de disponibilité'], ['Équilibre', '[prix:maint.equilibre]', 'Tout le forfait Essentiel, 2 h de modifications par mois, rapport mensuel'], ['Premium', '[prix:maint.premium]', 'Tout le forfait Équilibre, 5 h de modifications par mois, intervention prioritaire']]]],
            ['paragraph', ['html' => 'Une petite intervention ponctuelle reste possible. Elle règle un problème, mais ne remplace pas une surveillance.']],
            ['heading2', ['text' => 'Questions fréquentes']],
            ['faq', ['items' => [['question' => "Un petit site a-t-il besoin de suivi\u{00A0}?", 'answer' => 'Oui, mais peu. Le forfait Essentiel suffit à un site de quelques pages.'], ['question' => "Pouvez-vous suivre un site que vous n’avez pas créé\u{00A0}?", 'answer' => 'Oui, après un état des lieux. Nous vous disons ce qui doit être corrigé avant de commencer.'], ['question' => "Puis-je arrêter quand je veux\u{00A0}?", 'answer' => 'Oui. Le forfait est mensuel et sans durée minimale.']]]],
        ]);
    }

    /** @return list<ArticleBlockInterface> */
    private function articleB(): array
    {
        return $this->blocks([
            ['paragraph', ['html' => 'Chez nous, un site d’une page commence à [prix:web.essentiel] HT et un site complet à [prix:web.professionnel] HT. Le nombre de pages, les textes et les fonctions font varier le prix.']],
            ['heading2', ['text' => 'Les prix de départ']],
            ['paragraph', ['html' => 'Ces montants donnent un ordre de grandeur. Le devis écrit fixe le prix exact.']],
            ['table', ['headers' => ['Formule', 'Prix de départ HT', 'Délai'], 'rows' => [['Essentiel', '[prix:web.essentiel]', '1 à 2 semaines'], ['Professionnel', '[prix:web.professionnel]', '3 à 4 semaines'], ['Sur mesure', '[prix:web.sur-mesure]', '5 à 8 semaines']]]],
            ['heading2', ['text' => 'Ce qui fait varier le prix']],
            ['list', ['items' => ['Le nombre de pages différentes à dessiner.', 'Les textes et les photos, selon qui les prépare.', "Les fonctions\u{00A0}: réservation, espace client, paiement.", 'La reprise du contenu d’un ancien site.']]],
            ['callout', ['title' => 'Notre conseil', 'text' => 'Commencez par la liste des actions que vos visiteurs doivent pouvoir faire. Le reste peut attendre une deuxième étape.']],
            ['heading2', ['text' => 'Les frais à ne pas oublier']],
            ['heading3', ['text' => 'Chaque année']],
            ['paragraph', ['html' => 'Le nom de domaine et l’hébergement se renouvellent. Demandez leur montant avant de signer.']],
            ['heading3', ['text' => 'Chaque mois, si vous le souhaitez']],
            ['paragraph', ['html' => 'Un <a href="/maintenance-site-web">forfait de suivi</a> couvre les mises à jour, les sauvegardes et la surveillance, à partir de [prix:maint] HT.']],
            ['heading2', ['text' => 'Comparer deux devis']],
            ['paragraph', ['html' => 'Deux devis au même prix peuvent cacher deux projets très différents.']],
            ['terms', ['items' => [['term' => 'Les pages', 'description' => 'Leur nombre est écrit, et les modèles aussi.'], ['term' => 'Les textes', 'description' => 'On sait qui les rédige et qui les met en ligne.'], ['term' => 'Les corrections', 'description' => 'Le nombre d’allers-retours est précisé.'], ['term' => 'La propriété', 'description' => 'Le site, le nom de domaine et les accès sont à vous.']]]],
            ['heading2', ['text' => 'Questions fréquentes']],
            ['faq', ['items' => [['question' => "Combien de temps faut-il\u{00A0}?", 'answer' => 'De une à deux semaines pour une page, de trois à quatre pour un site complet.'], ['question' => "Le référencement est-il compris\u{00A0}?", 'answer' => "Les bases le sont dès la formule Professionnel\u{00A0}: titres, descriptions, structure des pages et vitesse."], ['question' => "Peut-on commencer petit\u{00A0}?", 'answer' => 'Oui. Un site d’une page peut grandir plus tard, sans repartir de zéro.']]]],
        ]);
    }

    /** @return list<ArticleBlockInterface> */
    private function articleC(): array
    {
        return $this->blocks([
            ['paragraph', ['html' => "Une bonne boutique tient à peu de choses\u{00A0}: des fiches claires, un panier court, des frais annoncés tôt. Comptez à partir de [prix:shop] HT pour vous lancer."]],
            ['heading2', ['text' => 'Les étapes, dans l’ordre']],
            ['terms', ['items' => [['term' => 'Choisir ce que vous vendez', 'description' => 'Les produits, les prix, la marge et les quantités.'], ['term' => 'Préparer le catalogue', 'description' => 'Des photos nettes, des descriptions utiles, les tailles et les couleurs.'], ['term' => 'Organiser la livraison', 'description' => 'Les zones, les délais, les tarifs et les retours.'], ['term' => 'Mettre en place le paiement', 'description' => 'Un service reconnu, relié à votre compte.'], ['term' => 'Passer une vraie commande', 'description' => 'Du panier au colis, comme le ferait un client.'], ['term' => 'Ouvrir, puis ajuster', 'description' => 'Les premières ventes montrent ce qu’il faut simplifier.']]]],
            ['heading2', ['text' => 'Une fiche produit qui rassure']],
            ['list', ['items' => ['Plusieurs photos, dont une qui montre la taille réelle.', 'Le prix toutes taxes comprises.', 'La disponibilité et le délai de livraison.', 'Les conditions de retour, sans avoir à les chercher.']]],
            ['heading2', ['text' => 'Les textes obligatoires en France']],
            ['paragraph', ['html' => 'Avant d’ouvrir, plusieurs informations doivent être en ligne.']],
            ['list', ['items' => ['Les mentions légales et les conditions générales de vente.', 'Le droit de rétractation, de 14 jours pour la plupart des ventes aux particuliers.', 'Les coordonnées d’un médiateur de la consommation.', 'La politique de confidentialité.']]],
            ['callout', ['title' => 'Notre conseil', 'text' => "Faites relire ces textes par un professionnel du droit\u{00A0}: ils dépendent de ce que vous vendez."]],
            ['heading2', ['text' => 'Le budget à prévoir']],
            ['table', ['headers' => ['Formule', 'Prix de départ HT', 'Délai'], 'rows' => [['Démarrage', '[prix:shop.demarrage]', '3 à 4 semaines'], ['Complète', '[prix:shop.complete]', '5 à 7 semaines'], ['Avancée', '[prix:shop.avancee]', '8 à 12 semaines']]]],
            ['paragraph', ['html' => 'Ajoutez l’hébergement, les photos et les frais de votre prestataire de paiement. Le <a href="/simulateur">simulateur</a> donne une première estimation.']],
            ['heading2', ['text' => 'Le piège le plus courant']],
            ['paragraph', ['html' => 'Vouloir tout ouvrir le premier jour. Un catalogue court et deux modes de livraison suffisent pour apprendre. Les codes promo et les avis viendront avec les ventes.']],
            ['heading2', ['text' => 'Questions fréquentes']],
            ['faq', ['items' => [['question' => "Combien de produits puis-je vendre\u{00A0}?", 'answer' => 'Jusqu’à 50 avec la formule Démarrage. Le catalogue est illimité à partir de la formule Complète.'], ['question' => "Puis-je gérer la boutique moi-même\u{00A0}?", 'answer' => 'Oui. Vous suivez les commandes et le catalogue depuis un espace simple, que nous vous montrons à la livraison.'], ['question' => "Faut-il aussi vendre sur une place de marché\u{00A0}?", 'answer' => 'Les deux se complètent. Votre boutique garde l’avantage de vous appartenir, avec vos clients et vos données.']]]],
        ]);
    }

    /**
     * @param list<array{0: string, 1: array<string, mixed>}> $specs
     * @return list<ArticleBlockInterface>
     */
    private function blocks(array $specs): array
    {
        $list = [];
        foreach ($specs as [$type, $data]) {
            $block = $this->factory->build($type, $data);
            if ($block !== null) {
                $list[] = $block;
            }
        }

        return $list;
    }
}
