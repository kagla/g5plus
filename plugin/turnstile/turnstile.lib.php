<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

// 방문자의 브라우저가 받아 온 값이 맞는지 Cloudflare에 묻는다. 한 번 쓴 값은 다시 쓸 수 없다.
function g5_turnstile_verify($token, $secret_key, $url='https://challenges.cloudflare.com/turnstile/v0/siteverify')
{
    if (!function_exists('curl_init')) return array('success' => false, 'errors' => array('no-curl'));

    $curl = curl_init($url);
    curl_setopt_array($curl, array(
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query(array('secret' => $secret_key, 'response' => $token), '', '&'),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT => 5
    ));
    $answer = json_decode((string) curl_exec($curl), true);

    if (!is_array($answer)) return array('success' => false, 'errors' => array('connection-failed'));

    $result = array(
        'success' => isset($answer['success']) && $answer['success'] === true,
        'errors' => isset($answer['error-codes']) && is_array($answer['error-codes']) ? $answer['error-codes'] : array()
    );

    // 같은 위젯에 등록한 다른 도메인에서 받은 값은 쓰지 않는다. Cloudflare의 시험용 키는 언제나 example.com 으로 답하므로 보지 않는다.
    if ($result['success'] && empty($answer['metadata']['result_with_testing_key'])) {
        $hostname = isset($answer['hostname']) ? (string) $answer['hostname'] : '';
        if (!g5_turnstile_is_own_host($hostname)) return array('success' => false, 'errors' => array('hostname-mismatch: '.$hostname));
    }

    return $result;
}

// 이 사이트의 도메인인지 확인한다. www 는 있으나 없으나 같은 도메인으로 본다.
function g5_turnstile_is_own_host($hostname)
{
    $urls = array('http://'.(isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : ''), G5_URL, G5_HTTPS_DOMAIN);
    $hostname = preg_replace('/^www\./', '', strtolower($hostname));

    foreach ($urls as $url) {
        $host = preg_replace('/^www\./', '', strtolower((string) parse_url($url, PHP_URL_HOST)));
        if ($host !== '' && $host === $hostname) return true;
    }

    return false;
}

// 관리자가 넣은 Secret key를 쓸 수 있는지 미리 확인한다. 쓸 수 있으면 빈 값, 아니면 까닭을 돌려준다.
function g5_turnstile_secret_error($secret_key)
{
    $result = g5_turnstile_verify('check', $secret_key);

    if (array_intersect($result['errors'], array('missing-input-secret', 'invalid-input-secret')))
        return 'Turnstile Secret key가 맞지 않습니다. Cloudflare에서 다시 복사해 주십시오.';
    if (in_array('no-curl', $result['errors'], true))
        return '서버에 PHP curl 확장이 없어 Turnstile을 쓸 수 없습니다.';
    if (in_array('connection-failed', $result['errors'], true))
        return '서버에서 Cloudflare에 연결하지 못해 Turnstile을 쓸 수 없습니다. 잠시 후 다시 해 주십시오.';

    return '';
}
