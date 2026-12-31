<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

if( ! function_exists('array_map_deep') ){
    // multi-dimensional array에 사용자지정 함수적용
    function array_map_deep($fn, $array)
    {
        if(is_array($array)) {
            foreach($array as $key => $value) {
                if(is_array($value)) {
                    $array[$key] = array_map_deep($fn, $value);
                } else {
                    $array[$key] = call_user_func($fn, $value);
                }
            }
        } else {
            $array = call_user_func($fn, $array);
        }

        return $array;
    }
}

if( ! function_exists('safe_install_string_check') ){
    function safe_install_string_check( $str, $is_json=false ) {
        $is_check = false;

        if(preg_match('#\);(passthru|eval|pcntl_exec|exec|system|popen|fopen|fsockopen|file|file_get_contents|readfile|unlink|include|include_once|require|require_once)\s?#i', $str)) {
            $is_check = true;
        }

        if(preg_match('#\$_(get|post|request)\s?\[.*?\]\s?\)#i', $str)){
            $is_check = true;
        }

        if($is_check){
            $msg = "입력한 값에 안전하지 않는 문자가 포함되어 있습니다. 설치를 중단합니다.";

            if($is_json){
                die(install_json_msg($msg));
            }

            die($msg);
        }

        // 비밀번호의 역슬래시가 빠지면 접속할 수 없으므로 입력한 그대로 쓴다.
        return $str;
    }
}

if( ! function_exists('install_json_msg') ){
    function install_json_msg($msg, $type='error'){

        $error_msg = ($type==='error') ? $msg : '';
        $success_msg = ($type==='success') ? $msg : '';
        $exists_msg = ($type==='exists') ? $msg : '';

        return json_encode(array('error'=>$error_msg, 'success'=>$success_msg, 'exists'=>$exists_msg));
    }
}

if( ! function_exists('install_error_log') ){
    function install_error_log($message) {
        $err_file = isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '';
        @error_log('[g5 install] '.$message.' | file: '.$err_file);
    }
}

if( ! function_exists('install_html_escape') ){
    function install_html_escape($str) {
        return htmlspecialchars((string) $str, ENT_QUOTES, 'UTF-8');
    }
}

if( ! function_exists('install_db_error') ){
    function install_db_error($link=null) {
        if ($link) {
            return mysqli_errno($link).' : '.mysqli_error($link);
        }

        return mysqli_connect_errno().' : '.mysqli_connect_error();
    }
}

if( ! function_exists('install_db_query') ){
    function install_db_query($sql, $link) {
        return @mysqli_query($link, $sql);
    }
}

// 긴 색인을 받지 않는 저장 방식(MyISAM 등)에서 테이블을 만들지 못했을 때 쓸 SQL. 바꿀 것이 없으면 빈 문자열
if( ! function_exists('install_short_index_sql') ){
    function install_short_index_sql($sql, $errno) {
        if ($errno != 1071 && $errno != 1709) return '';
        $short = str_replace('`ct_status`,`io_type`,`io_id`,`ct_qty`)', '`ct_status`(10))', $sql);
        return $short === $sql ? '' : $short;
    }
}

if( ! function_exists('install_db_fetch_row') ){
    function install_db_fetch_row($result) {
        if (!$result) {
            return false;
        }

        return mysqli_fetch_row($result);
    }
}

if( ! function_exists('install_db_num_rows') ){
    function install_db_num_rows($result) {
        if (!$result) {
            return 0;
        }

        return mysqli_num_rows($result);
    }
}

if( ! function_exists('install_db_connect') ){
    function install_db_connect($host, $user, $pass, $db) {
        $result = array('link'=>false, 'error'=>'', 'message'=>'');

        if (!function_exists('mysqli_connect')) {
            $result['message'] = 'PHP mysqli 확장이 설치되어 있지 않습니다.';
            return $result;
        }

        mysqli_report(MYSQLI_REPORT_OFF);

        $link = @mysqli_connect($host, $user, $pass);
        if (!$link) {
            $result['error'] = install_db_error();
            $result['message'] = 'DB에 접속하지 못했습니다. DB 아이디, 비밀번호, 주소를 확인해 주세요.';
            return $result;
        }

        if (!@mysqli_select_db($link, $db)) {
            $result['link'] = $link;
            $result['error'] = install_db_error($link);
            $result['message'] = 'DB를 찾지 못했습니다. DB 이름을 확인해 주세요.';
            return $result;
        }

        $result['link'] = $link;
        return $result;
    }
}

