<?php
/**
 * 버전 업데이트의 DB 변경. 새 버전의 common.php 를 읽는 첫 요청이기도 하다.
 * common.php 가 오류를 내도 복구 화면이 알 수 있도록, 읽기 전에 시작했다고 적어 둔다.
 */
define('G5_UPDATE_MIGRATE', true);

// 1. common.php 를 읽기 전: 임시 키를 확인하고 상태를 적는다.
$g5_update_error = (function () {
    $dir = dirname(__DIR__) . '/data/update/';
    $lock = is_dir($dir) ? @fopen($dir . 'lock', 'c') : false;
    if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) return 423;
    $GLOBALS['g5_update_lock'] = $lock;
    $body = (string) @file_get_contents($dir . 'state.php');
    $state = json_decode((string) substr($body, (int) strpos($body, "\n") + 1), true);
    if (!is_array($state) || !isset($state['step'])) return 409;

    $key = isset($_COOKIE['g5_update_key']) && is_string($_COOKIE['g5_update_key']) ? $_COOKIE['g5_update_key'] : '';
    $token = isset($_POST['token']) && is_string($_POST['token']) ? $_POST['token'] : '';
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || $key === '' || $state['key_hash'] === '' || !hash_equals($state['key_hash'], hash('sha256', $key))
        || !hash_equals(hash_hmac('sha256', 'g5-update-form', $key), $token)) return 403;
    if ($state['step'] !== 'migrate') return -1;

    if (isset($_POST['failed']) && $state['migrate_started']) return -2; // 앞의 요청이 답 없이 끝났다.
    $state['migrate_started'] = true;
    $temp = $dir . 'state.' . bin2hex(random_bytes(4)) . '.tmp';
    if (@file_put_contents($temp, "<?php exit; ?>\n" . json_encode($state, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) === false || !@rename($temp, $dir . 'state.php')) return 500;
    return 0;
})();

if ($g5_update_error > 0) {
    http_response_code($g5_update_error);
    exit;
}

if ($g5_update_error < 0) {
    // common.php 없이 상태만 다룬다.
    define('_GNUBOARD_', true);
    define('G5_PATH', str_replace('\\', '/', dirname(__DIR__)));
    define('G5_DATA_PATH', G5_PATH . '/data');
    define('G5_DIR_PERMISSION', 0755);
    require __DIR__ . '/../lib/update_run.lib.php';
    $g5_update_state = g5_update_run_load();
    date_default_timezone_set($g5_update_state['tz']);
    if ($g5_update_error === -2) $g5_update_state = g5_update_run_migrated($g5_update_state, array('새 버전이 오류로 멈췄습니다. 서버의 PHP 오류 기록을 확인해 주세요.'));
} else {
    // 2. 새 버전의 코드로 DB 를 바꾼다.
    ignore_user_abort(true);
    ob_start();
    require_once __DIR__ . '/../common.php';
    require_once G5_LIB_PATH . '/update_run.lib.php';
    require_once G5_LIB_PATH . '/migration.lib.php';

    $g5_update_state = g5_update_run_load();
    try {
        $g5_update_result = $g5_update_state['pending'] ? g5_migration_run() : array('success' => true, 'errors' => array());
        // 짧은 주소를 쓰는 사이트의 .htaccess 규칙이 예전 버전이면 새 규칙으로 바꾼다. (DB업그레이드 화면과 같다)
        if ($g5_update_result['success'] && $config['cf_bbs_rewrite'] && check_need_rewrite_rules()) update_rewrite_rules();
        $g5_update_errors = $g5_update_result['success'] ? array() : array('DB 변경 실패: ' . implode(' / ', $g5_update_result['errors']));
    } catch (Exception $e) {
        $g5_update_errors = array($e->getMessage());
    } catch (Error $e) {
        $g5_update_errors = array($e->getMessage());
    }
    $g5_update_state = g5_update_run_migrated($g5_update_state, $g5_update_errors);
    while (ob_get_level()) ob_end_clean();
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
echo json_encode(array('step' => $g5_update_state['step'], 'pos' => $g5_update_state['pos'], 'count' => count($g5_update_state['actions']), 'error' => $g5_update_state['error'], 'touched' => $g5_update_state['touched']), JSON_UNESCAPED_UNICODE);
