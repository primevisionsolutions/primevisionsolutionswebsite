<?php

declare(strict_types=1);

namespace App\Shared\Export;

/**
 * Repère dans les données exportées les contenus d'essai à corriger et dresse la liste des médias à téléverser.
 *
 * @phpstan-type InspectionReport array{warnings: list<string>, media_files: list<string>, missing_media: list<string>}
 */
final class ProductionContentInspector
{
    /** @var list<int> */
    private const array MEDIA_VARIANT_WIDTHS = [480, 800, 960, 1440, 1920];

    private const string TRIAL_TEXT_PATTERN = '/\b(test|essai|brouillon|lorem|ipsum|todo|wip|sandbox|dummy|provisoire)\b/iu';

    private const string LOCAL_URL_PATTERN = '/(?:https?:\/\/|\/\/)?(?:localhost|127\.0\.0\.1)\b|[a-z0-9-]+\.(?:test|local|invalid)\b|example\.(?:com|org|net)\b/iu';

    private const string PROVISIONAL_PHONE_PATTERN = '/(?:00[\s.-]*00[\s.-]*00|01[\s.-]*23[\s.-]*45[\s.-]*67[\s.-]*89|12[\s.-]*34[\s.-]*56)/';

    public function __construct(
        private readonly string $mediaRoot,
    ) {
    }

    /**
     * @param array<string, list<array<string, mixed>>> $tablesData
     * @return InspectionReport
     */
    public function inspect(array $tablesData): array
    {
        $warnings = [];
        $this->inspectDraftsAndHidden($tablesData, $warnings);
        $this->inspectTrialTitles($tablesData, $warnings);
        $this->inspectLocalUrls($tablesData, $warnings);
        $this->inspectSettings($tablesData['setting'] ?? [], $warnings);

        $media = $this->collectMediaFiles($tablesData['media'] ?? []);
        foreach ($media['missing'] as $missingPath) {
            $warnings[] = sprintf('Média référencé en base mais absent de public/media/ : %s', $missingPath);
        }

        return [
            'warnings' => $warnings,
            'media_files' => $media['files'],
            'missing_media' => $media['missing'],
        ];
    }

    /**
     * @param array<string, list<array<string, mixed>>> $tablesData
     * @param list<string> $warnings
     */
    private function inspectDraftsAndHidden(array $tablesData, array &$warnings): void
    {
        $statusChecks = [
            ['article', 'Article non publié', ['published']],
            ['project', 'Réalisation non publiée', ['published']],
            ['job_offer', 'Offre d’emploi en brouillon', ['published', 'closed']],
            ['custom_page', 'Page ajoutée non publiée', ['published']],
        ];
        foreach ($statusChecks as [$table, $label, $allowed]) {
            foreach ($tablesData[$table] ?? [] as $row) {
                $status = (string) ($row['status'] ?? '');
                if (!in_array($status, $allowed, true)) {
                    $warnings[] = sprintf('%s (%s) : %s', $label, $status, (string) ($row['slug'] ?? '#' . ($row['id'] ?? '?')));
                }
            }
        }
        foreach ($tablesData['team_member'] ?? [] as $row) {
            if ((int) ($row['is_visible'] ?? 1) === 0) {
                $warnings[] = sprintf('Membre d’équipe masqué : %s', (string) ($row['slug'] ?? $row['full_name'] ?? '?'));
            }
        }
        foreach ($tablesData['client_logo'] ?? [] as $row) {
            if ((int) ($row['is_visible'] ?? 1) === 0) {
                $warnings[] = sprintf('Logo client masqué : %s', (string) ($row['name'] ?? '?'));
            }
        }
    }

    /**
     * @param array<string, list<array<string, mixed>>> $tablesData
     * @param list<string> $warnings
     */
    private function inspectTrialTitles(array $tablesData, array &$warnings): void
    {
        $specs = [
            ['article', 'slug', ['slug']],
            ['article_translation', 'article_id', ['title', 'seo_title']],
            ['project', 'slug', ['slug']],
            ['project_translation', 'project_id', ['name', 'title', 'seo_title']],
            ['job_offer', 'slug', ['slug']],
            ['job_offer_translation', 'job_offer_id', ['title', 'seo_title']],
            ['custom_page', 'slug', ['slug']],
            ['custom_page_translation', 'custom_page_id', ['title', 'seo_title']],
            ['team_member', 'slug', ['slug', 'full_name']],
            ['client_logo', 'name', ['name']],
        ];
        foreach ($specs as [$table, $idCol, $fields]) {
            $this->scanTablePattern($tablesData[$table] ?? [], $table, $idCol, $fields, self::TRIAL_TEXT_PATTERN, 'Titre ou identifiant d’essai', $warnings);
        }
    }

