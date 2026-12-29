<?php
/**
 * 배포본을 만든다. 만들기만 하고 GitHub에는 아무것도 올리지 않는다.
 *
 *   php tools/make_release.php --test                시험용 키로 지금 커밋을 묶는다
 *   php tools/make_release.php --key=<비밀 키 파일>   태그의 커밋을 진짜 키로 묶는다
 *
 * 커밋된 파일만 읽는다. 저장하지 않은 작업은 들어가지 않는다.
 * 버전, 이력, 조건은 release/info.json에 적는다. 형식은 docs/update-design.md를 따른다.
 */
if (PHP_SAPI !== 'cli') { header('HTTP/1.0 404 Not Found'); exit; }

const PRODUCT = 'gnuboard5-responsive';
const FILES_JSON = 'release/files.json';
const KEYS_PHP = 'release/keys.php';
const JSON_STYLE = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR;

function fail($message) { throw new RuntimeException($message); }

function run(array $command, $input = '')
{
    $out = tmpfile();
    $err = tmpfile();
    $process = proc_open($command, array(0 => array('pipe', 'r'), 1 => $out, 2 => $err), $pipes, dirname(__DIR__));
    if (!$process) fail('실행하지 못했습니다: ' . $command[0]);
    fwrite($pipes[0], $input);
    fclose($pipes[0]);
    $code = proc_close($process);
    rewind($out);
    rewind($err);
    if ($code !== 0) fail($command[0] . ' 오류: ' . trim(stream_get_contents($err)));
    return stream_get_contents($out);
}

function git(...$arguments) { return run(array_merge(array('git'), $arguments)); }

function check_version($version, $where)
{
    if (!is_string($version) || !preg_match('/^(0|[1-9]\d*)\.(0|[1-9]\d*)\.(0|[1-9]\d*)$/', $version)) fail("$where 의 버전은 1.2.3 형식이어야 합니다.");
    return $version;
}

function check_path($path, $mode)
{
    if ($mode !== '100644' && $mode !== '100755') fail("심볼릭 링크나 서브모듈은 배포할 수 없습니다: $path");
    if ($path === '' || $path[0] === '/' || preg_match('#[\\\\:\x00-\x1f]|//|(^|/)\.\.?(/|$)#', $path)) fail("쓸 수 없는 파일 이름입니다: $path");
    if (strpos($path, 'data/') === 0) fail("data/의 파일은 배포할 수 없습니다: $path");
}

/** 커밋에서 배포할 파일을 읽는다. array(경로 => array('mode' => , 'body' => )) */
function read_commit($commit, $work)
{
    $modes = array();
    foreach (explode("\0", rtrim(git('ls-tree', '-r', '-z', $commit), "\0")) as $line) {
        if (!preg_match('/^(\d+) \w+ [0-9a-f]+\t(.+)$/s', $line, $m)) fail('파일 목록을 읽지 못했습니다.');
        $modes[$m[2]] = $m[1];
    }

    // 윈도의 줄바꿈 설정이 내용을 바꾸지 않게 하고, .gitattributes의 export-ignore를 따른다.
    $archive = "$work/commit.zip";
    git('-c', 'core.autocrlf=false', '-c', 'core.eol=lf', 'archive', '--format=zip', "--output=$archive", $commit);
    $zip = new ZipArchive();
    if ($zip->open($archive, ZipArchive::RDONLY) !== true) fail('git이 만든 압축 파일을 열지 못했습니다.');
    $files = array();
    $lower = array();
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $path = $zip->getNameIndex($i);
        if (substr($path, -1) === '/') continue;
        if (strpos($path, 'theme/') === 0 && strpos($path, 'theme/basic/') !== 0) continue;
        if (!isset($modes[$path])) fail("커밋에 없는 파일입니다: $path");
        check_path($path, $modes[$path]);
        $key = mb_strtolower($path, 'UTF-8');
        if (isset($lower[$key])) fail("대소문자만 다른 파일이 있습니다: $path");
        $lower[$key] = true;
        $body = $zip->getFromIndex($i);
        if ($body === false) fail("파일을 읽지 못했습니다: $path");
        $files[$path] = array('mode' => $modes[$path], 'body' => $body);
    }
    $zip->close();
    if (isset($files[FILES_JSON])) fail(FILES_JSON . '은 이 도구가 만듭니다. 커밋에서 빼 주십시오.');
    return $files;
}

