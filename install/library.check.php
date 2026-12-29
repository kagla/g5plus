<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

$install_library_required_missing = false;
$install_library_checks = array(
    array(
        'name' => 'mysqli',
        'required' => true,
        'ok' => function_exists('mysqli_connect'),
        'message' => 'MySQL DB 연결에 필요합니다.'
    ),
    array(
        'name' => 'JSON',
        'required' => true,
        'ok' => function_exists('json_encode') && function_exists('json_decode'),
        'message' => '설치, 관리자 화면, 외부 연동 응답 처리에 필요합니다.'
    ),
    array(
        'name' => 'iconv',
        'required' => true,
        'ok' => function_exists('iconv'),
        'message' => '회원가입, 문자 발송 등의 문자열 인코딩 변환에 필요합니다.'
    ),
    array(
        'name' => 'GD',
        'required' => true,
        'ok' => extension_loaded('gd') && function_exists('gd_info'),
        'message' => '자동등록방지 문자(기본 캡차)와 썸네일에 필요합니다.'
    ),
    array(
        'name' => 'mbstring',
        'required' => false,
        'ok' => function_exists('mb_strlen'),
        'message' => '다국어 문자열 처리, 메일, 문자 발송에 권장됩니다.'
    ),
    array(
        'name' => 'OpenSSL',
        'required' => false,
        'ok' => extension_loaded('openssl'),
        'message' => '보안 통신, 소셜 로그인, KCP REST API, 현금영수증 사용 시 권장됩니다.'
    ),
    array(
        'name' => 'cURL',
        'required' => false,
        'ok' => function_exists('curl_init'),
        'message' => '버전 업데이트, 결제(PG) 연동, 소셜 로그인, reCAPTCHA 등 외부 API 사용 시 필요합니다.'
    ),
    array(
        'name' => 'zip',
        'required' => false,
        'ok' => class_exists('ZipArchive'),
        'message' => '관리자 화면의 버전 업데이트에 필요합니다.'
    )
);

foreach ($install_library_checks as $check) {
    if ($check['required'] && !$check['ok']) {
        $install_library_required_missing = true;
        break;
    }
}
