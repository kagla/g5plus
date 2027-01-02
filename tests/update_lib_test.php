<?php
// 실행: php tests/update_lib_test.php
// 버전 업데이트의 배포본 정보 확인, 경로 검사, 파일 비교, 설정값 옮기기, 차이 보기를 DB 없이 검사한다.
if (PHP_SAPI !== 'cli') exit(1);
define('_GNUBOARD_', true);
define('G5_PRO_VER', '1.0.0');
require dirname(__DIR__) . '/lib/update.lib.php';

$checks = 0;
function check($ok, $name)
{
    if (!$ok) throw new Exception('FAIL ' . $name);
    echo 'PASS ' . $name . "\n";
    $GLOBALS['checks']++;
}
function message($call)
{
    try { $call(); } catch (Exception $e) { return $e->getMessage(); }
    return '';
}
function item($body, $mode = '')
{
    $item = array('sha256' => hash('sha256', $body), 'size' => strlen($body));
    if (strpos($body, "\0") === false) $item['sha256_lf'] = hash('sha256', str_replace("\r\n", "\n", $body));
    if ($mode) $item['mode'] = $mode;
    return $item;
}

// 1. 배포본 정보
$hash = str_repeat('a', 64);
$release = array(
    'format' => 2, 'product' => 'g5pro', 'version' => '1.2.0', 'tag' => 'g5pro-v1.2.0', 'released_at' => '2027-01-20T10:00:00+09:00', 'gnuboard_version' => '5.6.72',
    'requires' => array('php' => '7.0.0', 'mysql' => '5.5.0', 'extensions' => array('gd'), 'update_from' => '1.0.0'),
    'package' => array('name' => 'g5pro-1.2.0.zip', 'size' => 10, 'sha256' => $hash), 'files' => array('name' => 'files.json', 'size' => 10, 'sha256' => $hash),
    'migrations' => array(), 'server_settings' => array(), 'notices' => array(),
    'history' => array(
        array('version' => '1.2.0', 'released_at' => '2027-01-20T10:00:00+09:00', 'security' => true, 'withdrawn' => false, 'summary' => array('가')),
        array('version' => '1.1.0', 'released_at' => '2027-01-10T10:00:00+09:00', 'security' => false, 'withdrawn' => true, 'summary' => array('나')),
        array('version' => '1.0.0', 'released_at' => '2027-01-02T10:00:00+09:00', 'security' => false, 'withdrawn' => false, 'summary' => array('다'))
    )
);
$read = function ($change = array()) use ($release) {
    return g5_update_read_release(json_encode(array_replace_recursive($release, $change)));
};
check($read()['version'] === '1.2.0', '맞는 정보는 받아들인다');
check(message(function () { g5_update_read_release('<html>'); }) === '버전 정보를 읽지 못했습니다.', 'JSON이 아니면 거부한다');
check(strpos(message(function () use ($read) { $read(array('test' => true)); }), '시험용') === 0, 'GitHub에서 받은 시험용 배포본은 거부한다');
check(strpos(message(function () use ($read) { $read(array('format' => 3)); }), '새 형식') !== false, '모르는 형식이면 멈춘다');
check(g5_update_tag('0.15.2') === 'responsive-v0.15.2' && g5_update_tag('0.9.0') === 'responsive-v0.9.0', '0.15.2까지는 옛 태그');
check(g5_update_tag('0.16.0') === 'g5pro-v0.16.0' && g5_update_tag('1.0.0') === 'g5pro-v1.0.0', '0.16.0부터는 g5pro 태그');
foreach (array(array('product' => 'x'), array('tag' => 'v1.2.0'), array('tag' => 'responsive-v1.2.0'), array('product' => 'gnuboard5-responsive'), array('version' => '1.2'), array('package' => array('name' => '../a.zip')), array('files' => array('name' => 'x.json')), array('history' => array(array('version' => '1.2.1')))) as $bad) {
    check(message(function () use ($read, $bad) { $read($bad); }) === '버전 정보의 형식이 맞지 않습니다.', '잘못된 정보 거부 ' . json_encode($bad));
}
check(array_keys(g5_update_newer($read())) === array('1.2.0'), '지금보다 높고 취소되지 않은 버전만 고른다');