function file_list($version, array $files)
{
    $list = array();
    foreach ($files as $path => $file) {
        $item = array('sha256' => hash('sha256', $file['body']));
        // NUL이 없으면 글자 파일로 본다.
        if (strpos($file['body'], "\0") === false) $item['sha256_lf'] = hash('sha256', str_replace("\r\n", "\n", $file['body']));
        $item['size'] = strlen($file['body']);
        if ($file['mode'] === '100755') $item['mode'] = '0755';
        $list[$path] = $item;
    }
    return json_encode(array('format' => 1, 'version' => $version, 'files' => $list), JSON_STYLE) . "\n";
}

function read_constant(array $files, $name)
{
    if (!preg_match("/^define\\('" . $name . "', '([^']*)'\\);/m", $files['version.php']['body'], $m)) fail("version.php에 {$name}이 없습니다.");
    return $m[1];
}

function check_texts($list, $where)
{
    if (!is_array($list)) fail("release/info.json의 $where 은 목록이어야 합니다.");
    foreach ($list as $text) if (!is_string($text) || trim($text) === '') fail("release/info.json의 $where 에 빈 글이 있습니다.");
    return array_values($list);
}

/** release/info.json을 확인하고 release.json의 내용을 만든다. 압축 파일의 지문은 나중에 채운다. */
function release_info($version, $gnuboard, array $files, array $info)
{
    $history = array();
    $before = null;
    foreach (isset($info['history']) ? $info['history'] : array() as $entry) {
        $v = check_version(isset($entry['version']) ? $entry['version'] : null, 'release/info.json의 history');
        if ($before !== null && !version_compare($v, $before, '<')) fail("history는 새 버전부터 적고 같은 번호를 두 번 쓰지 않습니다: $v");
        $before = $v;
        $date = isset($entry['released_at']) ? DateTime::createFromFormat(DateTime::ATOM, $entry['released_at']) : false;
        if (!$date || $date->format(DateTime::ATOM) !== $entry['released_at']) fail("$v 의 released_at은 2027-01-20T10:00:00+09:00 형식이어야 합니다.");
        if (!isset($entry['security'], $entry['withdrawn']) || !is_bool($entry['security']) || !is_bool($entry['withdrawn'])) fail("$v 의 security와 withdrawn은 true나 false여야 합니다.");
        $summary = check_texts(isset($entry['summary']) ? $entry['summary'] : null, "$v summary");
        if (!$summary) fail("$v 의 summary가 비어 있습니다.");
        $history[] = array('version' => $v, 'tag' => "responsive-v$v", 'released_at' => $entry['released_at'], 'security' => $entry['security'], 'withdrawn' => $entry['withdrawn'], 'summary' => $summary);
    }
    if (!$history || $history[0]['version'] !== $version) fail("release/info.json의 첫 history가 version.php의 $version 과 다릅니다.");
    if ($history[0]['withdrawn']) fail('지금 내는 버전이 배포 취소로 적혀 있습니다.');

    $requires = $info['requires'];
    foreach (array('php', 'mysql', 'update_from') as $name) check_version(isset($requires[$name]) ? $requires[$name] : null, "requires.$name");
    if (version_compare($requires['update_from'], $version, '>')) fail('requires.update_from이 이번 버전보다 높습니다.');
    $requires['extensions'] = check_texts(isset($requires['extensions']) ? $requires['extensions'] : null, 'requires.extensions');

    // 첫 릴리스 전부터 있던 변경은 이전 버전의 코드로 확인한 적이 없으므로 false로 둔다.
    $baseline = isset($info['baseline_migration']) ? $info['baseline_migration'] : '';
    $decided = isset($info['old_code_ok']) ? $info['old_code_ok'] : array();
    $migrations = array();
    foreach (array_keys($files) as $path) {
        if (!preg_match('#^migrations/([^/]+)\.sql$#', $path, $m)) continue;
        $id = $m[1];
        if (isset($decided[$id])) {
            if (!is_bool($decided[$id])) fail("old_code_ok의 $id 는 true나 false여야 합니다.");
            $ok = $decided[$id];
            unset($decided[$id]);
        } elseif (strcmp($id, $baseline) <= 0) {
            $ok = false;
        } else {
            fail("새 DB 변경 $id 의 old_code_ok를 release/info.json에 정해 주십시오.");
        }
        $migrations[] = array('id' => $id, 'old_code_ok' => $ok);
    }
    if ($baseline !== '' && !isset($files["migrations/$baseline.sql"])) fail("baseline_migration에 적은 파일이 없습니다: $baseline");
    if ($decided) fail('old_code_ok에 없는 DB 변경이 적혀 있습니다: ' . implode(', ', array_keys($decided)));

    return array(
        'format' => 1, 'product' => PRODUCT, 'version' => $version, 'tag' => "responsive-v$version", 'released_at' => $history[0]['released_at'],
        'gnuboard_version' => $gnuboard, 'requires' => $requires, 'package' => null, 'files' => null, 'migrations' => $migrations,
        'server_settings' => check_texts(isset($info['server_settings']) ? $info['server_settings'] : array(), 'server_settings'),
        'notices' => check_texts(isset($info['notices']) ? $info['notices'] : array(), 'notices'),
        'history' => $history
    );
}

