<?php
if (!defined('_GNUBOARD_')) exit;

/**
 * 버전 업데이트: 새 버전 확인, 서버 검사, 고친 파일 찾기.
 * 여기에서는 사이트의 원래 파일을 바꾸지 않는다. 바꾸는 일은 update_run.lib.php 가 한다. data/update/ 에 내려받은 정보를 두고,
 * 확인 화면에서 쓰기 시험 파일을 잠깐 만들었다 지우기만 한다. 설계는 docs/update-design.md 에 있다.
 */

// 0.15.2 이하의 사이트에 새 파일을 올리는 동안 이 파일만 먼저 바뀌어도 관리자 화면이 열리게, 옛 이름의 버전을 이어 쓴다.
if (!defined('G5_PRO_VER') && defined('G5_RESPONSIVE_VER')) define('G5_PRO_VER', G5_RESPONSIVE_VER);
define('G5_UPDATE_PRODUCT', 'g5pro');
// gnuboard5-responsive, g5ii, g5plus 를 거쳐 2027-01-01 에 바꿨다. 이전 버전은 GitHub가 넘겨주는 옛 주소로 확인하므로 세 이름의 저장소를 다시 만들지 않는다.
// 0.16.0 부터 제품 표시와 태그도 g5pro 로 바꿨다. 0.15.2 이하는 새 배포본을 받지 못하고 README 의 방법을 안내한다. 앞으로는 바꾸지 않는다.
define('G5_UPDATE_REPO', 'kagla/g5pro');
define('G5_UPDATE_MAX_INFO', 2097152);   // release.json 의 최대 크기
define('G5_UPDATE_MAX_FILES', 8388608);  // files.json 의 최대 크기
define('G5_UPDATE_MAX_DIFF', 600);       // 이보다 많이 바뀐 파일은 차이를 보여주지 않는다

function g5_update_enabled()
{
    return !defined('G5_USE_UPDATE') || G5_USE_UPDATE;
}

// 배포하기 전의 버전을 시험할 때 data/dbconfig.php 에 G5_UPDATE_SOURCE 로 dist 폴더를 적으면 GitHub 대신 그 폴더를 읽는다.
// 이때도 지문은 똑같이 확인한다.
function g5_update_source()
{
    return defined('G5_UPDATE_SOURCE') && is_string(G5_UPDATE_SOURCE) && G5_UPDATE_SOURCE !== '' ? rtrim(G5_UPDATE_SOURCE, '/\\') : '';
}

function g5_update_is_version($version)
{
    return is_string($version) && preg_match('/^(0|[1-9]\d{0,5})\.(0|[1-9]\d{0,5})\.(0|[1-9]\d{0,5})$/D', $version) === 1;
}

function g5_update_is_asset($asset)
{
    return is_array($asset) && isset($asset['name'], $asset['size'], $asset['sha256'])
        && is_string($asset['name']) && preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]*$/D', $asset['name'])
        && is_int($asset['size']) && $asset['size'] > 0
        && is_string($asset['sha256']) && preg_match('/^[0-9a-f]{64}$/D', $asset['sha256']);
}

/* ------------------------------------------------------------------ 내려받기 */

/**
 * GitHub 에서 파일 하나를 받는다. 인증서를 확인하고, 정해 둔 주소로만 넘어간다.
 * 사이트 주소나 버전은 보내지 않는다. 없는 파일이면 코드 404 의 예외를 던진다.
 */
function g5_update_download($url, $max_bytes, $seconds)
{
    $body = '';
    g5_update_request($url, $seconds, 0, $max_bytes, function ($chunk) use (&$body) {
        $body .= $chunk;
        return true;
    });
    return $body;
}

// 큰 파일을 $file 의 뒤에 이어 받는다. 시간이 다 되어 끊기면 받은 데까지 남기고 조용히 끝낸다.
function g5_update_download_part($url, $file, $size, $seconds)
{
    $have = is_file($file) ? filesize($file) : 0;
    $handle = @fopen($file, 'ab');
    if (!$handle) throw new Exception('data/update 폴더에 저장하지 못했습니다.');
    $full = false;
    try {
        g5_update_request($url, $seconds, $have, $size - $have, function ($chunk) use ($handle, &$full) {
            $full = fwrite($handle, $chunk) !== strlen($chunk);
            return !$full;
        });
    } catch (Exception $e) {
        fclose($handle);
        if ($full) throw new Exception('내려받은 것을 저장하지 못했습니다. 남은 용량을 확인해 주세요.');
        if ($e->getCode() >= 400 || $e->getCode() < 0) throw $e;
        return;
    }
    fclose($handle);
}

