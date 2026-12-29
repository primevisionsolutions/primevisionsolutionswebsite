<?php

declare(strict_types=1);

namespace App\Catalog\Command;

use App\Catalog\Repository\ServiceRepository;
use App\Core\Console\CommandInterface;
use App\Core\Console\ConsoleOutput;

/**
 * Initialise les huit services et vingt-quatre formules selon reference/maquettes/12-tarifs/textes.json.
 */
final class SeedCatalogCommand implements CommandInterface
{
    public function __construct(
        private readonly ServiceRepository $repository,
    ) {
    }

    public function name(): string
    {
        return 'app:seed:catalog';
    }

    public function description(): string
    {
        return 'Insère ou met à jour les 8 services et les 24 formules tarifaires (idempotent).';
    }

    /**
     * @param list<string> $arguments
     */
    public function run(array $arguments, ConsoleOutput $output): int
    {
        foreach ($this->services() as $service) {
            $result = $this->repository->insertServiceIfMissing($service['code'], $service['slug'], $service['position']);
            $status = $result['created'] ? 'ajouté' : 'déjà présent';
            $output->info(sprintf('Service %s : %s', $service['code'], $status));
            $this->seedPlans($result['id'], $service['code'], $service['plans'], $output);
        }

        return 0;
    }

    /**
     * @param list<array{code: string, name: string, tagline: string, delay: string, price: int, monthly: bool, highlighted: bool, position: int, features: list<string>}> $plans
     */
    private function seedPlans(int $serviceId, string $serviceCode, array $plans, ConsoleOutput $output): void
    {
        foreach ($plans as $plan) {
            $result = $this->repository->insertPlanIfMissing(
                serviceId: $serviceId,
                code: $plan['code'],
                price: $plan['price'],
                isMonthly: $plan['monthly'],
                isHighlighted: $plan['highlighted'],
                position: $plan['position'],
            );
            $translationAdded = $this->repository->insertPlanTranslationIfMissing(
                planId: $result['id'],
                locale: 'fr',
                name: $plan['name'],
                tagline: $plan['tagline'],
                delay: $plan['delay'],
                features: $plan['features'],
            );
            $planStatus = $result['created'] ? 'ajouté' : 'déjà présent';
            $trStatus = $translationAdded ? 'ajouté' : 'déjà présent';
            $output->info(sprintf('  Formule %s.%s : %s (traduction fr : %s)', $serviceCode, $plan['code'], $planStatus, $trStatus));
        }
    }

    /**
     * @return list<array{code: string, slug: string, position: int, plans: list<array{code: string, name: string, tagline: string, delay: string, price: int, monthly: bool, highlighted: bool, position: int, features: list<string>}>}>
     */
    private function services(): array
    {
        return [
            $this->serviceWeb(),
            $this->serviceShop(),
            $this->serviceApp(),
            $this->serviceMobile(),
            $this->serviceAi(),
            $this->serviceData(),
            $this->serviceUx(),
            $this->serviceMaint(),
        ];
    }

    /**
     * @return array{code: string, slug: string, position: int, plans: list<array{code: string, name: string, tagline: string, delay: string, price: int, monthly: bool, highlighted: bool, position: int, features: list<string>}>}
     */
    private function serviceWeb(): array
    {
        return [
            'code' => 'web', 'slug' => 'creation-site-web', 'position' => 1,
            'plans' => [
                ['code' => 'essentiel', 'name' => 'Essentiel', 'tagline' => 'Une page qui dit tout', 'delay' => '1 à 2 semaines', 'price' => 790, 'monthly' => false, 'highlighted' => false, 'position' => 1, 'features' => ['Une page adaptée au téléphone', 'Un formulaire de contact', 'Le nom de domaine et la mise en ligne']],
                ['code' => 'professionnel', 'name' => 'Professionnel', 'tagline' => 'Un site complet', 'delay' => '3 à 4 semaines', 'price' => 1490, 'monthly' => false, 'highlighted' => true, 'position' => 2, 'features' => ['Jusqu’à 6 pages sur mesure', 'Les textes écrits avec vous', 'Les bases du référencement']],
                ['code' => 'sur-mesure', 'name' => 'Sur mesure', 'tagline' => 'Un site avec ses fonctions', 'delay' => '5 à 8 semaines', 'price' => 2900, 'monthly' => false, 'highlighted' => false, 'position' => 3, 'features' => ['Des fonctions propres à votre métier', 'Un blog ou un espace client', 'Une optimisation poussée de la vitesse']],
            ],
        ];
    }

