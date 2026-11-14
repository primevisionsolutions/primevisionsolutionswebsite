<?php

declare(strict_types=1);

namespace App\Seo;

use ReflectionFunction;

require_once \dirname(__DIR__, 2).'/Cms/internal-links.php'; // constantes et façades historiques

/**
 * Bibliothèque migrée depuis src/Cms/internal-links.php (les fonctions historiques restent disponibles comme façades).
 */
final class InternalLinks
{
    /**
     * Maillage interne bidirectionnel (A1) :
     * - Relation éditable dans /admin/ entre pages de services, articles de blog,
     *   réalisations / prototypes et outils interactifs (+ pages CMS publiées).
     * - Toute entité en brouillon (draft / masquée / programmée) est conservée en base
     *   mais filtrée automatiquement lors de l'affichage public.
     */
    public static function interactiveTools(?string $lang = null): array
    {
        $lg = strtolower(trim($lang ?? (function_exists('pvs_current_lang') ? \App\I18n\Languages::current() : 'fr')));
        return [
            '/configurateur-style' => [
                'path'    => '/configurateur-style',
                'badge'   => match ($lg) {
                    'en' => 'Interactive tool', 'it' => 'Strumento interattivo', default => 'Outil interactif'
                },
                'title'   => match ($lg) {
                    'en' => 'Web Style Configurator',
                    'it' => 'Configuratore di stile web',
                    default => 'Configurateur de style web',
                },
                'summary' => match ($lg) {
                    'en' => 'Test color palettes, typography and page layouts live before starting your website project.',
                    'it' => 'Prova palette colori, tipografie e layout in diretta prima di avviare il tuo sito.',
                    default => 'Testez en direct palettes de couleurs, typographies et mises en page avant de lancer votre site.',
                },
                'cta'     => match ($lg) {
                    'en' => 'Try the configurator', 'it' => 'Prova il configuratore', default => 'Tester le configurateur'
                },
                'icon'    => 'layers',
            ],
            '/simulateur' => [
                'path'    => '/simulateur',
                'badge'   => match ($lg) {
                    'en' => 'Interactive tool', 'it' => 'Strumento interattivo', default => 'Outil interactif'
                },
                'title'   => match ($lg) {
                    'en' => 'Project Budget Simulator',
                    'it' => 'Simulatore di budget',
                    default => 'Simulateur de budget web & applicatif',
                },
                'summary' => match ($lg) {
                    'en' => 'Estimate budget range and timeline based on your features in under 2 minutes.',
                    'it' => 'Stima fascia di budget e tempi in base alle funzionalità in meno di 2 minuti.',
                    default => 'Estimez en 2 minutes une fourchette de budget et de délai selon vos fonctionnalités.',
                },
                'cta'     => match ($lg) {
                    'en' => 'Simulate my budget', 'it' => 'Simula il budget', default => 'Simuler mon budget'
                },
                'icon'    => 'bolt',
            ],
            '/simulateur-mobile' => [
                'path'    => '/simulateur-mobile',
                'badge'   => match ($lg) {
                    'en' => 'Interactive tool', 'it' => 'Strumento interattivo', default => 'Outil interactif'
                },
                'title'   => match ($lg) {
                    'en' => 'iOS & Android Mobile App Simulator',
                    'it' => 'Simulatore di app mobile iOS & Android',
                    default => 'Simulateur d’application mobile iOS & Android',
                },
                'summary' => match ($lg) {
                    'en' => 'Preview screens and estimate the cost of your mobile application module by module.',
                    'it' => 'Visualizza le schermate e stima il costo della tua app mobile modulo per modulo.',
                    default => 'Visualisez les écrans et estimez le budget de votre application mobile brique par brique.',
                },
                'cta'     => match ($lg) {
                    'en' => 'Launch mobile simulator', 'it' => 'Avvia il simulatore mobile', default => 'Ouvrir le simulateur mobile'
                },
                'icon'    => 'smartphone',
            ],
            '/demo-ia' => [
                'path'    => '/demo-ia',
                'badge'   => match ($lg) {
                    'en' => 'Interactive demo', 'it' => 'Demo interattiva', default => 'Démo interactive'
                },
                'title'   => match ($lg) {
                    'en' => 'Business AI Chatbot Demo',
                    'it' => 'Demo Chatbot IA aziendale',
                    default => 'Démo d’assistant IA métier',
                },
                'summary' => match ($lg) {
                    'en' => 'Test a conversational assistant grounded in business documentation and lead qualification.',
                    'it' => 'Prova un assistente conversazionale basato su documenti aziendali e qualifica contatti.',
                    default => 'Testez en conditions réelles un assistant IA connecté à une base documentaire métier.',
                },
                'cta'     => match ($lg) {
                    'en' => 'Try the AI demo', 'it' => 'Prova la demo IA', default => 'Tester la démo IA'
                },
                'icon'    => 'spark',
            ],
            '/audit-gratuit' => [
                'path'    => '/audit-gratuit',
                'badge'   => match ($lg) {
                    'en' => 'Free diagnostic', 'it' => 'Diagnosi gratuita', default => 'Diagnostic gratuit'
                },
                'title'   => match ($lg) {
                    'en' => 'Free Online Website Audit',
                    'it' => 'Audit gratuito del sito web',
                    default => 'Audit gratuit de site internet',
                },
                'summary' => match ($lg) {
                    'en' => 'Analyze technical SEO, HTTPS security, speed and GDPR compliance of an existing website.',
                    'it' => 'Analizza SEO tecnico, sicurezza HTTPS, velocità e conformità GDPR di un sito esistente.',
                    default => 'Analysez en direct la vitesse, la sécurité HTTPS, le SEO technique et la conformité RGPD de votre site.',
                },
                'cta'     => match ($lg) {
                    'en' => 'Audit a website', 'it' => 'Analizza un sito', default => 'Lancer un audit gratuit'
                },
                'icon'    => 'shield',
            ],
        ];
    }