// 주소가 넘어가는 것을 직접 따라가며 받는다. $from 이 있으면 그 뒤부터 받는다. 다시 해도 소용없는 오류의 코드는 음수이다.
function g5_update_request($url, $seconds, $from, $max_bytes, $write)
{
    $hosts = array('github.com', 'release-assets.githubusercontent.com', 'raw.githubusercontent.com');
    $deadline = microtime(true) + $seconds;

    if (!function_exists('curl_init')) throw new Exception('PHP의 curl 확장이 꺼져 있습니다.', -1);

    for ($i = 0; $i < 4; $i++) {
        $part = parse_url($url);
        if (!is_array($part) || !isset($part['scheme'], $part['host']) || $part['scheme'] !== 'https' || isset($part['port']) || isset($part['user'])
            || !in_array(strtolower($part['host']), $hosts, true)) {
            throw new Exception('허용하지 않은 주소로 넘어가려고 해서 멈췄습니다.', -1);
        }
        $left = (int) (($deadline - microtime(true)) * 1000);
        if ($left < 1) throw new Exception('GitHub의 응답이 늦습니다.');

        $got = 0;
        $over = false;
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
        curl_setopt($ch, CURLOPT_PROTOCOLS, CURLPROTO_HTTPS);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT_MS, $left);
        curl_setopt($ch, CURLOPT_TIMEOUT_MS, $left);
        curl_setopt($ch, CURLOPT_NOSIGNAL, true);
        curl_setopt($ch, CURLOPT_USERAGENT, G5_UPDATE_PRODUCT);
        if ($from > 0) curl_setopt($ch, CURLOPT_RANGE, $from . '-');
        curl_setopt($ch, CURLOPT_WRITEFUNCTION, function ($ch, $chunk) use (&$got, &$over, $from, $max_bytes, $write) {
            // 넘어가는 응답과 오류 응답의 내용은 버린다.
            if ((int) curl_getinfo($ch, CURLINFO_HTTP_CODE) !== ($from > 0 ? 206 : 200)) return strlen($chunk);
            $got += strlen($chunk);
            if ($got > $max_bytes) {
                $over = true;
                return 0;
            }
            return $write($chunk) ? strlen($chunk) : 0;
        });
        g5_curl_tls_verify($ch);
        $ok = curl_exec($ch);
        $error = curl_errno($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $next = (string) curl_getinfo($ch, CURLINFO_REDIRECT_URL);
        unset($ch);

        if ($over) throw new Exception('받은 파일이 정해진 크기보다 큽니다.', -1);
        if (!$ok) throw new Exception($error === 28 ? 'GitHub의 응답이 늦습니다.' : 'GitHub에 연결하지 못했습니다. (cURL ' . $error . ')');
        if ($status >= 300 && $status < 400 && $next !== '') {
            $url = $next;
            continue;
        }
        if ($status !== ($from > 0 ? 206 : 200)) throw new Exception('GitHub에서 파일을 받지 못했습니다. (' . $status . ')', $status < 400 ? -1 : $status);
        return;
    }
    throw new Exception('주소가 너무 여러 번 넘어갑니다.');
}

// 시험용 폴더에서 버전별 폴더를 찾는다. tools/make_release.php 가 만드는 dist/test-0.9.0, dist/0.9.0 을 그대로 읽는다.
function g5_update_source_dir($version)
{
    $found = array();
    foreach ((array) glob(g5_update_source() . '/*', GLOB_ONLYDIR) as $dir) {
        $name = preg_replace('/^test-/', '', basename($dir));
        if (g5_update_is_version($name) && is_file($dir . '/release.json')) $found[$name] = $dir;
    }
    if ($version === '') {
        uksort($found, 'version_compare');
        return $found ? end($found) : '';
    }
    return isset($found[$version]) ? $found[$version] : '';
}

// 버전의 GitHub 태그. 0.15.2 까지는 responsive-v 로 냈다.
function g5_update_tag($version)
{
    return (version_compare($version, '0.16.0', '<') ? 'responsive-v' : 'g5pro-v') . $version;
}

// 릴리스에 붙은 파일을 받는다. $version 이 빈 값이면 가장 최신 릴리스에서 받는다.
function g5_update_get_asset($version, $name, $max_bytes, $seconds)
{
    if (g5_update_source() !== '') {
        $dir = g5_update_source_dir($version);
        if ($dir === '' || !is_file($dir . '/' . $name)) throw new Exception('시험용 폴더에 파일이 없습니다.', 404);
        if (filesize($dir . '/' . $name) > $max_bytes) throw new Exception('받은 파일이 정해진 크기보다 큽니다.');
        return (string) file_get_contents($dir . '/' . $name);
    }
    $path = $version === '' ? 'latest/download' : 'download/' . g5_update_tag($version);
    return g5_update_download('https://github.com/' . G5_UPDATE_REPO . '/releases/' . $path . '/' . $name, $max_bytes, $seconds);
}

// 어떤 버전의 소스 파일 하나를 받아 files.json 의 지문과 맞는지 확인한다.
function g5_update_get_source_file($version, $path, $item)
{
    if (g5_update_source() !== '') {
        $dir = g5_update_source_dir($version);
        $zip = class_exists('ZipArchive') ? new ZipArchive() : null;
        $body = false;
        if ($dir !== '' && $zip && $zip->open($dir . '/' . G5_UPDATE_PRODUCT . '-' . $version . '.zip') === true) {
            $body = $zip->getFromName($path);
            $zip->close();
        }
        if ($body === false) throw new Exception('시험용 폴더에 ' . $version . ' 버전의 파일이 없습니다.');
    } else {
        $url = 'https://raw.githubusercontent.com/' . G5_UPDATE_REPO . '/' . g5_update_tag($version) . '/' . implode('/', array_map('rawurlencode', explode('/', $path)));
        $body = g5_update_download($url, max(1, $item['size']), 10);
    }
    if (hash('sha256', $body) !== $item['sha256']) throw new Exception('받은 파일의 지문이 다릅니다.');
    return $body;
}

