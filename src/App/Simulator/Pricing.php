<?php

declare(strict_types=1);

namespace App\Simulator;

require_once \dirname(__DIR__, 2).'/Cms/simulator.php'; // constantes et façades historiques

/**
 * Bibliothèque migrée depuis src/Cms/simulator.php (les fonctions historiques restent disponibles comme façades).
 */
final class Pricing
{
    /**
     * Moteur du Simulateur interactif de budget en temps réel — Prime Vision Solutions.
     * Synchronisé dynamiquement avec le catalogue actif ($services, $tarifs, $slugs) et la langue courante (FR / EN).
     */
    public static function round10(float $n): int
    {
        return (int) (round($n / 10) * 10);
    }

    public static function offerPrice(array $tarifs, string $code, int $idx, int $fallback): int
    {
        $val = $tarifs[$code][1][$idx][1] ?? null;
        return (is_numeric($val) && (int) $val > 0) ? (int) $val : $fallback;
    }

    /**
     * Retourne la configuration complète du simulateur (services, paliers, options, cadences, maintenance)
     * prête à être utilisée côté serveur (calcul sécurisé + PDF) et côté client (JSON temps réel).
     *
     * @return array<string, mixed>
     */
    public static function schema(array $services, array $tarifs, array $slugs, ?string $lang = null): array
    {
        $lang = $lang ?? (function_exists('pvs_current_lang') ? \App\I18n\Languages::current() : 'fr');
        $lg   = in_array($lang, ['en', 'it'], true) ? $lang : 'fr';
        $L    = static fn(string $fr, string $en, string $it): string => match ($lg) {
            'en'    => $en,
            'it'    => $it,
            default => $fr,
        };
        $LA   = static fn(array $fr, array $en, array $it): array => match ($lg) {
            'en'    => $en,
            'it'    => $it,
            default => $fr,
        };

        $web0  = self::offerPrice($tarifs, 'web', 0, 790);
        $web1  = self::offerPrice($tarifs, 'web', 1, 1490);
        $web2  = self::offerPrice($tarifs, 'web', 2, 2900);

        $shop0 = self::offerPrice($tarifs, 'shop', 0, 1900);
        $shop1 = self::offerPrice($tarifs, 'shop', 1, 3900);
        $shop2 = self::offerPrice($tarifs, 'shop', 2, 6900);

        $app0  = self::offerPrice($tarifs, 'app', 0, 2900);
        $app1  = self::offerPrice($tarifs, 'app', 1, 7900);
        $app2  = self::offerPrice($tarifs, 'app', 2, 14900);

        $mob0  = self::offerPrice($tarifs, 'mobile', 0, 3900);
        $mob1  = self::offerPrice($tarifs, 'mobile', 1, 7900);
        $mob2  = self::offerPrice($tarifs, 'mobile', 1, 14900);
        if (isset($tarifs['mobile'][1][2][1])) {
            $mob2 = self::offerPrice($tarifs, 'mobile', 2, 14900);
        }

        $ai0   = self::offerPrice($tarifs, 'ai', 0, 990);
        $ai1   = self::offerPrice($tarifs, 'ai', 1, 2490);
        $ai2   = self::offerPrice($tarifs, 'ai', 2, 1500);
        $aiMid  = min($ai1, $ai2);
        $aiHigh = max($ai1, $ai2);

        $data0 = self::offerPrice($tarifs, 'data', 0, 1900);
        $data1 = self::offerPrice($tarifs, 'data', 1, 4500);
        $data2 = self::offerPrice($tarifs, 'data', 2, 8900);

        $ux0   = self::offerPrice($tarifs, 'ux', 0, 690);
        $ux1   = self::offerPrice($tarifs, 'ux', 1, 1900);
        $ux2   = self::offerPrice($tarifs, 'ux', 2, 3900);

        $svcMap = [
            'web' => [
                'code'        => 'web',
                'icon'        => 'globe',
                'label'       => $services['web'][0] ?? $L('Sites web', 'Business Websites', 'Siti web'),
                'short_label' => $L('Site vitrine', 'Business Website', 'Sito vetrina'),
                'tagline'     => $L('Présenter votre activité, rassurer et générer des demandes de devis.', 'Showcase your business, build trust and generate qualified quote requests.', 'Presenta la tua attività, ispira fiducia e genera richieste di preventivo.'),
                'slug'        => '/'.($slugs['web'] ?? 'creation-site-web'),
                'has_pages'   => true,
                'pages_label' => $L('Nombre de pages sur mesure estimé', 'Estimated number of custom pages', 'Numero stimato di pagine su misura'),
                'pages_min'   => 1,
                'pages_max'   => 20,
                'pages_def'   => 5,
                'pages_inc'   => [1, 6, 10, 15],
                'page_unit'   => 140,
                'default_tier' => 1,
                'included'    => $LA(
                    ['Design responsive mobile & ordinateur', 'Formulaire de contact sécurisé & anti-spam', 'Mise en ligne HTTPS & configuration domaine', 'Remise intégrale du code et des accès'],
                    ['Responsive mobile & desktop design', 'Secure contact form & anti-spam protection', 'HTTPS launch & domain setup', 'Full handover of source code & credentials'],
                    ['Design responsive mobile e desktop', 'Modulo di contatto sicuro e protezione anti-spam', 'Messa online HTTPS e configurazione dominio', 'Consegna integrale di codice sorgente e credenziali']
                ),
                'tiers'       => [
                    ['id' => 't0', 'name' => $tarifs['web'][1][0][0] ?? $L('Essentiel', 'Essential', 'Essenziale'),       'sub' => $L('Landing page 1 page percutante', 'High-impact 1-page landing page', 'Landing page 1 pagina d’impatto'),            'min' => $web0,                                'max' => self::round10($web0 * 1.22), 'w_min' => 1, 'w_max' => 2],
                    ['id' => 't1', 'name' => $tarifs['web'][1][1][0] ?? $L('Professionnel', 'Professional', 'Professionale'),'sub' => $L('Site vitrine complet (jusqu’à 6 p.)', 'Complete showcase site (up to 6 p.)', 'Sito vetrina completo (fino a 6 p.)'),   'min' => $web1,                                'max' => self::round10($web1 * 1.24), 'w_min' => 3, 'w_max' => 4],
                    ['id' => 't2', 'name' => $L('Croissance', 'Growth', 'Crescita'),                                      'sub' => $L('Site enrichi (7 à 10 p. + blog)', 'Expanded site (7–10 pages + blog)', 'Sito evoluto (7–10 pagine + blog)'),         'min' => self::round10(($web1 + $web2) / 2), 'max' => self::round10(($web1 + $web2) / 2 * 1.22), 'w_min' => 4, 'w_max' => 6],
                    ['id' => 't3', 'name' => $tarifs['web'][1][2][0] ?? $L('Sur mesure', 'Bespoke', 'Su misura'),         'sub' => $L('Architecture avancée & sur-mesure', 'Advanced bespoke architecture', 'Architettura avanzata su misura'),           'min' => $web2,                                'max' => self::round10($web2 * 1.28), 'w_min' => 5, 'w_max' => 8],
                ],
            ],
            'shop' => [
                'code'        => 'shop',
                'icon'        => 'cart',
                'label'       => $services['shop'][0] ?? $L('Boutiques en ligne', 'Online Stores', 'E-commerce'),
                'short_label' => 'E-commerce',
                'tagline'     => $L('Vendre en ligne 24h/24 avec catalogue, panier et paiement sécurisé.', 'Sell online 24/7 with product catalog, cart and secure checkout.', 'Vendi online 24/7 con catalogo prodotti, carrello e pagamento sicuro.'),
                'slug'        => '/'.($slugs['shop'] ?? 'creation-boutique-en-ligne'),
                'has_pages'   => true,
                'pages_label' => $L('Pages éditoriales & gabarits hors fiches produits', 'Editorial pages & templates (excl. product pages)', 'Pagine editoriali e template (escluse schede prodotto)'),
                'pages_min'   => 3,
                'pages_max'   => 20,
                'pages_def'   => 6,
                'pages_inc'   => [4, 7, 10, 14],
                'page_unit'   => 160,
                'default_tier' => 0,
                'included'    => $LA(
                    ['Catalogue produits & fiches optimisées', 'Paiement en ligne sécurisé (CB, Stripe…)', 'Gestion des commandes, stocks & livraisons', 'E-mails transactionnels automatiques'],
                    ['Structured catalog & SEO product templates', 'Secure online checkout (Cards, Stripe, Wallets…)', 'Order, inventory & shipping management', 'Automated transactional emails'],
                    ['Catalogo strutturato e schede prodotto SEO', 'Pagamento online sicuro (Carte, Stripe, Wallet…)', 'Gestione ordini, magazzino e spedizioni', 'E-mail transazionali automatiche']
                ),
                'tiers'       => [
                    ['id' => 't0', 'name' => $tarifs['shop'][1][0][0] ?? $L('Démarrage', 'Starter', 'Avvio'),        'sub' => $L('Jusqu’à 50 produits', 'Up to 50 products', 'Fino a 50 prodotti'),                                 'min' => $shop0,                                 'max' => self::round10($shop0 * 1.22), 'w_min' => 3, 'w_max' => 4],
                    ['id' => 't1', 'name' => $tarifs['shop'][1][1][0] ?? $L('Complète', 'Complete', 'Completo'),     'sub' => $L('Catalogue illimité, promos & envois', 'Unlimited catalog, promos & shipping', 'Catalogo illimitato, promo e spedizioni'), 'min' => $shop1,                                 'max' => self::round10($shop1 * 1.22), 'w_min' => 5, 'w_max' => 7],
                    ['id' => 't2', 'name' => $L('Multi-gammes', 'Multi-range', 'Multi-gamma'),                       'sub' => $L('Variantes avancées, filtres & B2B', 'Advanced variants, filters & B2B', 'Varianti avanzate, filtri e B2B'),     'min' => self::round10(($shop1 + $shop2) / 2), 'max' => self::round10(($shop1 + $shop2) / 2 * 1.2), 'w_min' => 6, 'w_max' => 9],
                    ['id' => 't3', 'name' => $tarifs['shop'][1][2][0] ?? $L('Avancée', 'Advanced', 'Avanzato'),      'sub' => $L('Parcours sur mesure & flux gestion', 'Custom checkout flows & ERP sync', 'Checkout su misura e integrazione ERP'),    'min' => $shop2,                                 'max' => self::round10($shop2 * 1.25), 'w_min' => 8, 'w_max' => 12],
                ],
            ],
            'app' => [
                'code'        => 'app',
                'icon'        => 'bolt',
                'label'       => $services['app'][0] ?? $L('Applications sur mesure', 'Custom Web Applications', 'Applicazioni su misura'),
                'short_label' => $L('Application métier', 'Custom Web App', 'Applicativo gestionale'),
                'tagline'     => $L('Remplacer vos tableurs par un outil métier fluide, sécurisé et connecté.', 'Replace spreadsheets with a fast, secure and connected business tool.', 'Sostituisci i fogli Excel con uno strumento aziendale fluido, sicuro e connesso.'),
                'slug'        => '/'.($slugs['app'] ?? 'application-sur-mesure'),
                'has_pages'   => true,
                'pages_label' => $L('Nombre d’écrans / vues métiers principaux', 'Number of core business screens / views', 'Numero di schermate / viste gestionali principali'),
                'pages_min'   => 3,
                'pages_max'   => 30,
                'pages_def'   => 8,
                'pages_inc'   => [5, 10, 16, 24],
                'page_unit'   => 260,
                'default_tier' => 0,
                'included'    => $LA(
                    ['Cadrage fonctionnel & maquettes validées', 'Authentification sécurisée & rôles d’accès', 'Base de données structurée & sauvegardée', 'Code source documenté 100 % à vous'],
                    ['Functional scoping & validated mockups', 'Secure authentication & role permissions', 'Structured, backed-up SQL database', '100% ownership of documented source code'],
                    ['Analisi funzionale e mockup validati', 'Autenticazione sicura e permessi per ruolo', 'Database SQL strutturato con backup', 'Proprietà al 100% del codice sorgente documentato']
                ),
                'tiers'       => [
                    ['id' => 't0', 'name' => $tarifs['app'][1][0][0] ?? $L('Prototype', 'Prototype', 'Prototipo'),      'sub' => $L('Maquettes + 1er module opérationnel', 'Mockups + 1st live module', 'Mockup + 1° modulo operativo'),          'min' => $app0,                                'max' => self::round10($app0 * 1.24), 'w_min' => 3,  'w_max' => 5],
                    ['id' => 't1', 'name' => $tarifs['app'][1][1][0] ?? $L('Application', 'Application', 'Applicazione'), 'sub' => $L('Outil complet, comptes & dashboard', 'Complete tool, accounts & dashboard', 'Gestionale completo, account e dashboard'), 'min' => $app1,                                'max' => self::round10($app1 * 1.22), 'w_min' => 8,  'w_max' => 14],
                    ['id' => 't2', 'name' => $L('Portail avancé', 'Advanced Portal', 'Portale avanzato'),               'sub' => $L('Multi-profils, exports & workflows', 'Multi-role portals, exports & workflows', 'Multi-ruolo, esportazioni e workflow'), 'min' => self::round10(($app1 + $app2) / 2), 'max' => self::round10(($app1 + $app2) / 2 * 1.2), 'w_min' => 12, 'w_max' => 18],
                    ['id' => 't3', 'name' => $tarifs['app'][1][2][0] ?? $L('Plateforme', 'Platform', 'Piattaforma'),     'sub' => $L('Architecture évolutive & API', 'Scalable architecture & REST APIs', 'Architettura scalabile e API REST'),         'min' => $app2,                                'max' => self::round10($app2 * 1.25), 'w_min' => 16, 'w_max' => 24],
                ],
            ],
            'mobile' => [
                'code'        => 'mobile',
                'icon'        => 'smartphone',
                'label'       => $services['mobile'][0] ?? $L('Applications mobiles iOS & Android', 'iOS & Android Mobile Apps', 'App Mobile iOS & Android'),
                'short_label' => $L('App mobile iOS/Android', 'iOS / Android App', 'App iOS / Android'),
                'tagline'     => $L('Concevoir et publier votre application mobile sur App Store et Google Play.', 'Design, build and publish your mobile app on the App Store and Google Play.', 'Progetta, sviluppa e pubblica la tua app mobile su App Store e Google Play.'),
                'slug'        => '/'.($slugs['mobile'] ?? 'developpement-application-mobile-ios-android'),
                'has_pages'   => true,
                'pages_label' => $L('Nombre d’écrans mobiles clés', 'Number of key mobile screens', 'Numero di schermate mobile principali'),
                'pages_min'   => 4,
                'pages_max'   => 30,
                'pages_def'   => 10,
                'pages_inc'   => [8, 14, 20, 26],
                'page_unit'   => 210,
                'default_tier' => 1,
                'included'    => $LA(
                    ['Socle cross-plateforme iOS & Android (Flutter / React Native)', 'Prototype mobile cliquable validé avant code', 'API serveur sécurisée & comptes utilisateurs', 'Code source complet & accompagnement stores'],
                    ['Cross-platform iOS & Android codebase (Flutter / React Native)', 'Clickable mobile prototype validated before code', 'Secure server API & user accounts', 'Full source code & App Store / Play Store submission'],
                    ['Base codice cross-platform iOS & Android (Flutter / React Native)', 'Prototipo mobile cliccabile validato prima del codice', 'API server sicura e gestione account utenti', 'Codice sorgente completo e pubblicazione sugli store']
                ),
                'tiers'       => [
                    ['id' => 't0', 'name' => $tarifs['mobile'][1][0][0] ?? $L('MVP Cross-plateforme', 'Cross-Platform MVP', 'MVP Cross-Platform'),     'sub' => $L('Lancement rapide iOS & Android (≤ 8 écrans)', 'Fast iOS & Android launch (≤ 8 screens)', 'Lancio rapido iOS & Android (≤ 8 schermate)'), 'min' => $mob0,                                'max' => self::round10($mob0 * 1.22), 'w_min' => 4,  'w_max' => 6],
                    ['id' => 't1', 'name' => $tarifs['mobile'][1][1][0] ?? $L('Application Complète', 'Complete Mobile App', 'App Mobile Completa'),    'sub' => $L('Push, API métier, back-office & capteurs', 'Push, business API, back-office & sensors', 'Push, API aziendale, back-office e sensori'),   'min' => $mob1,                                'max' => self::round10($mob1 * 1.22), 'w_min' => 8,  'w_max' => 12],
                    ['id' => 't2', 'name' => $L('App Métier / SaaS Mobile', 'Business / SaaS Mobile App', 'App Gestionale / SaaS Mobile'),              'sub' => $L('Multi-rôles, synchro avancée & analytics', 'Multi-role, advanced sync & analytics', 'Multi-ruolo, sincronizzazione avanzata e analytics'),       'min' => self::round10(($mob1 + $mob2) / 2), 'max' => self::round10(($mob1 + $mob2) / 2 * 1.2), 'w_min' => 11, 'w_max' => 16],
                    ['id' => 't3', 'name' => $tarifs['mobile'][1][2][0] ?? $L('Écosystème Natif / Avancé', 'Native / Enterprise', 'Ecosistema Nativo / Enterprise'),'sub' => $L('Haute performance, temps réel, ERP/IoT', 'High performance, real-time, ERP/IoT', 'Alte prestazioni, tempo reale, ERP/IoT'),         'min' => $mob2,                                'max' => self::round10($mob2 * 1.24), 'w_min' => 14, 'w_max' => 20],
                ],
            ],
            'data' => [
                'code'        => 'data',
                'icon'        => 'database',
                'label'       => $services['data'][0] ?? $L('Data Science & Ingénierie des données', 'Data Science & Data Engineering', 'Data Science & Ingegneria dei Dati'),
                'short_label' => 'Data Science & BI',
                'tagline'     => $L('Unifier vos flux (ETL), piloter vos KPIs en direct et prédire votre activité.', 'Unify your data streams (ETL), track live KPIs and forecast operations.', 'Unifica i flussi dati (ETL), monitora i KPI in tempo reale e prevedi il business.'),
                'slug'        => '/'.($slugs['data'] ?? 'analyse-ingenierie-donnees-data-science'),
                'has_pages'   => true,
                'pages_label' => $L('Sources de données & flux métiers à connecter', 'Data sources & business streams to connect', 'Fonti dati e flussi aziendali da connettere'),
                'pages_min'   => 1,
                'pages_max'   => 15,
                'pages_def'   => 4,
                'pages_inc'   => [3, 6, 9, 12],
                'page_unit'   => 340,
                'default_tier' => 1,
                'included'    => $LA(
                    ['Audit qualité, nettoyage et normalisation des flux', 'Architecture conforme RGPD & accès sécurisés', 'Documentation technique et métier livrée', 'Propriété intégrale des scripts, bases et modèles'],
                    ['Data quality audit, cleansing & normalization', 'GDPR-compliant architecture & role-based access', 'Complete technical & business documentation', 'Full ownership of pipelines, SQL schemas & ML models'],
                    ['Audit qualità, pulizia e normalizzazione dei flussi', 'Architettura conforme GDPR e accessi per ruolo', 'Documentazione tecnica e funzionale completa', 'Proprietà integrale di pipeline, schemi SQL e modelli ML']
                ),
                'tiers'       => [
                    ['id' => 't0', 'name' => $tarifs['data'][1][0][0] ?? $L('Audit Data & BI', 'Data & BI Audit', 'Audit Data & BI'),          'sub' => $L('1–3 sources + dashboard KPIs interactif', '1–3 sources + interactive KPI dashboard', '1–3 fonti + dashboard KPI interattiva'),       'min' => $data0,                                 'max' => self::round10($data0 * 1.24), 'w_min' => 2, 'w_max' => 3],
                    ['id' => 't1', 'name' => $tarifs['data'][1][1][0] ?? $L('Ingénierie & ETL', 'Data Engineering & ETL', 'Data Engineering & ETL'),  'sub' => $L('Pipelines automatisés & Data Warehouse', 'Automated ETL pipelines & Data Warehouse', 'Pipeline ETL automatizzate e Data Warehouse'),        'min' => $data1,                                 'max' => self::round10($data1 * 1.22), 'w_min' => 4, 'w_max' => 6],
                    ['id' => 't2', 'name' => $L('Plateforme BI & Gouvernance', 'BI & Governance Platform', 'Piattaforma BI & Governance'),      'sub' => $L('Multi-entités, alertes & reporting automatisé', 'Multi-entity BI, alerts & automated reports', 'BI multi-sede, avvisi e reportistica automatica'),'min' => self::round10(($data1 + $data2) / 2), 'max' => self::round10(($data1 + $data2) / 2 * 1.2), 'w_min' => 5, 'w_max' => 8],
                    ['id' => 't3', 'name' => $tarifs['data'][1][2][0] ?? $L('Data Science & IA', 'Data Science & AI', 'Data Science & IA'),     'sub' => $L('Modèles prédictifs ML & API en production', 'Predictive ML models & production API', 'Modelli predittivi ML e API in produzione'),        'min' => $data2,                                 'max' => self::round10($data2 * 1.24), 'w_min' => 6, 'w_max' => 10],
                ],
            ],
            'ai' => [
                'code'        => 'ai',
                'icon'        => 'spark',
                'label'       => $services['ai'][0] ?? $L('Assistants IA et automatisation', 'AI Chatbots & Automation', 'Chatbot IA & Automazione'),
                'short_label' => $L('Chatbot IA & Auto', 'AI Chatbot & Auto', 'Chatbot IA & Auto'),
                'tagline'     => $L('Répondre à vos prospects 24h/24 et automatiser vos tâches répétitives.', 'Answer prospects 24/7 and automate repetitive workflows across your tools.', 'Rispondi ai potenziali clienti 24/7 e automatizza i flussi ripetitivi.'),
                'slug'        => '/'.($slugs['ai'] ?? 'chatbot-ia-et-automatisation'),
                'has_pages'   => false,
                'pages_label' => '',
                'pages_min'   => 1,
                'pages_max'   => 1,
                'pages_def'   => 1,
                'pages_inc'   => [1, 1, 1, 1],
                'page_unit'   => 0,
                'default_tier' => 0,
                'included'    => $LA(
                    ['Intégration soignée à votre charte graphique', 'Garde-fous métier & réponses maîtrisées', 'Capture de prospects / prise de rendez-vous', 'Transmission fluide vers votre équipe humaine'],
                    ['Seamless brand integration on your website', 'Strict business guardrails & verified answers', 'Lead qualification & appointment capture', 'Smooth escalation to your human team'],
                    ['Integrazione curata con la tua identità visiva', 'Regole rigorose e risposte aziendali verificate', 'Qualificazione contatti e presa appuntamenti', 'Passaggio fluido al tuo team umano']
                ),
                'tiers'       => [
                    ['id' => 't0', 'name' => $tarifs['ai'][1][0][0] ?? 'Chatbot',                                              'sub' => $L('Questions fréquentes & capture leads', 'FAQ answers & lead capture', 'Risposte FAQ e acquisizione lead'),        'min' => $ai0,                            'max' => self::round10($ai0 * 1.24),    'w_min' => 1, 'w_max' => 2],
                    ['id' => 't1', 'name' => $tarifs['ai'][1][2][0] ?? $L('Automatisation', 'Workflow Automation', 'Automazione'),     'sub' => $L('Flux automatisés entre vos outils', 'Automated workflows across your apps', 'Flussi automatici tra le tue app'), 'min' => $aiMid,                          'max' => self::round10($aiMid * 1.25),  'w_min' => 2, 'w_max' => 4],
                    ['id' => 't2', 'name' => $tarifs['ai'][1][1][0] ?? $L('Assistant connecté', 'Connected AI Assistant', 'Assistente IA connesso'),'sub' => $L('Connecté à vos documents (RAG) & RDV', 'RAG knowledge base + calendar booking', 'Base documentale RAG + agenda appuntamenti'),'min' => $aiHigh,                     'max' => self::round10($aiHigh * 1.24), 'w_min' => 3, 'w_max' => 5],
                    ['id' => 't3', 'name' => $L('Écosystème IA sur mesure', 'Custom AI Ecosystem', 'Ecosistema IA su misura'), 'sub' => $L('Assistant RAG + automatisations CRM', 'RAG assistant + full CRM automations', 'Assistente RAG + automazioni CRM complete'),'min' => self::round10($aiHigh * 1.55), 'max' => self::round10($aiHigh * 1.9), 'w_min' => 5, 'w_max' => 8],
                ],
            ],
            'ux' => [
                'code'        => 'ux',
                'icon'        => 'user',
                'label'       => $services['ux'][0] ?? $L('Design d’interface', 'UI/UX Design', 'Design UI/UX'),
                'short_label' => 'UI/UX Design',
                'tagline'     => $L('Concevoir et valider vos écrans sur prototype avant le développement.', 'Design and validate every screen on an interactive prototype before coding.', 'Progetta e valida ogni schermata su prototipo interattivo prima dello sviluppo.'),
                'slug'        => '/'.($slugs['ux'] ?? 'design-ui-ux'),
                'has_pages'   => true,
                'pages_label' => $L('Nombre d’écrans clés à maquetter', 'Number of key screens to design', 'Numero di schermate chiave da progettare'),
                'pages_min'   => 3,
                'pages_max'   => 25,
                'pages_def'   => 8,
                'pages_inc'   => [4, 10, 18, 25],
                'page_unit'   => 130,
                'default_tier' => 1,
                'included'    => $LA(
                    ['Parcours orientés clarté et conversion', 'Maquettes responsive mobile & desktop', 'Prototype interactif cliquable', 'Fichiers sources et composants organisés'],
                    ['Conversion-focused user journeys', 'Responsive mobile & desktop mockups', 'Interactive clickable Figma prototype', 'Organized source files & component library'],
                    ['Percorsi utente orientati alla conversione', 'Mockup responsive mobile e desktop', 'Prototipo interattivo cliccabile su Figma', 'File sorgente e libreria componenti organizzati']
                ),
                'tiers'       => [
                    ['id' => 't0', 'name' => $tarifs['ux'][1][0][0] ?? $L('Audit UX/UI', 'UX/UI Audit', 'Audit UX/UI'), 'sub' => $L('Analyse complète & plan d’action', 'Full review & prioritized action plan', 'Analisi completa e piano d’azione'),      'min' => $ux0, 'max' => self::round10($ux0 * 1.22), 'w_min' => 1, 'w_max' => 1],
                    ['id' => 't1', 'name' => $tarifs['ux'][1][1][0] ?? $L('Maquettes', 'UI Mockups', 'Mockup UI'),      'sub' => $L('Parcours complets & prototype Figma', 'Complete journeys & Figma prototype', 'Percorsi completi e prototipo Figma'),     'min' => $ux1, 'max' => self::round10($ux1 * 1.24), 'w_min' => 2, 'w_max' => 4],
                    ['id' => 't2', 'name' => $tarifs['ux'][1][2][0] ?? 'Design system',                                 'sub' => $L('Bibliothèque complète & documentation', 'Full component library & developer specs', 'Libreria componenti completa e specifiche'),'min' => $ux2, 'max' => self::round10($ux2 * 1.24), 'w_min' => 4, 'w_max' => 6],
                ],
            ],
        ];

        $options = [
            'payment' => [
                'id'            => 'payment',
                'label'         => $L('Paiement en ligne & mobile (CB / Stripe / Apple & Google Pay)', 'Online & Mobile Payments (Cards / Stripe / Apple & Google Pay)', 'Pagamenti online e mobile (Carte / Stripe / Apple & Google Pay)'),
                'desc'          => $L('Encaissement sécurisé sur site ou in-app, acomptes, abonnements ou facturation.', 'Secure web or in-app checkout, deposits, subscriptions or invoicing.', 'Incasso sicuro sul sito o in-app, acconti, abbonamenti o fatturazione.'),
                'min'           => 550,
                'max'           => 750,
                'w_add'         => 1,
                'included_for'  => ['shop'],
                'only_for'      => ['web', 'shop', 'app', 'mobile', 'ai'],
            ],
            'multilang' => [
                'id'            => 'multilang',
                'label'         => $L('Site ou application multilingue', 'Multilingual Website or Application', 'Sito o applicazione multilingue'),
                'desc'          => $L('Sélecteur de langues (FR / EN…), fichiers de traduction et balises SEO hreflang.', 'Language switcher (FR / EN…), translation workflow and hreflang SEO tags.', 'Selettore lingue (IT / EN / FR…), flusso di traduzione e tag SEO hreflang.'),
                'min'           => 390,
                'max'           => 550,
                'w_add'         => 1,
                'included_for'  => [],
                'only_for'      => ['web', 'shop', 'app', 'mobile', 'ai', 'ux'],
            ],
            'seo' => [
                'id'            => 'seo',
                'label'         => $L('SEO avancé & visibilité Google', 'Advanced SEO & Google Visibility Pack', 'SEO avanzata e visibilità su Google'),
                'desc'          => $L('Étude de mots-clés métiers, données structurées Schema.org, maillage et Core Web Vitals.', 'Keyword research, Schema.org structured data, internal linking and Core Web Vitals.', 'Ricerca keyword di settore, dati strutturati Schema.org, link interni e Core Web Vitals.'),
                'min'           => 450,
                'max'           => 650,
                'w_add'         => 1,
                'included_for'  => [],
                'only_for'      => ['web', 'shop'],
            ],
            'content' => [
                'id'            => 'content',
                'label'         => $L('Rédaction & préparation des contenus', 'Copywriting & Content Structuring', 'Copywriting e strutturazione dei contenuti'),
                'desc'          => $L('Rédaction persuasive de vos pages avec vous, hiérarchie éditoriale et iconographie.', 'Persuasive page copywriting crafted with you, editorial hierarchy and visual curation.', 'Redazione persuasiva delle pagine insieme a te, gerarchia editoriale e cura visiva.'),
                'min'           => 350,
                'max'           => 520,
                'w_add'         => 1,
                'included_for'  => [],
                'only_for'      => ['web', 'shop', 'ux'],
            ],
            'ai_module' => [
                'id'            => 'ai_module',
                'label'         => $L('Assistant / Chatbot IA intégré', 'Embedded AI Chatbot / Assistant', 'Assistente / Chatbot IA integrato'),
                'desc'          => $L('Réponses instantanées 24h/24 sur vos offres/données et qualification de prospects.', 'Instant 24/7 answers grounded in your services/data and automated lead capture.', 'Risposte istantanee 24/7 sui tuoi servizi/dati e qualificazione automatica dei contatti.'),
                'min'           => 790,
                'max'           => 990,
                'w_add'         => 1,
                'included_for'  => ['ai'],
                'only_for'      => ['web', 'shop', 'app', 'mobile', 'data', 'ai'],
            ],
            'api_crm' => [
                'id'            => 'api_crm',
                'label'         => $L('Connexion CRM / ERP / API métiers', 'CRM / ERP / Business API Integration', 'Integrazione CRM / ERP / API aziendali'),
                'desc'          => $L('Synchronisation automatique avec votre CRM, agenda, outil de gestion ou ERP.', 'Automated two-way sync with your CRM, calendar, accounting tool or ERP.', 'Sincronizzazione bidirezionale automatica con CRM, calendario, contabilità o ERP.'),
                'min'           => 590,
                'max'           => 890,
                'w_add'         => 1,
                'included_for'  => [],
                'only_for'      => ['web', 'shop', 'app', 'mobile', 'data', 'ai'],
            ],
            'native_dual' => [
                'id'            => 'native_dual',
                'label'         => $L('Double natif pur (Swift iOS + Kotlin Android)', 'Dual Pure Native Build (Swift iOS + Kotlin Android)', 'Doppio sviluppo nativo puro (Swift iOS + Kotlin Android)'),
                'desc'          => $L('Deux bases natives distinctes au lieu du socle cross-plateforme inclus (usages 3D/BLE intensifs).', 'Two dedicated native codebases instead of the included cross-platform stack (heavy 3D/BLE).', 'Due basi codice native distinte al posto dello stack cross-platform incluso (3D/BLE intensivi).'),
                'min'           => 2600,
                'max'           => 3400,
                'w_add'         => 3,
                'included_for'  => [],
                'only_for'      => ['mobile'],
            ],
            'offline_sync' => [
                'id'            => 'offline_sync',
                'label'         => $L('Mode hors-ligne chiffré & synchronisation terrain', 'Encrypted Offline Mode & Field Sync', 'Modalità offline cifrata e sincronizzazione sul campo'),
                'desc'          => $L('Base locale SQLite chiffrée pour interventions sans réseau et synchro différée.', 'Local encrypted SQLite storage for zero-signal field work with background sync.', 'Database SQLite locale cifrato per operare senza rete con sincronizzazione automatica.'),
                'min'           => 790,
                'max'           => 1090,
                'w_add'         => 1,
                'included_for'  => [],
                'only_for'      => ['mobile'],
            ],
            'push_stores' => [
                'id'            => 'push_stores',
                'label'         => $L('Notifications push segmentées & ASO Stores complet', 'Segmented Push Notifications & Full Store ASO', 'Notifiche push segmentate e ASO Store completo'),
                'desc'          => $L('Scénarios push iOS/Android + visuels de présentation App Store & Google Play.', 'Targeted iOS/Android push journeys + App Store & Google Play showcase visuals.', 'Flussi push mirati iOS/Android + visual vetrina per App Store e Google Play.'),
                'min'           => 590,
                'max'           => 850,
                'w_add'         => 1,
                'included_for'  => [],
                'only_for'      => ['mobile'],
            ],
            'data_warehouse' => [
                'id'            => 'data_warehouse',
                'label'         => $L('Data Warehouse Cloud souverain & historisation', 'EU Cloud Data Warehouse & Historical Storage', 'Data Warehouse Cloud UE e storicizzazione dati'),
                'desc'          => $L('Entrepôt analytique SQL/Cloud haute performance hébergé en UE avec sauvegardes.', 'High-performance EU-hosted analytical SQL/Cloud warehouse with automated backups.', 'Data warehouse analitico SQL/Cloud ad alte prestazioni ospitato in UE con backup automatici.'),
                'min'           => 1190,
                'max'           => 1590,
                'w_add'         => 2,
                'included_for'  => [],
                'only_for'      => ['data'],
            ],
            'ml_predictive' => [
                'id'            => 'ml_predictive',
                'label'         => $L('Modèle prédictif Machine Learning sur mesure', 'Custom Predictive Machine Learning Model', 'Modello predittivo di Machine Learning su misura'),
                'desc'          => $L('Prévision des ventes/stocks, détection de churn ou scoring prospect exposé par API.', 'Sales/inventory forecasting, churn detection or lead scoring exposed via API.', 'Previsione vendite/scorte, rilevamento churn o lead scoring esposto tramite API.'),
                'min'           => 1590,
                'max'           => 2190,
                'w_add'         => 2,
                'included_for'  => [],
                'only_for'      => ['data'],
            ],
            'data_alerts' => [
                'id'            => 'data_alerts',
                'label'         => $L('Alertes d’anomalies temps réel & gouvernance RGPD', 'Real-Time Anomaly Alerts & GDPR Data Governance', 'Avvisi anomalie in tempo reale e governance GDPR'),
                'desc'          => $L('Notifications automatiques (e-mail, Slack, Teams), anonymisation et dictionnaire de données.', 'Automated notifications (email, Slack, Teams), anonymization and data dictionary.', 'Notifiche automatiche (e-mail, Slack, Teams), anonimizzazione e dizionario dei dati.'),
                'min'           => 650,
                'max'           => 920,
                'w_add'         => 1,
                'included_for'  => [],
                'only_for'      => ['data'],
            ],
        ];

        $maintPlans = [
            [
                'id'    => 'none',
                'name'  => $L('Sans forfait (autonomie)', 'No monthly plan (self-managed)', 'Senza canone (gestione autonoma)'),
                'price' => 0,
                'desc'  => $L('Vous gérez votre outil librement après livraison (aucun abonnement obligatoire).', 'Manage your tool freely after launch (zero mandatory subscription).', 'Gestisci liberamente il tuo strumento dopo la consegna (nessun abbonamento obbligatorio).'),
            ],
        ];
        foreach (($tarifs['maint'][1] ?? []) as $mi => $mo) {
            if (!isset($mo[0], $mo[1])) {
                continue;
            }
            $maintPlans[] = [
                'id'       => 'm'.$mi,
                'name'     => (string) $mo[0],
                'price'    => (int) $mo[1],
                'featured' => !empty($mo[4]),
                'desc'     => implode(' · ', array_map('strval', $mo[3] ?? [])),
            ];
        }

        $urgencies = [
            'standard' => [
                'id'        => 'standard',
                'label'     => $L('Calendrier standard', 'Standard schedule', 'Pianificazione standard'),
                'sub'       => $L('Rythme optimal, sans surcoût', 'Optimal pace, no rush surcharge', 'Ritmo ottimale, senza sovrapprezzo'),
                'mult'      => 1.0,
                'time_mult' => 1.0,
            ],
            'fast' => [
                'id'        => 'fast',
                'label'     => $L('Prioritaire / Accéléré', 'Priority / Fast-track', 'Prioritario / Accelerato'),
                'sub'       => $L('Créneau dédié rapide (+15 % sur le projet)', 'Dedicated fast-track slot (+15% project fee)', 'Corsia dedicata rapida (+15% sul progetto)'),
                'mult'      => 1.15,
                'time_mult' => 0.75,
            ],
        ];

        $i18n = match ($lg) {
            'en' => [
                'tierWord'      => 'Tier',
                'fromPrefix'    => 'From ',
                'includedBadge' => 'Included by default',
                'includedShort' => 'Included',
                'htUnit'        => 'ex-VAT',
                'ttcUnit'       => 'incl. VAT',
                'taxSubTtc'     => 'i.e. {min} to {max} ex-VAT (20% VAT)',
                'taxSubHt'      => 'i.e. {min} to {max} incl. VAT (20% VAT)',
                'selfManaged'   => 'Self-managed (€0)',
                'maintLine'     => 'Maintenance · {name} Plan',
                'perMonthShort' => '/mo',
                'perMonthLong'  => '/month',
                'urgLine'       => 'Priority schedule (+15%)',
                'unitSource1'   => 'source',
                'unitSourceN'   => 'sources',
                'unitScreen1'   => 'screen',
                'unitScreenN'   => 'screens',
                'unitPage1'     => 'page',
                'unitPageN'     => 'pages',
                'extraSource'   => 'extra source',
                'extraSources'  => 'extra sources',
                'extraScreen'   => 'extra screen',
                'extraScreens'  => 'extra screens',
                'extraPage'     => 'extra page',
                'extraPages'    => 'extra pages',
                'hintInc'       => 'Up to {inc} {unit} included in this tier at no extra cost.',
                'hintExtra'     => '{inc} included in tier + {extra} extra factored into your estimate.',
                'msgHello'      => "Hello,\nHere is the estimate configured on your budget simulator ({ref}):\n{lines}\nEstimated range: {min} to {max} ex-VAT ({delay}).",
                'errName'       => 'Please enter your full name.',
                'errEmail'      => 'Please enter a valid work email address.',
                'errConsent'    => 'Please tick the consent box so our team can get back to you.',
                'sending'       => 'Sending…',
                'errSend'       => 'Submission failed. You can still download your PDF above.',
                'savedOk'       => 'Your estimate has been sent to our team!',
                'errNet'        => 'Connection temporarily unavailable. You can download your PDF quote or try again.',
            ],
            'it' => [
                'tierWord'      => 'Livello',
                'fromPrefix'    => 'Da ',
                'includedBadge' => 'Incluso di serie',
                'includedShort' => 'Incluso',
                'htUnit'        => 'IVA escl.',
                'ttcUnit'       => 'IVA incl.',
                'taxSubTtc'     => 'Ovvero da {min} a {max} IVA escl. (IVA 20%)',
                'taxSubHt'      => 'Ovvero da {min} a {max} IVA incl. (IVA 20%)',
                'selfManaged'   => 'Autonomia (0 €)',
                'maintLine'     => 'Manutenzione · Piano {name}',
                'perMonthShort' => '/mese',
                'perMonthLong'  => '/mese',
                'urgLine'       => 'Corsia prioritaria (+15%)',
                'unitSource1'   => 'fonte',
                'unitSourceN'   => 'fonti',
                'unitScreen1'   => 'schermata',
                'unitScreenN'   => 'schermate',
                'unitPage1'     => 'pagina',
                'unitPageN'     => 'pagine',
                'extraSource'   => 'fonte extra',
                'extraSources'  => 'fonti extra',
                'extraScreen'   => 'schermata extra',
                'extraScreens'  => 'schermate extra',
                'extraPage'     => 'pagina extra',
                'extraPages'    => 'pagine extra',
                'hintInc'       => 'Fino a {inc} {unit} incluse in questo livello senza costi aggiuntivi.',
                'hintExtra'     => '{inc} incluse nel livello + {extra} extra calcolate nella stima.',
                'msgHello'      => "Buongiorno,\nEcco la stima configurata sul vostro simulatore di budget ({ref}):\n{lines}\nFascia stimata: da {min} a {max} IVA escl. ({delay}).",
                'errName'       => 'Inserisci nome e cognome.',
                'errEmail'      => 'Inserisci un indirizzo e-mail aziendale valido.',
                'errConsent'    => 'Spunta la casella di consenso affinché il nostro team possa ricontattarti.',
                'sending'       => 'Invio in corso…',
                'errSend'       => 'Invio non riuscito. Puoi comunque scaricare il tuo PDF qui sopra.',
                'savedOk'       => 'La tua stima è stata inviata al nostro team!',
                'errNet'        => 'Connessione temporaneamente non disponibile. Puoi scaricare il preventivo PDF o riprovare.',
            ],
            default => [
                'tierWord'      => 'Palier',
                'fromPrefix'    => 'Dès ',
                'includedBadge' => 'Inclus d’office',
                'includedShort' => 'Inclus',
                'htUnit'        => 'HT',
                'ttcUnit'       => 'TTC',
                'taxSubTtc'     => 'Soit {min} à {max} hors taxes (TVA 20 %)',
                'taxSubHt'      => 'Soit {min} à {max} TTC (TVA 20 %)',
                'selfManaged'   => 'Autonomie (0 €)',
                'maintLine'     => 'Maintenance · Forfait {name}',
                'perMonthShort' => '/m',
                'perMonthLong'  => '/mois',
                'urgLine'       => 'Cadence prioritaire (+15 %)',
                'unitSource1'   => 'source',
                'unitSourceN'   => 'sources',
                'unitScreen1'   => 'écran',
                'unitScreenN'   => 'écrans',
                'unitPage1'     => 'page',
                'unitPageN'     => 'pages',
                'extraSource'   => 'source suppl.',
                'extraSources'  => 'sources suppl.',
                'extraScreen'   => 'écran suppl.',
                'extraScreens'  => 'écrans suppl.',
                'extraPage'     => 'page suppl.',
                'extraPages'    => 'pages suppl.',
                'hintInc'       => 'Jusqu’à {inc} {unit} inclus dans ce palier sans supplément.',
                'hintExtra'     => '{inc} inclus dans le palier + {extra} supplémentaire(s) pris en compte dans l’estimation.',
                'msgHello'      => "Bonjour,\nVoici l'estimation configurée sur votre simulateur ({ref}) :\n{lines}\nFourchette : {min} à {max} HT ({delay}).",
                'errName'       => 'Veuillez renseigner votre nom et prénom.',
                'errEmail'      => 'Veuillez renseigner une adresse e-mail professionnelle valide.',
                'errConsent'    => 'Veuillez cocher la case d’accord pour que notre équipe puisse vous recontacter.',
                'sending'       => 'Transmission en cours…',
                'errSend'       => 'L’envoi n’a pas abouti. Vous pouvez télécharger votre PDF ci-dessus.',
                'savedOk'       => 'Votre estimation a bien été transmise à notre équipe !',
                'errNet'        => 'Connexion momentanément indisponible. Vous pouvez télécharger votre devis PDF ou réessayer.',
            ],
        };

        return [
            'lang'        => $lg,
            'services'    => $svcMap,
            'options'     => $options,
            'maintenance' => $maintPlans,
            'urgencies'   => $urgencies,
            'vat_rate'    => 0.20,
            'i18n'        => $i18n,
        ];
    }

