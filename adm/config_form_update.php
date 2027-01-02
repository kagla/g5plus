<?php
$sub_menu = "100100";
require_once './_common.php';

check_demo();

auth_check_menu($auth, $sub_menu, 'w');

if ($is_admin != 'super') {
    alert('최고관리자만 접근 가능합니다.');
}

$sql = " select * from {$g5['config_table']} limit 1";
$ori_config = sql_fetch($sql);

$cf_title = isset($_POST['cf_title']) ? addslashes(strip_tags(clean_xss_attributes(stripslashes($_POST['cf_title'])))) : '';
$cf_admin = isset($_POST['cf_admin']) ? safe_replace_regex($_POST['cf_admin']) : '';

$mb = get_member($cf_admin);

if (!(isset($mb['mb_id']) && $mb['mb_id'])) {
    alert('최고관리자 회원아이디가 존재하지 않습니다.');
}

check_admin_token();

// 정책 전용 컬럼은 DB업그레이드로만 추가한다. 구형 관리자 폼의 저장은 기존 정책을 보존한다.
$password_lost_policy_sql = '';
if (isset($ori_config['cf_password_lost_policy']) && (isset($_POST['password_lost_policy']) || !empty($_POST['password_lost_policy_reset']))) {
    require_once G5_LIB_PATH.'/abuse_rate.lib.php';
    $policy = !empty($_POST['password_lost_policy_reset']) ? g5_password_lost_rate_defaults() : $_POST['password_lost_policy'];
    if (!g5_password_lost_policy_valid($policy) || (int)$policy['recipient']['burst'] !== 1) {
        alert('비밀번호 찾기 회복 간격은 1~86400초, 연속 허용량은 1~10000회로 입력해 주세요. 수신자 연속 허용량은 1회입니다.');
    }
    $normalized_policy = array();
    foreach (g5_password_lost_rate_defaults() as $kind=>$defaults) {
        $normalized_policy[$kind] = array('interval'=>(int)$policy[$kind]['interval'], 'burst'=>(int)$policy[$kind]['burst']);
    }
    $password_lost_policy_sql = ", cf_password_lost_policy = '".sql_real_escape_string(json_encode($normalized_policy))."'";
}

// 스팸 방지. 아래에서 g5_config_extra 에 저장한다. 이 칸이 없는 화면에서 저장하면 전의 설정을 둔다.
$spam_guard = null;
if (isset($_POST['spam_guard']) && is_array($_POST['spam_guard'])) {
    require_once G5_LIB_PATH.'/spam_guard.lib.php';
    $spam_guard = g5_spam_guard_clean($_POST['spam_guard']);
    if ($spam_guard === false) {
        alert('스팸 방지의 숫자를 확인해 주십시오. 날수는 0~365, 글과 댓글 수는 100까지, 시간은 1~86400초로 적습니다.');
    }
}

// 문자 업체(알리고·비즈뿌리오·솔라피) 계정. 아래에서 g5_config_extra 에 저장한다.
include_once(G5_LIB_PATH.'/sms.lib.php');
$sms_config = g5_sms_admin_config_values();

$cf_social_servicelist = !empty($_POST['cf_social_servicelist']) ? implode(',', $_POST['cf_social_servicelist']) : '';

$check_keys = array('cf_cert_kcp_cd', 'cf_cert_kcp_enckey', 'cf_editor', 'cf_recaptcha_site_key', 'cf_recaptcha_secret_key', 'cf_naver_clientid', 'cf_naver_secret', 'cf_facebook_appid', 'cf_facebook_secret', 'cf_twitter_key', 'cf_twitter_secret', 'cf_google_clientid', 'cf_google_secret', 'cf_kakao_rest_key', 'cf_kakao_client_secret', 'cf_kakao_js_apikey', 'cf_payco_clientid', 'cf_payco_secret', 'cf_cert_kg_cd', 'cf_cert_kg_mid');

foreach ($check_keys as $key) {
    if (isset($_POST[$key]) && $_POST[$key]) {
        $_POST[$key] = preg_replace('/[^a-z0-9_\-\.]/i', '', $_POST[$key]);
    }
}