    /**
     * Configuration par défaut du maillage interne (A1.2 + préparation des brouillons Partie C).
     * Les contenus en brouillon sont filtrés automatiquement côté public tant qu'ils ne sont pas publiés.
     *
     * @return array{
     *   service_articles: array<string, list<string>>,
     *   service_examples: array<string, list<string>>,
     *   article_related: array<string, list<string>>,
     *   page_links: array<string, array{services:list<string>,articles:list<string>,examples:list<string>}>
     * }
     */
    public static function defaultSeoLinks(): array
    {
        return [
            'service_articles' => [
                'web' => [
                    'prix-site-internet-tpe-pme',
                    'agence-web-paris-choisir-son-agence',
                    'audit-seo-performance-site-web-guide',
                    'site-vitrine-ou-site-ecommerce',
                    'wordpress-ou-site-sur-mesure-pme',
                ],
                'shop' => [
                    'creer-boutique-en-ligne-etapes-budget',
                    'prix-site-internet-tpe-pme',
                    'site-vitrine-ou-site-ecommerce',
                ],
                'app' => [
                    'application-sur-mesure-entreprise',
                ],
                'mobile' => [
                    'application-mobile-pme-cout-etapes',
                    'flutter-ou-react-native-application-mobile',
                ],
                'ai' => [
                    'chatbot-ia-automatisation-pme',
                    'combien-coute-chatbot-ia-pme',
                ],
                'data' => [
                    'tableaux-de-bord-bi-pme-piloter-activite',
                ],
                'ux' => [
                    'design-ui-ux-site-application',
                ],
                'maint' => [
                    'audit-seo-performance-site-web-guide',
                    'maintenance-site-web-pourquoi-combien',
                ],
            ],
            'service_examples' => [
                'web' => [
                    'real:conception-d-une-plateforme-web-premium-pour-un-cabinet-d-architecture',
                    'tool:/configurateur-style',
                    'tool:/simulateur',
                    'page:creation-site-internet-architecte',
                    'page:creation-site-internet-restaurant',
                ],
                'shop' => [
                    'tool:/simulateur',
                ],
                'app' => [
                    'real:developpement-d-une-application-web-de-gestion-pour-restaurants',
                    'page:creation-site-internet-restaurant',
                    'page:logiciel-sur-mesure-cabinet-medical',
                ],
                'mobile' => [
                    'tool:/simulateur-mobile',
                ],
                'ai' => [
                    'real:automatisation-des-demandes-clients-et-chatbot-ia-pour-un-centre-automobile',
                    'tool:/demo-ia',
                    'page:chatbot-ia-garage-automobile',
                ],
                'data' => [],
                'ux' => [
                    'real:refonte-ux-ui-d-une-plateforme-de-gestion-pour-cabinets-medicaux',
                    'tool:/configurateur-style',
                    'page:logiciel-sur-mesure-cabinet-medical',
                ],
                'maint' => [
                    'tool:/audit-gratuit',
                ],
            ],
            'article_related' => [
                'prix-site-internet-tpe-pme' => ['agence-web-paris-choisir-son-agence', 'creer-boutique-en-ligne-etapes-budget', 'audit-seo-performance-site-web-guide'],
                'agence-web-paris-choisir-son-agence' => ['prix-site-internet-tpe-pme', 'audit-seo-performance-site-web-guide', 'application-sur-mesure-entreprise'],
                'audit-seo-performance-site-web-guide' => ['prix-site-internet-tpe-pme', 'agence-web-paris-choisir-son-agence', 'creer-boutique-en-ligne-etapes-budget'],
                'creer-boutique-en-ligne-etapes-budget' => ['prix-site-internet-tpe-pme', 'audit-seo-performance-site-web-guide', 'chatbot-ia-automatisation-pme'],
                'application-sur-mesure-entreprise' => ['tableaux-de-bord-bi-pme-piloter-activite', 'chatbot-ia-automatisation-pme', 'application-mobile-pme-cout-etapes'],
                'application-mobile-pme-cout-etapes' => ['application-sur-mesure-entreprise', 'prix-site-internet-tpe-pme', 'chatbot-ia-automatisation-pme'],
                'chatbot-ia-automatisation-pme' => ['application-sur-mesure-entreprise', 'tableaux-de-bord-bi-pme-piloter-activite', 'prix-site-internet-tpe-pme'],
                'tableaux-de-bord-bi-pme-piloter-activite' => ['application-sur-mesure-entreprise', 'chatbot-ia-automatisation-pme', 'creer-boutique-en-ligne-etapes-budget'],
                'design-ui-ux-site-application' => ['prix-site-internet-tpe-pme', 'application-sur-mesure-entreprise', 'application-mobile-pme-cout-etapes'],
                'maintenance-site-web-pourquoi-combien' => ['audit-seo-performance-site-web-guide', 'prix-site-internet-tpe-pme', 'agence-web-paris-choisir-son-agence'],
                'site-vitrine-ou-site-ecommerce' => ['prix-site-internet-tpe-pme', 'creer-boutique-en-ligne-etapes-budget', 'agence-web-paris-choisir-son-agence'],
                'wordpress-ou-site-sur-mesure-pme' => ['prix-site-internet-tpe-pme', 'audit-seo-performance-site-web-guide', 'agence-web-paris-choisir-son-agence'],
                'combien-coute-chatbot-ia-pme' => ['chatbot-ia-automatisation-pme', 'application-sur-mesure-entreprise', 'prix-site-internet-tpe-pme'],
                'flutter-ou-react-native-application-mobile' => ['application-mobile-pme-cout-etapes', 'application-sur-mesure-entreprise', 'prix-site-internet-tpe-pme'],
            ],
            'page_links' => [
                'creation-site-internet-restaurant' => [
                    'services' => ['web', 'app'],
                    'articles' => ['prix-site-internet-tpe-pme', 'agence-web-paris-choisir-son-agence'],
                    'examples' => ['real:developpement-d-une-application-web-de-gestion-pour-restaurants', 'tool:/simulateur'],
                ],
                'creation-site-internet-architecte' => [
                    'services' => ['web', 'ux'],
                    'articles' => ['agence-web-paris-choisir-son-agence', 'prix-site-internet-tpe-pme'],
                    'examples' => ['real:conception-d-une-plateforme-web-premium-pour-un-cabinet-d-architecture', 'tool:/configurateur-style'],
                ],
                'logiciel-sur-mesure-cabinet-medical' => [
                    'services' => ['app', 'ux'],
                    'articles' => ['application-sur-mesure-entreprise', 'audit-seo-performance-site-web-guide'],
                    'examples' => ['real:refonte-ux-ui-d-une-plateforme-de-gestion-pour-cabinets-medicaux', 'tool:/simulateur'],
                ],
                'chatbot-ia-garage-automobile' => [
                    'services' => ['ai'],
                    'articles' => ['chatbot-ia-automatisation-pme', 'application-sur-mesure-entreprise'],
                    'examples' => ['real:automatisation-des-demandes-clients-et-chatbot-ia-pour-un-centre-automobile', 'tool:/demo-ia'],
                ],
                'agence-web-paris' => [
                    'services' => ['web', 'shop', 'app', 'ai'],
                    'articles' => ['agence-web-paris-choisir-son-agence', 'prix-site-internet-tpe-pme', 'audit-seo-performance-site-web-guide'],
                    'examples' => ['real:conception-d-une-plateforme-web-premium-pour-un-cabinet-d-architecture', 'tool:/simulateur'],
                ],
            ],
        ];
    }