/* ------------------------------------------------------------------ 확인 */

// release.json 을 배열로 돌려준다. 배포본에 서명은 없다. 정해 둔 저장소에서 HTTPS 로 받은 것을 믿고, 나머지 파일은 여기 적힌 지문과 비교한다.
function g5_update_read_release($json)
{
    $release = json_decode($json, true, 32);
    if (!is_array($release) || !isset($release['format'])) throw new Exception('버전 정보를 읽지 못했습니다.');
    if (!empty($release['test']) && g5_update_source() === '') throw new Exception('시험용 배포본입니다. 사이트에는 쓸 수 없습니다.');
    if ($release['format'] !== 2) throw new Exception('이 사이트가 읽을 수 없는 새 형식의 배포본입니다. README의 방법으로 업데이트해 주세요.');

    $ok = isset($release['product'], $release['version'], $release['tag'], $release['gnuboard_version'], $release['requires'], $release['package'], $release['files'], $release['migrations'], $release['history'])
        && $release['product'] === G5_UPDATE_PRODUCT
        && g5_update_is_version($release['version']) && $release['tag'] === g5_update_tag($release['version'])
        && g5_update_is_version($release['gnuboard_version'])
        && g5_update_is_asset($release['package']) && g5_update_is_asset($release['files']) && $release['files']['name'] === 'files.json'
        && is_array($release['requires']) && is_array($release['migrations']) && is_array($release['history']) && $release['history'];
    if ($ok) {
        foreach (array('php', 'mysql', 'update_from') as $name) $ok = $ok && isset($release['requires'][$name]) && g5_update_is_version($release['requires'][$name]);
        $ok = $ok && isset($release['requires']['extensions']) && is_array($release['requires']['extensions']);
        foreach ($release['migrations'] as $row) $ok = $ok && isset($row['id']) && is_string($row['id']);
        foreach ($release['history'] as $row) {
            $ok = $ok && isset($row['version'], $row['released_at'], $row['security'], $row['withdrawn'], $row['summary'])
                && g5_update_is_version($row['version']) && is_string($row['released_at']) && is_array($row['summary']);
        }
        $ok = $ok && $release['history'][0]['version'] === $release['version'];
    }
    if (!$ok) throw new Exception('버전 정보의 형식이 맞지 않습니다.');
    foreach (array('server_settings', 'notices') as $name) {
        if (!isset($release[$name]) || !is_array($release[$name])) $release[$name] = array();
    }
    return $release;
}

// 배포본에 들어갈 수 있는 경로인지 확인한다.
function g5_update_is_path($path)
{
    return is_string($path) && $path !== '' && $path[0] !== '/' && !preg_match('#[\\\\:\x00-\x1f]|//|(^|/)\.\.?(/|$)#', $path)
        && strpos($path, 'data/') !== 0 && $path !== 'release/files.json'
        && (strpos($path, 'theme/') !== 0 || strpos($path, 'theme/basic/') === 0);
}

// files.json 을 읽어 경로 => 지문 배열을 돌려준다.
function g5_update_read_files($json, $version)
{
    $list = json_decode($json, true, 32);
    if (!is_array($list) || !isset($list['format'], $list['version'], $list['files']) || $list['format'] !== 1 || !is_array($list['files']) || !$list['files']) {
        throw new Exception('파일 목록의 형식이 맞지 않습니다.');
    }
    if ($list['version'] !== $version) throw new Exception('파일 목록의 버전이 맞지 않습니다. (목록 ' . (is_string($list['version']) ? $list['version'] : '?') . ', 필요한 버전 ' . $version . ')');
    foreach ($list['files'] as $path => $item) {
        if (!g5_update_is_path($path)) throw new Exception('파일 목록에 쓸 수 없는 경로가 있습니다.');
        if (!is_array($item) || !isset($item['sha256'], $item['size']) || !is_int($item['size']) || !is_string($item['sha256'])) throw new Exception('파일 목록의 형식이 맞지 않습니다.');
    }
    return $list['files'];
}

/* ------------------------------------------------------------------ 새 버전 확인과 저장 */

// data/update 폴더. 내려받은 정보는 공개된 것이지만 주소로 열리지 않게 한다.
function g5_update_path()
{
    $path = G5_DATA_PATH . '/update';
    if (!is_dir($path)) {
        @mkdir($path, G5_DIR_PERMISSION);
        @chmod($path, G5_DIR_PERMISSION);
    }
    if (!is_file($path . '/.htaccess')) @file_put_contents($path . '/.htaccess', "Require all denied\n");
    return $path;
}

