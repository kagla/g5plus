<?php
// 한 번 누르는 캡챠의 문제를 내준다.
include_once('./_common.php');
include_once(G5_PLUGIN_PATH.'/clickcaptcha/captcha.lib.php');

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || G5_CAPTCHA_DIR !== 'clickcaptcha') {
    header('HTTP/1.1 400 Bad Request');
    die('{}');
}

die(json_encode(clickcaptcha_challenge()));