function write_package($target, array $files, $time)
{
    $zip = new ZipArchive();
    if ($zip->open($target, ZipArchive::CREATE | ZipArchive::EXCL) !== true) fail("압축 파일을 만들지 못했습니다: $target");
    foreach ($files as $path => $file) {
        if (!$zip->addFromString($path, $file['body'], ZipArchive::FL_ENC_UTF_8)) fail("압축하지 못했습니다: $path");
        // 같은 커밋이면 언제 만들어도 같은 압축 파일이 나오게 시각을 커밋에 맞춘다.
        $zip->setMtimeName($path, $time);
        $zip->setExternalAttributesName($path, ZipArchive::OPSYS_UNIX, octdec($file['mode']) << 16);
    }
    if (!$zip->close()) fail('압축 파일을 저장하지 못했습니다.');
}

function asset($file) { return array('name' => basename($file), 'size' => filesize($file), 'sha256' => hash_file('sha256', $file)); }

function openssl_path()
{
    $names = PHP_OS_FAMILY === 'Windows'
        ? array('C:\\Program Files\\Git\\mingw64\\bin\\openssl.exe', 'C:\\Program Files\\Git\\usr\\bin\\openssl.exe', 'C:\\xampp\\apache\\bin\\openssl.exe')
        : array('/usr/bin/openssl', '/usr/local/bin/openssl', '/opt/homebrew/bin/openssl');
    foreach ($names as $name) if (is_file($name)) return $name;
    return 'openssl';
}

/** 암호는 openssl이 직접 묻는다. 이 도구는 암호를 받지도 적지도 않는다. */
function sign_file($file, $key, $work)
{
    $signature = "$work/release.sig";
    $process = proc_open(array(openssl_path(), 'dgst', '-sha256', '-sign', $key, '-out', $signature, $file), array(STDIN, STDOUT, STDERR), $pipes);
    if (!$process || proc_close($process) !== 0 || !is_file($signature)) fail('서명하지 못했습니다.');
    return base64_encode(file_get_contents($signature)) . "\n";
}

function make_test_key($file)
{
    if (is_file($file)) return;
    run(array(openssl_path(), 'genpkey', '-quiet', '-algorithm', 'RSA', '-pkeyopt', 'rsa_keygen_bits:3072', '-out', $file));
}

