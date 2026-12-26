<?php
if (!defined('_GNUBOARD_')) exit;

include_once(G5_LIB_PATH.'/abuse_rate.lib.php');

// 로그인 보호. 횟수를 요청 제한 저장소(서버)에 기록하므로 쿠키를 지우거나 새 창에서 시도해도 이어서 센다.
// burst는 한꺼번에 틀릴 수 있는 횟수, interval은 그 뒤 한 번이 다시 생기는 데 걸리는 시간(초)이다.
//   captcha_id, captcha_ip : 같은 아이디나 같은 접속 주소에서 이만큼 틀리면 캡챠를 입력해야 한다.
//   ip                     : 캡챠를 맞혀도 같은 접속 주소에서 이만큼 틀리면 잠시 막는다. (한 시간 50번꼴)
function g5_login_guard_policy()
{
    return run_replace('login_guard_policy', array(
        'captcha_id' => array('interval' => 3600, 'burst' => 5),
        'captcha_ip' => array('interval' => 600, 'burst' => 5),
        'ip' => array('interval' => 72, 'burst' => 50)
    ));
}

// IPv6은 한 사람이 주소를 얼마든지 바꿀 수 있어 앞 64비트가 같으면 같은 접속 주소로 본다.
function g5_login_guard_address()
{
    $ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
    $packed = @inet_pton($ip);
    if ($packed === false || strlen($packed) !== 16) return $ip;
    if (substr($packed, 0, 12) === str_repeat("\0", 10)."\xff\xff") return inet_ntop(substr($packed, 12));
    return bin2hex(substr($packed, 0, 8));
}

function g5_login_guard_limits($kinds, $mb_id = '')
{
    $policy = g5_login_guard_policy();
    $limits = array();
    foreach ($kinds as $kind) {
        $limits[$kind] = array(
            'scope' => 'login_'.$kind,
            'identity' => $kind === 'captcha_id' ? strtolower($mb_id) : g5_login_guard_address(),
            'interval' => (int)$policy[$kind]['interval'],
            'burst' => (int)$policy[$kind]['burst']
        );
    }
    return $limits;
}

// 다음 로그인에 캡챠가 필요한지 횟수를 쓰지 않고 확인한다. 저장소를 쓸 수 없으면 캡챠를 요구한다.
function g5_login_guard_needs_captcha($mb_id = '')
{
    if (!g5_abuse_rate_storage_ready()) return true;
    $connection = g5_abuse_rate_connection();
    $table = g5_abuse_rate_table();
    foreach (g5_login_guard_limits($mb_id === '' ? array('captcha_ip') : array('captcha_ip', 'captcha_id'), $mb_id) as $limit) {
        $key = g5_abuse_rate_key($limit['scope'], $limit['identity']);
        $tolerance = $limit['interval'] * ($limit['burst'] - 1);
        $result = g5_abuse_rate_query($connection, "SELECT ar_next FROM `{$table}` WHERE ar_key = '{$key}' AND ar_next > UNIX_TIMESTAMP() + {$tolerance}");
        if (!$result || g5_abuse_rate_row($connection, $result)) return true;
    }
    return false;
}

// 로그인 화면에 넣을 캡챠. 필요하지 않으면 빈 값이다.
function g5_login_guard_form()
{
    $mb_id = (string)get_session('ss_login_guard_id');
    $form = array('mb_id' => '', 'html' => '', 'js' => '');
    if (g5_login_guard_needs_captcha($mb_id)) {
        include_once(G5_CAPTCHA_PATH.'/captcha.lib.php');
        $form = array('mb_id' => $mb_id, 'html' => captcha_html(), 'js' => chk_captcha_js());
    }
    return $form;
}

// 비밀번호를 비교하기 전에 부른다. 먼저 횟수를 쓰고 맞으면 돌려주므로 동시에 보낸 요청도 한도를 넘지 못한다.
// '' : 비교해도 됨, 'captcha' : 캡챠가 없거나 틀림, 'blocked' : 접속 주소의 한도 초과
function g5_login_guard_begin($mb_id)
{
    $free = g5_abuse_rate_allow_many(g5_login_guard_limits(array('captcha_id', 'captcha_ip'), $mb_id));
    if ($free !== true) {
        include_once(G5_CAPTCHA_PATH.'/captcha.lib.php');
        if (!chk_captcha()) return 'captcha';
        // 한 번 맞힌 캡챠로 여러 번 시도하지 못하게 한다.
        set_session('ss_captcha_key', '');
    }
    $allowed = g5_abuse_rate_allow_many(g5_login_guard_limits(array('ip')));
    if ($allowed === false) return 'blocked';

    // 이 브라우저가 이 아이디로 쓴 횟수. 로그인에 성공하면 그만큼만 돌려준다.
    $used = get_session('ss_login_guard_used');
    if (!is_array($used) || $used['mb_id'] !== $mb_id)
        $used = array('mb_id' => $mb_id, 'time' => time(), 'captcha_ip' => 0, 'ip' => 0);
    if ($free === true) $used['captcha_ip']++;
    if ($allowed === true) $used['ip']++;
    set_session('ss_login_guard_used', $used);
    return '';
}

// 비밀번호가 맞았을 때 부른다. 그 아이디의 횟수는 지우고, 접속 주소의 횟수는 이 아이디로 쓴 만큼만 돌려준다.
// 다른 아이디로 틀린 횟수는 남으므로 자기 계정으로 로그인해 한도를 되돌릴 수 없다.
function g5_login_guard_success($mb_id)
{
    $used = get_session('ss_login_guard_used');
    set_session('ss_login_guard_used', '');
    set_session('ss_login_guard_id', '');
    $connection = g5_abuse_rate_connection();
    if (!$connection) return;
    $table = g5_abuse_rate_table();
    foreach (g5_login_guard_limits(array('captcha_id', 'captcha_ip', 'ip'), $mb_id) as $kind => $limit) {
        $key = g5_abuse_rate_key($limit['scope'], $limit['identity']);
        if ($kind === 'captcha_id') {
            g5_abuse_rate_query($connection, "DELETE FROM `{$table}` WHERE ar_key = '{$key}'");
        } elseif (is_array($used) && $used['mb_id'] === $mb_id) {
            // 그동안 저절로 줄어든 만큼은 빼고 돌려준다.
            $back = $used[$kind] * $limit['interval'] - max(0, time() - $used['time']);
            if ($back > 0) g5_abuse_rate_query($connection, "UPDATE `{$table}` SET ar_next = IF(ar_next > {$back}, ar_next - {$back}, 0) WHERE ar_key = '{$key}'");
        }
    }
}
