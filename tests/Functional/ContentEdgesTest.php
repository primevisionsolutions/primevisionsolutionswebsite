<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Account\Contract\CurrentAccountInterface;
use App\Activity\Contract\ActivityLoggerInterface;
use App\Content\Controller\Admin\ContentController;
use App\Content\Enum\FieldType;
use App\Content\Form\ContentListForm;
use App\Content\Form\ContentSectionForm;
use App\Content\Form\FieldFormMapper;
use App\Content\Repository\ContentValueRepository;
use App\Content\Schema\FieldDefinition;
use App\Content\Schema\SchemaLoader;
use App\Content\Service\ContentKnowledgeSource;
use App\Content\Service\ContentReader;
use App\Content\Service\ContentValueValidator;
use App\Content\Service\ContentWriter;
use App\Content\Service\TokenReplacer;
use App\Content\View\ContentHelper;
use App\Core\Http\HttpException;
use App\Core\Security\HtmlSanitizer;
use App\Localization\Contract\LocaleProviderInterface;
use App\Media\Contract\MediaStorageInterface;
use App\Settings\Contract\SettingsInterface;
use App\Shared\Text\AdminTranslations;
use App\Shared\Text\FrenchTypography;
use App\Shared\Http\RequestInput;
use App\Core\View\ViewFactory;
use Throwable;

/**
 * Éprouve les saisies inhabituelles et les refus du système de textes modifiables.
 */
final class ContentEdgesTest extends AdminFunctionalTestCase
{
    private string $dir = '';

    /** @var array<string, true> Clés écrites par le test, seules effacées ensuite. */
    private array $writtenKeys = [];

    protected function setUp(): void
    {
        $this->setUpAdmin();
        $this->dir = sys_get_temp_dir() . '/pv-content-' . bin2hex(random_bytes(5));
        mkdir($this->dir . '/images', 0777, true);
        mkdir($this->dir . '/schemas');
    }

    protected function tearDown(): void
    {
        $this->forgetWrittenValues();
        foreach (glob($this->dir . '/*/*') ?: [] as $file) {
            unlink($file);
        }
        rmdir($this->dir . '/images');
        rmdir($this->dir . '/schemas');
        rmdir($this->dir);
        $this->tearDownAdmin();
    }

    private function forgetWrittenValues(): void
    {
        $repository = $this->container->get(ContentValueRepository::class);
        foreach (array_keys($this->writtenKeys) as $key) {
            $repository->delete($key, 'fr');
            $repository->delete($key, 'en');
        }
        $this->writtenKeys = [];
    }

    private function fails(callable $call): string
    {
        try {
            $call();
        } catch (Throwable $exception) {
            return $exception->getMessage();
        }
        self::fail('Un refus était attendu.');
    }

    /**
     * @param array<string, FieldDefinition> $items
     * @param array<string, string> $options
     */
    private function field(FieldType $type, mixed $default = null, array $items = [], array $options = []): FieldDefinition
    {
        return new FieldDefinition('a.b.c', $type, 'Champ', $default, null, $options, $items);
    }

    private function firstFieldOf(FieldType $type): ?FieldDefinition
    {
        foreach ($this->container->get(SchemaLoader::class)->loadAll() as $page) {
            foreach ($page->sections as $section) {
                foreach ($section->fields as $field) {
                    if ($field->type === $type) {
                        return $field;
                    }
                }
            }
        }

        return null;
    }

    public function testFormReading(): void
    {
        $list = $this->field(FieldType::List, items: [
            'flag' => $this->field(FieldType::Flag),
            'link' => $this->field(FieldType::Link),
            'image' => $this->field(FieldType::Image),
            'text' => $this->field(FieldType::Text),
        ]);
        $form = new ContentListForm();
        self::assertSame([], $form->read($list, 'x'));
        $rows = $form->read($list, [
            'x',
            ['flag' => '1'],
            ['flag' => '0'],
            ['link' => ['label' => 'l', 'url' => ' /a ']],
            ['image' => ['file' => '/a.png', 'alt' => "a\r\nb", 'is_media' => '1']],
            ['text' => ['tableau']],
        ]);
        self::assertCount(3, $rows);

        $mapper = new FieldFormMapper($form);
        self::assertNull($mapper->readFromPost($this->field(FieldType::Richtext), null, false));
        self::assertSame(['label' => '', 'url' => ''], $mapper->readFromPost($this->field(FieldType::Link), 'x', true));
        self::assertSame('u', $mapper->readFromPost($this->field(FieldType::Link), ['url' => ' u ', 'label' => 'l'], true)['url']);
        self::assertFalse($mapper->readFromPost($this->field(FieldType::Image), 'x', true)['is_media']);
        self::assertSame('a', $mapper->readFromPost($this->field(FieldType::Image), ['file' => '/a', 'alt' => 'b'], true)['file']);
        self::assertSame('s', $mapper->valueForForm($this->field(FieldType::Text), 's', true));
        self::assertTrue($mapper->valueForForm($this->field(FieldType::Flag, false), null, false, true));
        foreach ([FieldType::Link, FieldType::Image, FieldType::List, FieldType::Text] as $type) {
            $mapper->valueForForm($this->field($type), null, false);
        }
    }

