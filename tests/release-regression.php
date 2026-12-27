<?php
declare(strict_types=1);
require getenv('RUNNER_TEMP') . '/webtrees-release/webtrees/vendor/autoload.php';
$module = require dirname(__DIR__) . '/module.php';
function must(bool $condition, string $message): void {
    if (!$condition) { throw new RuntimeException($message); }
}
$replace = new ReflectionMethod($module, 'replaceWelcomeTokens');
must($replace->invoke($module, 'Hi {first_name}, welcome to {tree}.', ['{first_name}' => 'Test', '{tree}' => 'Example']) === 'Hi Test, welcome to Example.', 'Welcome placeholders');
$source = file_get_contents(dirname(__DIR__) . '/PottsMemberHelp.php');
$start = strpos($source, 'public function postAdminWelcomeSendAction(');
$end = strpos($source, 'public function postAdminWelcomeMarkAction(', $start + 1);
must($start !== false && $end !== false, 'Locate welcome action');
$action = substr($source, $start, $end - $start);
$send = strpos($action, 'if ($this->sendWelcomeEmail($tree, $user))');
$approve = strpos($action, "\$user->setPreference(UserInterface::PREF_IS_ACCOUNT_APPROVED, '1')");
$verify = strpos($action, "\$user->setPreference(UserInterface::PREF_IS_EMAIL_VERIFIED, '1')");
$failed = strpos($action, 'The welcome email could not be sent.');
must($send !== false && $approve !== false && $verify !== false && $failed !== false && $send < $approve && $send < $verify && $approve < $failed, 'Approval writes are in successful-send path');
must(str_contains($action, '$this->assertAdmin()') && str_contains($action, 'Auth::isMember($tree, $user)'), 'Admin and membership checks remain');
echo "Welcome token test and send-before-approval source guard passed; no real emails sent\n";
