<?php

declare(strict_types=1);

namespace App\Shared\Export;

/**
 * Définit la politique d'export de production (données gardées ou vidées) pour chaque table connue du schéma.
 *
 * @phpstan-type TableRule array{keep: bool, reason: string, nullify: list<string>, fk_checks: array<string, string>}
 */
final class ProductionTablePolicy
{
    /**
     * Ordre topologique respectant les clés étrangères à l'import.
     *
     * @var array<string, TableRule>
     */
    private const array RULES = [
        'schema_migration' => ['keep' => true, 'reason' => 'table des migrations appliquées', 'nullify' => [], 'fk_checks' => []],
        'locale' => ['keep' => true, 'reason' => 'langues configurées', 'nullify' => [], 'fk_checks' => []],
        'setting' => ['keep' => true, 'reason' => 'réglages du site et clés d’idempotence', 'nullify' => [], 'fk_checks' => []],
        'media' => ['keep' => true, 'reason' => 'médias téléversés (created_by remis à NULL)', 'nullify' => ['created_by'], 'fk_checks' => []],
        'media_translation' => ['keep' => true, 'reason' => 'textes alternatifs des médias', 'nullify' => [], 'fk_checks' => ['media_id' => 'media']],
        'content_value' => ['keep' => true, 'reason' => 'textes et images modifiables (updated_by remis à NULL)', 'nullify' => ['updated_by'], 'fk_checks' => []],
        'service' => ['keep' => true, 'reason' => 'catalogue des services', 'nullify' => [], 'fk_checks' => []],
        'service_plan' => ['keep' => true, 'reason' => 'formules et tarifs du catalogue', 'nullify' => [], 'fk_checks' => ['service_id' => 'service']],
        'service_plan_translation' => ['keep' => true, 'reason' => 'traductions des formules du catalogue', 'nullify' => [], 'fk_checks' => ['plan_id' => 'service_plan']],
        'redirect' => ['keep' => true, 'reason' => 'redirections 301', 'nullify' => [], 'fk_checks' => []],
        'team_member' => ['keep' => true, 'reason' => 'membres d’équipe et auteurs', 'nullify' => [], 'fk_checks' => ['photo_media_id' => 'media']],
        'team_member_translation' => ['keep' => true, 'reason' => 'traductions des membres d’équipe', 'nullify' => [], 'fk_checks' => ['team_member_id' => 'team_member']],
        'client_logo' => ['keep' => true, 'reason' => 'logos clients', 'nullify' => [], 'fk_checks' => ['logo_media_id' => 'media']],
        'article' => ['keep' => true, 'reason' => 'articles du blog', 'nullify' => [], 'fk_checks' => ['cover_media_id' => 'media', 'author_id' => 'team_member']],
        'article_translation' => ['keep' => true, 'reason' => 'traductions des articles', 'nullify' => [], 'fk_checks' => ['article_id' => 'article']],
        'article_revision' => ['keep' => true, 'reason' => 'révisions et clé d’idempotence d’app:import:articles (author_account_id remis à NULL)', 'nullify' => ['author_account_id'], 'fk_checks' => ['article_id' => 'article']],
        'project' => ['keep' => true, 'reason' => 'réalisations', 'nullify' => [], 'fk_checks' => ['cover_media_id' => 'media']],
        'project_translation' => ['keep' => true, 'reason' => 'traductions des réalisations', 'nullify' => [], 'fk_checks' => ['project_id' => 'project']],
        'job_offer' => ['keep' => true, 'reason' => 'offres d’emploi', 'nullify' => [], 'fk_checks' => []],
        'job_offer_translation' => ['keep' => true, 'reason' => 'traductions des offres d’emploi', 'nullify' => [], 'fk_checks' => ['job_offer_id' => 'job_offer']],
        'custom_page' => ['keep' => true, 'reason' => 'pages ajoutées', 'nullify' => [], 'fk_checks' => []],
        'custom_page_translation' => ['keep' => true, 'reason' => 'traductions des pages ajoutées', 'nullify' => [], 'fk_checks' => ['custom_page_id' => 'custom_page']],
        'account' => ['keep' => false, 'reason' => 'comptes et secrets de double authentification locaux', 'nullify' => [], 'fk_checks' => []],
        'activity_log' => ['keep' => false, 'reason' => 'journal d’activité du dashboard', 'nullify' => [], 'fk_checks' => []],
        'rate_limit_hit' => ['keep' => false, 'reason' => 'limites d’envoi', 'nullify' => [], 'fk_checks' => []],
        'lead' => ['keep' => false, 'reason' => 'demandes de devis locales', 'nullify' => [], 'fk_checks' => []],
        'job_application' => ['keep' => false, 'reason' => 'candidatures locales', 'nullify' => [], 'fk_checks' => []],
        'newsletter_subscriber' => ['keep' => false, 'reason' => 'abonnés newsletter locaux', 'nullify' => [], 'fk_checks' => []],
        'ai_provider' => ['keep' => false, 'reason' => 'fournisseurs d’IA (secrets chiffrés avec la clé locale)', 'nullify' => [], 'fk_checks' => []],
        'chat_conversation' => ['keep' => false, 'reason' => 'conversations du chatbot', 'nullify' => [], 'fk_checks' => []],
        'chat_message' => ['keep' => false, 'reason' => 'messages et statistiques de jetons du chatbot', 'nullify' => [], 'fk_checks' => []],
        'chat_passage' => ['keep' => false, 'reason' => 'index du chatbot reconstruit par app:chatbot:index', 'nullify' => [], 'fk_checks' => []],
    ];

    /**
     * @return list<string>
     */
    public function orderedTables(): array
    {
        return array_keys(self::RULES);
    }

    public function isKnown(string $table): bool
    {
        return isset(self::RULES[$table]);
    }

    /**
     * @return TableRule|null
     */
    public function rule(string $table): ?array
    {
        return self::RULES[$table] ?? null;
    }
}