    public static function enabled(): bool
    {
        $trust = \App\Cms\TrustSettings::all();
        return !empty($trust['show_related_links']);
    }

    /**
     * Normalise une liste de chaînes uniques non vides.
     * @param mixed $arr
     * @return list<string>
     */
    public static function normStrList(mixed $arr, string $pattern = '/^[a-z0-9:\/_-]+$/'): array
    {
        if (!is_array($arr)) {
            return [];
        }
        $out = [];
        foreach ($arr as $v) {
            if (!is_scalar($v)) {
                continue;
            }
            $s = trim((string) $v);
            if ($s === '' || !preg_match($pattern, $s)) {
                continue;
            }
            if (!in_array($s, $out, true)) {
                $out[] = $s;
            }
        }
        return $out;
    }

    /**
     * Charge le graphe complet de maillage interne en fusionnant proprement avec les valeurs par défaut
     * sans jamais écraser les clés déjà enregistrées dans /admin/.
     */
    public static function config(): array
    {
        static $cached = null;
        if (is_array($cached)) {
            return $cached;
        }

        $defaults = self::defaultSeoLinks();
        $stored   = \App\Cms\CmsStore::json('seo_links.json');

        $svcKeys = ['web', 'shop', 'app', 'mobile', 'ai', 'data', 'ux', 'maint'];
        $out = [
            'service_articles' => [],
            'service_examples' => [],
            'article_related'  => [],
            'page_links'       => [],
        ];

        $storedSvcArt = is_array($stored['service_articles'] ?? null) ? $stored['service_articles'] : [];
        $storedSvcEx  = is_array($stored['service_examples'] ?? null) ? $stored['service_examples'] : [];
        foreach ($svcKeys as $sk) {
            $out['service_articles'][$sk] = array_key_exists($sk, $storedSvcArt)
              ? self::normStrList($storedSvcArt[$sk], '/^[a-z0-9-]+$/')
              : $defaults['service_articles'][$sk];
            $out['service_examples'][$sk] = array_key_exists($sk, $storedSvcEx)
              ? self::normStrList($storedSvcEx[$sk], '/^(?:real:[a-z0-9-]+|tool:\/[a-z0-9-]+|page:[a-z0-9-]+)$/')
              : $defaults['service_examples'][$sk];
        }

        $out['article_related'] = $defaults['article_related'];
        if (is_array($stored['article_related'] ?? null)) {
            foreach ($stored['article_related'] as $aSlug => $relList) {
                if (!is_string($aSlug) || !preg_match('/^[a-z0-9-]+$/', $aSlug)) {
                    continue;
                }
                $out['article_related'][$aSlug] = self::normStrList($relList, '/^[a-z0-9-]+$/');
            }
        }

        $out['page_links'] = $defaults['page_links'];
        if (is_array($stored['page_links'] ?? null)) {
            foreach ($stored['page_links'] as $pSlug => $pl) {
                if (!is_string($pSlug) || !preg_match('/^[a-z0-9-]+$/', $pSlug) || !is_array($pl)) {
                    continue;
                }
                $out['page_links'][$pSlug] = [
                    'services' => self::normStrList($pl['services'] ?? [], '/^[a-z]+$/'),
                    'articles' => self::normStrList($pl['articles'] ?? [], '/^[a-z0-9-]+$/'),
                    'examples' => self::normStrList($pl['examples'] ?? [], '/^(?:real:[a-z0-9-]+|tool:\/[a-z0-9-]+|page:[a-z0-9-]+)$/'),
                ];
            }
        }

        return $cached = $out;
    }