function g5_update_save($name, $body)
{
    $file = g5_update_path() . '/' . $name;
    $temp = $file . '.' . bin2hex(random_bytes(4)) . '.tmp';
    if (@file_put_contents($temp, $body) !== strlen($body) || !@rename($temp, $file)) {
        @unlink($temp);
        throw new Exception('data/update 폴더에 저장하지 못했습니다. 남은 용량과 data 폴더의 쓰기 권한을 확인해 주세요.');
    }
}

// 마지막 확인 결과: checked_at(시각), error(실패한 이유), none(나온 릴리스가 없음), seen(지금까지 본 가장 높은 버전),
// sha256(저장해 둔 release.json 의 지문)
function g5_update_state()
{
    $extra = get_config_extra();
    $state = is_array($extra) && isset($extra['update_state']) ? json_decode($extra['update_state'], true) : null;
    $state = is_array($state) ? $state : array();
    return $state + array('checked_at' => 0, 'error' => '', 'none' => false, 'seen' => '', 'sha256' => '');
}

// 저장해 둔 release.json 의 내용. DB 에 적어 둔 지문과 다르면 빈 글을 돌려준다.
function g5_update_saved_json()
{
    $file = G5_DATA_PATH . '/update/release.json';
    $json = is_file($file) ? (string) @file_get_contents($file) : '';
    $state = g5_update_state();
    return $json !== '' && hash('sha256', $json) === $state['sha256'] ? $json : '';
}

// 저장해 둔 최신 버전 정보
function g5_update_latest()
{
    $json = g5_update_saved_json();
    if ($json === '') return null;
    try {
        return g5_update_read_release($json);
    } catch (Exception $e) {
        return null;
    }
}

function g5_update_check($seconds)
{
    $state = array('checked_at' => time(), 'error' => '', 'none' => false) + g5_update_state();
    try {
        $json = g5_update_get_asset('', 'release.json', G5_UPDATE_MAX_INFO, $seconds);
        $release = g5_update_read_release($json);
        if ($state['seen'] !== '' && version_compare($release['version'], $state['seen'], '<')) {
            // 예전 정보를 다시 보여주는 공격이거나 릴리스를 되돌린 것이다. 저장해 둔 정보를 바꾸지 않는다.
            throw new Exception('전에 확인한 버전(' . $state['seen'] . ')보다 낮은 버전(' . $release['version'] . ')이 최신으로 나옵니다. 저장소의 안내를 확인해 주세요.');
        }
        g5_update_save('release.json', $json);
        $state['seen'] = $release['version'];
        $state['sha256'] = hash('sha256', $json);
    } catch (Exception $e) {
        $state['none'] = $e->getCode() === 404 && $state['seen'] === '';
        $state['error'] = $state['none'] ? '' : $e->getMessage();
    }
    set_config_extra(array('update_state' => json_encode($state, JSON_UNESCAPED_UNICODE)));
    return $state;
}

// 마지막 확인에서 $wait 초(실패했으면 길어도 1시간)가 지났을 때만 다시 확인한다.
function g5_update_check_if_old($wait = 43200)
{
    $state = g5_update_state();
    if ($state['error'] !== '') $wait = min($wait, 3600);
    if ($state['checked_at'] > time() || $state['checked_at'] + $wait < time()) $state = g5_update_check(3);
    return $state;
}

// 지금보다 높고 배포가 취소되지 않은 버전. 새 버전부터 적혀 있다.
function g5_update_newer($release)
{
    $newer = array();
    foreach ($release['history'] as $row) {
        if (!$row['withdrawn'] && version_compare($row['version'], G5_PRO_VER, '>')) $newer[$row['version']] = $row;
    }
    return $newer;
}

/* ------------------------------------------------------------------ 파일 비교 */

// 두 목록의 항목이 같은 파일을 뜻하는지
function g5_update_same_item($a, $b)
{
    return $a['sha256'] === $b['sha256'] && (isset($a['mode']) ? $a['mode'] : '') === (isset($b['mode']) ? $b['mode'] : '');
}

// 서버의 파일 내용이 목록의 항목과 같은지. FTP 가 줄바꿈만 바꾼 글자 파일은 같은 것으로 본다.
function g5_update_same_body($body, $item)
{
    if (strlen($body) === $item['size'] && hash('sha256', $body) === $item['sha256']) return true;
    return isset($item['sha256_lf']) && hash('sha256', str_replace("\r\n", "\n", $body)) === $item['sha256_lf'];
}

// 다른 테마가 쓰는 공통 부품은 필요 없으면 폴더째 지울 수 있다. 전에 있던($paths) 폴더 가운데 지운 것을 돌려준다.
// 일부 파일만 되살아나면 쓸 수 없으므로 이 폴더는 통째로 건너뛴다.
function g5_update_removed_parts($root, $paths)
{
    $removed = array();
    foreach (array('theme/basic/parts/', 'theme/basic/biz/') as $dir) {
        if (!is_dir($root . '/' . $dir) && preg_grep('#^' . $dir . '#', $paths)) $removed[] = $dir;
    }
    return $removed;
}

function g5_update_is_in($path, $dirs)
{
    foreach ($dirs as $dir) if (strpos($path, $dir) === 0) return true;
    return false;
}