    public function testValidation(): void
    {
        $validator = new ContentValueValidator(
            $this->container->get(TokenReplacer::class),
            $this->container->get(HtmlSanitizer::class),
            $this->container->get(AdminTranslations::class),
            $this->dir . '/images',
            $this->dir . '/images',
        );
        file_put_contents($this->dir . '/images/t.png', 'x');

        $image = $this->field(FieldType::Image, ['alt' => 'Texte']);
        self::assertSame('t.png', $validator->validateAndSanitize($image, ['file' => '/t.png', 'alt' => 'ok'])['file']);
        $this->fails(fn () => $validator->validateAndSanitize($image, 'x'));
        $this->fails(fn () => $validator->validateAndSanitize($image, ['file' => '../a.png', 'alt' => 'a']));
        $this->fails(fn () => $validator->validateAndSanitize($image, ['file' => 'absente.png', 'alt' => 'a']));
        $this->fails(fn () => $validator->validateAndSanitize($image, ['file' => 't.png', 'alt' => '']));
        $this->fails(fn () => $validator->validateAndSanitize($image, ['file' => 't.png', 'alt' => str_repeat('a', 300)]));

        $list = $this->field(FieldType::List, [['image' => ['file' => 't.png', 'alt' => '']]], [
            'image' => $this->field(FieldType::Image),
            'flag' => $this->field(FieldType::Flag),
        ]);
        self::assertCount(1, $validator->validateAndSanitize($list, ['x', ['image' => ['file' => 't.png', 'alt' => '']], ['flag' => false]]));
        $validator->validateAndSanitize($list, 'x');
        $this->fails(fn () => $validator->validateAndSanitize($list, array_fill(0, 51, ['flag' => true])));
        $nested = $this->field(FieldType::List, [], ['sous' => $list]);
        $this->fails(fn () => $validator->validateAndSanitize($nested, [['sous' => []]]));

        self::assertFalse($validator->isEmpty($this->field(FieldType::Flag), null));
        self::assertTrue($validator->normalizeForCompare($this->field(FieldType::Flag), 1));
        $this->fails(fn () => $validator->validateAndSanitize($this->field(FieldType::Text, 'Voir {lien}'), 'sans repère'));
        $select = $this->field(FieldType::Select, options: ['a' => 'A']);
        self::assertSame('a', $validator->validateAndSanitize($select, ' a '));
        $this->fails(fn () => $validator->validateAndSanitize($select, 'z'));
        $link = $this->field(FieldType::Link);
        $this->fails(fn () => $validator->validateAndSanitize($link, 'x'));
        $this->fails(fn () => $validator->validateAndSanitize($link, ['label' => 'l']));
        $this->fails(fn () => $validator->validateAndSanitize($link, ['label' => 'l', 'url' => 'javascript:x']));
    }

    public function testSchemasRejectBrokenFiles(): void
    {
        $loader = new SchemaLoader($this->dir . '/schemas');
        self::assertFalse($loader->hasPage('../x'));
        self::assertNull($loader->findField('a.b'));
        self::assertNull($loader->findField('absent.b.c'));
        $this->fails(fn () => $loader->loadPage('absent'));

        $broken = [
            'un' => 'return 5;',
            'deux' => "return ['page' => 'autre', 'sections' => []];",
            'trois' => "return ['page' => 'trois', 'sections' => ['s' => 5]];",
            'quatre' => "return ['page' => 'quatre', 'sections' => ['s' => ['fields' => ['f' => 5]]]];",
            'cinq' => "return ['page' => 'cinq', 'sections' => ['s' => ['fields' => ['f' => ['type' => 'zzz']]]]];",
        ];
        foreach ($broken as $page => $php) {
            file_put_contents($this->dir . "/schemas/$page.php", "<?php\n$php");
            self::assertNotSame('', $this->fails(fn () => $loader->loadPage($page)));
        }

        $valid = $this->dir . '/images';
        file_put_contents($valid . '/bon.php', "<?php\nreturn ['page' => 'bon', 'sections' => []];");
        $loader = new SchemaLoader($valid);
        $loader->loadPage('bon');
        self::assertCount(1, $loader->loadAll());
        self::assertCount(1, $loader->loadAll());
    }

