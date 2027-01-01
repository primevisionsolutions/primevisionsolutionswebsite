<?php

declare(strict_types=1);

namespace App\Catalog\Service;

use App\Catalog\Contract\ServicePageInterface;
use App\Catalog\Entity\ServicePlan;
use App\Catalog\Entity\ServicePlanTranslation;
use App\Catalog\Repository\ServiceRepository;
use App\Localization\Contract\LocaleProviderInterface;

/**
 * Associe les codes de service à leurs gabarits et assemble les formules depuis le catalogue.
 */
final class ServicePages implements ServicePageInterface
{
    private const string NBSP = "\u{00A0}";

    /**
     * @var array<string, array{code: string, slug: string, contentPage: string, template: string, stylesheet: string, leadTitleWithDot: bool, links: array{single: array<string, array{0: string, 1: string, 2: string, 3: string}>, groups: array<string, array{0: string, 1: string, 2: array<int, array{0: string, 1: string}>}>}}>
     */
    private const array PAGES = [
        'web' => [
            'code' => 'web',
            'slug' => 'creation-site-web',
            'contentPage' => 'service-web',
            'template' => 'site/pages/service/web',
            'stylesheet' => 'styles/pages/service-web.css',
            'leadTitleWithDot' => true,
            'links' => [
                'single' => [
                    'cta_devis' => ['ouverture', 'cta_devis', '/contact?service=web', 'Demander un devis'],
                    'cta_tarifs' => ['ouverture', 'cta_tarifs', '#tarifs', 'Voir les tarifs'],
                    'cta_audit' => ['refonte', 'cta_audit', '/audit-gratuit', 'Auditer mon site gratuitement'],
                    'simulateur' => ['tarifs', 'lien_simulateur', '/simulateur?service=web', 'Simuler mon budget'],
                    'tous_tarifs' => ['tarifs', 'lien_tous_tarifs', '/tarifs#web', 'Voir tous les tarifs'],
                    'carte_style' => ['suite', 'carte_style_lien', '/configurateur-style', 'Trouvez votre style'],
                    'carte_prototype' => ['suite', 'carte_prototype_lien', '/realisations/conception-d-une-plateforme-web-premium-pour-un-cabinet-d-architecture', 'Visitez un prototype'],
                ],
                'groups' => [
                    'articles' => ['suite', 'article_', [
                        1 => ['/blog/prix-site-internet-tpe-pme', 'Combien coûte un site internet pour une petite entreprise ?'],
                        2 => ['/blog/agence-web-paris-choisir-son-agence', 'Comment choisir son agence web à Paris'],
                        3 => ['/blog/audit-seo-performance-site-web-guide', 'Pourquoi un site amène trop peu de contacts'],
                    ]],
                    'services' => ['suite', 'service_', [
                        1 => ['/maintenance-site-web', 'Maintenance'],
                        2 => ['/design-ui-ux', 'Design UI et UX'],
                        3 => ['/creation-boutique-en-ligne', 'Boutique en ligne'],
                        4 => ['/chatbot-ia-et-automatisation', 'Chatbot IA'],
                        5 => ['/services', 'Tous les services'],
                    ]],
                ],
            ],
        ],
        'shop' => [
            'code' => 'shop',
            'slug' => 'creation-boutique-en-ligne',
            'contentPage' => 'service-shop',
            'template' => 'site/pages/service/shop',
            'stylesheet' => 'styles/pages/service-shop.css',
            'leadTitleWithDot' => false,
            'links' => [
                'single' => [
                    'cta_devis' => ['ouverture', 'cta_devis', '/contact?service=shop', 'Demander un devis'],
                    'cta_tarifs' => ['ouverture', 'cta_tarifs', '#tarifs', 'Voir les prix'],
                    'simulateur' => ['tarifs', 'lien_simulateur', '/simulateur?service=shop', 'Simuler mon budget'],
                    'tous_tarifs' => ['tarifs', 'lien_tous_tarifs', '/tarifs#shop', 'Voir tous les tarifs'],
                    'lien_maintenance' => ['suivi', 'lien_maintenance', '/maintenance-site-web', 'Tout savoir sur la maintenance'],
                    'lien_comparer' => ['suivi', 'lien_comparer', '/tarifs#maint', 'Comparer les forfaits'],
                    'carte_simu' => ['suite', 'carte_simu_lien', '/simulateur', 'Estimez votre budget'],
                    'carte_ia' => ['suite', 'carte_ia_lien', '/demo-ia', 'Parlez à un vendeur IA'],
                    'prototype' => ['suite', 'prototype', '/realisations/developpement-d-une-application-web-de-gestion-pour-restaurants', 'Un prototype : gérer ses commandes et ses marges'],
                ],
                'groups' => [
                    'articles' => ['suite', 'article_', [
                        1 => ['/blog/creer-boutique-en-ligne-etapes-budget', 'Créer une boutique en ligne : étapes, budget et pièges'],
                        2 => ['/blog/prix-site-internet-tpe-pme', 'Combien coûte un site internet pour une petite entreprise ?'],
                    ]],
                    'services' => ['suite', 'service_', [
                        1 => ['/creation-site-web', 'Site web'],
                        2 => ['/maintenance-site-web', 'Maintenance'],
                        3 => ['/chatbot-ia-et-automatisation', 'Chatbot IA'],
                        4 => ['/services', 'Tous les services'],
                        5 => ['/realisations', 'Nos réalisations'],
                    ]],
                ],
            ],
        ],
        'app' => [
            'code' => 'app',
            'slug' => 'application-sur-mesure',
            'contentPage' => 'service-app',
            'template' => 'site/pages/service/app',
            'stylesheet' => 'styles/pages/service-app.css',
            'leadTitleWithDot' => false,
            'links' => [
                'single' => [
                    'cta_devis' => ['ouverture', 'cta_devis', '/contact?service=app', 'Demander un devis'],
                    'cta_tarifs' => ['ouverture', 'cta_tarifs', '#tarifs', 'Voir les prix'],
                    'simulateur' => ['tarifs', 'lien_simulateur', '/simulateur?service=app', 'Simuler mon budget'],
                    'tous_tarifs' => ['tarifs', 'lien_tous_tarifs', '/tarifs#app', 'Voir tous les tarifs'],
                    'proto_1' => ['suite', 'proto_1_lien', '/realisations/developpement-d-une-application-web-de-gestion-pour-restaurants', 'La salle d’un restaurant'],
                    'proto_2' => ['suite', 'proto_2_lien', '/realisations/refonte-ux-ui-d-une-plateforme-de-gestion-pour-cabinets-medicaux', 'L’agenda d’un cabinet'],
                    'suite_simulateur' => ['suite', 'lien_simulateur', '/simulateur?service=app', 'Estimer le budget de votre application'],
                    'suite_realisations' => ['suite', 'lien_realisations', '/realisations', 'Toutes nos réalisations'],
                ],
                'groups' => [
                    'articles' => ['suite', 'article_', [
                        1 => ['/blog/application-sur-mesure-entreprise', 'Quand remplacer vos tableurs par un outil métier ?'],
                    ]],
                    'services' => ['suite', 'service_', [
                        1 => ['/design-ui-ux', 'Design d’interface'],
                        2 => ['/chatbot-ia-et-automatisation', 'IA et automatisation'],
                        3 => ['/developpement-application-mobile-ios-android', 'Application mobile'],
                        4 => ['/maintenance-site-web', 'Maintenance'],
                        5 => ['/services', 'Tous les services'],
                    ]],
                ],
            ],
        ],
        'mobile' => [
            'code' => 'mobile',
            'slug' => 'developpement-application-mobile-ios-android',
            'contentPage' => 'service-mobile',
            'template' => 'site/pages/service/mobile',
            'stylesheet' => 'styles/pages/service-mobile.css',
            'leadTitleWithDot' => false,
            'links' => [
                'single' => [
                    'cta_devis' => ['ouverture', 'cta_devis', '/contact?service=mobile', 'Demander un devis'],
                    'cta_tarifs' => ['ouverture', 'cta_tarifs', '/simulateur-mobile', 'Essayer le simulateur'],
                    'need_site' => ['besoin', 'site_lien', '/creation-site-web', 'Voir la création de site'],
                    'need_simu' => ['besoin', 'app_lien', '/simulateur-mobile', 'Dessiner la vôtre dans le simulateur'],
                    'simulateur' => ['tarifs', 'lien_simulateur', '/simulateur?service=mobile', 'Simuler mon budget'],
                    'tous_tarifs' => ['tarifs', 'lien_tous_tarifs', '/tarifs#mobile', 'Voir tous les tarifs'],
                    'card_simu' => ['suite', 'carte_simu_lien', '/simulateur-mobile', 'Le simulateur mobile'],
                    'card_garage' => ['suite', 'carte_garage_lien', '/realisations/automatisation-des-demandes-clients-et-chatbot-ia-pour-un-centre-automobile', "Le rendez\u{2060}-\u{2060}vous au garage"],
                    'suite_simulateur' => ['suite', 'lien_simulateur', '/simulateur?service=mobile', 'Estimer un projet complet'],
                    'suite_realisations' => ['suite', 'lien_realisations', '/realisations', 'Toutes nos réalisations'],
                ],
                'groups' => [
                    'articles' => ['suite', 'article_', [
                        1 => ['/blog/application-mobile-pme-cout-etapes', 'Application mobile : quel budget pour une PME ?'],
                    ]],
                    'services' => ['suite', 'service_', [
                        1 => ['/design-ui-ux', 'Design d’interface'],
                        2 => ['/application-sur-mesure', 'Application sur mesure'],
                        3 => ['/analyse-ingenierie-donnees-data-science', 'Données'],
                        4 => ['/maintenance-site-web', 'Maintenance'],
                        5 => ['/services', 'Tous les services'],
                    ]],
                ],
            ],
        ],
        'ux' => [
            'code' => 'ux',
            'slug' => 'design-ui-ux',
            'contentPage' => 'service-ux',
            'template' => 'site/pages/service/ux',
            'stylesheet' => 'styles/pages/service-ux.css',
            'leadTitleWithDot' => false,
            'links' => [
                'single' => [
                    'cta_devis' => ['ouverture', 'cta_devis', '/contact?service=ux', 'Demander un devis'],
                    'cta_tarifs' => ['ouverture', 'cta_tarifs', '/configurateur-style', 'Composer un style'],
                    'simulateur' => ['tarifs', 'lien_simulateur', '/simulateur?service=ux', 'Simuler mon budget'],
                    'tous_tarifs' => ['tarifs', 'lien_tous_tarifs', '/tarifs#ux', 'Voir tous les tarifs'],
                    'card_style' => ['suite', 'carte_style_lien', '/configurateur-style', 'Le configurateur de style'],
                    'card_agenda' => ['suite', 'carte_agenda_lien', '/realisations/refonte-ux-ui-d-une-plateforme-de-gestion-pour-cabinets-medicaux', 'L’agenda d’un cabinet'],
                    'proto_archi' => ['suite', 'lien_archi', '/realisations/conception-d-une-plateforme-web-premium-pour-un-cabinet-d-architecture', 'Le prototype d’un cabinet d’architecture'],
                    'suite_realisations' => ['suite', 'lien_realisations', '/realisations', 'Toutes nos réalisations'],
                ],
                'groups' => [
                    'articles' => ['suite', 'article_', [
                        1 => ['/blog/design-ui-ux-site-application', 'À quoi servent un audit et des maquettes ?'],
                    ]],
                    'services' => ['suite', 'service_', [
                        1 => ['/creation-site-web', 'Site web'],
                        2 => ['/creation-boutique-en-ligne', 'Boutique en ligne'],
                        3 => ['/application-sur-mesure', 'Application sur mesure'],
                        4 => ['/developpement-application-mobile-ios-android', 'Application mobile'],
                        5 => ['/services', 'Tous les services'],
                    ]],
                ],
            ],
        ],
        'ai' => [
            'code' => 'ai',
            'slug' => 'chatbot-ia-et-automatisation',
            'contentPage' => 'service-ai',
            'template' => 'site/pages/service/ai',
            'stylesheet' => 'styles/pages/service-ai.css',
            'leadTitleWithDot' => false,
            'links' => [
                'single' => [
                    'cta_devis' => ['ouverture', 'cta_devis', '/contact?service=ai', 'Demander un devis'],
                    'cta_tarifs' => ['ouverture', 'cta_tarifs', '/demo-ia', 'Essayer la démo'],
                    'simulateur' => ['tarifs', 'lien_simulateur', '/simulateur?service=ai', 'Simuler mon budget'],
                    'tous_tarifs' => ['tarifs', 'lien_tous_tarifs', '/tarifs#ai', 'Voir tous les tarifs'],
                    'card_demo' => ['suite', 'carte_demo_lien', '/demo-ia', 'La démo en direct'],
                    'card_garage' => ['suite', 'carte_garage_lien', '/realisations/automatisation-des-demandes-clients-et-chatbot-ia-pour-un-centre-automobile', 'Le centre automobile'],
                    'suite_simulateur' => ['suite', 'lien_simulateur', '/simulateur?service=ai', 'Le simulateur de budget'],
                    'suite_realisations' => ['suite', 'lien_realisations', '/realisations', 'Toutes nos réalisations'],
                ],
                'groups' => [
                    'articles' => ['suite', 'article_', [
                        1 => ['/blog/chatbot-ia-automatisation-pme', 'Que peut faire l’IA pour une PME ?'],
                    ]],
                    'services' => ['suite', 'service_', [
                        1 => ['/creation-site-web', 'Site web'],
                        2 => ['/application-sur-mesure', 'Application sur mesure'],
                        3 => ['/maintenance-site-web', 'Maintenance'],
                        4 => ['/design-ui-ux', 'Design UI/UX'],
                        5 => ['/services', 'Tous les services'],
                    ]],
                ],
            ],
        ],
        'data' => [
            'code' => 'data',
            'slug' => 'analyse-ingenierie-donnees-data-science',
            'contentPage' => 'service-data',
            'template' => 'site/pages/service/data',
            'stylesheet' => 'styles/pages/service-data.css',
            'leadTitleWithDot' => false,
            'links' => [
                'single' => [
                    'cta_devis' => ['ouverture', 'cta_devis', '/contact?service=data', 'Demander un devis'],
                    'cta_tarifs' => ['ouverture', 'cta_tarifs', '/simulateur?service=data', 'Simuler mon budget'],
                    'simulateur' => ['tarifs', 'lien_simulateur', '/simulateur?service=data', 'Simuler mon budget'],
                    'tous_tarifs' => ['tarifs', 'lien_tous_tarifs', '/tarifs#data', 'Voir tous les tarifs'],
                    'card_restaurant' => ['suite', 'carte_restaurant_lien', '/realisations/developpement-d-une-application-web-de-gestion-pour-restaurants', 'Le tableau d’un restaurant'],
                    'card_simulateur' => ['suite', 'carte_simulateur_lien', '/simulateur?service=data', 'Le simulateur'],
                    'suite_tarifs' => ['suite', 'lien_tarifs', '/tarifs#data', 'Le détail des tarifs'],
                    'suite_realisations' => ['suite', 'lien_realisations', '/realisations', 'Toutes nos réalisations'],
                ],
                'groups' => [
                    'articles' => ['suite', 'article_', [
                        1 => ['/blog/tableaux-de-bord-bi-pme-piloter-activite', 'Piloter sa marge sans tableur'],
                    ]],
                    'services' => ['suite', 'service_', [
                        1 => ['/chatbot-ia-et-automatisation', 'Assistant IA'],
                        2 => ['/application-sur-mesure', 'Application sur mesure'],
                        3 => ['/developpement-application-mobile-ios-android', 'Application mobile'],
                        4 => ['/creation-boutique-en-ligne', 'Boutique en ligne'],
                        5 => ['/services', 'Tous les services'],
                    ]],
                ],
            ],
        ],
        'maint' => [
            'code' => 'maint',
            'slug' => 'maintenance-site-web',
            'contentPage' => 'service-maint',
            'template' => 'site/pages/service/maint',
            'stylesheet' => 'styles/pages/service-maint.css',
            'leadTitleWithDot' => false,
            'links' => [
                'single' => [
                    'cta_devis' => ['ouverture', 'cta_devis', '/contact?service=maint', 'Demander un devis'],
                    'cta_tarifs' => ['ouverture', 'cta_audit', '/audit-gratuit', 'Tester mon site'],
                    'tous_tarifs' => ['tarifs', 'lien_tous_tarifs', '/tarifs#maint', 'Voir tous les tarifs'],
                    'card_audit' => ['suite', 'carte_audit_lien', '/audit-gratuit', 'L’audit gratuit'],
                    'card_site' => ['suite', 'carte_site_lien', '/realisations/conception-d-une-plateforme-web-premium-pour-un-cabinet-d-architecture', 'Un site bien construit'],
                    'suite_realisations' => ['suite', 'lien_realisations', '/realisations', 'Toutes nos réalisations'],
                ],
                'groups' => [
                    'articles' => ['suite', 'article_', [
                        1 => ['/blog/maintenance-site-web-pourquoi-combien', 'Ce que coûte un site sans suivi'],
                        2 => ['/blog/audit-seo-performance-site-web-guide', 'Pourquoi un site attire peu de contacts'],
                    ]],
                    'services' => ['suite', 'service_', [
                        1 => ['/creation-site-web', 'Création de site web'],
                        2 => ['/creation-boutique-en-ligne', 'Boutique en ligne'],
                        3 => ['/application-sur-mesure', 'Application sur mesure'],
                        4 => ['/developpement-application-mobile-ios-android', 'Application mobile'],
                        5 => ['/services', 'Tous les services'],
                    ]],
                ],
            ],
        ],
    ];