// 설치 화면의 위쪽. $step 은 지금 단계(0 확인, 1 정보 입력, 2 설치, 3 모두 끝남)이고, 단계가 없는 안내 화면은 -1 이다.
if( ! function_exists('install_page_head') ){
    function install_page_head($title, $step=-1, $class='') {
?>
<!doctype html>
<html lang="ko">
<head>
<meta charset="utf-8">
<?php if (defined('G5_INSTALL_STEP_DIR')) { ?>
<base href="../">
<?php } ?>
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="color-scheme" content="light dark">
<title><?php echo install_html_escape($title.' - '.G5_RESPONSIVE_NAME.' 설치'); ?></title>
<link rel="icon" href="../img/g5plus/icon.svg" type="image/svg+xml">
<link rel="stylesheet" href="install.css?ver=<?php echo G5_RESPONSIVE_VER; ?>">
</head>
<body>
<div class="ins_wrap<?php echo $class ? ' '.$class : ''; ?>">
<header class="ins_head">
    <svg class="ins_logo ins_logo_wide" viewBox="0 -13 504 113" aria-hidden="true"><path d="M81.4 23.6A41 41 0 1 0 91 50H56M175 9H131V44H151.5A23.5 23.5 0 0 1 151.5 91H123"/><path class="plus" d="M175 9H219M197 -13V31M253 100V9H280A24 24 0 0 1 280 57H253M337 0V100M370 28V65A26 26 0 0 0 422 65V28M422 28V100M494 37H466.5A13.5 13.5 0 0 0 466.5 64H480.5A13.5 13.5 0 0 1 480.5 91H452"/></svg>
    <svg class="ins_logo ins_logo_short" viewBox="0 -13 219 113" aria-hidden="true"><path d="M81.4 23.6A41 41 0 1 0 91 50H56M175 9H131V44H151.5A23.5 23.5 0 0 1 151.5 91H123"/><path class="plus" d="M175 9H219M197 -13V31"/></svg>
    <span><?php echo G5_RESPONSIVE_NAME.' '.G5_RESPONSIVE_VER; ?></span>
</header>
<?php if ($step >= 0) { ?>
<ol class="ins_steps">
    <?php foreach (array('확인', '정보 입력', '설치') as $i => $name) { ?>
    <li<?php echo $i < $step ? ' class="done"' : ($i === $step ? ' class="on" aria-current="step"' : ''); ?>><?php echo $name; ?></li>
    <?php } ?>
</ol>
<?php } ?>
<main>
<?php
    }
}

if( ! function_exists('install_page_tail') ){
    function install_page_tail() {
?>
</main>
</div>
</body>
</html>
<?php
    }
}

// 접두사로 시작하는 테이블. 다른 사이트의 자료를 덮어쓰지 않도록 설치하기 전에 확인한다.
// 조회하지 못하면 false 를 돌려준다. DB 서버에 따라 대소문자를 가리지 않으므로 여기서도 가리지 않는다.
if( ! function_exists('install_find_tables') ){
    function install_find_tables($link, $prefixes) {
        $result = install_db_query('SHOW TABLES', $link);
        if (!$result) {
            install_error_log('table list failed: '.install_db_error($link));
            return false;
        }

        $tables = array();
        while ($row = install_db_fetch_row($result)) {
            foreach ($prefixes as $prefix) {
                if ($prefix !== '' && stripos($row[0], $prefix) === 0) {
                    $tables[] = $row[0];
                    break;
                }
            }
        }

        return $tables;
    }
}

// 사용자가 확인한 테이블 목록과 지울 때의 목록이 같은지 비교하는 값
if( ! function_exists('install_tables_key') ){
    function install_tables_key($tables) {
        sort($tables);

        return md5(implode("\n", $tables));
    }
}

// 새로 설치하기 전에 확인받은 테이블을 지운다.
if( ! function_exists('install_drop_tables') ){
    function install_drop_tables($link, $tables) {
        $result = install_db_query("SHOW FULL TABLES WHERE Table_type = 'VIEW'", $link);
        if (!$result) return false;

        $views = array();
        while ($row = install_db_fetch_row($result)) $views[] = $row[0];

        $ok = install_db_query('SET SESSION foreign_key_checks = 0', $link);
        foreach ($tables as $table) {
            if (!$ok) break;
            $ok = install_db_query((in_array($table, $views, true) ? 'DROP VIEW `' : 'DROP TABLE `').str_replace('`', '``', $table).'`', $link);
        }
        if (!$ok) install_error_log('drop tables failed: '.install_db_error($link));
        install_db_query('SET SESSION foreign_key_checks = 1', $link);

        return (bool) $ok;
    }
}

