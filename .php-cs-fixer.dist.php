<?php

declare(strict_types=1);

// Style de code : PER Coding Style (successeur de PSR-12), appliqué au code de la version 2.
$finder = (new PhpCsFixer\Finder())
    ->in([__DIR__.'/src/App', __DIR__.'/tests/Unit'])
    // Bibliothèques historiques converties sans typage strict (comportement de coercition conservé) :
    // elles recevront declare(strict_types=1) une fois leurs appels entièrement typés.
    ->notPath([
        'Cms/CmsStore.php', 'Cms/TrustSettings.php', 'Content/PreviewTokens.php', 'Content/Blog.php', 'Content/Portfolio.php',
        'I18n/Languages.php', 'I18n/SiteTexts.php', 'I18n/ContentTranslations.php', 'Http/Session/PhpSession.php',
        'View/Html.php', 'Support/AppConfig.php', 'Support/Format.php', 'Infrastructure/Security/Turnstile.php',
        'Newsletter/NewsletterModule.php',
    ]);

return (new PhpCsFixer\Config())
    ->setRiskyAllowed(true)
    ->setRules([
        '@PER-CS2.0' => true,
        'declare_strict_types' => true,
        'no_unused_imports' => true,
        'ordered_imports' => ['sort_algorithm' => 'alpha'],
        'single_quote' => true,
        'trailing_comma_in_multiline' => true,
        'concat_space' => ['spacing' => 'none'],
    ])
    ->setFinder($finder);