    public static function resetCache(): void
    {
        // Force un rechargement au prochain appel dans le même script si besoin
        $ref = new ReflectionFunction('pvs_seo_links_config');
        // En PHP 8+, plus simple : on passe par un drapeau global
        $GLOBALS['__pvs_seo_links_override'] = \App\Cms\CmsStore::json('seo_links.json');
    }

    public static function saveSeoLinks(array $cfg): bool
    {
        $svcKeys = ['web', 'shop', 'app', 'mobile', 'ai', 'data', 'ux', 'maint'];
        $clean = [
            'version'          => 1,
            'updated_at'       => date('Y-m-d H:i:s'),
            'service_articles' => [],
            'service_examples' => [],
            'article_related'  => [],
            'page_links'       => [],
        ];
        foreach ($svcKeys as $sk) {
            $clean['service_articles'][$sk] = self::normStrList($cfg['service_articles'][$sk] ?? [], '/^[a-z0-9-]+$/');
            $clean['service_examples'][$sk] = self::normStrList($cfg['service_examples'][$sk] ?? [], '/^(?:real:[a-z0-9-]+|tool:\/[a-z0-9-]+|page:[a-z0-9-]+)$/');
        }
        foreach ((array) ($cfg['article_related'] ?? []) as $aSlug => $list) {
            if (!is_string($aSlug) || !preg_match('/^[a-z0-9-]+$/', $aSlug)) {
                continue;
            }
            $clean['article_related'][$aSlug] = array_slice(
                array_values(array_diff(self::normStrList($list, '/^[a-z0-9-]+$/'), [$aSlug])),
                0,
                6
            );
        }
        foreach ((array) ($cfg['page_links'] ?? []) as $pSlug => $pl) {
            if (!is_string($pSlug) || !preg_match('/^[a-z0-9-]+$/', $pSlug) || !is_array($pl)) {
                continue;
            }
            $clean['page_links'][$pSlug] = [
                'services' => array_values(array_intersect(self::normStrList($pl['services'] ?? [], '/^[a-z]+$/'), $svcKeys)),
                'articles' => self::normStrList($pl['articles'] ?? [], '/^[a-z0-9-]+$/'),
                'examples' => self::normStrList($pl['examples'] ?? [], '/^(?:real:[a-z0-9-]+|tool:\/[a-z0-9-]+|page:[a-z0-9-]+)$/'),
            ];
        }
        $ok = \App\Cms\CmsStore::save('seo_links.json', $clean);
        if ($ok) {
            $GLOBALS['__pvs_seo_links_fresh'] = $clean;
        }
        return $ok;
    }