// 아직 아무 테이블도 쓰지 않는 접두사를 고른다. g5b_, g5c_ ... 순서이다.
if( ! function_exists('install_suggest_prefix') ){
    function install_suggest_prefix($link) {
        foreach (range('b', 'z') as $char) {
            if (install_find_tables($link, array('g5'.$char.'_')) === array()) {
                return 'g5'.$char.'_';
            }
        }

        return 'g5'.substr(md5(uniqid('', true)), 0, 6).'_';
    }
}

if( ! function_exists('install_fail_page') ){
    function install_fail_page($message, $link=null, $prefixes=array()) {
        global $install_tables_started;

        install_error_log($message);

        // 만들기 시작한 뒤에만 알린다. 그 전에 있던 테이블은 다른 사이트의 것이다.
        $tables = ($link && !empty($install_tables_started)) ? install_find_tables($link, $prefixes) : array();

        install_page_head('설치하지 못했습니다', 2);
?>
<h1>설치하지 못했습니다</h1>
<div class="ins_card">
    <p role="alert"><?php echo nl2br(install_html_escape($message)); ?></p>
</div>
<?php if ($tables) { ?>
<div class="ins_card">
    <p>이번에 만들던 테이블 <?php echo count($tables); ?>개가 DB에 남아 있습니다. 다시 설치할 때는 겹치지 않는 다른 이름을 권해 드립니다.</p>
    <details>
        <summary>남아 있는 테이블 보기</summary>
        <p class="ins_tables"><?php echo install_html_escape(implode("\n", $tables)); ?></p>
    </details>
</div>
<?php } ?>
<form method="post" action="info/">
    <input type="hidden" name="agree" value="동의함">
    <button type="submit" class="ins_btn">정보 다시 입력</button>
</form>
<?php
        install_page_tail();
        exit;
    }
}

if( ! function_exists('install_query_or_fail') ){
    function install_query_or_fail($sql, $link, $message, $prefixes=array()) {
        $result = install_db_query($sql, $link);

        if (!$result) {
            install_error_log($message.' | '.install_db_error($link).' | SQL: '.$sql);
            install_fail_page($message."\n서버 오류 로그를 확인해 주십시오.", $link, $prefixes);
        }

        return $result;
    }
}

if( ! function_exists('install_check_db_capability') ){
    function install_check_db_capability($link, $table_prefix) {
        $suffix = substr(md5(uniqid('', true)), 0, 12);
        $table = $table_prefix.'install_check_'.$suffix;
        $charset = preg_replace('/[^0-9a-z_]/i', '', G5_DB_CHARSET);
        $engine = '';

        if (!$charset) {
            $charset = 'utf8';
        }

        if (in_array(strtolower(G5_DB_ENGINE), array('innodb', 'myisam'))) {
            $engine = ' ENGINE='.G5_DB_ENGINE;
        }

        $checks = array(
            "CREATE TABLE `{$table}` (`id` int(11) NOT NULL){$engine} DEFAULT CHARSET={$charset}",
            "INSERT INTO `{$table}` (`id`) VALUES (1)",
            "ALTER TABLE `{$table}` ADD `memo` varchar(20) NOT NULL DEFAULT ''",
            "DROP TABLE `{$table}`"
        );

        for ($i=0; $i<count($checks); $i++) {
            if (!install_db_query($checks[$i], $link)) {
                $error = install_db_error($link);
                install_db_query("DROP TABLE IF EXISTS `{$table}`", $link);
                install_error_log('DB capability check failed: '.$error.' | SQL: '.$checks[$i]);

                return array(false, 'DB 계정에 테이블 생성/입력/수정/삭제 권한이 있는지, DB 문자셋('.G5_DB_CHARSET.')을 사용할 수 있는지 확인해 주십시오.');
            }
        }

        return array(true, '');
    }
}