if (isset($_POST['cf_intercept_ip']) && $_POST['cf_intercept_ip']) {
    $pattern = explode("\n", trim($_POST['cf_intercept_ip']));
    for ($i = 0; $i < count($pattern); $i++) {
        $pattern[$i] = trim($pattern[$i]);
        if (empty($pattern[$i])) {
            continue;
        }

        $pattern[$i] = str_replace(".", "\.", $pattern[$i]);
        $pattern[$i] = str_replace("+", "[0-9\.]+", $pattern[$i]);
        $pat = "/^{$pattern[$i]}$/";

        if (preg_match($pat, $_SERVER['REMOTE_ADDR'])) {
            alert("현재 접속 IP : " . $_SERVER['REMOTE_ADDR'] . " 가 차단될수 있기 때문에, 다른 IP를 입력해 주세요.");
        }
    }
}

$check_keys = array(
    'cf_use_email_certify' => 'int',
    'cf_email_certify_minutes' => 'int',
    'cf_use_homepage' => 'int',
    'cf_req_homepage' => 'int',
    'cf_use_tel' => 'int',
    'cf_req_tel' => 'int',
    'cf_use_hp' => 'int',
    'cf_req_hp' => 'int',
    'cf_use_addr' => 'int',
    'cf_req_addr' => 'int',
    'cf_use_signature' => 'int',
    'cf_req_signature' => 'int',
    'cf_use_profile' => 'int',
    'cf_req_profile' => 'int',
    'cf_register_level' => 'int',
    'cf_register_point' => 'int',
    'cf_icon_level' => 'int',
    'cf_use_recommend' => 'int',
    'cf_leave_day' => 'int',
    'cf_search_part' => 'int',
    'cf_email_use' => 'int',
    'cf_email_wr_super_admin' => 'int',
    'cf_email_wr_group_admin' => 'int',
    'cf_email_wr_board_admin' => 'int',
    'cf_email_wr_write' => 'int',
    'cf_email_wr_comment_all' => 'int',
    'cf_email_mb_super_admin' => 'int',
    'cf_email_mb_member' => 'int',
    'cf_email_po_super_admin' => 'int',
    'cf_prohibit_id' => 'text',
    'cf_prohibit_email' => 'text',
    'cf_new_del' => 'int',
    'cf_memo_del' => 'int',
    'cf_visit_del' => 'int',
    'cf_popular_del' => 'int',
    'cf_use_member_icon' => 'int',
    'cf_member_icon_size' => 'int',
    'cf_member_icon_width' => 'int',
    'cf_member_icon_height' => 'int',
    'cf_member_img_size' => 'int',
    'cf_member_img_width' => 'int',
    'cf_member_img_height' => 'int',
    'cf_login_minutes' => 'int',
    'cf_formmail_is_member' => 'int',
    'cf_page_rows' => 'int',
    'cf_social_login_use' => 'int',
    'cf_cert_req' => 'int',
    'cf_cert_use' => 'int',
    'cf_cert_find' => 'int',
    'cf_cert_ipin' => 'char',
    'cf_cert_hp' => 'char',
    'cf_cert_simple' => 'char',
    'cf_cert_use_seed' => 'int',
    'cf_admin_email' => 'char',
    'cf_admin_email_name' => 'char',
    'cf_add_script' => 'text',
    'cf_use_point' => 'int',
    'cf_point_term' => 'int',
    'cf_use_copy_log' => 'int',
    'cf_login_point' => 'int',
    'cf_cut_name' => 'int',
    'cf_nick_modify' => 'int',
    'cf_new_rows' => 'int',
    'cf_read_point' => 'int',
    'cf_write_point' => 'int',
    'cf_comment_point' => 'int',
    'cf_download_point' => 'int',
    'cf_write_pages' => 'int',
    'cf_link_target' => 'char',
    'cf_delay_sec' => 'int',
    'cf_filter' => 'text',
    'cf_possible_ip' => 'text',
    'cf_analytics' => 'text',
    'cf_add_meta' => 'text',
    'cf_image_extension' => 'char',
    'cf_visit' => 'char',
    'cf_stipulation' => 'text',
    'cf_privacy' => 'text',
    'cf_use_promotion' => 'int',
    'cf_open_modify' => 'int',
    'cf_memo_send_point' => 'int',
    'cf_cert_limit' => 'int',
    'cf_sms_use' => 'char',
    'cf_sms_type' => 'char',
    'cf_captcha' => 'char'
);

