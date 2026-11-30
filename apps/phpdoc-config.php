<?php
return (new PhpCsFixer\Config())
    ->setRules([
        'align_multiline_comment' => true,
        'phpdoc_indent' => true,
        'phpdoc_trim' => true,
        'phpdoc_trim_consecutive_blank_line_separation' => true,
        'phpdoc_scalar' => true,
        'phpdoc_types' => true,
        'phpdoc_summary' => true,
        'phpdoc_annotation_without_dot' => true,
    ])
    ->setFinder(PhpCsFixer\Finder::create()->in(__DIR__.'/src'))
;