function read_keys($body, $work)
{
    $file = "$work/keys.php";
    file_put_contents($file, $body);
    $keys = include $file;
    if (!is_array($keys) || !$keys) fail(KEYS_PHP . '에 공개 키가 없습니다. 진짜 키를 만들기 전에는 --test로만 만들 수 있습니다.');
    foreach ($keys as $name => $pem) {
        $key = openssl_pkey_get_public($pem);
        $detail = $key ? openssl_pkey_get_details($key) : false;
        if (!$detail || $detail['type'] !== OPENSSL_KEYTYPE_RSA || $detail['bits'] < 3072) fail(KEYS_PHP . "의 $name 은 3072비트 이상의 RSA 공개 키여야 합니다.");
    }
    return $keys;
}

/** 사이트가 확인하는 순서 그대로 결과물을 처음부터 다시 읽는다. */
function verify_release($dir, $version, array $keys, $work)
{
    $json = file_get_contents("$dir/release.json");
    $signature = base64_decode(trim(file_get_contents("$dir/release.json.sig")), true);
    $signed = false;
    foreach ($keys as $pem) if ($signature !== false && openssl_verify($json, $signature, $pem, OPENSSL_ALGO_SHA256) === 1) $signed = true;
    if (!$signed) fail('배포본에 든 공개 키로 서명이 확인되지 않습니다.');
    $release = json_decode($json, true, 32, JSON_THROW_ON_ERROR);
    if ($release['version'] !== $version) fail('release.json의 버전이 다릅니다.');
    foreach (array('package', 'files') as $name) {
        if (asset("$dir/" . $release[$name]['name']) !== $release[$name]) fail($release[$name]['name'] . '의 지문이 다릅니다.');
    }
    $list = json_decode(file_get_contents("$dir/files.json"), true, 32, JSON_THROW_ON_ERROR);
    $zip = new ZipArchive();
    if ($zip->open("$dir/" . $release['package']['name'], ZipArchive::RDONLY | ZipArchive::CHECKCONS) !== true) fail('압축 파일이 깨졌습니다.');
    if ($zip->numFiles !== count($list['files']) + 1) fail('압축 파일과 files.json의 파일 수가 다릅니다.');
    if ($zip->getFromName(FILES_JSON) !== file_get_contents("$dir/files.json")) fail('압축 파일 안의 files.json이 다릅니다.');
    foreach ($list['files'] as $path => $item) {
        $body = $zip->getFromName($path);
        if ($body === false || strlen($body) !== $item['size'] || hash('sha256', $body) !== $item['sha256']) fail("압축 파일 안의 파일이 다릅니다: $path");
    }
    if (read_keys($zip->getFromName(KEYS_PHP), $work) !== $keys) fail('배포본에 든 공개 키가 다릅니다.');
    $zip->close();
    return $release;
}

function remove_dir($dir)
{
    foreach (array_diff(scandir($dir), array('.', '..')) as $name) {
        $path = "$dir/$name";
        is_dir($path) && !is_link($path) ? remove_dir($path) : unlink($path);
    }
    rmdir($dir);
}

