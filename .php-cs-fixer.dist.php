<?php

$finder = (new PhpCsFixer\Finder())
    ->in(__DIR__)
    ->exclude('var')
    ->exclude('vendor')
    ->exclude('migrations')
    ->notPath([
        'config/bundles.php',
        'config/reference.php',
        'public/index.php',
    ])
;

return (new PhpCsFixer\Config())
    ->setRiskyAllowed(true)
    ->setRules([
        // PSR-12 + Symfony base
        '@Symfony'                   => true,
        '@Symfony:risky'             => true,
        '@PSR12'                     => true,

        // strict types у кожному файлі
        'declare_strict_types'       => true,

        // imports
        'ordered_imports'            => ['sort_algorithm' => 'alpha'],
        'no_unused_imports'          => true,
        'global_namespace_import'    => [
            'import_classes'   => true,
            'import_constants' => false,
            'import_functions' => false,
        ],

        // форматування
        'array_syntax'               => ['syntax' => 'short'],
        'trailing_comma_in_multiline'=> ['elements' => ['arrays', 'arguments', 'parameters']],
        'no_superfluous_phpdoc_tags' => ['remove_inheritdoc' => true],
        'phpdoc_align'               => ['align' => 'left'],
        'phpdoc_order'               => true,
        'single_quote'               => true,
        'concat_space'               => ['spacing' => 'one'],

        // методи та класи
        'final_class'                => false,
        'protected_to_private'       => true,
        'self_accessor'              => true,
        'void_return'                => true,
        'return_type_declaration'    => ['space_before' => 'none'],

        // тіло методу
        'method_chaining_indentation'=> true,
        'no_useless_else'            => true,
        'no_useless_return'          => true,
    ])
    ->setFinder($finder)
;