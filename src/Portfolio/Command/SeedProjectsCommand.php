<?php

declare(strict_types=1);

namespace App\Portfolio\Command;

use App\Blog\Contract\ArticleChoiceProviderInterface;
use App\Core\Console\CommandInterface;
use App\Core\Console\ConsoleOutput;
use App\Core\Database\Database;
use App\Portfolio\Enum\ProjectKind;
use App\Portfolio\Repository\ProjectRepository;
use App\Portfolio\Repository\ProjectTranslationRepository;
use App\Shared\Enum\PublicationStatus;

/**
 * Ajoute les quatre prototypes des maquettes 14 et 15 et les relie à leurs articles, sans écraser l'existant.
 *
 * @phpstan-type Prototype array{slug: string, demoKey: string, service: string, position: int, technologies: list<string>, texts: array<string, string>, points: list<string>, solution: list<array{title: string, text: string}>, contents: list<string>}
 */
final class SeedProjectsCommand implements CommandInterface
{
    private const int YEAR = 2026;
    private const string DISCLAIMER = 'Projet de démonstration conçu par notre équipe. L’entreprise et les chiffres affichés sont fictifs.';
    /** @var array<string, string> */
    private const array SEO_TITLES = [
        'conception-d-une-plateforme-web-premium-pour-un-cabinet-d-architecture' => 'Site vitrine pour cabinet d’architecture | Prime Vision',
        'developpement-d-une-application-web-de-gestion-pour-restaurants' => 'Application de gestion pour restaurants | Prime Vision',
        'refonte-ux-ui-d-une-plateforme-de-gestion-pour-cabinets-medicaux' => 'Refonte logiciel pour cabinets médicaux | Prime Vision',
    ];
    /** @var array<string, list<string>> */
    private const array ARTICLE_LINKS = [
        'developpement-d-une-application-web-de-gestion-pour-restaurants' => ['application-sur-mesure-entreprise', 'maintenance-site-web-pourquoi-combien', 'design-ui-ux-site-application'],
        'conception-d-une-plateforme-web-premium-pour-un-cabinet-d-architecture' => ['prix-site-internet-tpe-pme', 'agence-web-paris-choisir-son-agence', 'audit-seo-performance-site-web-guide'],
        'automatisation-des-demandes-clients-et-chatbot-ia-pour-un-centre-automobile' => ['chatbot-ia-automatisation-pme', 'maintenance-site-web-pourquoi-combien', 'design-ui-ux-site-application'],
        'refonte-ux-ui-d-une-plateforme-de-gestion-pour-cabinets-medicaux' => ['design-ui-ux-site-application', 'maintenance-site-web-pourquoi-combien', 'application-sur-mesure-entreprise'],
    ];

    public function __construct(
        private readonly Database $database,
        private readonly ProjectRepository $projects,
        private readonly ProjectTranslationRepository $translations,
        private readonly ArticleChoiceProviderInterface $articles,
    ) {
    }

    public function name(): string
    {
        return 'app:seed:projects';
    }

    public function description(): string
    {
        return 'Ajoute les 4 réalisations de démonstration si elles manquent et les relie à leurs articles (idempotent).';
    }

    /**
     * @param list<string> $arguments
     */
    public function run(array $arguments, ConsoleOutput $output): int
    {
        $this->database->transaction(function () use ($output): void {
            $created = [];
            foreach ($this->prototypes() as $prototype) {
                $exists = $this->projects->slugExists($prototype['slug']);
                if (!$exists) {
                    $created[$this->insert($prototype)] = $prototype;
                }
                $output->info(sprintf('Réalisation %s : %s', $prototype['texts']['name'], $exists ? 'déjà présente' : 'ajoutée'));
            }
            $this->linkTogether($created);
            $this->linkArticles($output);
        });

        return 0;
    }

    /**
     * @param Prototype $prototype
     */
    private function insert(array $prototype): int
    {
        $projectId = $this->projects->insert($this->projectRow($prototype, []));
        $this->translations->upsertTranslation($projectId, 'fr', $prototype['texts'] + [
            'approach_points_json' => $this->encode($prototype['points']),
            'solution_json' => $this->encode($prototype['solution']),
            'contents_json' => $this->encode($prototype['contents']),
            'disclaimer' => self::DISCLAIMER,
            'seo_title' => self::SEO_TITLES[$prototype['slug']] ?? null,
        ]);

        return $projectId;
    }

    /**
     * Relie entre eux les projets ajoutés, comme dans les maquettes.
     *
     * @param array<int, Prototype> $created
     */
    private function linkTogether(array $created): void
    {
        foreach ($created as $projectId => $prototype) {
            $related = array_values(array_diff(array_keys($created), [$projectId]));
            $this->projects->updateWithVersion($projectId, 1, $this->projectRow($prototype, $related));
        }
    }