foreach ($check_keys as $k => $v) {
    if ($v === 'int') {
        $_POST[$k] = isset($_POST[$k]) ? (int) $_POST[$k] : 0;
    } else {
        if (in_array($k, array('cf_analytics', 'cf_add_meta', 'cf_add_script', 'cf_stipulation', 'cf_privacy'))) {
            $_POST[$k] = isset($_POST[$k]) ? $_POST[$k] : '';
        } else {
            $_POST[$k] = isset($_POST[$k]) ? addslashes(strip_tags(clean_xss_attributes(stripslashes($_POST[$k])))) : '';
        }
    }
}

if ($_POST['cf_page_rows'] < 1 || $_POST['cf_new_rows'] < 1) {
    alert('한페이지당 라인수와 최근게시물 라인수는 1 이상으로 입력해 주십시오.');
}

$_POST['cf_email_certify_minutes'] = max(0, $_POST['cf_email_certify_minutes']);

// KCB 휴대폰·아이핀 본인확인은 제거했으므로 저장하지 않는다.
$_POST['cf_cert_ipin'] = '';
if (!in_array($_POST['cf_cert_hp'], array('', 'kcp', 'kcp_v2'), true)) {
    $_POST['cf_cert_hp'] = '';
}

// 본인확인을 사용할 경우 휴대폰 본인확인, 간편인증 중 하나는 선택되어야 함
if ($_POST['cf_cert_use'] && !$_POST['cf_cert_hp'] && !$_POST['cf_cert_simple']) {
    alert('본인확인을 위해 휴대폰 본인확인, KG이니시스 간편인증 서비스 중 하나 이상 선택해 주십시오.');
}

if (!$_POST['cf_cert_use']) {
    $_POST['cf_cert_ipin'] = '';
    $_POST['cf_cert_hp'] = '';
   $_POST['cf_cert_simple'] = '';
}

// 관리자가 자동등록방지를 사용해야 할 경우 ( 기본환경설정에서 최고관리자, 방문자분석 스크립트, 추가 메타태그, 추가 script, css 변경시 )
$check_captcha = 0;

if ($cf_admin && $ori_config['cf_admin'] !== $cf_admin) {
    $check_captcha = 1;
}

if ($_POST['cf_analytics'] && $ori_config['cf_analytics'] !== stripslashes($_POST['cf_analytics'])) {
    $check_captcha = 1;
}

if ($_POST['cf_add_meta'] && $ori_config['cf_add_meta'] !== stripslashes($_POST['cf_add_meta'])) {
    $check_captcha = 1;
}

if ($_POST['cf_add_script'] && $ori_config['cf_add_script'] !== stripslashes($_POST['cf_add_script'])) {
    $check_captcha = 1;
}

if ($check_captcha) {
    include_once(G5_CAPTCHA_PATH . '/captcha.lib.php');

    if (!chk_captcha()) {
        alert(get_captcha_error());
    }
}

set_config_extra($sms_config);
if ($spam_guard && get_config_extra() !== false) {
    set_config_extra(array('spam_guard' => json_encode($spam_guard)));
}

// Turnstile 키는 g5_config_extra 에 저장한다. DB업그레이드 전이라 테이블이 없으면 건너뛴다.
$config_extra = get_config_extra();
if ($config_extra !== false && isset($_POST['turnstile_site_key']) && isset($_POST['turnstile_secret_key'])) {
    $turnstile = array(
        'turnstile_site_key' => preg_replace('/[^a-z0-9_\-\.]/i', '', $_POST['turnstile_site_key']),
        'turnstile_secret_key' => preg_replace('/[^a-z0-9_\-\.]/i', '', $_POST['turnstile_secret_key'])
    );
    $old_secret_key = isset($config_extra['turnstile_secret_key']) ? $config_extra['turnstile_secret_key'] : '';

    // 쓸 수 없는 키로 바꾸면 가입과 글쓰기가 모두 막히므로 저장하기 전에 확인한다.
    if ($_POST['cf_captcha'] === 'turnstile' && !in_array('', $turnstile, true)
        && ($ori_config['cf_captcha'] !== 'turnstile' || $old_secret_key !== $turnstile['turnstile_secret_key'])) {
        include_once(G5_PLUGIN_PATH . '/turnstile/turnstile.lib.php');
        $turnstile_error = g5_turnstile_secret_error($turnstile['turnstile_secret_key']);

        if ($turnstile_error) {
            alert($turnstile_error);
        }
    }

    set_config_extra($turnstile);
}

