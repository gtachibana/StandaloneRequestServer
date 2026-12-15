<?php
if (PHP_SAPI === 'cli-server') {
    header('Content-Type: application/json');
    echo match (explode('/', $_SERVER['REQUEST_URI'])[1]) {
        'queue' => '{"requests":[{"singer":"Guest","title":"Song"}]}',
        'valid' => '{"authenticated":true,"username":"Singer"}',
        'invalid' => '{"authenticated":false}',
        'malformed' => '{"authenticated":"false"}',
        default => '{}',
    };
    exit;
}
if (PHP_SAPI !== 'cli') exit;

require 'global.inc';
require 'queue-render.inc';
require 'youtube-search.inc';

function checkResult($condition, $message) {
    if (!$condition) throw new RuntimeException($message);
}

$base = 'http://127.0.0.1:18761/';
for ($i = 0; $i < 100 && @file_get_contents($base) === false; $i++) usleep(20000);
$_SESSION['okj_token'] = 'fixture';
$openkjApiBase = $base . 'valid';
checkResult(okj_user()['authenticated'], 'Valid account');
foreach (['missing', 'malformed'] as $response) {
    $openkjApiBase = $base . $response;
    checkResult(okj_user_refresh()['unreachable'] && okj_token() === 'fixture', 'Keep account on ' . $response);
    ob_start();
    reqFormContent(1, 'Artist', 'Title');
    $modal = ob_get_clean();
    checkResult(str_contains($modal, 'offline') && !str_contains($modal, 'name="singer"'), 'Offline modal');
}
$openkjApiBase = $base . 'invalid';
checkResult(!okj_user_refresh()['authenticated'] && okj_token() === '', 'Explicit sign out');
$first = ['artist'=>'A', 'title'=>'Song'];
$second = ['artist'=>'A', 'title'=>'Another'];
checkResult(okj_unique_songs([$first, ['artist'=>'a', 'title'=>'SONG'], $second]) === [$first, $second], 'Song editions');
checkResult(okj_yt_parse_clock('1:02:03') === 3723, 'YouTube duration');
$openkjApiBase = $base . 'queue';
ob_start();
renderQueueFragment();
$queue = ob_get_clean();
checkResult(str_contains($queue, 'hx-sync="this:abort"'), 'Queue refresh priority');
checkResult(str_contains($queue, '<a href="/account.php">Sign in</a>'), 'Standalone account navigation');
checkResult(!okj_search_ready("\u{e9}\u{e9}") && okj_search_ready("\u{65e5}\u{672c}\u{8a9e}"), 'Character limit');
ob_start();
searchform();
$form = ob_get_clean();
checkResult(str_contains($form, 'hx-swap="outerHTML"'), 'Replace the results wrapper');
echo "Regression checks passed\n";
