<?php

declare(strict_types=1);

namespace App\Tests\Functional\Localization;

use App\Blog\Command\ImportArticlesCommand;
use App\Career\Command\ImportJobOffersCommand;
use App\Core\Console\ConsoleOutput;
use App\Localization\Command\ImportEnglishDataCommand;
use App\Localization\Repository\LocaleRepository;
use App\Tests\Functional\FunctionalTestCase;
use DOMDocument;
use DOMElement;
use DOMXPath;

/**
 * Vérifie que chaque adresse publique répond en anglais sans fuite de français visible, d'attribut lisible ou de métadonnée.
 */
final class EnglishSiteCoverageTest extends FunctionalTestCase
{
    /** @var list<string> */
    private const array FRENCH_PATTERNS = [
        '/\bpar\s+semaine\b/iu',
        '/\bpar\s+mois\b/iu',
        '/\bà\s+partir\s+de\b/iu',
        '/\bcomment\s+ça\b/iu',
        '/\bdemander\s+un\s+devis\b/iu',
        '/\bvoir\s+nos\b/iu',
        '/\bvoir\s+les\b/iu',
        '/\bvoir\s+le\b/iu',
        '/\bvoir\s+la\b/iu',
        '/\ben\s+savoir\s+plus\b/iu',
        '/\bmettre\s+en\s+pause\b/iu',
        '/\btout\s+afficher\b/iu',
        '/\bj’ai\s+compris\b/iu',
        '/\bvotre\s+(?:projet|site|entreprise|demande|devis|budget|e-mail|adresse|nom|message|cv|équipe)\b/iu',
        '/\bnos\s+(?:services|offres|réalisations|tarifs|équipes|projets|articles|engagements)\b/iu',
        '/\bnotre\s+(?:agence|équipe|approche|méthode|lettre)\b/iu',
        '/\bquestions\s+fréquentes\b/iu',
        '/\bmentions\s+légales\b/iu',
        '/\bpolitique\s+de\s+confidentialité\b/iu',
        '/\brecevoir\s+notre\s+lettre\b/iu',
        '/\bs’inscrire\b/iu',
        '/\bse\s+connecter\b/iu',
        '/\bqui\s+sommes-nous\b/iu',
        '/\bcette\s+page\b/iu',
        '/\baucun[e]?\s+(?:article|offre|réalisation|résultat|message)\b/iu',
        '/\b(?:envoyer|télécharger|lancer|calculer|estimer|fermer|retirer|copier|partager)\s+(?:ma|mon|mes|le|la|les|un|une|l’)\b/iu',
        '/\b(?:janvier|février|mars|avril|juin|juillet|août|septembre|octobre|novembre|décembre)\b/iu',
        '/\b(?:HT|TTC)\b/u',
        '/\bsemaines?\b/iu',
        '/\bformul(?:e|es)\b/iu',
        '/\bréalisation(?:s)?\b/iu',
        '/\boffre(?:s)?\s+d’emploi\b/iu',
        '/\bcandidature(?:s)?\b/iu',
        '/\btableau\s+de\s+bord\b/iu',
        '/\bdépôt\s+de\b/iu',
        '/\btélétravail\b/iu',
        '/\baccueil\b/iu',
        '/\btarifs\b/iu',
        '/\bcarrières\b/iu',
        '/\bcréation\s+de\s+site\b/iu',
        '/\bboutique\s+en\s+ligne\b/iu',
        '/\bapplication\s+sur\s+mesure\b/iu',
        '/\bmaintenance\s+de\s+site\b/iu',
        '/\banalyse\s+de\s+données\b/iu',
        '/\bprototype\s+de\s+démonstration\b/iu',
        '/\bvente\s+conseil\b/iu',
        '/\bnégociation\b/iu',
        '/\bélocution\b/iu',
        '/\bsouveraineté\b/iu',
        '/\brgpd\b/iu',
        '/\btableaux\s+de\s+bord\b/iu',
        '/\bpipelines\s+etl\b/iu',
        '/\bprise\s+de\s+rdv\b/iu',
        '/\bprototypage\b/iu',
        '/\bpilotage\s+agile\b/iu',
        '/\bcadrage\s+fonctionnel\b/iu',
        '/\barchitecture\s+hexagonale\b/iu',
        '/\brecette\s+qa\b/iu',
        '/\brelation\s+client\b/iu',
        '/\baccessibilité\b/iu',
        '/\baccueil\s+téléphonique\b/iu',
        '/\bpropositions\s+commerciales\b/iu',
        '/\bqualification\s+de\s+besoins\b/iu',
        '/\bsupport\s+niveau\b/iu',
    ];