/**
 * 설치한 버전($old), 서버의 파일($root), 새 버전($new)을 비교해 파일마다 할 일을 정한다.
 * replace 바꿈, add 새로 만듦, delete 지움, choose 관리자가 고름, keep 고쳤지만 그대로 둠, missing 없어졌지만 다시 만들지 않음
 */
function g5_update_plan($root, $old, $new)
{
    $plan = array('replace' => array(), 'add' => array(), 'delete' => array(), 'choose' => array(), 'keep' => array(), 'missing' => array());
    $no_install = !is_dir($root . '/install');
    $paths = array_keys($old + $new);
    sort($paths, SORT_STRING);
    $removed = g5_update_removed_parts($root, array_keys($old));

    foreach ($paths as $path) {
        $path = (string) $path;
        if ($no_install && strpos($path, 'install/') === 0) continue; // 설치 뒤 지운 폴더는 다시 만들지 않는다.
        if (g5_update_is_in($path, $removed)) continue;
        $was = isset($old[$path]) ? $old[$path] : null;
        $next = isset($new[$path]) ? $new[$path] : null;
        $file = $root . '/' . $path;
        $changed = !$was || !$next || !g5_update_same_item($was, $next);

        if (!file_exists($file)) {
            if ($next) $plan[$changed ? 'add' : 'missing'][] = $path;
            continue;
        }
        $body = is_file($file) ? @file_get_contents($file) : false;
        if ($body === false) $body = "\0"; // 읽을 수 없으면 고친 파일로 보고 관리자에게 알린다.
        $original = $was && g5_update_same_body($body, $was);

        if (!$changed) {
            if (!$original) $plan['keep'][] = $path;
        } elseif ($original) {
            $plan[$next ? 'replace' : 'delete'][] = $path;
        } elseif (!$next || !g5_update_same_body($body, $next)) {
            $plan['choose'][] = $path;
        }
    }
    return $plan;
}

/* ------------------------------------------------------------------ config.php 의 설정값 */

/**
 * define('이름', 값); 에서 값만 떼어 낸다. 파일을 실행하지 않는다.
 * 값이 글자, 숫자, true, false 인 것만 values 에 담고 나머지는 parts 에 그대로 남긴다.
 */
function g5_update_defines($code)
{
    $tokens = token_get_all(str_replace("\r\n", "\n", $code));
    $parts = array('');
    $values = array();
    $count = count($tokens);
    $text = function ($i) use ($tokens) { return is_array($tokens[$i]) ? $tokens[$i][1] : $tokens[$i]; };
    $type = function ($i) use ($tokens, $count) { return $i >= $count ? '' : (is_array($tokens[$i]) ? $tokens[$i][0] : $tokens[$i]); };
    $skip = function ($i) use ($type) { while ($type($i) === T_WHITESPACE) $i++; return $i; };

    for ($i = 0; $i < $count; $i++) {
        if ($type($i) === T_STRING && strtolower($text($i)) === 'define') {
            $open = $skip($i + 1);
            $name = $skip($open + 1);
            $comma = $skip($name + 1);
            $value = $skip($comma + 1);
            $end = $value;
            if ($type($value) === '-') $end = $skip($value + 1);
            $close = $skip($end + 1);
            $simple = in_array($type($end), array(T_LNUMBER, T_DNUMBER), true)
                || ($end === $value && ($type($end) === T_CONSTANT_ENCAPSED_STRING || ($type($end) === T_STRING && in_array(strtolower($text($end)), array('true', 'false'), true))));
            if ($type($open) === '(' && $type($name) === T_CONSTANT_ENCAPSED_STRING && $type($comma) === ',' && $simple && $type($close) === ')') {
                for ($j = $i; $j < $value; $j++) $parts[count($parts) - 1] .= $text($j);
                $raw = '';
                for ($j = $value; $j <= $end; $j++) $raw .= $text($j);
                $values[] = array('name' => trim($text($name), "'\""), 'value' => $raw);
                $parts[] = '';
                $i = $end;
                continue;
            }
        }
        $parts[count($parts) - 1] .= $text($i);
    }
    return array('parts' => $parts, 'values' => $values);
}

/**
 * 관리자가 고친 설정값을 새 파일로 옮긴다. 값만 고친 파일일 때만 옮기고, 다른 곳도 고쳤으면 null 을 돌려준다.
 * values 는 이름 => 내 값, code 는 값을 옮긴 새 파일의 내용이다. (줄바꿈은 LF)
 */
function g5_update_move_config($old_code, $my_code, $new_code)
{
    $old = g5_update_defines($old_code);
    $mine = g5_update_defines($my_code);
    if ($old['parts'] !== $mine['parts']) return null;

    $values = array();
    foreach ($mine['values'] as $i => $row) {
        if ($row['value'] === $old['values'][$i]['value']) continue;
        if (isset($values[$row['name']])) return null;
        $values[$row['name']] = $row['value'];
    }
    $code = $values ? g5_update_apply_values($new_code, $values) : null;
    return $code === null ? null : array('values' => $values, 'code' => $code);
}

