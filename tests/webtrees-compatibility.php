<?php

declare(strict_types=1);

use Fisharebest\Webtrees\DB;
use Fisharebest\Webtrees\Tree;
use PottsMemberHelp\Compatibility;
use PottsMemberHelp\HelpRepository;

require $argv[1];
set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    throw new ErrorException($message, 0, $severity, $file, $line);
});
$module = require __DIR__ . '/../module.php';
$development = getenv('WEBTREES_TEST_REF') === 'develop';

function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

check(Compatibility::modern() === $development, 'Incorrect compatibility detection');
$namespace = $development ? 'Fisharebest\Webtrees\Http\Controllers\\' : 'Fisharebest\Webtrees\Http\RequestHandlers\\';
foreach ([
    [Compatibility::moduleRouteName(), $development ? \Fisharebest\Webtrees\Http\RequestHandlers\ModuleAction::class : 'module'],
    [Compatibility::controlPanelRouteName(), $namespace . 'ControlPanel'],
    [Compatibility::loginRouteName(), $namespace . ($development ? 'Login' : 'LoginPage')],
    [Compatibility::passwordRequestRouteName(), $namespace . ($development ? 'PasswordRequest' : 'PasswordRequestPage')],
    [Compatibility::treePageRouteName(), $namespace . 'TreePage'],
    [Compatibility::contactRouteName(), $namespace . ($development ? 'Contact' : 'ContactPage')],
] as [$actual, $expected]) {
    check($actual === $expected && ($actual === 'module' || class_exists($actual)), 'Incorrect route: ' . $actual);
}

// This temporary database contains only fictional help articles. No deployment or mail is involved.
DB::connect('sqlite', '', '', ':memory:', '', '', '', '', '', '', false);
DB::exec('CREATE TABLE block (block_id INTEGER PRIMARY KEY AUTOINCREMENT, gedcom_id INTEGER NOT NULL, module_name TEXT NOT NULL, block_order INTEGER NOT NULL)');
DB::exec('CREATE TABLE block_setting (block_id INTEGER NOT NULL, setting_name TEXT NOT NULL, setting_value TEXT NOT NULL, PRIMARY KEY (block_id, setting_name), FOREIGN KEY (block_id) REFERENCES block(block_id))');

$first = new Tree(1, 'first', 'First fixture', '', '', true, false, null, null);
$second = new Tree(2, 'second', 'Second fixture', '', '', true, false, null, null);
$repository = new HelpRepository('fixture_help', __DIR__ . '/../resources/data/default-articles.php');
$data = [
    'title' => 'Public guide', 'slug' => 'public-guide', 'translation_key' => 'public-guide',
    'category' => 'visitor-start', 'summary' => 'Test article', 'body' => '<p>Fixture only.</p>',
    'audience' => 'everyone', 'language' => 'en', 'published' => true, 'featured' => true, 'block_order' => 3,
];
$id = $repository->save($first, $data);
$spanishId = $repository->save($first, array_replace($data, ['title' => 'Guía pública', 'slug' => 'public-guide-es', 'language' => 'es']));
$memberId = $repository->save($first, array_replace($data, ['title' => 'Member guide', 'slug' => 'member-guide', 'translation_key' => 'member-guide', 'audience' => 'members', 'block_order' => 5]));
$draftId = $repository->save($first, array_replace($data, ['slug' => 'draft-guide', 'translation_key' => 'draft-guide', 'published' => false]));
$secondId = $repository->save($second, array_replace($data, ['slug' => 'second-guide', 'translation_key' => 'second-guide']));
check($id > 0 && $spanishId > $id && $memberId > $spanishId && $secondId > $draftId, 'Insert IDs not returned');
check($repository->nextOrder($first) === 6, 'Ordering failed');
check($repository->articles($first, true)->count() === 4, 'Stored article count incorrect');
check($repository->articles($first)->count() === 3, 'Draft article leaked');
$visitors = $repository->articlesForAudience($first, 'visitors', false, 'es-MX');
check($visitors->count() === 1 && $visitors->first()->slug === 'public-guide-es', 'Language selection or visitor access failed');
$members = $repository->articlesForAudience($first, 'members', false, 'fr');
check($members->count() === 2 && $members->first()->slug === 'public-guide' && $members->first()->is_language_fallback, 'Member access or fallback failed');
check($repository->findById($second, $id) === null, 'Cross-tree record leaked');
$repository->delete($second, $id);
check($repository->findById($first, $id) !== null, 'Cross-tree delete succeeded');
check($repository->recordFeedback($first, 'public-guide', true), 'Feedback failed');
$repository->save($first, array_replace($data, ['title' => 'Updated guide']), $id);
check($repository->findById($first, $id)->title === 'Updated guide' && $repository->findById($first, $id)->feedback_yes === 1, 'Update lost feedback');
$repository->delete($first, $draftId);
check($repository->articles($first, true)->count() === 3, 'Delete failed');
check($repository->findById($second, $secondId)->slug === 'second-guide', 'Other tree altered');

if ($development) {
    \Fisharebest\Webtrees\Registry::container(new \Fisharebest\Webtrees\Container());
    \Fisharebest\Webtrees\I18N::init('en');
} else {
    \Fisharebest\Webtrees\I18N::init('en', true);
}
$exceptionClass = $development
    ? \Fisharebest\Webtrees\Http\Exceptions\HttpForbiddenException::class
    : \Fisharebest\Webtrees\Http\Exceptions\HttpAccessDeniedException::class;
foreach (['getAdminAction', 'postAdminAction', 'getAdminEditAction', 'postAdminLanguageExportAction'] as $action) {
    $request = (new \Nyholm\Psr7\ServerRequest(str_starts_with($action, 'get') ? 'GET' : 'POST', 'https://example.invalid/'))
        ->withAttribute('user', new \Fisharebest\Webtrees\GuestUser());
    try {
        $module->$action($request);
        throw new RuntimeException('Guest unexpectedly accessed ' . $action);
    } catch (\Fisharebest\Webtrees\Http\Exceptions\HttpException $exception) {
        check($exception instanceof $exceptionClass && $exception->getCode() === 403, 'Incorrect guest response');
    }
}
echo 'Compatibility behaviour passed for ', getenv('WEBTREES_TEST_REF'), PHP_EOL;
