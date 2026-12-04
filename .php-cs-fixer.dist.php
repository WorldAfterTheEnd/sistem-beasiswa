<?php
$finder = PhpCsFixer\\Finder::create()->in(['src/main', 'src/test']);
return (new PhpCsFixer\\Config())->setRiskyAllowed(true)->setRules([
    '@PSR12' => true,
    'declare_strict_types' => true,
    'single_quote' => true,
])->setFinder($finder);