function main()
{
    if (PHP_VERSION_ID < 80000) fail('이 도구는 PHP 8.0 이상에서 실행합니다.');
    foreach (array('zip', 'openssl', 'mbstring') as $name) if (!extension_loaded($name)) fail("PHP의 $name 확장이 꺼져 있습니다. php -d extension=$name 으로 실행해 보십시오.");
    $options = getopt('', array('test', 'key:'), $rest);
    if ($rest !== $GLOBALS['argc'] || isset($options['test']) === isset($options['key'])) fail("사용법:\n  php tools/make_release.php --test\n  php tools/make_release.php --key=<비밀 키 파일>");
    $test = isset($options['test']);

    $head = trim(git('rev-parse', 'HEAD'));
    if (!preg_match("/^define\\('G5_RESPONSIVE_VER', '([^']*)'\\);/m", git('show', "$head:version.php"), $m)) fail('version.php에 G5_RESPONSIVE_VER이 없습니다.');
    $version = check_version($m[1], 'version.php');
    $commit = $head;
    if (!$test) {
        $tag = "responsive-v$version";
        try { $commit = trim(git('rev-parse', '--verify', "refs/tags/$tag^{commit}")); } catch (RuntimeException $e) { fail("태그 $tag 가 없습니다."); }
        if ($commit !== $head) fail("태그 $tag 와 지금 커밋이 다릅니다.");
        if (!is_file($options['key'])) fail('비밀 키 파일이 없습니다.');
        $root = str_replace('\\', '/', realpath(dirname(__DIR__))) . '/';
        if (stripos(str_replace('\\', '/', realpath($options['key'])), $root) === 0) fail('비밀 키는 저장소 밖에 보관해야 합니다.');
    }

    $dist = dirname(__DIR__) . '/dist';
    $target = $dist . '/' . ($test ? 'test-' : '') . $version;
    if (!is_dir($dist) && !mkdir($dist)) fail('dist 폴더를 만들지 못했습니다.');
    if (!$test && file_exists($target)) fail("이미 만든 배포본이 있습니다: $target");
    $work = $dist . '/.work-' . bin2hex(random_bytes(6));
    mkdir($work);
    try {
        $files = read_commit($commit, $work);
        $gnuboard = check_version(read_constant($files, 'G5_GNUBOARD_VER'), 'version.php의 공식');
        if (!isset($files[KEYS_PHP], $files['release/.htaccess'])) fail('release/ 폴더의 파일이 빠졌습니다.');
        $info = json_decode(git('show', "$commit:release/info.json"), true, 32, JSON_THROW_ON_ERROR);
        $release = release_info($version, $gnuboard, $files, $info);

        $key = $test ? "$dist/test-key.pem" : $options['key'];
        if ($test) {
            // 시험용 배포본에는 시험용 공개 키만 넣는다. 진짜 사이트는 이 서명을 받아들이지 않는다.
            make_test_key($key);
            $public = run(array(openssl_path(), 'pkey', '-in', $key, '-pubout'));
            $files[KEYS_PHP]['body'] = "<?php\n// 시험용 배포본의 공개 키\nreturn " . var_export(array('test' => str_replace("\r\n", "\n", $public)), true) . ";\n";
        }
        $keys = read_keys($files[KEYS_PHP]['body'], $work);

        ksort($files, SORT_STRING);
        $out = "$work/out";
        mkdir($out);
        $list = file_list($version, $files);
        file_put_contents("$out/files.json", $list);
        $files[FILES_JSON] = array('mode' => '100644', 'body' => $list);
        $package = "$out/" . PRODUCT . "-$version.zip";
        write_package($package, $files, (int) trim(git('log', '-1', '--format=%ct', $commit)));
        $release['package'] = asset($package);
        $release['files'] = asset("$out/files.json");
        file_put_contents("$out/release.json", json_encode($release, JSON_STYLE) . "\n");
        file_put_contents("$out/release.json.sig", sign_file("$out/release.json", $key, $work));
        $sums = '';
        foreach (array(basename($package), 'files.json', 'release.json', 'release.json.sig') as $name) $sums .= hash_file('sha256', "$out/$name") . "  $name\n";
        file_put_contents("$out/SHA256SUMS", $sums);

        verify_release($out, $version, $keys, $work);
        if ($test && is_dir($target)) remove_dir($target);
        if (!rename($out, $target)) fail("결과를 옮기지 못했습니다: $target");
    } finally {
        remove_dir($work);
    }

    printf("%s배포본 %s을 만들었습니다. GitHub에는 올리지 않았습니다.\n", $test ? '시험용 ' : '', $version);
    printf("  커밋   %s\n  파일   %d개\n  DB     변경 %d개\n  크기   %.1fMB\n  폴더   %s\n", substr($commit, 0, 9), count($files), count($release['migrations']), $release['package']['size'] / 1048576, str_replace('\\', '/', realpath($target)));
    if (trim(git('status', '--porcelain')) !== '') echo "  알림   커밋하지 않은 변경은 들어가지 않았습니다.\n";
}

try {
    main();
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}