if( ! function_exists('install_split_sql') ){
    function install_split_sql($sql) {
        $queries = array();
        $query = '';
        $quote = '';
        $len = strlen($sql);

        for ($i=0; $i<$len; $i++) {
            $char = $sql[$i];
            $next = ($i + 1 < $len) ? $sql[$i + 1] : '';

            if ($quote) {
                $query .= $char;

                if ($quote !== '`' && $char === '\\' && $next !== '') {
                    $query .= $next;
                    $i++;
                    continue;
                }

                if ($char === $quote) {
                    $quote = '';
                }

                continue;
            }

            if ($char === "'" || $char === '"' || $char === '`') {
                $quote = $char;
                $query .= $char;
                continue;
            }

            if ($char === '-' && $next === '-' && ($i === 0 || preg_match('/\s/', $sql[$i - 1]))) {
                while ($i < $len && $sql[$i] !== "\n") {
                    $i++;
                }
                continue;
            }

            if ($char === '#') {
                while ($i < $len && $sql[$i] !== "\n") {
                    $i++;
                }
                continue;
            }

            if ($char === '/' && $next === '*') {
                $i += 2;
                while ($i < $len - 1 && !($sql[$i] === '*' && $sql[$i + 1] === '/')) {
                    $i++;
                }
                $i++;
                continue;
            }

            if ($char === ';') {
                $trimmed = trim($query);
                if ($trimmed !== '') {
                    $queries[] = $trimmed;
                }
                $query = '';
                continue;
            }

            $query .= $char;
        }

        $trimmed = trim($query);
        if ($trimmed !== '') {
            $queries[] = $trimmed;
        }

        return $queries;
    }
}

if( ! function_exists('install_load_sql_file') ){
    function install_load_sql_file($file, $from_prefix, $to_prefix) {
        if (!is_readable($file)) {
            return false;
        }

        $sql = file_get_contents($file);
        if ($sql === false) {
            return false;
        }

        $sql = preg_replace('/`'.preg_quote($from_prefix, '/').'([^`]+`)/', '`'.$to_prefix.'$1', $sql);

        return install_split_sql($sql);
    }
}

if( ! function_exists('install_ensure_dir') ){
    function install_ensure_dir($dir) {
        if (!is_dir($dir) && !@mkdir($dir, G5_DIR_PERMISSION)) {
            return false;
        }

        @chmod($dir, G5_DIR_PERMISSION);

        return is_dir($dir) && is_writable($dir);
    }
}

if( ! function_exists('install_file_write') ){
    function install_file_write($handle, $content) {
        global $install_file_write_error;

        if ($install_file_write_error) {
            return false;
        }

        $result = @fwrite($handle, $content);

        if ($result === false || $result < strlen($content)) {
            $install_file_write_error = true;
            return false;
        }

        return true;
    }
}

// 최신 설치 SQL을 새로 생성한 경우에만 호출한다. 과거 SQL은 실행하지 않는다.
function install_record_migrations($table_prefix)
{
    $files = glob(g5_migration_path() . '/*.sql');
    if (!$files) return '마이그레이션 파일을 찾을 수 없습니다. 배포본의 migrations 디렉터리를 확인해 주십시오.';
    sort($files, SORT_STRING);
    $migrations = array();
    foreach ($files as $file) {
        $migration = g5_migration_read_file($file);
        if (isset($migration['error'])) return $migration['error'];
        $migrations[] = $migration;
    }
    $table = $table_prefix . 'migrations';
    $error = g5_migration_validate_table($table);
    if ($error !== '') return $error;
    foreach ($migrations as $migration) {
        if (!g5_migration_save_record($migration, 'success', '', 0, $table)) {
            return $migration['id'] . ' 설치 이력을 저장하지 못했습니다: ' . sql_error_info();
        }
    }
    return '';
}

// 서버에서 .htaccess 주소 규칙이 동작하는지 시험할 폴더를 만든다.
// 규칙을 허용하지 않는 서버는 이 폴더에서만 오류가 나고 사이트에는 영향이 없다.
if( ! function_exists('install_make_rewrite_check') ){
    function install_make_rewrite_check($data_path) {
        $dir = $data_path.'/rewrite_check';

        if (!is_dir($dir) && !@mkdir($dir, G5_DIR_PERMISSION)) {
            return false;
        }

        return @file_put_contents($dir.'/check.txt', 'rewrite-ok') !== false
            && @file_put_contents($dir.'/.htaccess', "RewriteEngine On\nRewriteRule ^check$ check.txt [L]\n") !== false;
    }
}

if( ! function_exists('install_remove_rewrite_check') ){
    function install_remove_rewrite_check($data_path) {
        $dir = $data_path.'/rewrite_check';

        @unlink($dir.'/check.txt');
        @unlink($dir.'/.htaccess');
        @rmdir($dir);
    }
}

// 설치하는 사이트의 주소. (예: http://example.com/g5)
if( ! function_exists('install_site_url') ){
    function install_site_url() {
        $base = dirname(dirname($_SERVER['SCRIPT_NAME']));
        if (defined('G5_INSTALL_STEP_DIR')) $base = dirname($base);
        $base = str_replace('\\', '/', $base);

        return 'http://localhost'.rtrim($base, '/');
    }
}
