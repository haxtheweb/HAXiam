<?php
/**
 * Where a site's "Log in" link may bring someone back to
 * (haxtheweb/issues#2345): IAM::rememberReturn and IAM::takeReturn.
 *
 * Security (SEC-REDIRECT): only a page of a site on this HAXiam, so a login
 * link can never send someone who just signed in to another host.
 *
 * Run: php testing/loginReturnTest.php
 */
$_SERVER['HTTP_HOST'] = 'test.local';
$_SERVER['REQUEST_URI'] = '/';
$_SESSION = array();
require dirname(__DIR__) . '/system/lib/IAM.php';

$failures = 0;
function check($cond, $label)
{
    global $failures;
    echo ($cond ? 'ok   ' : 'FAIL ') . $label . "\n";
    $failures += $cond ? 0 : 1;
}

foreach (array(
    '/bto108/sites/demo/',
    '/bto108/sites/demo',
    '/bto108/sites/demo/two/child',
    '/a.b-c_1@psu/sites/my-site/%C3%A9t%C3%A9/',
) as $path) {
    IAM::rememberReturn($path);
    check(IAM::takeReturn('ada') === ltrim($path, '/'), "comes back to $path");
    check(IAM::takeReturn('ada') === 'ada', 'and only once');
}
foreach (array(
    '', null, array('/bto108/sites/demo/'), 7,
    'https://evil.example/', '//evil.example/sites/demo/', '/\\evil.example/sites/demo/',
    'bto108/sites/demo/', '/bto108/', '/login.php', '/bto108/system/api/v1/session/logout',
    '/bto108/sites/../../system/', '/bto108/sites/demo/../../x', '/bto108/sites/demo/%2e%2e/x', '/bto108/sites/demo/.%2E/x',
    '/../sites/demo/', '/bto108/sites/demo/?next=https://evil.example', '/bto108/sites/demo/#x', '/bto108/sites/demo//x',
    "/bto108/sites/demo/\r\nSet-Cookie: a=b", "/bto108/sites/demo/\n", '/bto108/sites/demo/' . str_repeat('a', 2000),
) as $path) {
    $_SESSION['HAXIAM_RETURN'] = '/older/sites/one/';
    IAM::rememberReturn($path);
    check(IAM::takeReturn('ada') === 'ada', 'not used: ' . substr((string) json_encode($path), 0, 60));
}

// a site shared with someone opens in their own space, where they can edit it
$made = array();
foreach (array('owner', 'helper') as $name) {
    $name = $name . '_' . getmypid();
    $dir = IAM_ROOT . '/users_sites/' . $name . '/_sites';
    mkdir($dir, 0777, true);
    $made[] = $name;
}
list($owner, $helper) = $made;
mkdir(IAM_ROOT . "/users_sites/$owner/_sites/demo");
symlink(IAM_ROOT . "/users_sites/$owner/_sites/demo", IAM_ROOT . "/users_sites/$helper/_sites/demo");
mkdir(IAM_ROOT . "/users_sites/$owner/_sites/mine");
mkdir(IAM_ROOT . "/users_sites/$helper/_sites/mine");
foreach (array(
    array('demo/two', $helper, "$helper/sites/demo/two", 'a shared site opens in their own space'),
    array('demo/two', $owner, "$owner/sites/demo/two", 'the owner goes to their own'),
    array('mine/two', $helper, "$owner/sites/mine/two", 'another site by the same name is not mistaken for it'),
) as $case) {
    IAM::rememberReturn("/$owner/sites/" . $case[0]);
    check(IAM::takeReturn($case[1]) === $case[2], $case[3]);
}
unlink(IAM_ROOT . "/users_sites/$helper/_sites/demo");
foreach (array("$owner/_sites/demo", "$owner/_sites/mine", "$helper/_sites/mine", "$owner/_sites", "$helper/_sites", $owner, $helper) as $dir) {
    rmdir(IAM_ROOT . '/users_sites/' . $dir);
}

echo $failures === 0 ? "all passed\n" : "$failures failed\n";
exit($failures === 0 ? 0 : 1);