// 사업자정보. 쇼핑몰을 쓰는 사이트는 쇼핑몰설정에서만 저장한다.
if ($config_extra !== false && !(defined('G5_USE_SHOP') && G5_USE_SHOP)) {
    $company = array();
    foreach (get_company_fields() as $key => $field) {
        if (isset($_POST[$key]) && is_string($_POST[$key])) $company[$key] = trim(clean_xss_tags(stripslashes($_POST[$key]), 1, 1));
    }
    set_config_extra($company);
}

// SMTP 서버. 메일 서비스를 고르면 서버 주소는 정해진 값을 쓰고, 기타이면 적은 값을 쓴다.
if ($config_extra !== false && isset($_POST['smtp_service'])) {
    $smtp = array();
    foreach (array('smtp_host', 'smtp_port', 'smtp_secure', 'smtp_user', 'smtp_password') as $key) {
        $value = isset($_POST[$key]) && is_string($_POST[$key]) ? stripslashes($_POST[$key]) : '';
        $smtp[$key] = trim(preg_replace('/[\x00-\x1f\x7f]/', '', $value));
    }
    $smtp_services = get_smtp_services();

    if ($_POST['smtp_service'] === '') {
        // config.php 에 정한 서버로 보낸다. 계정도 함께 지운다.
        $smtp = array_fill_keys(array_keys($smtp), '');
    } else {
        if (is_string($_POST['smtp_service']) && isset($smtp_services[$_POST['smtp_service']])) {
            $service = $smtp_services[$_POST['smtp_service']];
            $smtp['smtp_host'] = $service['host'];

            if (!filter_var($smtp['smtp_user'], FILTER_VALIDATE_EMAIL)) {
                alert('SMTP 아이디는 '.$service['id'].' 처럼 메일 주소 전체를 적어 주십시오.');
            }
            // 구글은 앱 비밀번호를 네 글자씩 띄어 보여준다. 붙여 넣을 때 따라온 빈칸을 뺀다.
            if ($_POST['smtp_service'] === 'gmail') {
                $smtp['smtp_password'] = preg_replace('/(\s|\xc2\xa0)+/', '', $smtp['smtp_password']);
            }
        } elseif (!preg_match('/\A[a-z0-9]([a-z0-9.\-]*[a-z0-9])?\z/i', $smtp['smtp_host'])) {
            alert('SMTP 서버는 smtp.example.com 처럼 주소만 적어 주십시오.');
        }

        if (!in_array($smtp['smtp_secure'], array('ssl', 'tls', ''), true)) {
            alert('SMTP 보안 연결을 다시 골라 주십시오.');
        }
        if (!ctype_digit($smtp['smtp_port']) || $smtp['smtp_port'] < 1 || $smtp['smtp_port'] > 65535) {
            alert('SMTP 포트는 1부터 65535 사이의 숫자로 적어 주십시오.');
        }

        if ($smtp['smtp_user'] === '') {
            $smtp['smtp_password'] = '';
        } elseif ($smtp['smtp_password'] === '') {
            alert('SMTP 비밀번호를 입력해 주십시오.');
        }
    }

    set_config_extra($smtp);
}