    public static function live(): array
    {
        if (isset($GLOBALS['__pvs_seo_links_fresh']) && is_array($GLOBALS['__pvs_seo_links_fresh'])) {
            return $GLOBALS['__pvs_seo_links_fresh'];
        }
        return self::config();
    }

    /**
     * Mise à jour bidirectionnelle depuis la fiche d'un article dans /admin/articles.php.
     *
     * @param list<string> $serviceKeys
     * @param list<string> $relatedArticleSlugs
     */
    public static function syncArticleLinks(string $articleSlug, array $serviceKeys, array $relatedArticleSlugs): bool
    {
        if (!preg_match('/^[a-z0-9-]+$/', $articleSlug)) {
            return false;
        }
        $cfg = self::live();
        $validSvc = ['web', 'shop', 'app', 'mobile', 'ai', 'data', 'ux', 'maint'];
        $chosenSvc = array_values(array_intersect($serviceKeys, $validSvc));

        foreach ($validSvc as $sk) {
            $cur = $cfg['service_articles'][$sk] ?? [];
            if (in_array($sk, $chosenSvc, true)) {
                if (!in_array($articleSlug, $cur, true)) {
                    $cur[] = $articleSlug;
                }
            } else {
                $cur = array_values(array_diff($cur, [$articleSlug]));
            }
            $cfg['service_articles'][$sk] = $cur;
        }

        $cfg['article_related'][$articleSlug] = array_slice(
            array_values(array_diff(self::normStrList($relatedArticleSlugs, '/^[a-z0-9-]+$/'), [$articleSlug])),
            0,
            4
        );

        return self::saveSeoLinks($cfg);
    }