    /**
     * @return array{code: string, slug: string, position: int, plans: list<array{code: string, name: string, tagline: string, delay: string, price: int, monthly: bool, highlighted: bool, position: int, features: list<string>}>}
     */
    private function serviceShop(): array
    {
        return [
            'code' => 'shop', 'slug' => 'creation-boutique-en-ligne', 'position' => 2,
            'plans' => [
                ['code' => 'demarrage', 'name' => 'Démarrage', 'tagline' => 'Pour tester la vente en ligne', 'delay' => '3 à 4 semaines', 'price' => 1900, 'monthly' => false, 'highlighted' => false, 'position' => 1, 'features' => ['Jusqu’à 50 produits', 'Le paiement en ligne sécurisé', 'La gestion des commandes']],
                ['code' => 'complete', 'name' => 'Complète', 'tagline' => 'Pour en faire une vraie activité', 'delay' => '5 à 7 semaines', 'price' => 3900, 'monthly' => false, 'highlighted' => true, 'position' => 2, 'features' => ['Un catalogue illimité', 'Les livraisons et les codes promo', 'Les e-mails de commande']],
                ['code' => 'avancee', 'name' => 'Avancée', 'tagline' => 'Pour relier toute l’entreprise', 'delay' => '8 à 12 semaines', 'price' => 6900, 'monthly' => false, 'highlighted' => false, 'position' => 3, 'features' => ['La connexion à votre logiciel de gestion', 'Un parcours de commande sur mesure', 'Le suivi des performances']],
            ],
        ];
    }

    /**
     * @return array{code: string, slug: string, position: int, plans: list<array{code: string, name: string, tagline: string, delay: string, price: int, monthly: bool, highlighted: bool, position: int, features: list<string>}>}
     */
    private function serviceApp(): array
    {
        return [
            'code' => 'app', 'slug' => 'application-sur-mesure', 'position' => 3,
            'plans' => [
                ['code' => 'prototype', 'name' => 'Prototype', 'tagline' => 'Pour vérifier l’idée', 'delay' => '3 à 5 semaines', 'price' => 2900, 'monthly' => false, 'highlighted' => false, 'position' => 1, 'features' => ['Des maquettes cliquables', 'Un premier module qui fonctionne', 'Le code source livré']],
                ['code' => 'application', 'name' => 'Application', 'tagline' => 'Pour toute une équipe', 'delay' => '2 à 4 mois', 'price' => 7900, 'monthly' => false, 'highlighted' => true, 'position' => 2, 'features' => ['Une application complète', 'Des comptes et des droits', 'Un tableau de bord']],
                ['code' => 'plateforme', 'name' => 'Plateforme', 'tagline' => 'Pour relier toute l’entreprise', 'delay' => '4 à 6 mois', 'price' => 14900, 'monthly' => false, 'highlighted' => false, 'position' => 3, 'features' => ['Plusieurs modules, prêts à évoluer', 'La connexion à vos outils', 'La formation de vos équipes']],
            ],
        ];
    }

    /**
     * @return array{code: string, slug: string, position: int, plans: list<array{code: string, name: string, tagline: string, delay: string, price: int, monthly: bool, highlighted: bool, position: int, features: list<string>}>}
     */
    private function serviceMobile(): array
    {
        return [
            'code' => 'mobile', 'slug' => 'developpement-application-mobile-ios-android', 'position' => 4,
            'plans' => [
                ['code' => 'premiere-version', 'name' => 'Première version', 'tagline' => 'Pour lancer l’idée', 'delay' => '4 à 6 semaines', 'price' => 3900, 'monthly' => false, 'highlighted' => false, 'position' => 1, 'features' => ['iPhone et Android', 'Jusqu’à 8 écrans, avec comptes', 'La mise en ligne sur les stores']],
                ['code' => 'application-complete', 'name' => 'Application complète', 'tagline' => 'Pour vos clients ou vos équipes', 'delay' => '2 à 3 mois', 'price' => 7900, 'monthly' => false, 'highlighted' => true, 'position' => 2, 'features' => ['Notifications et mode sans réseau', 'Votre espace de gestion', 'Photo, position, code ou paiement']],
                ['code' => 'application-avancee', 'name' => 'Application avancée', 'tagline' => 'Pour des besoins pointus', 'delay' => '3 à 5 mois', 'price' => 14900, 'monthly' => false, 'highlighted' => false, 'position' => 3, 'features' => ['Reliée à vos logiciels en direct', 'Objets connectés ou IA', 'Tests automatiques et suivi du lancement']],
            ],
        ];
    }

    /**
     * @return array{code: string, slug: string, position: int, plans: list<array{code: string, name: string, tagline: string, delay: string, price: int, monthly: bool, highlighted: bool, position: int, features: list<string>}>}
     */
    private function serviceAi(): array
    {
        return [
            'code' => 'ai', 'slug' => 'chatbot-ia-et-automatisation', 'position' => 5,
            'plans' => [
                ['code' => 'chatbot', 'name' => 'Chatbot', 'tagline' => 'Pour les questions fréquentes', 'delay' => '1 à 2 semaines', 'price' => 990, 'monthly' => false, 'highlighted' => false, 'position' => 1, 'features' => ['Répond à partir de votre fiche', 'Intégré à votre site', 'Historique des conversations']],
                ['code' => 'assistant-connecte', 'name' => 'Assistant connecté', 'tagline' => 'Pour répondre et agir', 'delay' => '3 à 5 semaines', 'price' => 2490, 'monthly' => false, 'highlighted' => true, 'position' => 2, 'features' => ['Relié à vos documents et à vos outils', 'Rendez-vous et demandes de devis', 'Passage de relais à votre équipe']],
                ['code' => 'automatisation', 'name' => 'Automatisation', 'tagline' => 'Pour les tâches internes', 'delay' => '2 à 6 semaines', 'price' => 1500, 'monthly' => false, 'highlighted' => false, 'position' => 3, 'features' => ['Tâches répétitives automatisées', 'Connexion entre vos logiciels', 'Suivi et alertes']],
            ],
        ];
    }

