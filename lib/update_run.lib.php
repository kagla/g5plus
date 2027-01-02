<?php
if (!defined('_GNUBOARD_')) exit;

/**
 * 버전 업데이트: 내려받기, 백업, 파일 교체, 되돌리기.
 * 바로 전 버전으로 되돌리기도 같은 단계를 쓴다. 배포본 대신 업데이트할 때 만든 백업에서 파일을 꺼낸다.
 * 파일을 바꾸는 동안에는 옛 파일과 새 파일이 섞이므로 lib/update.lib.php 말고 다른 파일의 함수를 부르지 않는다.
 * 한 번의 요청은 G5_UPDATE_SECONDS 만 일하고 상태를 저장한 뒤 끝낸다. 설계는 docs/update-design.md 에 있다.
 */
require_once __DIR__ . '/update.lib.php';

define('G5_UPDATE_SECONDS', 8);
define('G5_UPDATE_KEY_HOURS', 2);
define('G5_UPDATE_REVERTS', 2); // 되돌릴 수 있는 업데이트의 수
define('G5_UPDATE_COOKIE', 'g5_update_key');

// common.php 를 읽지 않은 요청에서도 인증서를 확인한다.
if (!function_exists('g5_curl_tls_verify')) {
    function g5_curl_tls_verify($ch)
    {
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        if (defined('G5_TLS_CA_FILE') && is_file(G5_TLS_CA_FILE)) curl_setopt($ch, CURLOPT_CAINFO, G5_TLS_CA_FILE);
        return $ch;
    }
}

// 업데이트 화면이 스스로를 바꾸는 파일. 중간에 멈춘 사이트가 새 버전으로 보이지 않도록 이 차례로 마지막에 바꾼다.
function g5_update_last_files()
{
    return array('adm/update.php', 'lib/update.lib.php', 'lib/update_run.lib.php', 'adm/update_migrate.php', 'adm/update_run.php', 'version.php', 'release/files.json');
}

/* ------------------------------------------------------------------ 상태 */

// 첫 줄에서 실행이 끝나는 PHP 파일로 저장해, 주소로 열어도 내용이 나오지 않는다.
function g5_update_run_load($name = 'state.php')
{
    $file = G5_DATA_PATH . '/update/' . $name;
    $body = is_file($file) ? (string) @file_get_contents($file) : '';
    $at = strpos($body, "\n");
    $state = $at === false ? null : json_decode(substr($body, $at + 1), true);
    return is_array($state) && isset($state['format'], $state['step']) && $state['format'] === 1 ? $state : null;
}

