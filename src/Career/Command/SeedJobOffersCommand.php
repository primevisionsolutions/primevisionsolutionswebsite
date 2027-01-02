<?php

declare(strict_types=1);

namespace App\Career\Command;

use App\Career\Enum\JobOfferStatus;
use App\Career\Repository\JobOfferRepository;
use App\Career\Repository\JobOfferTranslationRepository;
use App\Core\Console\CommandInterface;
use App\Core\Console\ConsoleOutput;
use App\Core\Database\Database;

/**
 * Ajoute les sept offres d'emploi de la maquette 18 (trois publiées, quatre brouillons), sans modifier l'existant.
 *
 * @phpstan-type SeedOffer array{slug: string, reference: string, skills: string, is_featured: bool, published: bool, title: string, department: string, contract_type: string, location: string, remote_policy: string, work_hours: string, salary: string, experience: string, summary: string, description_html: string, missions: list<string>, profile: list<string>, benefits: list<string>}
 */
final class SeedJobOffersCommand implements CommandInterface
{
    public function __construct(
        private readonly Database $database,
        private readonly JobOfferRepository $offers,
        private readonly JobOfferTranslationRepository $translations,
    ) {
    }

    public function name(): string
    {
        return 'app:seed:job-offers';
    }

    public function description(): string
    {
        return 'Ajoute les 7 offres d’emploi si elles manquent (3 publiées, 4 brouillons, idempotent).';
    }

    /**
     * @param list<string> $arguments
     */
    public function run(array $arguments, ConsoleOutput $output): int
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->database->transaction(function () use ($output, $now): void {
            foreach ($this->entries() as $entry) {
                if ($this->offers->slugExists($entry['slug'])) {
                    $output->info(sprintf('Offre %s : déjà présente', $entry['slug']));
                    continue;
                }
                $this->insertOffer($entry, $now);
                $output->info(sprintf('Offre %s : ajoutée', $entry['slug']));
            }
        });