    /**
     * @return array{code: string, slug: string, position: int, plans: list<array{code: string, name: string, tagline: string, delay: string, price: int, monthly: bool, highlighted: bool, position: int, features: list<string>}>}
     */
    private function serviceData(): array
    {
        return [
            'code' => 'data', 'slug' => 'analyse-ingenierie-donnees-data-science', 'position' => 6,
            'plans' => [
                ['code' => 'audit-data-bi', 'name' => 'Audit Data & BI', 'tagline' => 'Pour y voir clair', 'delay' => '2 à 3 semaines', 'price' => 1900, 'monthly' => false, 'highlighted' => false, 'position' => 1, 'features' => ['Audit et nettoyage de vos données', 'Une à trois sources connectées', 'Un premier tableau de bord interactif']],
                ['code' => 'ingenierie-etl', 'name' => 'Ingénierie & ETL', 'tagline' => 'Pour ne plus rien exporter', 'delay' => '4 à 6 semaines', 'price' => 4500, 'monthly' => false, 'highlighted' => true, 'position' => 2, 'features' => ['Collecte automatique de vos logiciels', 'Une base centrale, propre et sécurisée', 'Contrôles et alertes en cas d’écart']],
                ['code' => 'data-science-ia', 'name' => 'Data Science & IA', 'tagline' => 'Pour prévoir', 'delay' => '6 à 10 semaines', 'price' => 8900, 'monthly' => false, 'highlighted' => false, 'position' => 3, 'features' => ['Prévisions de ventes et de stock', 'Reliées à vos outils de tous les jours', 'Documentation et formation']],
            ],
        ];
    }

    /**
     * @return array{code: string, slug: string, position: int, plans: list<array{code: string, name: string, tagline: string, delay: string, price: int, monthly: bool, highlighted: bool, position: int, features: list<string>}>}
     */
    private function serviceUx(): array
    {
        return [
            'code' => 'ux', 'slug' => 'design-ui-ux', 'position' => 7,
            'plans' => [
                ['code' => 'audit', 'name' => 'Audit', 'tagline' => 'Pour améliorer l’existant', 'delay' => '1 semaine', 'price' => 690, 'monthly' => false, 'highlighted' => false, 'position' => 1, 'features' => ['Votre site ou application analysé', 'Les améliorations, classées par priorité', 'Une restitution pour en parler']],
                ['code' => 'maquettes', 'name' => 'Maquettes', 'tagline' => 'Pour un nouveau projet', 'delay' => '2 à 4 semaines', 'price' => 1900, 'monthly' => false, 'highlighted' => true, 'position' => 2, 'features' => ['Le parcours, sur téléphone et ordinateur', 'Un prototype à essayer', 'Une charte graphique de base']],
                ['code' => 'design-system', 'name' => 'Design system', 'tagline' => 'Pour grandir sans désordre', 'delay' => '4 à 6 semaines', 'price' => 3900, 'monthly' => false, 'highlighted' => false, 'position' => 3, 'features' => ['Une bibliothèque de composants', 'Sa documentation pour les développeurs', 'Un accompagnement à l’intégration']],
            ],
        ];
    }

    /**
     * @return array{code: string, slug: string, position: int, plans: list<array{code: string, name: string, tagline: string, delay: string, price: int, monthly: bool, highlighted: bool, position: int, features: list<string>}>}
     */
    private function serviceMaint(): array
    {
        return [
            'code' => 'maint', 'slug' => 'maintenance-site-web', 'position' => 8,
            'plans' => [
                ['code' => 'essentiel', 'name' => 'Essentiel', 'tagline' => 'Le site reste sûr', 'delay' => 'par mois', 'price' => 49, 'monthly' => true, 'highlighted' => false, 'position' => 1, 'features' => ['Mises à jour de sécurité', 'Sauvegardes', 'Surveillance de disponibilité']],
                ['code' => 'equilibre', 'name' => 'Équilibre', 'tagline' => 'Il évolue avec vous', 'delay' => 'par mois', 'price' => 99, 'monthly' => true, 'highlighted' => true, 'position' => 2, 'features' => ['Tout le forfait Essentiel', '2 h de modifications par mois', 'Rapport mensuel']],
                ['code' => 'premium', 'name' => 'Premium', 'tagline' => 'Vous passez en priorité', 'delay' => 'par mois', 'price' => 199, 'monthly' => true, 'highlighted' => false, 'position' => 3, 'features' => ['Tout le forfait Équilibre', '5 h de modifications par mois', 'Intervention prioritaire']],
            ],
        ];
    }
}