    /**
     * Mise à jour bidirectionnelle depuis la fiche d'une réalisation dans /admin/realisations.php.
     *
     * @param list<string> $serviceKeys
     */
    public static function syncRealisationLinks(string $realSlug, array $serviceKeys): bool
    {
        if (!preg_match('/^[a-z0-9-]+$/', $realSlug)) {
            return false;
        }
        $cfg = self::live();
        $ref = 'real:'.$realSlug;
        $validSvc = ['web', 'shop', 'app', 'mobile', 'ai', 'data', 'ux', 'maint'];
        $chosenSvc = array_values(array_intersect($serviceKeys, $validSvc));

        foreach ($validSvc as $sk) {
            $cur = $cfg['service_examples'][$sk] ?? [];
            if (in_array($sk, $chosenSvc, true)) {
                if (!in_array($ref, $cur, true)) {
                    $cur[] = $ref;
                }
            } else {
                $cur = array_values(array_diff($cur, [$ref]));
            }
            $cfg['service_examples'][$sk] = $cur;
        }

        return self::saveSeoLinks($cfg);
    }

    /**
     * Mise à jour bidirectionnelle depuis la fiche d'une page CMS dans /admin/pages.php.
     *
     * @param list<string> $serviceKeys
     * @param list<string> $articleSlugs
     * @param list<string> $exampleRefs
     */
    public static function syncPageLinks(string $pageSlug, array $serviceKeys, array $articleSlugs, array $exampleRefs): bool
    {
        if (!preg_match('/^[a-z0-9-]+$/', $pageSlug)) {
            return false;
        }
        $cfg = self::live();
        $validSvc = ['web', 'shop', 'app', 'mobile', 'ai', 'data', 'ux', 'maint'];
        $chosenSvc = array_values(array_intersect($serviceKeys, $validSvc));
        $ref = 'page:'.$pageSlug;

        foreach ($validSvc as $sk) {
            $cur = $cfg['service_examples'][$sk] ?? [];
            if (in_array($sk, $chosenSvc, true)) {
                if (!in_array($ref, $cur, true)) {
                    $cur[] = $ref;
                }
            } else {
                $cur = array_values(array_diff($cur, [$ref]));
            }
            $cfg['service_examples'][$sk] = $cur;
        }

        $cfg['page_links'][$pageSlug] = [
            'services' => $chosenSvc,
            'articles' => self::normStrList($articleSlugs, '/^[a-z0-9-]+$/'),
            'examples' => self::normStrList($exampleRefs, '/^(?:real:[a-z0-9-]+|tool:\/[a-z0-9-]+|page:[a-z0-9-]+)$/'),
        ];

        return self::saveSeoLinks($cfg);
    }

    /**
     * Résout une liste de références d'exemples ('real:...', 'tool:...', 'page:...') en cartes publiques
     * (en excluant strictement tout brouillon).
     *
     * @param list<string> $refs
     * @return list<array{type:string,url:string,badge:string,title:string,summary:string,cta:string,icon:string,is_prototype:bool}>
     */
    public static function resolvePublicExamples(array $refs, ?string $lang = null, string $excludeSelf = ''): array
    {
        $lg = strtolower(trim($lang ?? (function_exists('pvs_current_lang') ? \App\I18n\Languages::current() : 'fr')));
        $pubReals = \App\Content\Portfolio::published($lg);
        $tools    = self::interactiveTools($lg);
        $pubPages = \App\Cms\CmsStore::pages(false);
        $out      = [];

        foreach ($refs as $ref) {
            if ($ref === $excludeSelf) {
                continue;
            }
            if (str_starts_with($ref, 'real:')) {
                $rSlug = substr($ref, 5);
                if (!isset($pubReals[$rSlug])) {
                    continue;
                }
                $r = $pubReals[$rSlug];
                $isProto = \App\Content\Portfolio::isPrototype($r);
                $out[] = [
                    'type'         => $isProto ? 'prototype' : 'realisation',
                    'url'          => '/realisations/'.$rSlug,
                    'badge'        => $isProto
                      ? match ($lg) {
                          'en' => 'Demonstration prototype', 'it' => 'Prototipo dimostrativo', default => 'Prototype de démonstration'
                      }
                      : match ($lg) {
                          'en' => 'Case study', 'it' => 'Realizzazione', default => 'Réalisation'
                      },
                    'title'        => (string) ($r['title'] ?? ''),
                    'summary'      => trim((string) ($r['summary'] ?? '')) !== ''
                      ? trim((string) $r['summary'])
                      : mb_substr(trim(strip_tags((string) ($r['body'] ?? ''))), 0, 150).'…',
                    'cta'          => $isProto
                      ? match ($lg) {
                          'en' => 'Explore the prototype', 'it' => 'Scopri il prototipo', default => 'Découvrir le prototype'
                      }
                      : match ($lg) {
                          'en' => 'View project', 'it' => 'Vedi il progetto', default => 'Voir le projet'
                      },
                    'icon'         => 'layers',
                    'is_prototype' => $isProto,
                ];
            } elseif (str_starts_with($ref, 'tool:')) {
                $tPath = substr($ref, 5);
                if (!isset($tools[$tPath])) {
                    continue;
                }
                $tl = $tools[$tPath];
                $out[] = [
                    'type'         => 'tool',
                    'url'          => $tl['path'],
                    'badge'        => $tl['badge'],
                    'title'        => $tl['title'],
                    'summary'      => $tl['summary'],
                    'cta'          => $tl['cta'],
                    'icon'         => $tl['icon'],
                    'is_prototype' => false,
                ];
            } elseif (str_starts_with($ref, 'page:')) {
                $pSlug = substr($ref, 5);
                if (!isset($pubPages[$pSlug])) {
                    continue;
                }
                $p = $pubPages[$pSlug];
                if ($lg !== 'fr' && function_exists('pvs_entity_translation')) {
                    $pTr = \App\I18n\ContentTranslations::find('page', $pSlug, $lg);
                    if ($pTr) {
                        foreach (['title', 'h1', 'desc'] as $pf) {
                            if (!empty($pTr[$pf]) && is_string($pTr[$pf])) {
                                $p[$pf] = $pTr[$pf];
                            }
                        }
                    }
                }
                $out[] = [
                    'type'         => 'page',
                    'url'          => '/'.$pSlug,
                    'badge'        => match ($lg) {
                        'en' => 'Industry solution', 'it' => 'Soluzione di settore', default => 'Guide métier'
                    },
                    'title'        => (string) (($p['h1'] ?? '') ?: $p['title']),
                    'summary'      => (string) ($p['desc'] ?? ''),
                    'cta'          => match ($lg) {
                        'en' => 'Read the guide', 'it' => 'Leggi la guida', default => 'Consulter la page métier'
                    },
                    'icon'         => 'globe',
                    'is_prototype' => false,
                ];
            }
        }
        return $out;
    }