// 이름 => 값 을 파일의 define 에 넣는다. 같은 이름이 하나씩 있을 때만 넣고, 넣은 뒤 다시 읽어 확인한다. (줄바꿈은 LF)
function g5_update_apply_values($code, $values)
{
    $new = g5_update_defines($code);
    $where = array();
    foreach ($new['values'] as $i => $row) $where[$row['name']][] = $i;
    foreach ($values as $name => $value) {
        if (!isset($where[$name]) || count($where[$name]) !== 1) return null;
        $new['values'][$where[$name][0]]['value'] = $value;
    }
    $code = '';
    foreach ($new['parts'] as $i => $part) $code .= $part . (isset($new['values'][$i]) ? $new['values'][$i]['value'] : '');

    $again = g5_update_defines($code);
    return $again['values'] === $new['values'] && $again['parts'] === $new['parts'] ? $code : null;
}

/* ------------------------------------------------------------------ 차이 보기 */

/**
 * 두 글의 바뀐 줄을 앞뒤 두 줄과 함께 돌려준다. array(표시, 줄 번호, 글)이고 표시는 '+', '-', ' ', '…' 이다.
 * 바뀐 곳이 너무 많으면 null 을 돌려준다.
 */
function g5_update_diff($before, $after)
{
    $a = explode("\n", str_replace("\r\n", "\n", $before));
    $b = explode("\n", str_replace("\r\n", "\n", $after));
    $head = 0;
    while (isset($a[$head], $b[$head]) && $a[$head] === $b[$head]) $head++;
    $n = count($a);
    $m = count($b);
    while ($n > $head && $m > $head && $a[$n - 1] === $b[$m - 1]) {
        $n--;
        $m--;
    }
    $n -= $head;
    $m -= $head;

    // Myers 방식으로 가장 적게 고치는 순서를 찾는다.
    $v = array(1 => 0);
    $trace = array();
    $found = false;
    for ($d = 0; $d <= min($n + $m, G5_UPDATE_MAX_DIFF); $d++) {
        $trace[$d] = $v;
        for ($k = -$d; $k <= $d; $k += 2) {
            $x = ($k === -$d || ($k !== $d && $v[$k - 1] < $v[$k + 1])) ? $v[$k + 1] : $v[$k - 1] + 1;
            $y = $x - $k;
            while ($x < $n && $y < $m && $a[$head + $x] === $b[$head + $y]) {
                $x++;
                $y++;
            }
            $v[$k] = $x;
            if ($x >= $n && $y >= $m) {
                $found = true;
                break 2;
            }
        }
    }
    if (!$found) return null;

    $edits = array();
    $x = $n;
    $y = $m;
    for (; $d > 0; $d--) {
        $v = $trace[$d];
        $k = $x - $y;
        $from = ($k === -$d || ($k !== $d && $v[$k - 1] < $v[$k + 1])) ? $k + 1 : $k - 1;
        $px = $v[$from];
        $py = $px - $from;
        while ($x > $px && $y > $py) {
            $x--;
            $y--;
        }
        $edits[] = $from === $k + 1 ? array('+', $head + $py) : array('-', $head + $px);
        $x = $px;
        $y = $py;
    }

    // 바뀐 줄의 앞뒤 두 줄을 붙인다. 줄 번호는 '-' 이면 앞의 글, 나머지는 뒤의 글을 따른다.
    $rows = array();
    $i = $j = 0;
    $last = -1; // 마지막으로 보여준 앞의 글의 줄
    $edits = array_reverse($edits);
    foreach ($edits as $index => $edit) {
        $gap = $edit[0] === '-' ? $edit[1] - $i : $edit[1] - $j;
        for ($s = 0; $s < $gap; $s++, $i++, $j++) {
            if (($index > 0 && $s < 2) || $s >= $gap - 2) {
                if ($rows && $last !== $i - 1) $rows[] = array('…', 0, '');
                $rows[] = array(' ', $j + 1, $b[$j]);
                $last = $i;
            }
        }
        if ($edit[0] === '-') {
            $rows[] = array('-', $i + 1, $a[$i]);
            $last = $i++;
        } else {
            $rows[] = array('+', $j + 1, $b[$j++]);
            $last = $i - 1;
        }
    }
    if ($rows) {
        for ($s = 0; $s < 2 && isset($a[$i], $b[$j]); $s++, $i++, $j++) $rows[] = array(' ', $j + 1, $b[$j]);
    }
    return $rows;
}

/* ------------------------------------------------------------------ 서버 검사 */

/**
 * PHP 가 사이트 파일을 바꿀 수 있는지 시험 파일로 직접 해 본다. 사이트의 원래 파일은 건드리지 않는다.
 * 바꿀 수 있으면 빈 값, 아니면 이유를 돌려준다.
 */
