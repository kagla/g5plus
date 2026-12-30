<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

// 한 번 누르는 캡챠. 가입이나 키 없이 쓴다.
//   누르면 challenge.php 가 0부터 max 사이의 숫자 하나를 숨긴 문제를 내고, 브라우저가 하나씩 계산해 그 숫자를 찾는다.
//   사람인지 알아내는 것이 아니라 한꺼번에 많이 보내는 것을 느리게 하는 것이므로, 비밀번호 횟수 제한은 따로 둔다.

define('G5_CLICKCAPTCHA_MAX', 200000);  // 보통 때의 가장 큰 숫자. 평균 절반만큼 계산한다.
define('G5_CLICKCAPTCHA_TIME', 3600);   // 문제를 받은 뒤 쓸 수 있는 시간(초)
define('G5_CLICKCAPTCHA_KEEP', 10);     // 한 브라우저가 갖고 있을 수 있는 문제 수. 여러 탭에서 함께 쓸 수 있게 한다.

// 아직 쓰지 않은 문제. 시간이 지난 것은 뺀다.
function clickcaptcha_list()
{
    $list = get_session('ss_clickcaptcha');
    if (!is_array($list)) return array();

    foreach ($list as $id => $item) {
        if ($item['expires'] < time()) unset($list[$id]);
    }
    return $list;
}

// 같은 접속 주소에서 많이 받아 가면 계산할 양을 늘린다. 막지는 않으므로 여럿이 함께 쓰는 주소에서도 조금 느려질 뿐이다.
function clickcaptcha_max()
{
    include_once(G5_LIB_PATH.'/abuse_rate.lib.php');
    include_once(G5_LIB_PATH.'/login_guard.lib.php');

    $address = g5_login_guard_address();
    $max = G5_CLICKCAPTCHA_MAX;
    // 연달아 20번까지 보통, 그 뒤 4배, 100번을 더 받으면 16배. 20초에 한 번씩 돌아온다. 저장소 오류(null)는 보통으로 본다.
    if (g5_abuse_rate_allow('clickcaptcha', $address, 20, 20) === false) {
        $max *= g5_abuse_rate_allow('clickcaptcha_many', $address, 20, 100) === false ? 16 : 4;
    }
    return (int) run_replace('clickcaptcha_max', $max);
}

// 새 문제를 만들어 세션에 넣는다. 답은 어디에도 남기지 않는다.
function clickcaptcha_challenge()
{
    $max = clickcaptcha_max();
    $id = bin2hex(random_bytes(8));
    $salt = bin2hex(random_bytes(16));
    $hash = hash('sha256', $salt.random_int(0, $max));

    $list = clickcaptcha_list();
    $list[$id] = array('salt' => $salt, 'hash' => $hash, 'expires' => time() + G5_CLICKCAPTCHA_TIME);
    set_session('ss_clickcaptcha', array_slice($list, -G5_CLICKCAPTCHA_KEEP, null, true));

    return array('id' => $id, 'salt' => $salt, 'hash' => $hash, 'max' => $max, 'time' => G5_CLICKCAPTCHA_TIME);
}

// 캡챠 HTML 코드 출력
function captcha_html($class="captcha")
{
    $html = "\n".'<fieldset id="captcha" class="'.$class.' clickcaptcha" data-url="'.G5_CAPTCHA_URL.'/challenge.php">';
    $html .= '<legend>자동등록방지</legend>';
    $html .= '<link rel="stylesheet" href="'.G5_CAPTCHA_URL.'/clickcaptcha.css?ver='.G5_RESPONSIVE_VER.'">';
    $html .= '<input type="hidden" name="captcha_key" id="captcha_key" value="">';
    $html .= '<button type="button" id="clickcaptcha_box" role="checkbox" aria-checked="false">';
    $html .= '<span class="clickcaptcha_mark" aria-hidden="true"></span><span class="clickcaptcha_text" aria-live="polite">로봇이 아닙니다</span><small>자동등록방지</small>';
    $html .= '</button>';
    $html .= '<noscript>자바스크립트를 켜야 확인할 수 있습니다.</noscript>';
    $html .= '<script src="'.G5_CAPTCHA_URL.'/clickcaptcha.js?ver='.G5_RESPONSIVE_VER.'"></script>';
    $html .= '</fieldset>';

    return run_replace('clickcaptcha_captcha_html', $html, $class);
}

// 캡챠 사용시 자바스크립트에서 입력된 캡챠를 검사함
function chk_captcha_js()
{
    return "if (!chk_captcha()) return false;\n";
}

// 브라우저가 보낸 "문제 번호.찾은 숫자"가 맞는지 확인한다. 맞든 틀리든 한 문제는 한 번만 쓴다.
function chk_captcha()
{
    $key = isset($_POST['captcha_key']) && is_string($_POST['captcha_key']) ? $_POST['captcha_key'] : '';
    if (!preg_match('/\A([0-9a-f]{16})\.([0-9]{1,8})\z/', $key, $match)) return false;

    $list = clickcaptcha_list();
    if (!isset($list[$match[1]])) return false;

    $item = $list[$match[1]];
    unset($list[$match[1]]);
    set_session('ss_clickcaptcha', $list);

    return hash_equals($item['hash'], hash('sha256', $item['salt'].$match[2]));
}
