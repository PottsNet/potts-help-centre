<?php

declare(strict_types=1);

use PottsMemberHelp\BundledLanguagePacks;

require dirname(__DIR__) . '/src/BundledLanguagePacks.php';

function must(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$catalog = new BundledLanguagePacks(dirname(__DIR__) . '/resources/lang/packs');
$packs = $catalog->all();
must(count($packs['ca']['articles'] ?? []) === 71, 'Catalan pack is recognised');
must(count($packs['es']['articles'] ?? []) === 71, 'Spanish pack is recognised');
must(count($packs) === count(glob(dirname(__DIR__) . '/resources/lang/packs/potts-help-centre-*.json') ?: []), 'Every bundled pack is valid');
$pack = $packs['ca'];
$item = $pack['articles'][0];
$english = (object) array_merge($item, [
    'language' => 'en',
    'slug' => $item['translation_key'],
    'block_id' => 1,
    'published' => true,
    'audience' => $item['audience'],
    'requires_modules' => 'local-access-requirement',
]);
$plan = BundledLanguagePacks::plan($item, [$english]);
must($plan['data'] !== null && $plan['block_id'] === 0, 'Missing translation is added');
must(str_contains($plan['data']['requires_modules'], 'local-access-requirement'), 'Locally configured module requirements inherited');
must(BundledLanguagePacks::plan($item, [])['data'] === null, 'No English source: skipped');
$unpublished = clone $english;
$unpublished->published = false;
must(BundledLanguagePacks::plan($item, [$unpublished])['data']['published'] === false, 'Draft English source remains a draft');
$incompatible = clone $english;
$incompatible->audience = $item['audience'] === 'members' ? 'visitors' : 'members';
must(BundledLanguagePacks::plan($item, [$incompatible])['data'] === null, 'Conflicting audiences skipped');
$collision = clone $english;
$collision->slug = $item['slug'];
must(BundledLanguagePacks::plan($item, [$collision])['reason'] === 'protected', 'Unrelated slug collision protected');

$stored = (object) array_merge($plan['data'], ['block_id' => 2, 'resource_links' => '[]', 'feedback_yes' => 4]);
must(BundledLanguagePacks::plan($item, [$english, $stored])['reason'] === 'protected', 'Manual translation protected');
$stored->bundled_pack_hash = BundledLanguagePacks::fingerprint($stored);
$stored->feedback_yes = 10;
$next = BundledLanguagePacks::plan($item, [$english, $stored]);
must($next['block_id'] === 2 && $next['data']['slug'] === $stored->slug, 'Unchanged bundled translation refreshed without changing article ID or slug');
$edited = clone $stored;
$edited->body .= ' Local edit.';
must(BundledLanguagePacks::plan($item, [$english, $edited])['reason'] === 'protected', 'Local article edit protected');
$edited = clone $stored;
$edited->published = false;
must(BundledLanguagePacks::plan($item, [$english, $edited])['reason'] === 'protected', 'Local visibility change protected');
$edited = clone $stored;
$edited->block_order++;
must(BundledLanguagePacks::plan($item, [$english, $edited])['reason'] === 'protected', 'Local ordering change protected');
$extra = clone $english;
$extra->translation_key = 'a-local-english-article';
$coverage = BundledLanguagePacks::coverage([$english, $stored, $extra], ['ca', 'es']);
must($coverage['ca'] === ['translated' => 1, 'total' => 2, 'percent' => 50], 'Coverage is based on published English groups');
must($coverage['es']['percent'] === 0, 'Uninstalled bundled language is shown');
$draft = clone $stored;
$draft->published = false;
must(BundledLanguagePacks::coverage([$english, $draft], ['ca'])['ca']['translated'] === 0, 'Draft variants do not count as published translations');

// Invalid or hostile file names and mismatched languages must not be catalogued.
$dir = sys_get_temp_dir() . '/pmh-language-test-' . bin2hex(random_bytes(8));
mkdir($dir);
try {
    file_put_contents($dir . '/potts-help-centre-ca.json', json_encode($pack, JSON_THROW_ON_ERROR));
    file_put_contents($dir . '/potts-help-centre-fr.json', json_encode($pack, JSON_THROW_ON_ERROR));
    $bad = $pack;
    $bad['language'] = 'de';
    file_put_contents($dir . '/potts-help-centre-de.json', json_encode($bad, JSON_THROW_ON_ERROR));
    must(array_keys((new BundledLanguagePacks($dir))->all()) === ['ca'], 'Invalid or mixed-language packs rejected');
} finally {
    foreach (glob($dir . '/*.json') ?: [] as $file) {
        unlink($file);
    }
    rmdir($dir);
}
echo "Bundled translation catalogue, protection, access and coverage tests passed\n";