function g5_update_write_problem($root, $plan)
{
    // 바꾸거나 지울 파일과 폴더. 새로 생기는 폴더는 이미 있는 위쪽 폴더를 본다.
    $dirs = array('' => true);
    foreach (array('replace', 'add', 'delete', 'choose') as $do) {
        foreach ($plan[$do] as $path) {
            if ($do !== 'add' && !is_writable($root . '/' . $path)) return $path . ' 파일을 바꿀 수 없습니다.';
            $dir = dirname($path);
            while ($dir !== '.' && !file_exists($root . '/' . $dir)) $dir = dirname($dir);
            $dirs[$dir === '.' ? '' : $dir] = true;
        }
    }
    $dirs['release'] = true;
    foreach (array_keys($dirs) as $dir) {
        if (!is_dir($root . '/' . $dir) || !is_writable($root . '/' . $dir)) return ($dir === '' ? '사이트' : $dir) . ' 폴더에 쓸 수 없습니다.';
    }

    $one = $root . '/.g5-update-' . bin2hex(random_bytes(8)) . '.tmp';
    $two = $root . '/.g5-update-' . bin2hex(random_bytes(8)) . '.tmp';
    $ok = @file_put_contents($one, 'old') === 3 && @file_put_contents($two, 'new') === 3 && @rename($two, $one) && @file_get_contents($one) === 'new';
    $owner = $ok ? @fileowner($one) : false;
    if (file_exists($one)) $ok = @unlink($one) && $ok;
    if (file_exists($two)) $ok = @unlink($two) && $ok;
    if (!$ok) return '사이트 폴더에서 시험 파일을 만들고 바꾸고 지우지 못했습니다.';

    // 권한을 777 로 연 서버에서는 PHP 가 만든 파일을 나중에 FTP 로 고칠 수 없다.
    if (DIRECTORY_SEPARATOR === '/' && $owner !== @fileowner($root . '/common.php')) return 'PHP가 만든 파일의 주인이 사이트 파일의 주인과 다릅니다.';
    return '';
}

// 새 버전까지 가려면 실행해야 하는 DB 변경의 이름. 알 수 없으면 null
function g5_update_pending_migrations($release)
{
    include_once G5_LIB_PATH . '/migration.lib.php';
    $done = array();
    foreach (g5_migration_status() as $row) {
        if (isset($row['error'])) return null;
        $done[$row['id']] = !$row['checksum_changed'] && ($row['status'] === 'unrecorded' || g5_migration_status_complete($row['status']));
    }
    $ids = array();
    foreach ($release['migrations'] as $row) {
        if (empty($done[$row['id']])) $ids[] = $row['id'];
    }
    return $ids;
}

/**
 * 확인 화면에 보여 줄 것을 모은다.
 * checks 는 array('ok'|'warn'|'fail', 제목, 설명) 이고, 앞의 검사가 하나라도 fail 이면 파일은 비교하지 않는다.
 * $path 를 주면 차이를 보여줄 그 파일 하나만 비교하고 끝낸다.
 */