// 2. 경로와 파일 목록
foreach (array('a.php', 'theme/basic/head.php', 'release/info.json', 'data.php') as $path) check(g5_update_is_path($path), '쓸 수 있는 경로 ' . $path);
foreach (array('', '/a', '../a', 'a/../b', 'a/./b', 'a//b', 'a\\b', 'c:/a', "a\nb", 'data/x', 'theme/cafe/a.php', 'release/files.json') as $path) check(!g5_update_is_path($path), '거부하는 경로 ' . json_encode($path));
check(message(function () { g5_update_read_files(json_encode(array('format' => 1, 'version' => '1.0.0', 'files' => array('../a' => item('a')))), '1.0.0'); }) !== '', '목록에 나쁜 경로가 있으면 거부한다');
check(message(function () { g5_update_read_files(json_encode(array('format' => 1, 'version' => '1.0.1', 'files' => array('a' => item('a')))), '1.0.0'); }) !== '', '목록의 버전이 다르면 거부한다');
foreach (array('http://github.com/a', 'https://example.com/a', 'https://github.com.example.com/a', 'https://github.com:8443/a', 'https://a@github.com/a', 'file:///etc/passwd') as $url) {
    check(strpos(message(function () use ($url) { g5_update_download($url, 10, 1); }), '허용하지 않은') === 0, '접속하지 않는 주소 ' . $url);
}

// 3. 파일 비교. 문서의 표를 한 줄씩 확인한다.
$root = sys_get_temp_dir() . '/g5-update-' . bin2hex(random_bytes(6));
mkdir($root);
$case = array( // 이름 => array(원본, 지금, 새것, 결과)
    'same' => array('a', 'a', 'a', ''), 'replace' => array('a', 'a', 'b', 'replace'), 'keep' => array('a', 'x', 'a', 'keep'), 'choose' => array('a', 'x', 'b', 'choose'),
    'already' => array('a', 'b', 'b', ''), 'delete' => array('a', 'a', null, 'delete'), 'gone_changed' => array('a', 'x', null, 'choose'), 'missing' => array('a', null, 'a', 'missing'),
    'add_back' => array('a', null, 'b', 'add'), 'gone_both' => array('a', null, null, ''), 'new' => array(null, null, 'b', 'add'), 'new_clash' => array(null, 'x', 'b', 'choose'), 'new_same' => array(null, 'b', 'b', ''),
    'crlf' => array("a\nb\n", "a\r\nb\r\n", "a\nc\n", 'replace'), 'crlf_keep' => array("a\nb\n", "a\r\nb\r\n", "a\nb\n", ''), 'binary' => array("a\0\n", "a\0\r\n", "b\0", 'choose'),
    'install/a' => array('a', null, 'b', '')
);
$old = $new = array();
foreach ($case as $path => $row) {
    if ($row[0] !== null) $old[$path] = item($row[0]);
    if ($row[2] !== null) $new[$path] = item($row[2]);
    if ($row[1] !== null) file_put_contents($root . '/' . $path, $row[1]);
}
file_put_contents($root . '/mine_only', 'x');
$old['mode'] = item('a');
$new['mode'] = item('a', '0755');
file_put_contents($root . '/mode', 'a');
$case['mode'] = array('', '', '', 'replace');
$plan = g5_update_plan($root, $old, $new);
foreach ($case as $path => $row) {
    $got = '';
    foreach ($plan as $do => $paths) if (in_array($path, $paths, true)) $got .= $do;
    check($got === $row[3], '파일 비교 ' . $path . ' → ' . ($row[3] ? $row[3] : '그대로'));
}
check(strpos(json_encode($plan), 'mine_only') === false, '직접 넣은 파일은 건드리지 않는다');
$parts_old = array('theme/basic/parts/a' => item('a'), 'theme/basic/parts/b' => item('a'), 'theme/basic/biz/a' => item('a'));
$parts_new = array('theme/basic/parts/a' => item('b'), 'theme/basic/parts/b' => item('a'), 'theme/basic/parts/c' => item('a'), 'theme/basic/biz/a' => item('b'));
check(!array_filter(g5_update_plan($root, $parts_old, $parts_new)), '폴더째 지운 공통 부품은 다시 만들지 않는다');
check(count(g5_update_plan($root, array(), $parts_new)['add']) === 4, '전에 없던 공통 부품은 새로 만든다');
mkdir($root . '/theme/basic/parts', 0777, true);
$parts_plan = g5_update_plan($root, $parts_old, $parts_new);
check($parts_plan['add'] === array('theme/basic/parts/a', 'theme/basic/parts/c') && $parts_plan['missing'] === array('theme/basic/parts/b'), '폴더가 남아 있으면 바뀐 파일을 올리고 지운 폴더만 건너뛴다');
mkdir($root . '/install');
check(in_array('install/a', g5_update_plan($root, $old, $new)['add'], true), 'install 폴더가 있으면 함께 올린다');
file_put_contents($root . '/common.php', '');
mkdir($root . '/release');
$before = scandir($root);
check(g5_update_write_problem($root, $plan) === '' && scandir($root) === $before, '쓰기 시험은 파일을 남기지 않는다');
chmod($root . '/replace', 0444);
check(strpos(g5_update_write_problem($root, $plan), 'replace') === 0 || (function_exists('posix_geteuid') && posix_geteuid() === 0), '쓸 수 없는 파일을 찾는다');
chmod($root . '/replace', 0644);
foreach (array_diff(scandir($root), array('.', '..')) as $name) is_dir($root . '/' . $name) ? rmdir($root . '/' . $name) : unlink($root . '/' . $name);
rmdir($root);