        return 0;
    }

    /** @param SeedOffer $entry */
    private function insertOffer(array $entry, string $now): void
    {
        $offerId = $this->offers->insert([
            'slug' => $entry['slug'],
            'reference' => $entry['reference'],
            'skills' => $entry['skills'],
            'is_featured' => $entry['is_featured'] ? 1 : 0,
            'status' => $entry['published'] ? JobOfferStatus::Published->value : JobOfferStatus::Draft->value,
            'published_at' => $entry['published'] ? $now : null,
            'is_indexable' => 1,
            'ever_published' => $entry['published'] ? 1 : 0,
        ]);

        $this->translations->upsertTranslation($offerId, 'fr', [
            'title' => $entry['title'],
            'department' => $entry['department'],
            'contract_type' => $entry['contract_type'],
            'location' => $entry['location'],
            'remote_policy' => $entry['remote_policy'],
            'work_hours' => $entry['work_hours'],
            'salary' => $entry['salary'],
            'experience' => $entry['experience'],
            'skills' => $entry['skills'],
            'summary' => $entry['summary'],
            'description_html' => $entry['description_html'],
            'missions_json' => json_encode($entry['missions'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'profile_json' => json_encode($entry['profile'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'benefits_json' => json_encode($entry['benefits'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'seo_title' => '',
        ]);
    }

    /** @return list<SeedOffer> */
    private function entries(): array
    {
        return [
            $this->designerOffer(),
            $this->phpOffer(),
            $this->draftOffer('developpeur-full-stack-java-angular', 'Développeur full stack Java et Angular (H/F)', 'Développement', 'Faire évoluer des applications métier et des espaces clients.', '2 à 3 jours de télétravail', 'Java, Spring Boot, Angular, PostgreSQL', true),
            $this->draftOffer('data-engineer-ia-automatisation', 'Ingénieur données et automatisation IA (H/F)', 'Données et IA', 'Relier les données de nos clients, bâtir leurs tableaux de bord et leurs assistants.', '2 à 3 jours de télétravail', 'Python, SQL, ETL, API REST', false),
            $this->clientRelationsOffer(),
            $this->draftOffer('commercial-b2b-solutions-digitales', 'Commercial solutions digitales (H/F)', 'Commercial', 'Conseiller les dirigeants de petites entreprises et suivre leur projet jusqu’à la signature.', 'Télétravail possible', 'Vente conseil, Négociation, CRM', false),
            $this->draftOffer('chef-de-projet-digital', 'Chef de projet digital (H/F)', 'Gestion de projet', 'Tenir le cap d’un projet, du cadrage à la mise en ligne, avec le client et l’équipe.', 'Télétravail possible', 'Scrum, Cadrage, Recette', false),
        ];
    }

    /** @return SeedOffer */
    private function designerOffer(): array
    {
        return $this->publishedOffer(
            'designer-ui-ux-product', 'PVS-UX-01', 'Figma, Design system, Prototypage, Recherche utilisateur, Accessibilité', true,
            'Designer UI/UX (H/F)', 'Design', '2 à 3 jours par semaine', 'Selon l’expérience', '2 à 5 ans',
            'Dessiner des sites et des applications clairs, de la première maquette au prototype.',
            '<p>Chez nous, un projet commence par une maquette claire, validée avant la première ligne de code. Vous dessinez des sites, des boutiques et des applications, sur ordinateur comme sur téléphone.</p><p>Vous travaillez à côté des développeurs. Ce qui est mis en ligne ressemble à ce que vous avez dessiné.</p>',
            [
                'Organiser les pages et les parcours pour qu’on s’y retrouve tout de suite.',
                'Créer les maquettes et les prototypes cliquables dans Figma.',
                'Construire et documenter des bibliothèques de composants.',
                'Veiller aux contrastes, à la lisibilité et au confort tactile.',
                'Présenter vos choix aux clients et suivre l’intégration.',
            ],
            [
                'Une première expérience de 2 à 5 ans en design d’interface.',
                "Une très bonne maîtrise de Figma\u{00A0}: composants, variables, prototypes.",
                'Le goût de la typographie et des détails.',
                'Une idée claire de ce que permettent HTML et CSS.',
                'Un portfolio en ligne, si vous en avez un.',
            ],
            [
                'Un MacBook Pro, un écran 4K et vos licences',
                "35\u{00A0}h par semaine, du temps pour la veille",
                'Mutuelle et titres-restaurant',
                "Transports remboursés à 50\u{00A0}%",
            ],
        );
    }

    /** @return SeedOffer */
    private function phpOffer(): array
    {
        return $this->publishedOffer(
            'developpeur-senior-php-symfony', 'PVS-TECH-02', 'PHP 8, Symfony, Doctrine, API Platform, MySQL, Redis, PHPUnit', true,
            'Développeur senior PHP et Symfony (H/F)', 'Développement', 'Jusqu’à 3 jours par semaine', 'Selon l’expérience', '5 ans et plus',
            'Construire le cœur de nos sites, de nos boutiques et de nos applications.',
            "<p>Vous êtes la personne de référence sur PHP et Symfony. Vous concevez des applications rapides, sûres et faciles à faire évoluer.</p><p>Les projets sont variés\u{00A0}: outils métier, boutiques, connexions entre logiciels. Vous partagez aussi votre expérience avec l’équipe.</p>",
            [
                'Définir l’architecture et développer avec PHP 8 et Symfony.',
                'Concevoir des API et des connexions avec les outils des clients.',
                'Garantir la sécurité, la rapidité et la qualité des données.',
                'Écrire les tests automatisés et tenir la chaîne de livraison.',
                'Participer aux choix techniques et accompagner les collègues.',
            ],
            [
                'Au moins 5 ans de développement PHP, dont une bonne part avec Symfony.',
                'Une excellente connaissance de Doctrine, de MySQL et des principes SOLID.',
                'Un intérêt réel pour la performance et la sécurité.',
                'La capacité d’expliquer un sujet technique simplement.',
            ],
            [
                'Un poste de travail choisi avec vous',
                'Un budget pour les livres et les conférences',
                'Mutuelle et titres-restaurant',
                "Transports remboursés à 50\u{00A0}%",
            ],
        );
    }

    /** @return SeedOffer */
    private function clientRelationsOffer(): array
    {
        return $this->publishedOffer(
            'teleconseiller-relation-client', 'PVS-CRC-01', 'Accueil téléphonique, Prise de rendez-vous, CRM, Suivi client', false,
            'Chargé de relation client (H/F)', 'Relation client', 'Partiel, après intégration', 'Fixe et primes mensuelles', '1 à 3 ans',
            'Accueillir les entreprises au téléphone, comprendre leur projet, fixer les rendez-vous.',
            '<p>Vous êtes la première voix de l’agence. Vous rappelez les personnes qui nous ont écrit, vous comprenez leur besoin et vous les orientez.</p><p>Pas de plateau d’appels ici. Vous travaillez avec toute l’équipe, en journée, du lundi au vendredi. Nous vous formons à nos métiers.</p>',
            [
                'Rappeler rapidement les personnes qui ont demandé un contact.',
                'Comprendre leur projet et leur calendrier.',
                'Fixer les rendez-vous dans les agendas de l’équipe.',
                'Prendre des nouvelles des clients et transmettre leurs demandes.',
                'Tenir à jour les fiches et les comptes rendus.',
            ],
            [
                'Une première expérience au téléphone, en accueil ou en assistanat.',
                'Une voix agréable et une écriture soignée.',
                'De l’organisation et de la ponctualité.',
                "De la curiosité pour le numérique\u{00A0}: le reste s’apprend ici.",
            ],
            [
                'Une formation complète à votre arrivée',
                'Aucun travail le week-end',
                'Une évolution possible vers un poste commercial',
                "Mutuelle, titres-restaurant, transports à 50\u{00A0}%",
            ],
        );
    }

    /**
     * @param list<string> $missions
     * @param list<string> $profile
     * @param list<string> $benefits
     * @return SeedOffer
     */
    private function publishedOffer(
        string $slug, string $reference, string $skills, bool $featured, string $title, string $department,
        string $remote, string $salary, string $experience, string $summary, string $descriptionHtml,
        array $missions, array $profile, array $benefits,
    ): array {
        return [
            'slug' => $slug, 'reference' => $reference, 'skills' => $skills, 'is_featured' => $featured, 'published' => true,
            'title' => $title, 'department' => $department, 'contract_type' => 'CDI', 'location' => 'Paris 8e',
            'remote_policy' => $remote, 'work_hours' => "35\u{00A0}h", 'salary' => $salary, 'experience' => $experience,
            'summary' => $summary, 'description_html' => $descriptionHtml, 'missions' => $missions, 'profile' => $profile, 'benefits' => $benefits,
        ];
    }

    /** @return SeedOffer */
    private function draftOffer(string $slug, string $title, string $department, string $summary, string $remote, string $skills, bool $featured): array
    {
        return [
            'slug' => $slug, 'reference' => '', 'skills' => $skills, 'is_featured' => $featured, 'published' => false,
            'title' => $title, 'department' => $department, 'contract_type' => 'CDI', 'location' => '',
            'remote_policy' => $remote, 'work_hours' => "35\u{00A0}h", 'salary' => '', 'experience' => '',
            'summary' => $summary, 'description_html' => '', 'missions' => [], 'profile' => [], 'benefits' => [],
        ];
    }
}