function g5_update_review($version, $latest, $path = '')
{
    $checks = array();
    $review = array('version' => $version, 'release' => null, 'checks' => &$checks, 'plan' => null, 'migrations' => null, 'json' => '', 'configs' => array(), 'config_errors' => array(), 'old' => array(), 'new' => array());

    // 1. 사이트
    if (file_exists(G5_PATH . '/.git')) {
        $checks[] = array('fail', 'Git으로 설치한 사이트입니다', '이 화면 대신 git pull로 업데이트해 주세요.');
        return $review;
    }
    if (str_replace('\\', '/', G5_DATA_PATH) !== str_replace('\\', '/', G5_PATH) . '/data') {
        $checks[] = array('fail', 'data 폴더의 이름을 바꾼 사이트입니다', '업데이트는 data 폴더를 쓰는 사이트에서만 됩니다.');
        return $review;
    }
    $file = G5_PATH . '/release/files.json';
    if (!is_file($file)) {
        $checks[] = array('fail', '설치한 버전의 파일 목록이 없습니다', 'release/files.json이 없으면 무엇을 고쳤는지 알 수 없습니다. 이번 한 번은 새 버전을 직접 받아 덮어써 주세요.');
        return $review;
    }

    // 2. 배포본
    try {
        $review['old'] = g5_update_read_files((string) file_get_contents($file), G5_PRO_VER);
    } catch (Exception $e) {
        $checks[] = array('fail', '설치한 버전의 파일 목록을 쓸 수 없습니다', $e->getMessage());
        return $review;
    }
    try {
        if ($latest['version'] === $version) {
            $review['json'] = g5_update_saved_json();
        } else {
            $review['json'] = g5_update_get_asset($version, 'release.json', G5_UPDATE_MAX_INFO, 10);
        }
        $release = g5_update_read_release($review['json']);
        if ($release['version'] !== $version) throw new Exception('고른 버전과 받은 버전이 다릅니다.');
        $json = g5_update_get_files_json($release);
        $review['new'] = g5_update_read_files($json, $version);
        $review['release'] = $release;
    } catch (Exception $e) {
        $checks[] = array('fail', '배포본을 확인하지 못했습니다', $e->getMessage());
        return $review;
    }
    if ($path !== '') {
        $one = array($path => true);
        $review['plan'] = g5_update_plan(G5_PATH, array_intersect_key($review['old'], $one), array_intersect_key($review['new'], $one));
        return $review;
    }
    $checks[] = array('ok', '배포본의 정보와 파일 목록', '맞음');

    // 3. 서버
    $need = $release['requires'];
    $checks[] = array(version_compare(PHP_VERSION, $need['php'], '>=') ? 'ok' : 'fail', 'PHP ' . PHP_VERSION, $need['php'] . ' 이상');
    $row = sql_fetch(' select version() as v ');
    $db = preg_replace('/^5\.5\.5-(?=\d)/', '', (string) $row['v']);
    $checks[] = array(version_compare(preg_replace('/[^0-9.].*$/', '', $db), $need['mysql'], '>=') ? 'ok' : 'fail', 'DB ' . $db, $need['mysql'] . ' 이상');
    $off = array();
    foreach (array_unique(array_merge($need['extensions'], array('curl', 'zip'))) as $name) {
        if (!extension_loaded($name)) $off[] = $name;
    }
    $checks[] = $off ? array('fail', 'PHP 확장 ' . implode(', ', $off) . ' 꺼짐', '호스팅 업체에 켜 달라고 요청해 주세요.') : array('ok', 'PHP 확장 기능', '모두 켜짐');
    if (version_compare(G5_PRO_VER, $need['update_from'], '<')) {
        $checks[] = array('fail', '한 번에 올릴 수 없습니다', $need['update_from'] . ' 버전으로 먼저 올려 주세요.');
    }

    // 4. 파일
    $review['plan'] = g5_update_plan(G5_PATH, $review['old'], $review['new']);
    $problem = g5_update_write_problem(G5_PATH, $review['plan']);
    $checks[] = $problem === '' ? array('ok', '사이트 파일 바꾸기', '가능') : array('fail', '이 서버에서는 업데이트할 수 없습니다', '사이트의 PHP가 파일을 바꿀 수 없습니다. ' . $problem);

    $size = $release['package']['size'];
    foreach (array('replace', 'delete', 'choose') as $do) {
        foreach ($review['plan'][$do] as $path) $size += (int) @filesize(G5_PATH . '/' . $path);
    }
    $free = function_exists('disk_free_space') ? @disk_free_space(G5_DATA_PATH) : false;
    if ($free === false || $free === null) {
        $checks[] = array('warn', '남은 용량을 알 수 없습니다', '호스팅 관리 화면에서 ' . ceil($size * 2 / 1048576) . 'MB 이상 남았는지 확인해 주세요.');
    } else {
        $checks[] = array($free >= $size * 2 ? 'ok' : 'fail', $free >= $size * 2 ? '서버의 남은 용량' : '서버의 남은 용량이 부족합니다', ceil($size * 2 / 1048576) . 'MB 이상 필요');
    }

    // 5. DB 변경과 설정값
    $review['migrations'] = g5_update_pending_migrations($release);
    foreach (array_intersect(array('config.php', 'shop.config.php'), $review['plan']['choose']) as $path) {
        if (!isset($review['old'][$path], $review['new'][$path])) continue;
        try {
            $moved = g5_update_move_config(
                g5_update_get_source_file(G5_PRO_VER, $path, $review['old'][$path]),
                (string) file_get_contents(G5_PATH . '/' . $path),
                g5_update_get_source_file($version, $path, $review['new'][$path])
            );
            if ($moved) $review['configs'][$path] = $moved['values'];
        } catch (Exception $e) {
            $review['config_errors'][$path] = $e->getMessage();
        }
    }
    return $review;
}

// 새 버전의 files.json 을 받는다. 지문이 이름에 들어 있어 한 번 받은 것은 다시 받지 않는다.
function g5_update_get_files_json($release)
{
    $hash = $release['files']['sha256'];
    $file = g5_update_path() . '/files-' . $hash . '.json';
    $json = is_file($file) ? (string) file_get_contents($file) : '';
    if (hash('sha256', $json) === $hash) return $json;

    $json = g5_update_get_asset($release['version'], 'files.json', min(G5_UPDATE_MAX_FILES, $release['files']['size']), 15);
    if (hash('sha256', $json) !== $hash) throw new Exception('파일 목록의 지문이 다릅니다.');
    foreach ((array) glob(g5_update_path() . '/files-*.json') as $old) @unlink($old);
    g5_update_save('files-' . $hash . '.json', $json);
    return $json;
}

// 고친 파일의 차이. 제목 => g5_update_diff() 의 결과
function g5_update_file_diffs($review, $path)
{
    $mine = @file_get_contents(G5_PATH . '/' . $path);
    if ($mine === false) throw new Exception('서버의 파일을 읽지 못했습니다.');
    $old = isset($review['old'][$path]) ? g5_update_get_source_file(G5_PRO_VER, $path, $review['old'][$path]) : null;
    $new = isset($review['new'][$path]) ? g5_update_get_source_file($review['version'], $path, $review['new'][$path]) : null;
    foreach (array($mine, $old, $new) as $body) {
        if ($body !== null && strpos($body, "\0") !== false) throw new Exception('글자 파일이 아니어서 차이를 보여줄 수 없습니다.');
    }
    if ($old === null) return array('내 파일에서 새 버전으로 바뀌는 곳' => g5_update_diff($mine, $new));
    $diffs = array('내가 고친 곳' => g5_update_diff($old, $mine));
    if ($new !== null) $diffs['새 버전에서 바뀐 곳'] = g5_update_diff($old, $new);
    return $diffs;
}