    /**
     * @param array<string, list<array<string, mixed>>> $tablesData
     * @param list<string> $warnings
     */
    private function inspectLocalUrls(array $tablesData, array &$warnings): void
    {
        $specs = [
            ['setting', 'setting_key', ['value']],
            ['content_value', 'content_key', ['value']],
            ['redirect', 'from_path', ['from_path', 'to_path']],
            ['team_member', 'slug', ['linkedin_url']],
            ['client_logo', 'name', ['website_url']],
            ['article_translation', 'article_id', ['body_json']],
            ['project_translation', 'project_id', ['context_html', 'approach_html']],
            ['job_offer_translation', 'job_offer_id', ['description_html']],
            ['custom_page_translation', 'custom_page_id', ['body_html']],
        ];
        foreach ($specs as [$table, $idCol, $fields]) {
            $this->scanTablePattern($tablesData[$table] ?? [], $table, $idCol, $fields, self::LOCAL_URL_PATTERN, 'Adresse locale ou d’essai', $warnings);
        }
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @param list<string> $fields
     * @param list<string> $warnings
     */
    private function scanTablePattern(
        array $rows,
        string $table,
        string $idCol,
        array $fields,
        string $pattern,
        string $prefix,
        array &$warnings,
    ): void {
        foreach ($rows as $row) {
            $ref = (string) ($row[$idCol] ?? '?');
            if (isset($row['locale']) && is_string($row['locale']) && $row['locale'] !== '') {
                $ref .= ' [' . $row['locale'] . ']';
            }
            foreach ($fields as $field) {
                $val = (string) ($row[$field] ?? '');
                if ($val !== '' && preg_match($pattern, $val) === 1) {
                    $warnings[] = sprintf('%s dans %s.%s (%s)', $prefix, $table, $field, $ref);
                }
            }
        }
    }

    /**
     * @param list<array<string, mixed>> $settingRows
     * @param list<string> $warnings
     */
    private function inspectSettings(array $settingRows, array &$warnings): void
    {
        $byKey = [];
        foreach ($settingRows as $row) {
            $key = (string) ($row['setting_key'] ?? '');
            if ($key !== '') {
                $byKey[$key] = json_decode((string) ($row['value'] ?? 'null'), true);
            }
        }
        $phone = is_string($byKey['contact.phone'] ?? null) ? trim($byKey['contact.phone']) : null;
        if ($phone !== null && ($phone === '' || preg_match(self::PROVISIONAL_PHONE_PATTERN, $phone) === 1)) {
            $warnings[] = 'Coordonnée provisoire ou vide dans setting : contact.phone';
        }
        $email = is_string($byKey['contact.email'] ?? null) ? trim($byKey['contact.email']) : null;
        if ($email !== null && ($email === '' || preg_match(self::LOCAL_URL_PATTERN, $email) === 1)) {
            $warnings[] = 'Coordonnée provisoire ou vide dans setting : contact.email';
        }
        foreach (['contact.street', 'contact.city'] as $addrKey) {
            $addr = is_string($byKey[$addrKey] ?? null) ? trim($byKey[$addrKey]) : null;
            if ($addr !== null && ($addr === '' || preg_match(self::TRIAL_TEXT_PATTERN, $addr) === 1)) {
                $warnings[] = sprintf('Coordonnée provisoire ou vide dans setting : %s', $addrKey);
            }
        }
        if (($byKey['chatbot.enabled'] ?? false) === true) {
            $warnings[] = 'Réglage chatbot.enabled actif (true) alors que les fournisseurs d’IA ne sont pas exportés : désactivez-le avant l’export ou configurez un fournisseur en production avant la bascule';
        }
    }

    /**
     * @param list<array<string, mixed>> $mediaRows
     * @return array{files: list<string>, missing: list<string>}
     */
    private function collectMediaFiles(array $mediaRows): array
    {
        $files = [];
        $missing = [];
        $root = rtrim(str_replace('\\', '/', $this->mediaRoot), '/');

        foreach ($mediaRows as $row) {
            $rel = ltrim(str_replace('\\', '/', (string) ($row['path'] ?? '')), '/');
            if ($rel === '') {
                continue;
            }
            if (is_file($root . '/' . $rel)) {
                $files[$rel] = true;
            } else {
                $missing[$rel] = true;
            }
            foreach ($this->existingVariants($root, $rel) as $variant) {
                $files[$variant] = true;
            }
        }
        $fileList = array_keys($files);
        $missingList = array_keys($missing);
        sort($fileList, SORT_STRING);
        sort($missingList, SORT_STRING);

        return ['files' => $fileList, 'missing' => $missingList];
    }

    /**
     * @return list<string>
     */
    private function existingVariants(string $root, string $rel): array
    {
        $ext = pathinfo($rel, PATHINFO_EXTENSION);
        if ($ext === '') {
            return [];
        }
        $stem = substr($rel, 0, -(strlen($ext) + 1));
        $found = [];
        foreach (self::MEDIA_VARIANT_WIDTHS as $width) {
            $candidate = sprintf('%s-%d.%s', $stem, $width, $ext);
            if (is_file($root . '/' . $candidate)) {
                $found[] = $candidate;
            }
        }

        return $found;
    }
}