function g5_update_run_save($state, $name = 'state.php')
{
    g5_update_save($name, "<?php exit; ?>\n" . json_encode($state, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
}

// 두 요청이 함께 파일을 바꾸지 않게 한다. 다른 요청이 일하고 있으면 null
function g5_update_lock()
{
    $handle = @fopen(g5_update_path() . '/lock', 'c');
    if (!$handle || !flock($handle, LOCK_EX | LOCK_NB)) return null;
    return $handle;
}

function g5_update_log($state, $result)
{
    $file = g5_update_path() . '/log.php';
    $line = json_encode(array('time' => date('c'), 'admin' => $state['admin'], 'from' => $state['from'], 'to' => $state['to'], 'result' => $result, 'kept' => $state['kept'], 'error' => $state['error']), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    @file_put_contents($file, (is_file($file) ? '' : "<?php exit; ?>\n") . $line . "\n", FILE_APPEND | LOCK_EX);
}

/* ------------------------------------------------------------------ 임시 키 */

// 이번 업데이트에만 쓰는 임시 키를 쿠키로 준다. 서버에는 지문만 남긴다.
function g5_update_new_key(&$state)
{
    $key = bin2hex(random_bytes(32));
    $state['key_hash'] = hash('sha256', $key);
    $state['key_at'] = time();
    $https = (!empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off') || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
    header('Set-Cookie: ' . G5_UPDATE_COOKIE . '=' . $key . '; Path=' . $state['base'] . '; HttpOnly; SameSite=Strict' . ($https ? '; Secure' : ''), false);
    return $key;
}

function g5_update_key_ok($state)
{
    $key = isset($_COOKIE[G5_UPDATE_COOKIE]) && is_string($_COOKIE[G5_UPDATE_COOKIE]) ? $_COOKIE[G5_UPDATE_COOKIE] : '';
    return $key !== '' && !empty($state['key_hash']) && hash_equals($state['key_hash'], hash('sha256', $key)) && $state['key_at'] + G5_UPDATE_KEY_HOURS * 3600 > time();
}

// 다른 사이트가 보낸 요청이 아닌지 확인할 값
function g5_update_form_token($key)
{
    return hash_hmac('sha256', 'g5-update-form', $key);
}

function g5_update_post_ok($state)
{
    return isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST' && g5_update_key_ok($state)
        && isset($_POST['token']) && is_string($_POST['token']) && hash_equals(g5_update_form_token($_COOKIE[G5_UPDATE_COOKIE]), $_POST['token']);
}

/* ------------------------------------------------------------------ 시작 */

/**
 * 확인 화면의 결과와 관리자가 고른 것으로 할 일을 정해 상태를 만든다. 사이트 파일은 아직 바꾸지 않는다.
 * $choices 는 경로 => 'new' 또는 'mine'
 */
function g5_update_run_begin($review, $choices, $release_json, $pending, $info)
{
    $plan = $review['plan'];
    $actions = array();
    $kept = $plan['keep'];
    foreach (array('replace', 'add', 'delete') as $do) {
        foreach ($plan[$do] as $path) $actions[$path] = array('path' => $path, 'do' => $do);
    }
    foreach ($plan['choose'] as $path) {
        $choice = isset($choices[$path]) ? $choices[$path] : '';
        if ($choice === 'mine') {
            $kept[] = $path;
        } elseif ($choice !== 'new') {
            throw new Exception($path . ' 파일을 어떻게 할지 골라 주세요.');
        } else {
            $actions[$path] = array('path' => $path, 'do' => isset($review['new'][$path]) ? 'replace' : 'delete');
            if (isset($review['configs'][$path])) $actions[$path]['values'] = $review['configs'][$path];
        }
    }
    $actions['release/files.json'] = array('path' => 'release/files.json', 'do' => 'replace');

    list($actions, $dirs) = g5_update_run_actions($actions);

    $unsafe = array();
    $old_code_ok = array();
    foreach ($review['release']['migrations'] as $row) $old_code_ok[$row['id']] = !empty($row['old_code_ok']);
    foreach ($pending as $id) if (empty($old_code_ok[$id])) $unsafe[] = $id;

    g5_update_save('run-release.json', $release_json);
    return array(
        'to' => $review['version'], 'source' => g5_update_source(), 'release_sha256' => hash('sha256', $release_json),
        'actions' => $actions, 'kept' => $kept, 'dirs' => $dirs, 'pending' => array_values($pending), 'unsafe' => $unsafe
    ) + g5_update_run_state($info);
}

// 업데이트와 되돌리기가 함께 쓰는 처음 상태
function g5_update_run_state($info)
{
    return array(
        'format' => 1, 'id' => date('Ymd-His') . '-' . bin2hex(random_bytes(4)), 'from' => G5_PRO_VER, 'to' => '', 'step' => 'download', 'started_at' => date('c'),
        'admin' => $info['admin'], 'base' => $info['base'], 'theme' => $info['theme'], 'color' => $info['color'], 'source' => '', 'recover_hash' => $info['recover_hash'], 'key_hash' => '', 'key_at' => 0, 'tries' => 0, 'stalls' => 0, 'locked_until' => 0,
        'release_sha256' => '', 'package' => 'package-' . bin2hex(random_bytes(16)) . '.zip', 'backup' => 'backup-' . bin2hex(random_bytes(16)) . '.zip',
        'actions' => array(), 'pos' => 0, 'kept' => array(), 'dirs' => array(), 'tz' => date_default_timezone_get(), 'pending' => array(), 'unsafe' => array(),
        'touched' => false, 'migrate_started' => false, 'retry' => '', 'error' => ''
    );
}

// 할 일마다 지금 파일의 지문을 적고 차례를 정한다. 새로 만들 폴더도 돌려준다.
function g5_update_run_actions($actions)
{
    $dirs = array();
    foreach ($actions as $path => &$action) {
        $file = G5_PATH . '/' . $path;
        if ($action['do'] === 'add') {
            if (file_exists($file)) throw new Exception($path . ' 파일이 방금 생겼습니다. 다시 확인해 주세요.');
            for ($d = dirname($path); $d !== '.' && !is_dir(G5_PATH . '/' . $d); $d = dirname($d)) $dirs[$d] = strlen($d);
            continue;
        }
        $action['before'] = is_file($file) ? hash_file('sha256', $file) : false;
        if ($action['before'] === false) throw new Exception($path . ' 파일을 읽지 못했습니다.');
    }
    unset($action);
    arsort($dirs); // 되돌릴 때 안쪽 폴더부터 지운다.

    // 화면이 스스로를 바꾸는 파일은 정해 둔 차례로 맨 뒤에 둔다.
    $last = array_flip(g5_update_last_files());
    uksort($actions, function ($a, $b) use ($last) {
        $x = isset($last[$a]) ? $last[$a] + 1 : 0;
        $y = isset($last[$b]) ? $last[$b] + 1 : 0;
        return $x === $y ? strcmp($a, $b) : $x - $y;
    });

    return array(array_values($actions), array_keys($dirs));
}

/* ------------------------------------------------------------------ 이전 버전으로 되돌리기 */

// 되돌릴 수 있는 업데이트의 기록. 새것이 먼저이고 G5_UPDATE_REVERTS 개까지 남는다.
function g5_update_previous_list()
{
    $saved = g5_update_run_load('previous.php');
    return $saved && isset($saved['list']) && is_array($saved['list']) ? $saved['list'] : array();
}

// 끝난 업데이트를 기록에 더하거나, 되돌린 업데이트를 기록에서 뺀다. 남은 기록을 돌려준다.
function g5_update_previous_save($state)
{
    $list = array();
    $revert = !empty($state['revert']);
    if (!$revert) {
        $item = array('ended_at' => date('c'));
        foreach (array('from', 'to', 'backup', 'actions', 'dirs', 'pending') as $name) $item[$name] = $state[$name];
        $list[] = $item;
    }
    // 지금 버전에서 이어지는 기록만 남긴다. DB가 바뀐 업데이트보다 앞의 기록은 쓸 수 없다.
    $at = $revert ? $state['to'] : ($state['pending'] ? '' : $state['from']);
    foreach (g5_update_previous_list() as $item) {
        if ($at === '' || count($list) >= G5_UPDATE_REVERTS || $item['to'] !== $at) continue;
        $list[] = $item;
        $at = $item['pending'] ? '' : $item['from'];
    }
    if ($list) g5_update_run_save(array('format' => 1, 'step' => 'previous', 'list' => $list), 'previous.php');
    else @unlink(G5_DATA_PATH . '/update/previous.php');
    return $list;
}

/**
 * 바로 전 버전의 정보. 지금 버전으로 올린 업데이트의 기록이 없으면 null
 * problem 은 되돌릴 수 없는 이유: db(DB도 바뀜), backup(백업 파일이 없음)
 */
function g5_update_previous()
{
    $previous = null;
    foreach (g5_update_previous_list() as $item) {
        if ($item['to'] === G5_PRO_VER && $item['from'] !== $item['to']) {
            $previous = $item;
            break;
        }
    }
    if (!$previous) return null;
    $previous['problem'] = $previous['pending'] ? 'db' : (is_file(G5_DATA_PATH . '/update/' . basename($previous['backup'])) ? '' : 'backup');
    return $previous;
}

/**
 * 업데이트가 한 일을 거꾸로 한 계획. 업데이트한 뒤에 고친 파일은 choose 에 둔다.
 * after 는 경로 => 되돌린 뒤의 지문. 지울 파일은 들어 있지 않다.
 */
function g5_update_revert_plan($previous)
{
    $plan = array('replace' => array(), 'add' => array(), 'delete' => array(), 'choose' => array(), 'keep' => array(), 'missing' => array(), 'after' => array());
    $no_install = !is_dir(G5_PATH . '/install');
    // 업데이트가 지운 폴더(delete)는 사용자가 지운 것이 아니므로 되돌린다.
    $had = array();
    foreach ($previous['actions'] as $action) if ($action['do'] !== 'delete') $had[] = $action['path'];
    $removed = g5_update_removed_parts(G5_PATH, $had);
    foreach ($previous['actions'] as $action) {
        $path = $action['path'];
        if ($no_install && strpos($path, 'install/') === 0) continue; // 설치 뒤 지운 폴더는 다시 만들지 않는다.
        if (g5_update_is_in($path, $removed)) continue;
        $was = $action['do'] === 'add' ? '' : $action['before'];
        $updated = $action['do'] === 'delete' ? '' : $action['after'];
        $now = file_exists(G5_PATH . '/' . $path) ? g5_update_hash_now($path) : null;
        if ($now === null ? $was === '' : $now === $was) continue; // 이미 이전 모습이다.
        if ($was !== '') $plan['after'][$path] = $was;
        // 버전 번호와 파일 목록은 서로 맞아야 하므로 묻지 않고 되돌린다.
        if ($now === null) $plan['add'][] = $path;
        elseif ($now !== $updated && !in_array($path, array('version.php', 'release/files.json'), true)) $plan['choose'][] = $path;
        else $plan[$was === '' ? 'delete' : 'replace'][] = $path;
    }
    return $plan;
}

// 되돌리기 전에 서버를 확인한다. 할 수 없는 이유의 목록이며, 비어 있으면 할 수 있다.
function g5_update_revert_problems($previous, $plan)
{
    if (file_exists(G5_PATH . '/.git')) return array('Git으로 설치한 사이트입니다. 이 화면 대신 Git으로 되돌려 주세요.');
    if (!extension_loaded('zip')) return array('PHP 확장 zip이 꺼져 있습니다. 호스팅 업체에 켜 달라고 요청해 주세요.');
    $problems = array();
    $problem = g5_update_write_problem(G5_PATH, $plan);
    if ($problem !== '') $problems[] = '사이트의 PHP가 파일을 바꿀 수 없습니다. ' . $problem;
    $size = (int) @filesize(G5_DATA_PATH . '/update/' . basename($previous['backup']));
    foreach (array('replace', 'delete', 'choose') as $do) {
        foreach ($plan[$do] as $path) $size += (int) @filesize(G5_PATH . '/' . $path);
    }
    $free = function_exists('disk_free_space') ? @disk_free_space(G5_DATA_PATH) : false;
    if (is_numeric($free) && $free < $size * 3) $problems[] = '서버의 남은 용량이 부족합니다. ' . ceil($size * 3 / 1048576) . 'MB 이상 필요합니다.';
    return $problems;
}

// 업데이트할 때 만든 백업에서 이전 파일을 꺼낸다. 적어 둔 지문과 다르면 쓰지 않는다.
function g5_update_revert_body($zip, $path, $hash)
{
    $body = $zip->getFromName($path);
    if ($body === false || hash('sha256', $body) !== $hash) throw new Exception('백업에서 파일을 꺼내지 못했습니다: ' . $path);
    return $body;
}

// 되돌리기의 상태를 만든다. 사이트 파일은 아직 바꾸지 않는다. $choices 는 경로 => 'new'(되돌림) 또는 'mine'
function g5_update_revert_begin($previous, $plan, $choices, $info)
{
    $actions = array();
    $kept = array();
    foreach (array('replace', 'add', 'delete') as $do) {
        foreach ($plan[$do] as $path) $actions[$path] = array('path' => $path, 'do' => $do);
    }
    foreach ($plan['choose'] as $path) {
        $choice = isset($choices[$path]) ? $choices[$path] : '';
        if ($choice === 'mine') $kept[] = $path;
        elseif ($choice !== 'new') throw new Exception($path . ' 파일을 어떻게 할지 골라 주세요.');
        else $actions[$path] = array('path' => $path, 'do' => isset($plan['after'][$path]) ? 'replace' : 'delete');
    }
    if (!isset($actions['version.php'])) throw new Exception('이전 버전의 기록이 지금 사이트와 맞지 않습니다.');
    foreach ($actions as $path => &$action) if ($action['do'] !== 'delete') $action['after'] = $plan['after'][$path];
    unset($action);
    list($actions, $dirs) = g5_update_run_actions($actions);
    return array(
        'to' => $previous['from'], 'actions' => $actions, 'kept' => $kept, 'dirs' => $dirs,
        'revert' => array('backup' => basename($previous['backup']), 'dirs' => $previous['dirs'])
    ) + g5_update_run_state($info);
}

// 백업을 복사해 두고, 되돌릴 파일을 모두 꺼낼 수 있는지 확인한다. 실패해도 원래 백업은 남는다.
function g5_update_step_revert(&$state)
{
    $dir = G5_DATA_PATH . '/update/';
    if (!@copy($dir . $state['revert']['backup'], $dir . $state['package'])) throw new Exception('업데이트할 때 만든 백업을 읽지 못했습니다. 남은 용량을 확인해 주세요.');
    $zip = g5_update_open_zip($state['package']);
    foreach ($state['actions'] as $action) if ($action['do'] !== 'delete') g5_update_revert_body($zip, $action['path'], $action['after']);
    $zip->close();
    $state['pos'] = 0;
    $state['step'] = 'backup';
}

/* ------------------------------------------------------------------ 배포본 */

// 진행에 쓸 배포본 정보. 시작할 때 적어 둔 지문과 같은지 요청마다 다시 확인한다.
function g5_update_run_release($state)
{
    $json = (string) @file_get_contents(G5_DATA_PATH . '/update/run-release.json');
    if (hash('sha256', $json) !== $state['release_sha256']) throw new Exception('배포본 정보가 도중에 바뀌었습니다.');
    return g5_update_read_release($json);
}

function g5_update_run_new_files($release)
{
    $file = G5_DATA_PATH . '/update/files-' . $release['files']['sha256'] . '.json';
    $json = (string) @file_get_contents($file);
    if (hash('sha256', $json) !== $release['files']['sha256']) throw new Exception('새 버전의 파일 목록이 도중에 바뀌었습니다.');
    return array($json, g5_update_read_files($json, $release['version']));
}

function g5_update_open_zip($name)
{
    $zip = new ZipArchive();
    if ($zip->open(G5_DATA_PATH . '/update/' . $name) !== true) throw new Exception('압축 파일을 열지 못했습니다.');
    return $zip;
}

// 새로 쓸 내용. 지문이 files.json 과 다르면 쓰지 않는다. 설정값을 옮기는 파일은 확인한 새 파일에 값만 바꾼다.
function g5_update_new_body($action, $zip, $files, $files_json)
{
    if ($action['path'] === 'release/files.json') return $files_json;
    $body = $zip->getFromName($action['path']);
    if ($body === false || !isset($files[$action['path']]) || hash('sha256', $body) !== $files[$action['path']]['sha256']) {
        throw new Exception('배포본 안의 파일이 목록과 다릅니다: ' . $action['path']);
    }
    if (isset($action['values'])) {
        $crlf = strpos($body, "\r\n") !== false;
        $body = g5_update_apply_values($body, $action['values']);
        if ($body === null) throw new Exception('설정값을 새 파일로 옮기지 못했습니다: ' . $action['path']);
        if ($crlf) $body = str_replace("\n", "\r\n", $body);
    }
    return $body;
}

/* ------------------------------------------------------------------ 파일 쓰기 */

function g5_update_forget($file)
{
    clearstatcache(true, $file);
    if (function_exists('opcache_invalidate')) @opcache_invalidate($file, true);
}

/**
 * 같은 폴더에 임시 이름으로 쓰고 다시 읽어 확인한 뒤 이름을 바꾼다. 반쯤 쓰인 파일이 실행되지 않는다.
 * 권한은 바꾸기 전 파일과 같게, 새 파일이면 common.php 와 같게 한다.
 */
function g5_update_put_file($path, $body, $executable = false)
{
    $file = G5_PATH . '/' . $path;
    $dir = dirname($file);
    if (!is_dir($dir)) {
        $mode = @fileperms(G5_PATH . '/lib') & 0777;
        $make = array();
        for ($d = $dir; !is_dir($d); $d = dirname($d)) array_unshift($make, $d);
        foreach ($make as $d) {
            if (!@mkdir($d) && !is_dir($d)) throw new Exception('폴더를 만들지 못했습니다: ' . $path);
            @chmod($d, $mode);
        }
    }
    $mode = @fileperms(is_file($file) ? $file : G5_PATH . '/common.php') & 0777;
    if ($executable) $mode |= 0100 | ($mode & 0040 ? 0010 : 0) | ($mode & 0004 ? 0001 : 0);

    $temp = $dir . '/.g5-update-' . bin2hex(random_bytes(8)) . '.tmp';
    $ok = @file_put_contents($temp, $body) === strlen($body) && hash_file('sha256', $temp) === hash('sha256', $body) && @chmod($temp, $mode);
    if ($ok && !@rename($temp, $file)) {
        // 윈도에서는 실행 중인 파일을 이름 바꾸기로 바꿀 수 없어 내용을 바로 쓴다.
        $ok = DIRECTORY_SEPARATOR === '\\' && @file_put_contents($file, $body) === strlen($body);
    }
    if (is_file($temp)) @unlink($temp);
    if (!$ok) throw new Exception('파일을 바꾸지 못했습니다: ' . $path . ' (남은 용량과 권한을 확인해 주세요)');
    g5_update_forget($file);
}

function g5_update_delete_file($path)
{
    $file = G5_PATH . '/' . $path;
    if (file_exists($file) && !@unlink($file)) throw new Exception('파일을 지우지 못했습니다: ' . $path);
    g5_update_forget($file);
}

function g5_update_hash_now($path)
{
    $file = G5_PATH . '/' . $path;
    clearstatcache(true, $file);
    return is_file($file) ? (string) @hash_file('sha256', $file) : '';
}

/* ------------------------------------------------------------------ 점검 화면 */

// $key_hash 를 주면 그 임시 키를 가진 관리자의 요청만 통과시킨다. common.php 맨 앞에서 읽는다.
function g5_update_maintenance_on($state, $key_hash)
{
    $code = "<?php\n"
        . "// 버전 업데이트 중에만 있는 파일이다. 업데이트가 끝나면 저절로 없어진다.\n"
        . "\$g5_update_allow = '" . $key_hash . "';\n"
        . "if (\$g5_update_allow === '' || !isset(\$_COOKIE['" . G5_UPDATE_COOKIE . "']) || !is_string(\$_COOKIE['" . G5_UPDATE_COOKIE . "']) || !hash_equals(\$g5_update_allow, hash('sha256', \$_COOKIE['" . G5_UPDATE_COOKIE . "']))) {\n"
        . "    header('HTTP/1.1 503 Service Unavailable');\n"
        . "    header('Retry-After: 120');\n"
        . "    header('Cache-Control: no-store');\n"
        . "    header('Content-Type: text/html; charset=utf-8');\n"
        . "    echo '<!doctype html><html lang=\"ko\"><meta charset=\"utf-8\"><meta name=\"viewport\" content=\"width=device-width\"><meta name=\"color-scheme\" content=\"light dark\"><title>점검 중</title><body style=\"display:grid;place-items:center;min-height:90vh;margin:0;padding:0 24px;font:16px/1.7 sans-serif;text-align:center;word-break:keep-all\"><div><h1 style=\"font-size:22px\">잠시 점검하고 있습니다</h1><p>몇 분 뒤에 다시 열어 주세요.</p>';\n"
        . "    if (time() > " . (time() + 1800) . ") echo '<p style=\"font-size:14px\">관리자는 <a href=\"" . htmlspecialchars($state['base'], ENT_QUOTES, 'UTF-8') . "adm/update_run.php\">업데이트 화면</a>에서 이어갈 수 있습니다.</p>';\n"
        . "    echo '</div></body></html>';\n"
        . "    exit;\n"
        . "}\n"
        . "unset(\$g5_update_allow);\n";
    g5_update_save('maintenance.php', $code);
    g5_update_forget(G5_DATA_PATH . '/update/maintenance.php');
}

function g5_update_maintenance_off()
{
    $file = G5_DATA_PATH . '/update/maintenance.php';
    if (is_file($file) && !@unlink($file)) throw new Exception('점검 화면을 끄지 못했습니다. data/update/maintenance.php 파일을 지워 주세요.');
    g5_update_forget($file);
}

/* ------------------------------------------------------------------ 진행 */

// 끝난 업데이트의 결과를 result.php 로 옮기고 진행 상태를 없앤다. 비밀번호 확인 정보와 임시 키는 남기지 않는다.
function g5_update_run_close($state, $result)
{
    g5_update_maintenance_off();
    $dir = G5_DATA_PATH . '/update/';
    g5_update_log($state, $result);
    $touched = $state['touched'];
    // 되돌릴 때 쓸 백업과 방금 만든 백업만 남긴다.
    $backups = array($state['backup']);
    if ($result === 'done') foreach (g5_update_previous_save($state) as $item) $backups[] = basename($item['backup']);
    $counts = array('replace' => 0, 'add' => 0, 'delete' => 0);
    foreach ($state['actions'] as $action) {
        if ($action['path'] !== 'release/files.json') $counts[$action['do']]++;
    }
    foreach (array('key_hash', 'key_at', 'recover_hash', 'actions', 'tries', 'stalls', 'locked_until', 'source', 'dirs', 'color') as $name) unset($state[$name]);
    g5_update_run_save(array('step' => $result, 'counts' => $counts, 'ended_at' => date('c')) + $state, 'result.php');
    @unlink($dir . $state['package']);
    @unlink($dir . 'run-release.json');
    if (!$touched) @unlink($dir . $state['backup']);
    if ($result === 'done') foreach ((array) glob($dir . 'backup-*.zip') as $file) if (!in_array(basename($file), $backups, true)) @unlink($file);
    if (!@unlink($dir . 'state.php')) throw new Exception('진행 상태를 지우지 못했습니다.');
    $state['step'] = $result;
    return $state;
}

// 실패했을 때 갈 단계를 정한다. 파일을 바꾸기 전이면 끝내고, 바꾼 뒤면 되돌린다.
function g5_update_run_fail($state, $message)
{
    $state['error'] = $message;
    if ($state['step'] === 'rollback') {
        $state['step'] = 'stopped';
        $state['retry'] = 'rollback';
    } elseif (!$state['touched']) {
        return g5_update_run_close($state, 'cancelled');
    } else {
        $state['step'] = 'rollback';
        $state['pos'] = count($state['actions']);
    }
    g5_update_run_save($state);
    return $state;
}

/**
 * 한 번의 요청만큼 일하고 바뀐 상태를 돌려준다. migrate 와 check 는 adm/update_migrate.php 와 화면이 맡는다.
 * $seconds 가 0 이면 파일 하나씩만 처리한다. (시험용)
 */
function g5_update_run_step($state, $seconds = G5_UPDATE_SECONDS)
{
    $until = microtime(true) + $seconds;
    try {
        switch ($state['step']) {
            case 'download':
                if (!empty($state['revert'])) g5_update_step_revert($state);
                else g5_update_step_download($state, $until);
                break;
            case 'backup':
                g5_update_step_backup($state);
                break;
            case 'maintenance':
                g5_update_maintenance_on($state, '');
                $state['step'] = 'recheck';
                break;
            case 'recheck':
                g5_update_step_recheck($state);
                break;
            case 'replace':
                g5_update_step_replace($state, $until);
                break;
            case 'verify':
                g5_update_step_verify($state);
                break;
            case 'rollback':
                g5_update_step_rollback($state, $until);
                if ($state['step'] === 'reverted') return g5_update_run_close($state, 'reverted');
                break;
            default:
                return $state;
        }
        g5_update_run_save($state);
        return $state;
    } catch (Exception $e) {
        return g5_update_run_fail($state, $e->getMessage());
    } catch (Error $e) {
        return g5_update_run_fail($state, 'PHP 오류: ' . $e->getMessage());
    }
}

function g5_update_step_download(&$state, $until)
{
    $release = g5_update_run_release($state);
    $file = G5_DATA_PATH . '/update/' . $state['package'];
    $size = $release['package']['size'];
    clearstatcache(true, $file);
    $had = is_file($file) ? filesize($file) : 0;

    if ($had < $size) {
        if (g5_update_source() !== '') {
            $dir = g5_update_source_dir($release['version']);
            if ($dir === '' || !@copy($dir . '/' . $release['package']['name'], $file)) throw new Exception('시험용 폴더의 배포본을 복사하지 못했습니다.');
        } else {
            // 웹호스팅의 시간 제한에 걸리지 않게 받은 데까지 두고 다음 요청에서 이어 받는다.
            $url = 'https://github.com/' . G5_UPDATE_REPO . '/releases/download/' . $release['tag'] . '/' . $release['package']['name'];
            g5_update_download_part($url, $file, $size, max(1, $until - microtime(true)));
        }
        clearstatcache(true, $file);
        $now = is_file($file) ? filesize($file) : 0;
        // 세 번 이어서 한 바이트도 받지 못하면 멈춘다.
        $state['stalls'] = $now > $had ? 0 : $state['stalls'] + 1;
        if ($state['stalls'] >= 3) throw new Exception('GitHub에서 배포본을 받지 못했습니다. 잠시 뒤에 다시 해 주세요.');
        if ($now < $size) {
            $state['pos'] = (int) floor($now * 100 / $size);
            return;
        }
    }
    if (filesize($file) !== $size || hash_file('sha256', $file) !== $release['package']['sha256']) throw new Exception('받은 배포본의 지문이 다릅니다.');

    // 바꿀 내용을 모두 꺼낼 수 있는지 미리 확인하고, 바꾼 뒤의 지문을 적어 둔다.
    list($json, $files) = g5_update_run_new_files($release);
    $zip = g5_update_open_zip($state['package']);
    foreach ($state['actions'] as &$action) {
        if ($action['do'] !== 'delete') $action['after'] = hash('sha256', g5_update_new_body($action, $zip, $files, $json));
    }
    unset($action);
    $zip->close();
    $state['pos'] = 0;
    $state['step'] = 'backup';
}

function g5_update_step_backup(&$state)
{
    $file = G5_DATA_PATH . '/update/' . $state['backup'];
    @unlink($file);
    $zip = new ZipArchive();
    if ($zip->open($file, ZipArchive::CREATE) !== true) throw new Exception('백업 파일을 만들지 못했습니다.');
    foreach ($state['actions'] as $action) {
        if ($action['do'] !== 'add' && !$zip->addFile(G5_PATH . '/' . $action['path'], $action['path'])) throw new Exception('백업하지 못했습니다: ' . $action['path']);
    }
    if (!@$zip->close()) throw new Exception('백업 파일을 저장하지 못했습니다. 남은 용량을 확인해 주세요.');

    $zip = g5_update_open_zip($state['backup']);
    foreach ($state['actions'] as $action) {
        if ($action['do'] === 'add') continue;
        $body = $zip->getFromName($action['path']);
        if ($body === false || hash('sha256', $body) !== $action['before']) throw new Exception('백업한 파일이 원래 파일과 다릅니다: ' . $action['path']);
    }
    $zip->close();
    $state['step'] = 'maintenance';
}

function g5_update_step_recheck(&$state)
{
    foreach ($state['actions'] as $action) {
        if (g5_update_hash_now($action['path']) !== ($action['do'] === 'add' ? '' : $action['before'])) throw new Exception('확인한 뒤에 파일이 바뀌었습니다: ' . $action['path'] . ' 다시 확인해 주세요.');
    }
    $state['step'] = 'replace';
    $state['pos'] = 0;
    $state['touched'] = true;
}

function g5_update_step_replace(&$state, $until)
{
    $revert = !empty($state['revert']);
    if (!$revert) list($json, $files) = g5_update_run_new_files(g5_update_run_release($state));
    $zip = g5_update_open_zip($state['package']);
    $modes = $revert ? g5_update_executables($zip->getFromName('release/files.json')) : array();
    $last = g5_update_last_files();
    $count = count($state['actions']);

    // 멈춘 곳은 지문으로 다시 확인하므로, 파일마다 상태를 저장하지 않아도 이어갈 수 있다.
    while ($state['pos'] < $count) {
        $action = $state['actions'][$state['pos']];
        $now = g5_update_hash_now($action['path']);
        $after = isset($action['after']) ? $action['after'] : '';
        if ($now !== $after) {
            if ($now !== (isset($action['before']) ? $action['before'] : '')) throw new Exception('바꾸는 동안 다른 곳에서 파일을 고쳤습니다: ' . $action['path']);
            if ($action['do'] === 'delete') {
                g5_update_delete_file($action['path']);
            } else {
                $body = $revert ? g5_update_revert_body($zip, $action['path'], $action['after']) : g5_update_new_body($action, $zip, $files, $json);
                g5_update_put_file($action['path'], $body, $revert ? in_array($action['path'], $modes, true) : isset($files[$action['path']]['mode']));
            }
        }
        $state['pos']++;
        // 업데이트 화면이 스스로를 바꾸는 마지막 묶음은 한 요청에서 끝낸다.
        $next = $state['pos'] < $count ? $state['actions'][$state['pos']]['path'] : '';
        if (microtime(true) > $until && !in_array($action['path'], $last, true) && $next !== '') {
            $zip->close();
            return;
        }
    }
    $zip->close();
    if ($revert) foreach ($state['revert']['dirs'] as $dir) @rmdir(G5_PATH . '/' . $dir); // 그 업데이트가 만든 폴더. 비어 있을 때만 지워진다.
    $state['step'] = 'verify';
}

function g5_update_step_verify(&$state)
{
    foreach ($state['actions'] as $action) {
        if (g5_update_hash_now($action['path']) !== (isset($action['after']) ? $action['after'] : '')) throw new Exception('바꾼 파일이 새 버전과 다릅니다: ' . $action['path']);
        g5_update_forget(G5_PATH . '/' . $action['path']);
    }
    if (function_exists('opcache_get_status')) sleep(2); // 코드 캐시가 바뀐 시각을 다시 볼 때까지 기다린다.
    $state['step'] = 'migrate';
    $state['pos'] = 0;
    g5_update_maintenance_on($state, $state['key_hash']); // 이제부터 이 관리자의 요청만 새 버전으로 연다.
}

function g5_update_step_rollback(&$state, $until)
{
    g5_update_maintenance_on($state, '');
    $zip = g5_update_open_zip($state['backup']);
    while ($state['pos'] > 0) {
        $action = $state['actions'][$state['pos'] - 1];
        $now = g5_update_hash_now($action['path']);
        if ($action['do'] === 'add') {
            if ($now !== '' && $now === $action['after']) g5_update_delete_file($action['path']);
        } elseif ($now !== $action['before']) {
            $body = $zip->getFromName($action['path']);
            if ($body === false || hash('sha256', $body) !== $action['before']) throw new Exception('백업에서 파일을 꺼내지 못했습니다: ' . $action['path']);
            $files = isset($files) ? $files : g5_update_executables();
            g5_update_put_file($action['path'], $body, in_array($action['path'], $files, true));
        }
        $state['pos']--;
        if (microtime(true) > $until && $state['pos'] > 0 && !in_array($action['path'], g5_update_last_files(), true)) {
            $zip->close();
            return;
        }
    }
    $zip->close();
    foreach ($state['actions'] as $action) {
        $now = g5_update_hash_now($action['path']);
        if ($action['do'] === 'add' ? ($now !== '' && $now === $action['after']) : $now !== $action['before']) throw new Exception('되돌린 파일이 원래와 다릅니다: ' . $action['path']);
    }
    foreach ($state['dirs'] as $dir) @rmdir(G5_PATH . '/' . $dir); // 업데이트가 만든 폴더. 비어 있을 때만 지워진다.
    $state['step'] = 'reverted';
}

// 되돌릴 때 실행 권한을 다시 붙일 파일
function g5_update_executables($json = null)
{
    $list = json_decode((string) ($json === null ? @file_get_contents(G5_PATH . '/release/files.json') : $json), true);
    $paths = array();
    foreach (is_array($list) && isset($list['files']) ? $list['files'] : array() as $path => $item) if (isset($item['mode'])) $paths[] = $path;
    return $paths;
}

/* ------------------------------------------------------------------ DB 변경 뒤와 멈춘 뒤 */

// 파일을 되돌려도 되는지. DB 를 바꾸기 시작했으면 이전 버전이 바뀐 DB 에서도 동작할 때만 된다.
function g5_update_can_rollback($state)
{
    return $state['touched'] && (!$state['migrate_started'] || !$state['unsafe']);
}

// DB 변경이 끝났거나 실패했다. adm/update_migrate.php 가 부른다.
function g5_update_run_migrated($state, $errors)
{
    if (!$errors) {
        $state['step'] = 'check';
        $state['error'] = '';
    } else {
        $state['error'] = implode(' / ', $errors);
        $state['step'] = 'stopped';
        $state['retry'] = 'migrate';
        if (g5_update_can_rollback($state)) {
            $state['step'] = 'rollback';
            $state['pos'] = count($state['actions']);
        }
    }
    g5_update_run_save($state);
    return $state;
}

// 화면이 새 버전의 첫 화면을 열어 본 결과
function g5_update_run_checked($state, $ok)
{
    if ($state['step'] !== 'check') return $state;
    if ($ok) return g5_update_run_close($state, 'done');
    $state['step'] = 'stopped';
    $state['retry'] = 'check';
    $state['error'] = (empty($state['revert']) ? '새' : '이전') . ' 버전의 첫 화면이 열리지 않습니다. 쓰는 테마나 직접 고친 파일이 그 버전과 맞지 않을 수 있습니다.';
    g5_update_run_save($state);
    return $state;
}

// 멈춘 화면에서 고른 것: retry, rollback, finish(첫 화면이 열리지 않아도 마침)
function g5_update_run_resume($state, $do)
{
    // DB 변경 요청이 답을 못 해 상태가 migrate 에 머문 때에도 되돌릴 수 있다.
    if ($state['step'] !== 'stopped' && !($state['step'] === 'migrate' && $do === 'rollback')) return $state;
    if ($do === 'finish' && $state['retry'] === 'check') return g5_update_run_close($state, 'done');
    if ($do === 'rollback' && g5_update_can_rollback($state)) {
        $state['step'] = 'rollback';
        $state['pos'] = count($state['actions']);
    } elseif ($do === 'retry') {
        $state['step'] = $state['retry'];
        if ($state['retry'] !== 'rollback') g5_update_maintenance_on($state, $state['key_hash']);
    } else {
        return $state;
    }
    g5_update_run_save($state);
    return $state;
}