    public function testImagesHelper(): void
    {
        $field = $this->firstFieldOf(FieldType::Image);
        self::assertNotNull($field);
        $key = $field->key;
        $this->writtenKeys[$key] = true;
        $png = (string) base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        foreach (['a.png', 'b.png', 'b-480.png', 'c'] as $name) {
            file_put_contents($this->dir . "/images/$name", $png);
        }
        file_put_contents($this->dir . '/images/faux.png', 'x');

        $render = function (mixed $value, string $env = 'production', string $release = 'v1', array $options = []) use ($key): string {
            $this->container->get(ContentValueRepository::class)->upsert($key, 'fr', $value, null);
            $this->bootKernel();
            $helper = new ContentHelper(
                $this->container->get(ContentReader::class),
                $this->container->get(SettingsInterface::class),
                $this->container->get(MediaStorageInterface::class),
                new FrenchTypography(),
                $this->dir . '/images',
                $env,
                $release,
            );

            return (string) $helper->functions()['site_image']($key, $options);
        };

        self::assertSame('', $render(['file' => '']));
        self::assertStringContainsString('/assets/vv1/images/a.png', $render(['file' => 'a.png'], options: ['sizes' => '50vw', 'eager' => true]));
        self::assertStringContainsString('/assets/images/a.png', $render(['file' => 'a.png'], 'local'));
        self::assertStringContainsString('/assets/images/a.png', $render(['file' => 'a.png'], 'production', '!!'));
        self::assertStringContainsString('srcset', $render(['file' => 'b.png', 'width' => 2000, 'height' => 100]));
        self::assertStringNotContainsString('width', $render(['file' => 'absente.png']));
        // Un fichier illisible fait écrire un avis à PHP : il est attendu ici.
        set_error_handler(static fn (): bool => true, E_NOTICE);
        try {
            self::assertStringNotContainsString('width', $render(['file' => 'faux.png']));
        } finally {
            restore_error_handler();
        }
        self::assertStringNotContainsString('srcset', $render(['file' => 'c', 'width' => 2000, 'height' => 100]));
    }

    public function testReaderWriterAndSources(): void
    {
        $this->bootKernel(['APP_ENV' => 'testing']);
        $reader = $this->container->get(ContentReader::class);
        self::assertSame([], $reader->section('contact', 'absente'));
        self::assertSame([], $reader->items('contact.ouverture.titre'));
        self::assertIsBool($reader->flag('contact.ouverture.titre'));

        $tokens = $this->container->get(TokenReplacer::class);
        $tokens->assertKnownTokens("[\xff");
        $this->fails(fn () => $tokens->assertKnownTokens('[prix:inconnu]'));

        $source = new ContentKnowledgeSource(
            $this->container->get(SchemaLoader::class),
            $this->container->get(ContentValueRepository::class),
            $tokens,
            ['absente' => ['x'], 'contact' => ['inconnue']],
        );
        self::assertSame([], iterator_to_array($source->documents('fr'), false));

        $this->setUpAdmin();
        $writer = $this->container->get(ContentWriter::class);
        $this->fails(fn () => $writer->save('a.b.c', 'fr', 'x'));
        $this->fails(fn () => $writer->resetField('a.b.c', 'fr'));
        $this->fails(fn () => $writer->saveSection('contact', 'absente', 'fr', []));
        $this->fails(fn () => $writer->save('contact.ouverture.titre', 'zz', 'x'));
        $this->writtenKeys['contact.ouverture.titre'] = true;
        $writer->save('contact.ouverture.titre', 'fr', 'Un titre');
        $writer->save('contact.ouverture.titre', 'en', 'A title');
        $writer->save('contact.ouverture.titre', 'fr', '');
        $writer->save('contact.ouverture.titre', 'en', 'A title');

        $this->writtenKeys['contact.ouverture.titre'] = true;
        $writer->saveSection('contact', 'ouverture', 'fr', []);
        $section = $this->container->get(SchemaLoader::class)->loadPage('contact')->sections['ouverture'];
        self::assertSame([], $this->container->get(ContentSectionForm::class)->validate($section, []));

        // Une valeur qui n'est pas un texte est rendue telle quelle.
        $this->container->get(ContentValueRepository::class)->upsert('contact.ouverture.titre', 'fr', 5, null);
        $this->bootKernel(['APP_ENV' => 'testing']);
        self::assertSame(5, $this->container->get(ContentReader::class)->section('contact', 'ouverture')['titre']);
        $this->setUpAdmin();
        $this->fails(fn () => $tokens->assertKnownTokens('[autre:x]'));
    }

