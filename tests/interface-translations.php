<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$es = require $root . '/resources/lang/es.php';
$ca = require $root . '/resources/lang/ca.php';
if (array_keys($es) !== array_keys($ca)) {
    throw new RuntimeException('Interface catalogues contain different keys');
}
foreach ($es as $english => $spanish) {
    foreach ([$spanish, $ca[$english]] as $translated) {
        if ($translated === '' || substr_count($english, '%s') !== substr_count($translated, '%s')) {
            throw new RuntimeException('Missing string or placeholder mismatch: ' . $english);
        }
    }
}
$repository = file_get_contents($root . '/src/HelpRepository.php');
preg_match_all("/(?:'title'|'description'|self::AUDIENCE_[A-Z]+) => I18N::translate\('([^']+)'\)/u", $repository, $matches);
foreach ($matches[1] as $label) {
    if (!isset($es[$label], $ca[$label])) {
        throw new RuntimeException('Missing category or audience translation: ' . $label);
    }
}
if (count($matches[1]) !== 37) {
    throw new RuntimeException('Unexpected category/audience label count');
}
echo count($es) . " interface entries checked in both languages.\n";