    public function __construct(
        private readonly ServiceRepository $repository,
        private readonly LocaleProviderInterface $locales,
    ) {
    }

    public function findBySlug(string $slug): ?array
    {
        $clean = trim($slug, '/');
        foreach (self::PAGES as $page) {
            if ($page['slug'] === $clean) {
                return $page;
            }
        }

        return null;
    }

    public function findByCode(string $code): ?array
    {
        return self::PAGES[$code] ?? null;
    }

    public function plansForService(string $serviceCode, ?string $locale = null): array
    {
        $service = $this->repository->findByCode($serviceCode);
        if ($service === null) {
            return [];
        }

        $targetLocale = $locale !== null && $locale !== '' ? $locale : $this->locales->current();
        $result = [];
        foreach ($this->repository->findPlansByServiceId($service->id) as $plan) {
            $result[] = $this->formatPlan($plan, $targetLocale);
        }

        return $result;
    }

    /**
     * @return array{code: string, price: int, formattedPrice: string, isMonthly: bool, isHighlighted: bool, name: string, tagline: string, delay: string, features: list<string>}
     */
    private function formatPlan(ServicePlan $plan, string $locale): array
    {
        $fallback = $this->repository->findPlanTranslation($plan->id, 'fr');
        $current = $locale !== 'fr' ? $this->repository->findPlanTranslation($plan->id, $locale) : $fallback;

        $name = $this->pickText($current?->name, $fallback?->name, $plan->code);
        $tagline = $this->pickText($current?->tagline, $fallback?->tagline, '');
        $delay = $this->pickText($current?->delay, $fallback?->delay, '');
        $features = $this->pickFeatures($current, $fallback);

        return [
            'code' => $plan->code,
            'price' => $plan->price,
            'formattedPrice' => number_format($plan->price, 0, ',', self::NBSP) . self::NBSP . '€',
            'isMonthly' => $plan->isMonthly,
            'isHighlighted' => $plan->isHighlighted,
            'name' => $name,
            'tagline' => $tagline,
            'delay' => $delay,
            'features' => $features,
        ];
    }

    private function pickText(?string $primary, ?string $fallback, string $default): string
    {
        $value = trim((string) $primary);
        if ($value !== '') {
            return $value;
        }
        $fb = trim((string) $fallback);

        return $fb !== '' ? $fb : $default;
    }

    /**
     * @return list<string>
     */
    private function pickFeatures(?ServicePlanTranslation $current, ?ServicePlanTranslation $fallback): array
    {
        if ($current !== null && $current->features !== []) {
            return array_values(array_filter(array_map('trim', $current->features), static fn (string $f): bool => $f !== ''));
        }
        if ($fallback !== null && $fallback->features !== []) {
            return array_values(array_filter(array_map('trim', $fallback->features), static fn (string $f): bool => $f !== ''));
        }

        return [];
    }
}