// 화면에서 뺀 설정(플래시·동영상 확장자, 구글 짧은주소, 여분필드)은 DB에 있는 값을 그대로 둔다.
$sql = " update {$g5['config_table']}
            set cf_title = '{$cf_title}' {$password_lost_policy_sql},
                cf_admin = '{$cf_admin}',
                cf_admin_email = '{$_POST['cf_admin_email']}',
                cf_admin_email_name = '{$_POST['cf_admin_email_name']}',
                cf_add_script = '{$_POST['cf_add_script']}',
                cf_use_point = '{$_POST['cf_use_point']}',
                cf_point_term = '{$_POST['cf_point_term']}',
                cf_use_copy_log = '{$_POST['cf_use_copy_log']}',
                cf_use_email_certify = '{$_POST['cf_use_email_certify']}',
                cf_email_certify_minutes = '{$_POST['cf_email_certify_minutes']}',
                cf_login_point = '{$_POST['cf_login_point']}',
                cf_cut_name = '{$_POST['cf_cut_name']}',
                cf_nick_modify = '{$_POST['cf_nick_modify']}',
                cf_new_rows = '{$_POST['cf_new_rows']}',
                cf_read_point = '{$_POST['cf_read_point']}',
                cf_write_point = '{$_POST['cf_write_point']}',
                cf_comment_point = '{$_POST['cf_comment_point']}',
                cf_download_point = '{$_POST['cf_download_point']}',
                cf_write_pages = '{$_POST['cf_write_pages']}',
                cf_link_target = '{$_POST['cf_link_target']}',
                cf_delay_sec = '{$_POST['cf_delay_sec']}',
                cf_filter = '{$_POST['cf_filter']}',
                cf_possible_ip = '" . trim($_POST['cf_possible_ip']) . "',
                cf_intercept_ip = '" . trim($_POST['cf_intercept_ip']) . "',
                cf_analytics = '{$_POST['cf_analytics']}',
                cf_add_meta = '{$_POST['cf_add_meta']}',
                cf_bbs_rewrite = '{$_POST['cf_bbs_rewrite']}',
                cf_use_homepage = '{$_POST['cf_use_homepage']}',
                cf_req_homepage = '{$_POST['cf_req_homepage']}',
                cf_use_tel = '{$_POST['cf_use_tel']}',
                cf_req_tel = '{$_POST['cf_req_tel']}',
                cf_use_hp = '{$_POST['cf_use_hp']}',
                cf_req_hp = '{$_POST['cf_req_hp']}',
                cf_use_addr = '{$_POST['cf_use_addr']}',
                cf_req_addr = '{$_POST['cf_req_addr']}',
                cf_use_signature = '{$_POST['cf_use_signature']}',
                cf_req_signature = '{$_POST['cf_req_signature']}',
                cf_use_profile = '{$_POST['cf_use_profile']}',
                cf_req_profile = '{$_POST['cf_req_profile']}',
                cf_register_level = '{$_POST['cf_register_level']}',
                cf_register_point = '{$_POST['cf_register_point']}',
                cf_icon_level = '{$_POST['cf_icon_level']}',
                cf_use_recommend = '{$_POST['cf_use_recommend']}',
                cf_recommend_point = '{$_POST['cf_recommend_point']}',
                cf_leave_day = '{$_POST['cf_leave_day']}',
                cf_search_part = '{$_POST['cf_search_part']}',
                cf_email_use = '{$_POST['cf_email_use']}',
                cf_email_wr_super_admin = '{$_POST['cf_email_wr_super_admin']}',
                cf_email_wr_group_admin = '{$_POST['cf_email_wr_group_admin']}',
                cf_email_wr_board_admin = '{$_POST['cf_email_wr_board_admin']}',
                cf_email_wr_write = '{$_POST['cf_email_wr_write']}',
                cf_email_wr_comment_all = '{$_POST['cf_email_wr_comment_all']}',
                cf_email_mb_super_admin = '{$_POST['cf_email_mb_super_admin']}',
                cf_email_mb_member = '{$_POST['cf_email_mb_member']}',
                cf_email_po_super_admin = '{$_POST['cf_email_po_super_admin']}',
                cf_prohibit_id = '{$_POST['cf_prohibit_id']}',
                cf_prohibit_email = '{$_POST['cf_prohibit_email']}',
                cf_new_del = '{$_POST['cf_new_del']}',
                cf_memo_del = '{$_POST['cf_memo_del']}',
                cf_visit_del = '{$_POST['cf_visit_del']}',
                cf_popular_del = '{$_POST['cf_popular_del']}',
                cf_use_member_icon = '{$_POST['cf_use_member_icon']}',
                cf_member_icon_size = '{$_POST['cf_member_icon_size']}',
                cf_member_icon_width = '{$_POST['cf_member_icon_width']}',
                cf_member_icon_height = '{$_POST['cf_member_icon_height']}',
                cf_member_img_size = '{$_POST['cf_member_img_size']}',
                cf_member_img_width = '{$_POST['cf_member_img_width']}',
                cf_member_img_height = '{$_POST['cf_member_img_height']}',
                cf_login_minutes = '{$_POST['cf_login_minutes']}',
                cf_image_extension = '{$_POST['cf_image_extension']}',
                cf_formmail_is_member = '{$_POST['cf_formmail_is_member']}',
                cf_page_rows = '{$_POST['cf_page_rows']}',
                cf_stipulation = '{$_POST['cf_stipulation']}',
                cf_privacy = '{$_POST['cf_privacy']}',
                cf_use_promotion = '{$_POST['cf_use_promotion']}',
                cf_open_modify = '{$_POST['cf_open_modify']}',
                cf_memo_send_point = '{$_POST['cf_memo_send_point']}',
                cf_editor = '{$_POST['cf_editor']}',
                cf_cert_use = '{$_POST['cf_cert_use']}',
                cf_cert_find = '{$_POST['cf_cert_find']}',
                cf_cert_ipin = '{$_POST['cf_cert_ipin']}',
                cf_cert_hp = '{$_POST['cf_cert_hp']}',
                cf_cert_simple = '{$_POST['cf_cert_simple']}',
                cf_cert_use_seed = '".(int)$_POST['cf_cert_use_seed']."',
                cf_cert_kg_cd = '{$_POST['cf_cert_kg_cd']}',
                cf_cert_kg_mid = '" . trim($_POST['cf_cert_kg_mid']) . "',
                cf_cert_kcp_cd = '{$_POST['cf_cert_kcp_cd']}',
                cf_cert_kcp_enckey = '{$_POST['cf_cert_kcp_enckey']}',
                cf_cert_limit = '{$_POST['cf_cert_limit']}',
                cf_cert_req = '{$_POST['cf_cert_req']}',
                cf_sms_use = '{$_POST['cf_sms_use']}',
                cf_sms_type = '{$_POST['cf_sms_type']}',
                cf_kakao_js_apikey = '{$_POST['cf_kakao_js_apikey']}',
                cf_facebook_appid = '{$_POST['cf_facebook_appid']}',
                cf_facebook_secret = '{$_POST['cf_facebook_secret']}',
                cf_twitter_key = '{$_POST['cf_twitter_key']}',
                cf_twitter_secret = '{$_POST['cf_twitter_secret']}',
                cf_social_login_use = '{$_POST['cf_social_login_use']}',
                cf_naver_clientid = '{$_POST['cf_naver_clientid']}',
                cf_naver_secret = '{$_POST['cf_naver_secret']}',
                cf_google_clientid = '{$_POST['cf_google_clientid']}',
                cf_google_secret = '{$_POST['cf_google_secret']}',
                cf_kakao_rest_key = '{$_POST['cf_kakao_rest_key']}',
                cf_kakao_client_secret = '{$_POST['cf_kakao_client_secret']}',
                cf_social_servicelist   =   '{$cf_social_servicelist}',
                cf_captcha = '{$_POST['cf_captcha']}',
                cf_recaptcha_site_key = '{$_POST['cf_recaptcha_site_key']}',
                cf_recaptcha_secret_key   =   '{$_POST['cf_recaptcha_secret_key']}',
                cf_payco_clientid = '{$_POST['cf_payco_clientid']}',
                cf_payco_secret = '{$_POST['cf_payco_secret']}' ";
sql_query($sql);

//sql_query(" OPTIMIZE TABLE `$g5[config_table]` ");

if (isset($_POST['cf_bbs_rewrite'])) {
    g5_delete_all_cache();
}

if (function_exists('get_admin_captcha_by')) {
    get_admin_captcha_by('remove');
}

run_event('admin_config_form_update');

update_rewrite_rules();

goto_url(empty($_POST['smtp_test']) ? './config_form.php' : './sendmail_test.php', false);