// 4. 설정값
$o = "<?php\n// 주소\ndefine('A', '');\ndefine('B', 10);\ndefine('C', true); // 설명\ndefine('D', A.'/x');\n";
$n = "<?php\n// 새 주소\ndefine('A', '');\ndefine('E', 1);\ndefine('B', 20);\ndefine('C', true); // 설명\ndefine('D', A.'/y');\n";
$move = function ($mine) use ($o, $n) { return g5_update_move_config($o, $mine, $n); };
$moved = $move(str_replace("'A', ''", "'A', 'https://a.example'", str_replace("\n", "\r\n", $o)));
check($moved['values'] === array('A' => "'https://a.example'") && $moved['code'] === str_replace("'A', ''", "'A', 'https://a.example'", $n), '글자 값만 새 파일로 옮긴다');
check($move(str_replace(array('10', 'true'), array('-5', 'false'), $o))['values'] === array('B' => '-5', 'C' => 'false'), '숫자와 true, false 를 옮긴다');
check($move($o . "define('X', 1);\n") === null, '새로 넣은 상수가 있으면 옮기지 않는다');
check($move(str_replace("A.'/x'", "A.'/z'", $o)) === null, '계산식을 고쳤으면 옮기지 않는다');
check($move(str_replace("''", "getenv('A')", $o)) === null, '값을 함수로 바꿨으면 옮기지 않는다');
check($move(str_replace('// 주소', '// 메모', $o)) === null, 'define 밖을 고쳤으면 옮기지 않는다');
check(g5_update_move_config($o, str_replace('10', '30', $o), str_replace("define('B', 20);\n", '', $n)) === null, '새 버전에서 없어진 상수면 옮기지 않는다');
foreach (array('config.php', 'shop.config.php') as $name) {
    $code = file_get_contents(dirname(__DIR__) . '/' . $name);
    $parsed = g5_update_defines($code);
    $joined = '';
    foreach ($parsed['parts'] as $i => $part) $joined .= $part . (isset($parsed['values'][$i]) ? $parsed['values'][$i]['value'] : '');
    check(count($parsed['values']) > 0 && $joined === str_replace("\r\n", "\n", $code), $name . ' 을 나눴다 합쳐도 그대로다');
}

// 5. 차이. 결과대로 고치면 뒤의 글이 되는지 무작위로 확인한다.
mt_srand(7);
for ($i = 0; $i < 400; $i++) {
    $a = $b = array();
    for ($j = mt_rand(0, 25); $j > 0; $j--) $a[] = (string) mt_rand(0, 5);
    foreach ($a as $line) {
        $r = mt_rand(0, 9);
        if ($r > 1) $b[] = $line;
        if ($r === 0 || $r === 9) $b[] = (string) mt_rand(0, 5);
    }
    $rows = g5_update_diff(implode("\n", $a), implode("\r\n", $b));
    $left = explode("\n", implode("\n", $a));
    $want = explode("\n", implode("\n", $b));
    $plus = array();
    $ok = true;
    foreach ($rows as $row) {
        if ($row[0] === '-') { $ok = $ok && $left[$row[1] - 1] === $row[2]; unset($left[$row[1] - 1]); }
        if ($row[0] === '+') $plus[$row[1] - 1] = $row[2];
        if ($row[0] === ' ') $ok = $ok && $want[$row[1] - 1] === $row[2];
    }
    $made = array_values($left);
    foreach ($plus as $at => $line) array_splice($made, $at, 0, array($line));
    if (!$ok || $made !== $want) throw new Exception('FAIL 차이 ' . json_encode(array($a, $b, $rows)));
}
check(true, '차이 400개가 모두 맞다');
check(g5_update_diff("a\nb", "a\r\nb") === array(), '줄바꿈만 다르면 차이가 없다');
$many = implode("\n", range(1, 2000));
check(g5_update_diff($many, implode("\n", range(5001, 7000))) === null, '너무 많이 바뀌면 보여주지 않는다');
echo $checks . "개 통과\n";