    public static function formatDelay(int $wMin, int $wMax, ?string $lang = null): string
    {
        $lang = $lang ?? (function_exists('pvs_current_lang') ? \App\I18n\Languages::current() : 'fr');
        $lg = in_array($lang, ['en', 'it'], true) ? $lang : 'fr';
        $wMin = max(1, $wMin);
        $wMax = max($wMin, $wMax);
        if ($wMin >= 9) {
            $mMin = max(2, (int) floor($wMin / 4));
            $mMax = max($mMin + 1, (int) ceil($wMax / 4));
            return match ($lg) {
                'en'    => "{$mMin} to {$mMax} months",
                'it'    => "da {$mMin} a {$mMax} mesi",
                default => "{$mMin} à {$mMax} mois",
            };
        }
        if ($wMin === $wMax) {
            return match ($lg) {
                'en'    => $wMin === 1 ? '~1 week' : "~{$wMin} weeks",
                'it'    => $wMin === 1 ? '~1 settimana' : "~{$wMin} settimane",
                default => $wMin === 1 ? '1 semaine environ' : $wMin.' semaines environ',
            };
        }
        return match ($lg) {
            'en'    => "{$wMin} to {$wMax} weeks",
            'it'    => "da {$wMin} a {$wMax} settimane",
            default => "{$wMin} à {$wMax} semaines",
        };
    }