    /** Relie chaque réalisation à ses trois articles si sa liste d'articles est encore vide. */
    private function linkArticles(ConsoleOutput $output): void
    {
        $allSlugs = array_values(array_unique(array_merge(...array_values(self::ARTICLE_LINKS))));
        $idsBySlug = $this->articles->findIdsBySlugs($allSlugs);
        foreach (self::ARTICLE_LINKS as $projectSlug => $articleSlugs) {
            $ids = [];
            foreach ($articleSlugs as $articleSlug) {
                if (isset($idsBySlug[$articleSlug])) {
                    $ids[] = $idsBySlug[$articleSlug];
                }
            }
            if (count($ids) !== count($articleSlugs)) {
                $output->info(sprintf('Articles manquants pour %s : lancez app:seed:articles puis relancez app:seed:projects.', $projectSlug));
                continue;
            }
            $linked = $this->projects->linkArticlesIfEmpty($projectSlug, $ids);
            $output->info(sprintf('Liens d’articles pour %s : %s', $projectSlug, $linked ? 'ajoutés' : 'déjà présents ou projet absent'));
        }
    }

    /**
     * @param Prototype $prototype
     * @param list<int> $relatedIds
     * @return array<string, mixed>
     */
    private function projectRow(array $prototype, array $relatedIds): array
    {
        return [
            'slug' => $prototype['slug'],
            'kind' => ProjectKind::Prototype->value,
            'service_code' => $prototype['service'],
            'year' => self::YEAR,
            'position' => $prototype['position'],
            'status' => PublicationStatus::Published->value,
            'published_at' => gmdate('Y-m-d H:i:s'),
            'cover_media_id' => null,
            'gallery_json' => '[]',
            'demo_key' => $prototype['demoKey'],
            'technologies_json' => $this->encode($prototype['technologies']),
            'related_article_ids' => '[]',
            'related_project_ids' => $this->encode($relatedIds),
            'is_indexable' => 1,
            'ever_published' => 1,
        ];
    }