    /**
     * Contenus liés pour une page service (/creation-site-web, etc.).
     *
     * @return array{articles:list<array<string,mixed>>, examples:list<array<string,mixed>>}
     */
    public static function linksForService(string $svcKey, ?string $lang = null): array
    {
        if (!self::enabled()) {
            return ['articles' => [], 'examples' => []];
        }
        $lg       = strtolower(trim($lang ?? (function_exists('pvs_current_lang') ? \App\I18n\Languages::current() : 'fr')));
        $cfg      = self::live();
        $pubBlogs = \App\Content\Blog::published($lg);

        $articles = [];
        foreach ($cfg['service_articles'][$svcKey] ?? [] as $aSlug) {
            if (isset($pubBlogs[$aSlug])) {
                $articles[] = $pubBlogs[$aSlug];
            }
        }

        $examples = self::resolvePublicExamples($cfg['service_examples'][$svcKey] ?? [], $lg);
        return ['articles' => $articles, 'examples' => $examples];
    }

    /**
     * Retourne les clés de services liées à un article (relation inverse de service_articles).
     *
     * @return list<string>
     */
    public static function articleServiceKeys(string $articleSlug, ?string $fallbackSvc = null): array
    {
        $cfg = self::live();
        $out = [];
        foreach ($cfg['service_articles'] as $sk => $slugs) {
            if (in_array($articleSlug, $slugs, true)) {
                $out[] = $sk;
            }
        }
        if (!$out && $fallbackSvc !== null && $fallbackSvc !== '') {
            $out[] = $fallbackSvc;
        }
        return $out;
    }

    /**
     * Retourne les clés de services liées à une réalisation / prototype (relation inverse de service_examples).
     *
     * @return list<string>
     */
    public static function realisationServiceKeys(string $realSlug, ?string $fallbackSvc = null): array
    {
        $cfg = self::live();
        $ref = 'real:'.$realSlug;
        $out = [];
        foreach ($cfg['service_examples'] as $sk => $refs) {
            if (in_array($ref, $refs, true)) {
                $out[] = $sk;
            }
        }
        if (!$out && $fallbackSvc !== null && $fallbackSvc !== '') {
            $out[] = $fallbackSvc;
        }
        return $out;
    }