    /**
     * Calcule de manière déterministe la fourchette HT/TTC, le délai, le détail ligne par ligne
     * et la formule recommandée à partir des choix du visiteur.
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public static function compute(array $input, array $services, array $tarifs, array $slugs, ?string $lang = null): array
    {
        $lang   = $lang ?? (function_exists('pvs_current_lang') ? \App\I18n\Languages::current() : 'fr');
        $lg     = in_array($lang, ['en', 'it'], true) ? $lang : 'fr';
        $schema = self::schema($services, $tarifs, $slugs, $lg);

        $svcCode = (string) ($input['service'] ?? 'web');
        if (!isset($schema['services'][$svcCode])) {
            $svcCode = 'web';
        }
        $svc = $schema['services'][$svcCode];

        $tiers = $svc['tiers'];
        $tierIdx = isset($input['tier']) && is_numeric($input['tier']) ? (int) $input['tier'] : (int) $svc['default_tier'];
        $tierIdx = max(0, min(count($tiers) - 1, $tierIdx));
        $tier = $tiers[$tierIdx];

        $lines = [];
        $minHT = (int) $tier['min'];
        $maxHT = (int) $tier['max'];
        $wMin  = (int) $tier['w_min'];
        $wMax  = (int) $tier['w_max'];

        $tierPrefix = match ($lg) {
            'en' => 'Tier ', 'it' => 'Livello ', default => 'Palier '
        };
        $lines[] = [
            'title' => $svc['label'].' — '.$tierPrefix.trim((string) $tier['name']),
            'sub'   => (string) $tier['sub'],
            'delay' => self::formatDelay($wMin, $wMax, $lg),
            'min'   => $minHT,
            'max'   => $maxHT,
            'kind'  => 'base',
        ];

        $pagesCount = (int) $svc['pages_def'];
        if (!empty($svc['has_pages'])) {
            $rawPages = isset($input['pages']) && is_numeric($input['pages']) ? (int) $input['pages'] : (int) $svc['pages_def'];
            $pagesCount = max((int) $svc['pages_min'], min((int) $svc['pages_max'], $rawPages));
            $incPages = (int) ($svc['pages_inc'][$tierIdx] ?? $svc['pages_def']);
            if ($pagesCount > $incPages) {
                $extraPages = $pagesCount - $incPages;
                $unit = (int) $svc['page_unit'];
                $pMin = $extraPages * $unit;
                $pMax = self::round10($pMin * 1.25);
                $pWeeks = $extraPages >= 6 ? 2 : ($extraPages >= 3 ? 1 : 0);
                $minHT += $pMin;
                $maxHT += $pMax;
                $wMin  += ($extraPages >= 6 ? 1 : 0);
                $wMax  += $pWeeks;
                if ($lg === 'en') {
                    $unitLbl = $svcCode === 'data'
                      ? 'additional data source'.($extraPages > 1 ? 's' : '')
                      : ($svcCode === 'mobile' || $svcCode === 'app' || $svcCode === 'ux'
                        ? 'additional screen'.($extraPages > 1 ? 's' : '')
                        : 'additional page'.($extraPages > 1 ? 's' : ''));
                    $subTxt = "Total selected volume: {$pagesCount} ({$incPages} included in this tier)";
                    $dlTxt  = $pWeeks > 0 ? "+{$pWeeks} wk" : 'Included';
                } elseif ($lg === 'it') {
                    $unitLbl = $svcCode === 'data'
                      ? ($extraPages > 1 ? 'fonti dati aggiuntive' : 'fonte dati aggiuntiva')
                      : ($svcCode === 'mobile' || $svcCode === 'app' || $svcCode === 'ux'
                        ? ($extraPages > 1 ? 'schermate aggiuntive' : 'schermata aggiuntiva')
                        : ($extraPages > 1 ? 'pagine aggiuntive' : 'pagina aggiuntiva'));
                    $subTxt = "Volume totale selezionato: {$pagesCount} ({$incPages} incluse in questo livello)";
                    $dlTxt  = $pWeeks > 0 ? "+{$pWeeks} sett." : 'Incluso';
                } else {
                    $unitLbl = $svcCode === 'data'
                      ? 'source'.($extraPages > 1 ? 's' : '').' de données supplémentaire'.($extraPages > 1 ? 's' : '')
                      : ($svcCode === 'mobile' || $svcCode === 'app' || $svcCode === 'ux'
                        ? 'écran'.($extraPages > 1 ? 's' : '').' supplémentaire'.($extraPages > 1 ? 's' : '')
                        : 'page'.($extraPages > 1 ? 's' : '').' supplémentaire'.($extraPages > 1 ? 's' : ''));
                    $subTxt = 'Volume total sélectionné : '.$pagesCount.' ('.$incPages.' inclus dans ce palier)';
                    $dlTxt  = $pWeeks > 0 ? '+'.$pWeeks.' sem.' : 'Inclus';
                }
                $lines[] = [
                    'title' => '+ '.$extraPages.' '.$unitLbl,
                    'sub'   => $subTxt,
                    'delay' => $dlTxt,
                    'min'   => $pMin,
                    'max'   => $pMax,
                    'kind'  => 'pages',
                ];
            }
        }

        $rawOpts = is_array($input['options'] ?? null) ? $input['options'] : [];
        $selectedOpts = [];
        $optWeeksTotal = 0;
        foreach ($rawOpts as $optKey) {
            $optKey = (string) $optKey;
            if (!isset($schema['options'][$optKey]) || isset($selectedOpts[$optKey])) {
                continue;
            }
            $opt = $schema['options'][$optKey];
            if (!empty($opt['only_for']) && is_array($opt['only_for']) && !in_array($svcCode, $opt['only_for'], true)) {
                continue;
            }
            $selectedOpts[$optKey] = true;

            if (in_array($svcCode, $opt['included_for'], true)) {
                $lines[] = [
                    'title' => $opt['label'],
                    'sub'   => match ($lg) {
                        'en'    => 'Already natively included in your '.$svc['short_label'].' package',
                        'it'    => 'Già incluso nativamente nel pacchetto '.$svc['short_label'],
                        default => 'Déjà inclus nativement dans votre formule '.$svc['short_label'],
                    },
                    'delay' => match ($lg) {
                        'en' => 'Included', 'it' => 'Incluso', default => 'Inclus'
                    },
                    'min'   => 0,
                    'max'   => 0,
                    'kind'  => 'included',
                ];
                continue;
            }

            $minHT += (int) $opt['min'];
            $maxHT += (int) $opt['max'];
            $optWeeksTotal += (int) $opt['w_add'];
            $lines[] = [
                'title' => $opt['label'],
                'sub'   => $opt['desc'],
                'delay' => '+'.(int) $opt['w_add'].match ($lg) {
                    'en' => ' wk', 'it' => ' sett.', default => ' sem.'
                },
                'min'   => (int) $opt['min'],
                'max'   => (int) $opt['max'],
                'kind'  => 'option',
            ];
        }

        if ($optWeeksTotal > 0) {
            $wMin += (int) floor($optWeeksTotal * 0.5);
            $wMax += $optWeeksTotal;
        }

        $urgKey = (string) ($input['urgency'] ?? 'standard');
        if (!isset($schema['urgencies'][$urgKey])) {
            $urgKey = 'standard';
        }
        $urg = $schema['urgencies'][$urgKey];
        if ($urg['mult'] > 1.0) {
            $uMin = (int) round($minHT * ($urg['mult'] - 1.0) / 10) * 10;
            $uMax = (int) round($maxHT * ($urg['mult'] - 1.0) / 10) * 10;
            $minHT += $uMin;
            $maxHT += $uMax;
            $wMin = max(1, (int) floor($wMin * $urg['time_mult']));
            $wMax = max($wMin, (int) ceil($wMax * $urg['time_mult']));
            $lines[] = [
                'title' => match ($lg) {
                    'en'    => 'Priority fast-track schedule (dedicated slot)',
                    'it'    => 'Pianificazione prioritaria accelerata (corsia dedicata)',
                    default => 'Cadence prioritaire (mobilisation accélérée)',
                },
                'sub'   => match ($lg) {
                    'en'    => 'Dedicated team allocation to compress delivery timeline',
                    'it'    => 'Allocazione dedicata del team per comprimere i tempi di consegna',
                    default => 'Organisation dédiée pour raccourcir le planning de livraison',
                },
                'delay' => match ($lg) {
                    'en' => 'Fast-track', 'it' => 'Accelerato', default => 'Accéléré'
                },
                'min'   => $uMin,
                'max'   => $uMax,
                'kind'  => 'urgency',
            ];
        }

        $minHT = (int) (round($minHT / 10) * 10);
        $maxHT = max($minHT + 150, (int) (round($maxHT / 10) * 10));

        $vatRate = (float) $schema['vat_rate'];
        $minTTC  = (int) round($minHT * (1 + $vatRate));
        $maxTTC  = (int) round($maxHT * (1 + $vatRate));

        $maintId = (string) ($input['maintenance'] ?? 'none');
        $maintPlan = $schema['maintenance'][0];
        foreach ($schema['maintenance'] as $mp) {
            if ($mp['id'] === $maintId) {
                $maintPlan = $mp;
                break;
            }
        }

        $contactBudget = $minHT <= 1500 ? 's' : ($minHT <= 4000 ? 'm' : ($minHT <= 10000 ? 'l' : 'xl'));
        $contactDelai  = $urgKey === 'fast' ? 'asap' : ($wMax <= 8 ? 'court' : 'long');

        return [
            'lang'              => $lg,
            'service_code'      => $svcCode,
            'service_label'     => (string) $svc['label'],
            'service_short'     => (string) $svc['short_label'],
            'service_slug'      => (string) $svc['slug'],
            'tier_index'        => $tierIdx,
            'tier_name'         => trim((string) $tier['name']),
            'tier_sub'          => (string) $tier['sub'],
            'has_pages'         => !empty($svc['has_pages']),
            'pages_count'       => $pagesCount,
            'selected_options'  => array_keys($selectedOpts),
            'urgency_key'       => $urgKey,
            'urgency_label'     => (string) $urg['label'],
            'min_ht'            => $minHT,
            'max_ht'            => $maxHT,
            'min_ttc'           => $minTTC,
            'max_ttc'           => $maxTTC,
            'vat_min'           => $minTTC - $minHT,
            'vat_max'           => $maxTTC - $maxHT,
            'weeks_min'         => $wMin,
            'weeks_max'         => $wMax,
            'delay_label'       => self::formatDelay($wMin, $wMax, $lg),
            'maintenance'       => $maintPlan,
            'included_pillars'  => $svc['included'],
            'lines'             => $lines,
            'contact_budget'    => $contactBudget,
            'contact_delai'     => $contactDelai,
        ];
    }

    /**
     * Construit un récapitulatif texte clair pour contact_requests et les e-mails de notification.
     */
    public static function textSummary(array $calc, string $ref, string $note = ''): string
    {
        $lg = (string) ($calc['lang'] ?? 'fr');
        $fmt = static fn(int $n): string => number_format($n, 0, ',', ' ').' €';
        $out = [];
        if ($lg === 'en') {
            $out[] = 'Estimate reference: '.$ref;
            $out[] = 'Primary project: '.$calc['service_label'].' (Tier '.$calc['tier_name'].')';
            if (!empty($calc['has_pages'])) {
                $out[] = 'Estimated volume: '.$calc['pages_count'].' pages / screens';
            }
            $out[] = 'Estimated budget range: '.$fmt($calc['min_ht']).' to '.$fmt($calc['max_ht']).' ex-VAT ('.$fmt($calc['min_ttc']).' to '.$fmt($calc['max_ttc']).' incl. VAT)';
            $out[] = 'Estimated timeline: '.$calc['delay_label'].' ('.$calc['urgency_label'].')';
            $mp = $calc['maintenance'];
            $out[] = 'Monthly maintenance: '.($mp['price'] > 0 ? $mp['name'].' Plan ('.$fmt((int) $mp['price']).' ex-VAT/month)' : 'No monthly plan (self-managed)');
            $out[] = '';
            $out[] = 'Selected line items:';
            foreach ($calc['lines'] as $l) {
                $priceTxt = ($l['min'] === 0 && $l['max'] === 0)
                  ? 'Included'
                  : ($l['min'] === $l['max'] ? $fmt($l['min']).' ex-VAT' : $fmt($l['min']).' – '.$fmt($l['max']).' ex-VAT');
                $out[] = '• '.$l['title'].': '.$priceTxt.' ('.$l['delay'].')';
            }
            if ($note !== '') {
                $out[] = '';
                $out[] = 'Project notes:';
                $out[] = $note;
            }
        } elseif ($lg === 'it') {
            $out[] = 'Riferimento stima: '.$ref;
            $out[] = 'Progetto principale: '.$calc['service_label'].' (Livello '.$calc['tier_name'].')';
            if (!empty($calc['has_pages'])) {
                $out[] = 'Volume stimato: '.$calc['pages_count'].' pagine / schermate';
            }
            $out[] = 'Fascia di budget stimata: da '.$fmt($calc['min_ht']).' a '.$fmt($calc['max_ht']).' IVA escl. (da '.$fmt($calc['min_ttc']).' a '.$fmt($calc['max_ttc']).' IVA incl.)';
            $out[] = 'Tempistiche stimate: '.$calc['delay_label'].' ('.$calc['urgency_label'].')';
            $mp = $calc['maintenance'];
            $out[] = 'Manutenzione mensile: '.($mp['price'] > 0 ? 'Piano '.$mp['name'].' ('.$fmt((int) $mp['price']).' IVA escl./mese)' : 'Nessun piano mensile (autonomia)');
            $out[] = '';
            $out[] = 'Voci selezionate:';
            foreach ($calc['lines'] as $l) {
                $priceTxt = ($l['min'] === 0 && $l['max'] === 0)
                  ? 'Incluso'
                  : ($l['min'] === $l['max'] ? $fmt($l['min']).' IVA escl.' : $fmt($l['min']).' – '.$fmt($l['max']).' IVA escl.');
                $out[] = '• '.$l['title'].': '.$priceTxt.' ('.$l['delay'].')';
            }
            if ($note !== '') {
                $out[] = '';
                $out[] = 'Note sul progetto:';
                $out[] = $note;
            }
        } else {
            $out[] = 'Référence estimation : '.$ref;
            $out[] = 'Besoin principal : '.$calc['service_label'].' (Palier '.$calc['tier_name'].')';
            if (!empty($calc['has_pages'])) {
                $out[] = 'Volume estimé : '.$calc['pages_count'].' pages / écrans';
            }
            $out[] = 'Fourchette budgétaire estimée : '.$fmt($calc['min_ht']).' à '.$fmt($calc['max_ht']).' HT ('.$fmt($calc['min_ttc']).' à '.$fmt($calc['max_ttc']).' TTC)';
            $out[] = 'Délai prévisionnel : '.$calc['delay_label'].' ('.$calc['urgency_label'].')';
            $mp = $calc['maintenance'];
            $out[] = 'Maintenance mensuelle : '.($mp['price'] > 0 ? 'Forfait '.$mp['name'].' ('.$fmt((int) $mp['price']).' HT/mois)' : 'Sans forfait mensuel (autonomie)');
            $out[] = '';
            $out[] = 'Détail des postes sélectionnés :';
            foreach ($calc['lines'] as $l) {
                $priceTxt = ($l['min'] === 0 && $l['max'] === 0)
                  ? 'Inclus'
                  : ($l['min'] === $l['max'] ? $fmt($l['min']).' HT' : $fmt($l['min']).' – '.$fmt($l['max']).' HT');
                $out[] = '• '.$l['title'].' : '.$priceTxt.' ('.$l['delay'].')';
            }
            if ($note !== '') {
                $out[] = '';
                $out[] = 'Précisions du visiteur :';
                $out[] = $note;
            }
        }
        return implode("\n", $out);
    }
}
