<?php
// 실행: php tests/admin_credential_autocomplete.php
// 관리자 화면의 비밀번호 입력란에 브라우저 저장 로그인 정보(관리자 본인 아이디·비밀번호)가 자동으로 채워져
// 다른 설정과 함께 외부 서비스 계정이나 회원 비밀번호로 저장되지 않도록 autocomplete 지정을 검사하고,
// 문자 업체 계정 값이 입력란에 이스케이프되어 출력되는지 검사한다.
if (PHP_SAPI !== 'cli') exit(1);
$root = dirname(__DIR__);
$checks = 0;
function check($ok, $name) {
    if (!$ok) throw new Exception('FAIL '.$name);
    echo 'PASS '.$name."\n";
    $GLOBALS['checks']++;
}
// 값 속성 안의 PHP 출력 블록에 들어 있는 '>' 문자에서 태그가 끊기지 않도록 PHP 블록을 한 덩어리로 본다.
define('INPUT_TAG', '<input\b(?:<\?.*?\?>|[^>])*>');
function input_tag($body, $name) {
    if (!preg_match_all('/'.INPUT_TAG.'/s', $body, $m)) return '';
    foreach ($m[0] as $tag) if (strpos($tag, 'name="'.$name.'"') !== false) return $tag;
    return '';
}

// 관리자 본인 비밀번호를 확인하는 입력란은 저장된 비밀번호 사용을 허용한다.
$own_password_inputs = array('adm/visit_delete.php:pass', 'adm/update.php:pass', 'adm/update_run.php:pass');

// 1. adm/ 아래 모든 비밀번호 입력란은 자동완성 정책을 명시해야 한다.
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/adm', FilesystemIterator::SKIP_DOTS));
$found = 0;
foreach ($it as $file) {
    if ($file->getExtension() !== 'php') continue;
    $path = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
    $body = file_get_contents($file->getPathname());
    $found += preg_match_all('/echo admin_secret_input\(/', $body); // 눈 단추가 달린 칸. 태그는 admin.head.php 의 함수 한 곳에서 만든다.
    if (stripos($body, 'type="password"') === false || !preg_match_all('/'.INPUT_TAG.'/s', $body, $m)) continue;
    foreach ($m[0] as $tag) {
        if (stripos($tag, 'type="password"') === false) continue;
        $name = preg_match('/\bname="([^"]+)"/', $tag, $n) ? $n[1] : '';
        $found++;
        if (in_array($path.':'.$name, $own_password_inputs, true)) {
            check(strpos($tag, 'autocomplete="new-password"') === false, $path.' '.$name.' 관리자 본인 비밀번호 확인란은 저장된 비밀번호 사용 허용');
            continue;
        }
        check(strpos($tag, 'autocomplete="new-password"') !== false, $path.' '.$name.' 저장 로그인 정보 자동 입력 방지(new-password)');
    }
}
check($found >= 4, '관리자 비밀번호 입력란 탐색('.$found.'개)');

// 2. 비밀번호 앞의 아이디 입력란에도 관리자 아이디가 채워지지 않도록 한다.
$id_fields = array(
    'adm/aligo_config_rows.inc.php' => 'cf_aligo_user_id',
    'adm/bizppurio_config_rows.inc.php' => 'cf_bizppurio_account',
    'adm/member_form.php' => 'mb_id',
);
foreach ($id_fields as $path => $name) {
    $tag = input_tag(file_get_contents($root.'/'.$path), $name);
    check($tag !== '' && strpos($tag, 'autocomplete="off"') !== false, $path.' '.$name.' 자동완성 끔');
}

// 3. 문자 업체 설정값은 따옴표 등이 그대로 저장될 수 있으므로 입력란에 이스케이프해 출력한다.
foreach (array('adm/config_form.php', 'adm/shop_admin/configform.php', 'adm/sms_admin/config.php', 'adm/sms_provider_rows.inc.php', 'adm/aligo_config_rows.inc.php', 'adm/bizppurio_config_rows.inc.php') as $path) {
    $body = file_get_contents($root.'/'.$path);
    check(!preg_match('/echo\s+\$config\[\'cf_(icode_[a-z_]+|aligo_[a-z_]+|bizppurio_[a-z_]+|sms_use)\'\]/', $body), $path.' 문자 업체 설정값 원문 출력 없음');
    check(strpos($body, 'cf_icode_') === false, $path.' 아이코드 입력란 없음');
}
foreach (array('adm/aligo_config_rows.inc.php' => 'cf_aligo_user_id', 'adm/bizppurio_config_rows.inc.php' => 'cf_bizppurio_account') as $path => $name) {
    $tag = input_tag(file_get_contents($root.'/'.$path), $name);
    check(strpos($tag, 'get_sanitize_input(') !== false, $path.' '.$name.' 입력란 값 이스케이프');
}


// 4. 기본환경설정·쇼핑몰설정·SMS 기본설정은 같은 업체 선택 화면을 쓰고, 선택한 업체 항목만 보인다.
foreach (array('adm/config_form.php', 'adm/shop_admin/configform.php', 'adm/sms_admin/config.php') as $path) {
    $body = file_get_contents($root.'/'.$path);
    check(strpos($body, "sms_provider_rows.inc.php") !== false, $path.' 공통 업체 선택 화면 사용');
    check(strpos($body, 'aligo_config_rows.inc.php') === false && strpos($body, 'bizppurio_config_rows.inc.php') === false, $path.' 업체 항목 직접 포함 없음');
}
foreach (array('adm/aligo_config_rows.inc.php' => 'aligo', 'adm/bizppurio_config_rows.inc.php' => 'bizppurio') as $path => $p) {
    $body = file_get_contents($root.'/'.$path);
    check(substr_count($body, '<tr') === substr_count($body, "<tr <?php echo \$sms_provider_row['".$p."']; ?>>"), $path.' 모든 행이 업체 표시 전환 대상');
}

// 5. 비밀 키 칸은 값을 가리는 admin_secret_input() 으로만 출력하고, 그 함수가 값을 이스케이프한다.
$tag = input_tag(file_get_contents($root.'/adm/admin.head.php'), '\' . $name . \'');
check(strpos($tag, 'type="password"') !== false && strpos($tag, 'htmlspecialchars((string) $value, ENT_QUOTES') !== false, 'admin_secret_input() 값 가림과 이스케이프');
$secret_fields = array(
    'adm/config_form.php' => array('cf_recaptcha_secret_key', 'turnstile_secret_key', 'cf_cert_kg_cd', 'cf_cert_kcp_enckey', 'smtp_password', 'cf_naver_secret', 'cf_facebook_secret', 'cf_twitter_secret', 'cf_google_secret', 'cf_kakao_client_secret', 'cf_payco_secret'),
    'adm/shop_admin/configform.php' => array('de_kcp_site_key', 'cf_lg_mert_key', 'cf_toss_secret_key', 'de_inicis_sign_key', 'de_inicis_hash_key', 'de_inicis_iniapi_key', 'de_inicis_iniapi_iv', 'de_nicepay_key'),
    'adm/aligo_config_rows.inc.php' => array('cf_aligo_api_key'),
    'adm/bizppurio_config_rows.inc.php' => array('cf_bizppurio_password'),
);
foreach ($secret_fields as $path => $names) {
    $body = file_get_contents($root.'/'.$path);
    foreach ($names as $name) {
        check(input_tag($body, $name) === '' && substr_count($body, "admin_secret_input('".$name."'") === 1, $path.' '.$name.' 가려서 출력');
    }
}

echo "OK {$checks} checks\n";
