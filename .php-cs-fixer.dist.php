<?php

declare(strict_types=1);

// Style de code : PER Coding Style (successeur de PSR-12), appliqué au code de la version 2.
$finder = (new PhpCsFixer\Finder())
    ->in([__DIR__.'/src/App', __DIR__.'/tests/Unit']);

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