    /**
     * Sélectionne 2 à 3 articles publiés pertinents pour « À lire aussi ».
     *
     * @param list<string> $preferredSlugs
     * @param list<string> $serviceKeys
     * @return list<array<string,mixed>>
     */
    public static function pickRelatedArticles(array $preferredSlugs, array $serviceKeys, string $excludeSlug = '', ?string $lang = null, int $max = 3): array
    {
        $lg       = strtolower(trim($lang ?? (function_exists('pvs_current_lang') ? \App\I18n\Languages::current() : 'fr')));
        $pubBlogs = \App\Content\Blog::published($lg);
        $cfg      = self::live();
        $picked   = [];

        $push = static function (string $s) use (&$picked, $pubBlogs, $excludeSlug, $max): void {
            if ($s === '' || $s === $excludeSlug || isset($picked[$s]) || !isset($pubBlogs[$s]) || count($picked) >= $max) {
                return;
            }
            $picked[$s] = $pubBlogs[$s];
        };

        foreach ($preferredSlugs as $s) {
            $push($s);
        }
        if (count($picked) < $max) {
            foreach ($serviceKeys as $sk) {
                foreach ($cfg['service_articles'][$sk] ?? [] as $s) {
                    $push($s);
                }
            }
        }
        if (count($picked) < $max) {
            foreach (array_keys($pubBlogs) as $s) {
                if (($pubBlogs[$s]['service'] ?? '') && in_array((string) $pubBlogs[$s]['service'], $serviceKeys, true)) {
                    $push($s);
                }
            }
        }
        if (count($picked) < 2) {
            foreach (array_keys($pubBlogs) as $s) {
                $push($s);
            }
        }
        return array_values($picked);
    }

    /**
     * Contenus liés pour une page d'article (/blog/<slug>) :
     * - « Le service associé » (services liés)
     * - « À lire aussi » (2 à 3 articles publiés)
     *
     * @return array{service_keys:list<string>, related_articles:list<array<string,mixed>>}
     */
    public static function linksForArticle(string $articleSlug, ?string $fallbackSvc = null, ?string $lang = null): array
    {
        if (!self::enabled()) {
            return ['service_keys' => [], 'related_articles' => []];
        }
        $cfg     = self::live();
        $svcKeys = self::articleServiceKeys($articleSlug, $fallbackSvc);
        $pref    = $cfg['article_related'][$articleSlug] ?? [];
        $related = self::pickRelatedArticles($pref, $svcKeys, $articleSlug, $lang, 3);
        return [
            'service_keys'     => $svcKeys,
            'related_articles' => $related,
        ];
    }

    /**
     * Contenus liés pour une fiche réalisation / prototype (/realisations/<slug>) :
     * - « Le service associé » (services liés)
     * - « À lire aussi » (2 à 3 articles publiés)
     *
     * @return array{service_keys:list<string>, related_articles:list<array<string,mixed>>}
     */
    public static function linksForRealisation(string $realSlug, ?string $fallbackSvc = null, ?string $lang = null): array
    {
        if (!self::enabled()) {
            return ['service_keys' => [], 'related_articles' => []];
        }
        $svcKeys = self::realisationServiceKeys($realSlug, $fallbackSvc);
        $related = self::pickRelatedArticles([], $svcKeys, '', $lang, 3);
        return [
            'service_keys'     => $svcKeys,
            'related_articles' => $related,
        ];
    }

    /**
     * Contenus liés pour une page CMS métier / locale (/creation-site-internet-restaurant, etc.).
     *
     * @return array{service_keys:list<string>, related_articles:list<array<string,mixed>>, examples:list<array<string,mixed>>}
     */
    public static function linksForCmsPage(string $pageSlug, ?string $lang = null): array
    {
        if (!self::enabled()) {
            return ['service_keys' => [], 'related_articles' => [], 'examples' => []];
        }
        $cfg = self::live();
        $pl  = $cfg['page_links'][$pageSlug] ?? null;
        if (!is_array($pl)) {
            return ['service_keys' => [], 'related_articles' => [], 'examples' => []];
        }

        $svcKeys  = $pl['services'] ?? [];
        $articles = self::pickRelatedArticles($pl['articles'] ?? [], $svcKeys, '', $lang, 3);
        $examples = self::resolvePublicExamples($pl['examples'] ?? [], $lang, 'page:'.$pageSlug);
        return [
            'service_keys'     => $svcKeys,
            'related_articles' => $articles,
            'examples'         => $examples,
        ];
    }
}