    public function testFlagsAreStoredOnlyWhenTheyDifferFromTheirBaseline(): void
    {
        // Aucun schéma du site n'a de case à cocher : un schéma d'essai en fournit une.
        file_put_contents(
            $this->dir . '/schemas/essai.php',
            "<?php\nreturn ['page' => 'essai', 'sections' => ['s' => ['fields' => ['case' => ['type' => 'flag', 'default' => false]]]]];",
        );
        $this->writtenKeys['essai.s.case'] = true;
        $writer = new ContentWriter(
            $this->db,
            new SchemaLoader($this->dir . '/schemas'),
            $this->container->get(ContentValueRepository::class),
            $this->container->get(LocaleProviderInterface::class),
            $this->container->get(ContentValueValidator::class),
            $this->container->get(ActivityLoggerInterface::class),
            $this->container->get(CurrentAccountInterface::class),
        );
        $stored = fn (): int => count($this->db->fetchAll("SELECT 1 FROM content_value WHERE content_key = 'essai.s.case'"));

        $writer->save('essai.s.case', 'fr', true);
        $writer->save('essai.s.case', 'en', false);
        self::assertSame(2, $stored());
        $writer->save('essai.s.case', 'en', true);
        $writer->save('essai.s.case', 'fr', false);
        self::assertSame(0, $stored());
    }

    public function testDashboardRefusals(): void
    {
        $controller = $this->container->get(ContentController::class);
        $index = $controller->index($this->makeRequest('GET', '/admin/textes', ['q' => 'zzzzzz']));
        self::assertSame(200, $index->statusCode());
        $edit = fn (string $page, array $query = []): int => $controller->edit($this->makeRequest('GET', "/admin/textes/$page", $query), ['page' => $page])->statusCode();
        self::assertSame(200, $edit('contact', ['lang' => 'zz', 'saved' => 'saved']));
        self::assertSame(200, $edit('contact', ['saved' => 'reset', 'lang' => 'en']));
        $this->fails(fn () => $edit('absente'));

        foreach ([['locale' => 'zz'], ['locale' => 'fr', 'section' => 'x'], ['locale' => 'fr', 'section' => 'ouverture', 'reset_field' => 'x']] as $post) {
            try {
                $controller->update($this->makeRequest('POST', '/admin/textes/contact', [], $post), ['page' => 'contact']);
                self::fail('Un refus était attendu.');
            } catch (HttpException $exception) {
                self::assertSame(400, $exception->statusCode());
            }
        }
    }

    public function testARefusalAtSaveTimeIsShownOnTheForm(): void
    {
        // L'enregistrement ne reconnaît aucune langue : son refus doit revenir sur le formulaire.
        $noLocale = $this->createStub(LocaleProviderInterface::class);
        $noLocale->method('exists')->willReturn(false);
        $writer = new ContentWriter(
            $this->db,
            $this->container->get(SchemaLoader::class),
            $this->container->get(ContentValueRepository::class),
            $noLocale,
            $this->container->get(ContentValueValidator::class),
            $this->container->get(ActivityLoggerInterface::class),
            $this->container->get(CurrentAccountInterface::class),
        );
        $controller = new ContentController(
            $this->container->get(SchemaLoader::class),
            $this->container->get(ContentValueRepository::class),
            $writer,
            $this->container->get(ContentSectionForm::class),
            $this->container->get(FieldFormMapper::class),
            $this->container->get(LocaleProviderInterface::class),
            $this->container->get(RequestInput::class),
            $this->container->get(AdminTranslations::class),
            $this->container->get(ViewFactory::class),
        );

        $response = $controller->update($this->makeRequest('POST', '/admin/textes/contact', [], [
            'locale' => 'fr',
            'section' => 'ouverture',
            'fields' => ['titre' => 'Un titre'],
        ]), ['page' => 'contact']);

        self::assertSame(422, $response->statusCode());
    }
}
