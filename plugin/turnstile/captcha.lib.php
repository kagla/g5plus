<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

require_once(dirname(__FILE__).'/turnstile.lib.php');

// Cloudflare Turnstile 캡챠. 키는 관리자 > 기본환경설정에서 넣는다.
// 설명: https://developers.cloudflare.com/turnstile/

// 캡챠 HTML 코드 출력
function captcha_html($class="captcha")
{
    global $config;

    $html = '<fieldset id="captcha" class="captcha turnstile">';
    $html .= '<legend>자동등록방지</legend>';
    $html .= '<div id="captcha_turnstile" data-sitekey="'.get_text($config['turnstile_site_key']).'"></div>';
    // 답글을 눌러 댓글 칸을 옮긴 화면은 이 버튼을 눌러 캡챠를 다시 그린다. (view_comment 스킨)
    $html .= '<button type="button" id="captcha_reload" hidden>새로고침</button>';
    $html .= '<script src="'.G5_CAPTCHA_URL.'/turnstile.js"></script>';
    $html .= '<script src="https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit&amp;onload=g5_turnstile_loaded" async defer></script>';
    $html .= '</fieldset>';

    return $html;
}

// 캡챠 사용시 자바스크립트에서 입력된 캡챠를 검사함
function chk_captcha_js()
{
    return "if (!chk_captcha()) return false;\n";
}

function chk_captcha()
{
    global $config;

    $token = isset($_POST['cf-turnstile-response']) ? $_POST['cf-turnstile-response'] : '';

    // Cloudflare가 정한 가장 긴 값은 2048글자이다.
    if (!is_string($token) || $token === '' || strlen($token) > 2048) return false;

    $result = g5_turnstile_verify($token, $config['turnstile_secret_key']);
    if ($result['success']) return true;

    // 방문자가 아니라 서버 설정이나 연결 때문에 막힌 것은 관리자가 찾을 수 있게 남긴다.
    $errors = array_diff($result['errors'], array('missing-input-response', 'invalid-input-response', 'timeout-or-duplicate'));
    if ($errors) error_log('Turnstile: '.implode(', ', $errors));

    return false;
}