    /**
     * Exceptions légitimes (noms propres, adresse postale parisienne, sélecteur de langue, exemples/URLs fictifs).
     *
     * @var list<string>
     */
    private const array EXCEPTIONS = [
        'Français',
        '25 rue de Ponthieu',
        '75008 Paris',
        'Prime Vision Solutions',
        'Atelier Nova',
        'Atelier Linden',
        'Restopilot',
        'Autocare Connect',
        'Mediflow',
        'Hôtel Solane',
        'Association Les Voisins',
        'Maison Lumière',
        'Maison des Lilas',
        'Maison des Pins',
        'Maison Colbert',
        'Maison Tilio',
        'Fleurs de Lune',
        'Menuiserie Aubin',
        'Menuiserie Vernay',
        'Papeterie Olmet',
        'Savonnerie Ondée',
        'Chantiers Ravel',
        'Couverture Meyran',
        'Cabinet Valmont',
        'Cabinet Vauclair',
        'Cabinet Morane',
        'Cabinet Alma',
        'Cabinet Belvaux',
        'Chez Marcelline',
        'Cinéma Ondine',
        'La Nuit des phares',
        'Rue des Tilleuls',
        'Escalier Verlaine',
        'Appartement Voltaire',
        'Bureaux Oberkampf',
        '12 rue du Marché',
        'Crème fraîche',
        'Le Quai',
        'Grès d’Ourcq',
        'atelier-nova.exemple',
        'autocare-connect.exemple',
        'mediflow.exemple',
        'cabinet-vauclair.exemple',
    ];

    protected function setUp(): void
    {
        $this->bootKernel(['APP_URL' => 'https://primevisionsolutions.fr']);
        $this->container->get(LocaleRepository::class)->upsert('en', 'English', false, true, false, 2);
        $this->container->get(ImportEnglishDataCommand::class)->run([], new ConsoleOutput());
        $this->container->get(ImportArticlesCommand::class)->run([], new ConsoleOutput());
        $this->container->get(ImportJobOffersCommand::class)->run([], new ConsoleOutput());
    }

    public function testAllPublicPagesAreInEnglishWithoutFrenchLeaks(): void
    {
        $paths = $this->allPublicPaths();
        $leaks = [];

        foreach ($paths as $path) {
            $response = $this->get($path, ['lang' => 'en'], ['host' => 'primevisionsolutions.fr'], true);
            $expectedStatus = $path === '/page-inexistante-en-test' ? 404 : 200;
            self::assertSame($expectedStatus, $response->statusCode(), "Statut inattendu sur $path");

            $html = $response->content();
            self::assertStringContainsString('<html lang="en">', $html, "Balise lang=en absente sur $path");

            $chunks = $this->extractReadableChunks($html);
            foreach ($chunks as $source => $text) {
                $withoutUrls = (string) preg_replace('#https?://[^\s"\'<>]+#iu', ' ', $text);
                $sanitized = str_ireplace(self::EXCEPTIONS, ' ', $withoutUrls);
                foreach (self::FRENCH_PATTERNS as $pattern) {
                    if (preg_match($pattern, $sanitized, $matches) === 1) {
                        $leaks[] = sprintf('%s [%s] : « %s » (motif %s)', $path, $source, $matches[0], $pattern);
                    }
                }
            }
        }

        self::assertSame([], $leaks, "Fuites de français détectées :\n" . implode("\n", array_slice($leaks, 0, 50)));
    }