    /**
     * @param array<mixed> $value
     */
    private function encode(array $value): string
    {
        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    /** @return list<Prototype> */
    private function prototypes(): array
    {
        return [$this->projectAutocare(), $this->projectNova(), $this->projectRestopilot(), $this->projectMediflow()];
    }

    /** @return Prototype */
    private function projectAutocare(): array
    {
        return [
            'slug' => 'automatisation-des-demandes-clients-et-chatbot-ia-pour-un-centre-automobile',
            'demoKey' => 'autocare-connect', 'service' => 'ai', 'position' => 1,
            'technologies' => ['Python', 'FastAPI', 'OpenAI API', 'JavaScript', 'React', 'PostgreSQL', 'n8n', 'REST API'],
            'texts' => [
                'name' => 'Autocare Connect',
                'title' => 'Un assistant IA pour un centre automobile',
                'sector' => 'Centre automobile',
                'duration' => '4 semaines',
                'summary' => 'Il répond aux automobilistes, comprend leur demande et réserve le bon créneau.',
                'card_text' => 'Un garage qui répond, trie et réserve, même le dimanche soir.',
                'context_html' => '<p>Dans un garage, le téléphone sonne pendant que les mains sont prises. Horaires, prix d’une révision, créneaux libres : les mêmes questions reviennent chaque jour.</p>',
                'approach_html' => '<p>Nous avons classé les demandes avant d’écrire la moindre réponse.</p>',
            ],
            'points' => ['Repérer les questions que l’assistant peut traiter seul.', 'Relier la prise de rendez-vous à l’agenda de l’atelier.', 'Prévoir le passage à une personne dès que le cas se complique.'],
            'solution' => [
                ['title' => 'Une conversation simple', 'text' => 'L’automobiliste écrit avec ses mots. L’assistant demande le modèle et le kilométrage, puis propose deux créneaux.'],
                ['title' => 'Un suivi sans ressaisie', 'text' => 'Chaque demande arrive classée dans le tableau de bord. La confirmation et le rappel partent seuls.'],
            ],
            'contents' => ['Réponses à toute heure', 'Demandes classées par type', 'Rendez-vous selon les disponibilités', 'Confirmations et rappels', 'Historique des conversations', 'Relais vers un conseiller'],
        ];
    }

    /** @return Prototype */
    private function projectNova(): array
    {
        return [
            'slug' => 'conception-d-une-plateforme-web-premium-pour-un-cabinet-d-architecture',
            'demoKey' => 'atelier-nova', 'service' => 'web', 'position' => 2,
            'technologies' => ['HTML5', 'CSS3', 'JavaScript', 'Bootstrap 5', 'PHP'],
            'texts' => [
                'name' => 'Atelier Nova',
                'title' => 'Un site vitrine pour un cabinet d’architecture',
                'sector' => 'Cabinet d’architecture',
                'duration' => '5 semaines',
                'summary' => 'Sept pages où les projets occupent toute la place, du premier regard à la prise de contact.',
                'card_text' => 'Un site d’architecte où les projets parlent avant les mots.',
                'context_html' => '<p>Un cabinet d’architecture se choisit d’abord avec les yeux. Son site doit montrer le travail en grand et rester rapide.</p>',
                'approach_html' => '<p>Peu de mots, de grandes photographies et beaucoup d’air.</p>',
            ],
            'points' => ['Ouvrir sur un seul projet, en pleine largeur.', 'Ranger le catalogue par type de projet.', 'Réduire la demande de contact à trois questions.'],
            'solution' => [
                ['title' => 'Un catalogue qui se parcourt', 'text' => 'Un clic suffit pour passer des logements aux réhabilitations. Chaque fiche réunit les images, la surface et les matières.'],
                ['title' => 'Une demande bien préparée', 'text' => 'Le formulaire recueille l’essentiel. L’architecte rappelle en connaissant déjà le projet.'],
            ],
            'contents' => ['Sept pages sur mesure', 'Catalogue filtré', 'Galeries en haute définition', 'Demande de consultation', 'Affichage adapté au téléphone', 'Bases du référencement'],
        ];
    }

    /** @return Prototype */
    private function projectRestopilot(): array
    {
        return [
            'slug' => 'developpement-d-une-application-web-de-gestion-pour-restaurants',
            'demoKey' => 'restopilot', 'service' => 'app', 'position' => 3,
            'technologies' => ['Angular', 'TypeScript', 'Node.js', 'PostgreSQL', 'REST API'],
            'texts' => [
                'name' => 'Restopilot',
                'title' => 'Une application de gestion pour les restaurants',
                'sector' => 'Restaurant',
                'duration' => '6 semaines',
                'summary' => 'La salle, la cuisine et les stocks réunis sur un seul écran, mis à jour en direct.',
                'card_text' => 'La salle, la cuisine et les stocks sur un seul écran.',
                'context_html' => '<p>Pendant un service, tout arrive en même temps : les réservations, les commandes en salle, les ventes à emporter. L’information circule à voix haute, et parfois elle se perd.</p>',
                'approach_html' => '<p>Nous sommes partis des gestes de l’équipe, pas d’une liste de fonctions.</p>',
            ],
            'points' => ['Une action courante tient en un appui.', 'Chaque poste ne voit que ce qui le concerne.', 'Tout fonctionne aussi bien sur tablette que sur ordinateur.'],
            'solution' => [
                ['title' => 'Commandes et tables', 'text' => 'La commande prise en salle s’affiche aussitôt en cuisine. Quand elle est prête, la table change de couleur sur le plan.'],
                ['title' => 'Stocks et ventes', 'text' => 'Les quantités baissent au fil du service. Une alerte prévient avant la rupture, et la recette se lit en direct.'],
            ],
            'contents' => ['Plan de salle en direct', 'Commandes sur place et à emporter', 'Réservations et disponibilités', 'Stocks et alertes de seuil', 'Statistiques de ventes', 'Accès selon le rôle'],
        ];
    }

    /** @return Prototype */
    private function projectMediflow(): array
    {
        return [
            'slug' => 'refonte-ux-ui-d-une-plateforme-de-gestion-pour-cabinets-medicaux',
            'demoKey' => 'mediflow', 'service' => 'ux', 'position' => 4,
            'technologies' => ['Figma', 'HTML5', 'CSS3', 'JavaScript', 'Bootstrap 5'],
            'texts' => [
                'name' => 'Mediflow',
                'title' => 'La refonte d’un logiciel pour cabinets médicaux',
                'sector' => 'Cabinet médical',
                'duration' => '3 semaines',
                'summary' => 'Un agenda lisible d’un coup d’œil et des dossiers qui montrent l’essentiel d’abord.',
                'card_text' => 'Un agenda médical redessiné pour être lu d’un coup d’œil.',
                'context_html' => '<p>Un logiciel médical s’enrichit d’année en année, jusqu’à devenir difficile à lire. Au secrétariat, chaque seconde passée à chercher se paie au téléphone.</p>',
                'approach_html' => '<p>Nous avons gardé les fonctions et repensé leur ordre.</p>',
            ],
            'points' => ['Montrer les trois agendas côte à côte.', 'Placer la salle d’attente toujours au même endroit.', 'Garder des contrastes forts et des textes lisibles.'],
            'solution' => [
                ['title' => 'Un agenda clair', 'text' => 'Une couleur par type de rendez-vous, un trait pour l’heure qu’il est. Les créneaux libres se voient immédiatement.'],
                ['title' => 'Des composants communs', 'text' => 'Boutons, champs et cartes suivent les mêmes règles partout. Les prochains écrans se construisent plus vite.'],
            ],
            'contents' => ['Agenda à plusieurs praticiens', 'Dossiers patients simplifiés', 'Prise de rendez-vous rapide', 'Bibliothèque de composants', 'Composants à fort contraste', 'Maquettes pour ordinateur et tablette'],
        ];
    }
}