    public function testFrenchPagesRemainUnchanged(): void
    {
        $home = $this->get('/', [], ['host' => 'primevisionsolutions.fr'], true);
        self::assertSame(200, $home->statusCode());
        self::assertStringContainsString('<html lang="fr">', $home->content());
        self::assertStringContainsString('Demander un devis', $home->content());
        self::assertStringContainsString('Mentions légales', $home->content());

        $pricing = $this->get('/tarifs', [], ['host' => 'primevisionsolutions.fr'], true);
        self::assertSame(200, $pricing->statusCode());
        self::assertStringContainsString("1\u{00A0}490\u{00A0}€", $pricing->content());
        self::assertStringContainsString('Essentiel', $pricing->content());

        // Vérifie les deux correctifs repérés lors du contrôle navigateur.
        $offerEn = $this->get('/carrieres/developpeur-full-stack-java-angular', ['lang' => 'en'], ['host' => 'primevisionsolutions.fr'], true);
        self::assertStringContainsString('<title>Full Stack Java / Angular Developer – Prime Vision Solutions</title>', $offerEn->content());

        $simEn = $this->get('/simulateur', ['lang' => 'en'], ['host' => 'primevisionsolutions.fr'], true);
        self::assertStringContainsString('€450', $simEn->content());
        self::assertStringNotContainsString("450\u{00A0}€", $simEn->content());

        $mobEn = $this->get('/simulateur-mobile', ['lang' => 'en'], ['host' => 'primevisionsolutions.fr'], true);
        self::assertStringContainsString('€1,100', $mobEn->content());
        self::assertStringNotContainsString("1\u{00A0}100\u{00A0}€", $mobEn->content());

        // Vérifie les compétences anglaises sur /carrieres (cartes, filtre, data-skills, data-search).
        $careersEn = $this->get('/carrieres', ['lang' => 'en'], ['host' => 'primevisionsolutions.fr'], true);
        foreach (['Consultative B2B sales', 'ETL pipelines', 'B2B phone reception', 'WCAG accessibility', 'GDPR compliance', 'Hexagonal Architecture', 'Agile / Scrum delivery'] as $enSkill) {
            self::assertStringContainsString($enSkill, $careersEn->content(), "Compétence anglaise absente sur /carrieres : $enSkill");
        }
        self::assertStringNotContainsString('Accueil téléphonique', $careersEn->content());
        self::assertStringNotContainsString('Vente conseil B2B', $careersEn->content());
    }

    /** @return list<string> */
    private function allPublicPaths(): array
    {
        $paths = [
            '/', '/services', '/tarifs', '/realisations', '/blog', '/carrieres', '/contact', '/about',
            '/creation-site-web', '/creation-boutique-en-ligne', '/application-sur-mesure',
            '/developpement-application-mobile-ios-android', '/chatbot-ia-et-automatisation',
            '/analyse-ingenierie-donnees-data-science', '/design-ui-ux', '/maintenance-site-web',
            '/audit-gratuit', '/simulateur', '/simulateur-mobile', '/configurateur-style', '/demo-ia',
            '/mentions-legales', '/confidentialite', '/newsletter', '/page-inexistante-en-test',
        ];
        foreach ($this->db->fetchAll("SELECT slug FROM project WHERE status = 'published' AND published_at <= UTC_TIMESTAMP() ORDER BY id") as $row) {
            $paths[] = '/realisations/' . (string) $row['slug'];
        }
        foreach ($this->db->fetchAll("SELECT slug FROM article WHERE status = 'published' AND published_at <= UTC_TIMESTAMP() ORDER BY id") as $row) {
            $paths[] = '/blog/' . (string) $row['slug'];
        }
        foreach ($this->db->fetchAll("SELECT slug FROM job_offer WHERE status = 'published' AND published_at <= UTC_TIMESTAMP() ORDER BY id") as $row) {
            $paths[] = '/carrieres/' . (string) $row['slug'];
        }

        return $paths;
    }

    /** @return array<string, string> */
    private function extractReadableChunks(string $html): array
    {
        $chunks = [];
        $previous = libxml_use_internal_errors(true);
        $dom = new DOMDocument();
        $dom->loadHTML('<?xml encoding="utf-8" ?>' . $html, LIBXML_NOWARNING | LIBXML_NOERROR);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $xpath = new DOMXPath($dom);
        foreach ($xpath->query('//script[@type="application/ld+json"]') ?: [] as $node) {
            $chunks['json-ld'][] = trim($node->textContent);
        }
        foreach ($xpath->query('//script|//style|//noscript') ?: [] as $node) {
            $node->parentNode?->removeChild($node);
        }
        $title = $xpath->query('//title')?->item(0);
        if ($title !== null) {
            $chunks['title'][] = trim($title->textContent);
        }
        $desc = $xpath->query('//meta[@name="description"]/@content')?->item(0);
        if ($desc !== null) {
            $chunks['meta-description'][] = trim((string) $desc->nodeValue);
        }
        foreach (['alt', 'aria-label', 'title', 'placeholder'] as $attr) {
            foreach ($xpath->query('//*[@' . $attr . ']') ?: [] as $el) {
                if ($el instanceof DOMElement && trim($el->getAttribute($attr)) !== '') {
                    $chunks['attr:' . $attr][] = trim($el->getAttribute($attr));
                }
            }
        }
        $body = $xpath->query('//body')?->item(0);
        if ($body !== null) {
            $chunks['body'][] = (string) preg_replace('/\s+/u', ' ', trim($body->textContent));
        }

        return array_map(static fn (array $parts): string => implode(' | ', $parts), $chunks);
    }
}
