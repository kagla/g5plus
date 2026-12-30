<?php
include_once('./_common.php');
include_once(G5_CAPTCHA_PATH.'/captcha.lib.php');
include_once(G5_LIB_PATH.'/mailer.lib.php');

// 메일 인증 전에는 로그인할 수 없다. 로그인 화면에서 비밀번호를 맞힌 회원(세션)만 수정할 수 있다.
// POST mb_id 는 쓰지 않는다.
$mb_id = $is_member ? $member['mb_id'] : (string) get_session('ss_email_certify_mb_id');
$certify_member = $mb_id !== '' ? get_member($mb_id) : array();
if (empty($certify_member['mb_id'])) {
    alert('로그인 후 이용해 주십시오.', G5_BBS_URL.'/login.php');
}
$mb_email = isset($_POST['mb_email']) ? get_email_address(trim($_POST['mb_email'])) : '';

if(!$mb_id || !$mb_email)
    alert('올바른 방법으로 이용해 주십시오.', G5_URL);

// ckey 검증 (register_email.php 폼에서 전달받은 인증키)
$ckey = isset($_POST['ckey']) ? trim($_POST['ckey']) : '';
$key = get_email_cert_key($mb_id, $certify_member['mb_datetime']);
if (!$ckey || $ckey !== $key) {
    alert('올바른 방법으로 이용해 주십시오.', G5_URL);
}

$esc_mb_id = sql_real_escape_string($mb_id);

$sql = " select mb_name, mb_nick from {$g5['member_table']} where mb_id = '{$esc_mb_id}' and substring(mb_email_certify, 1, 1) = '0' ";
$mb = sql_fetch($sql);
if (!$mb) {
    alert("이미 메일인증 하신 회원입니다.", G5_URL);
}

if (!chk_captcha()) {
    alert(get_captcha_error());
}

$sql = " select count(*) as cnt from {$g5['member_table']} where mb_id <> '{$esc_mb_id}' and mb_email = '$mb_email' ";
$row = sql_fetch($sql);
if ($row['cnt']) {
    alert("{$mb_email} 메일은 이미 존재하는 메일주소 입니다.\\n\\n다른 메일주소를 입력해 주십시오.");
}

$security_mail_url = g5_require_security_mail_url();

// 인증메일 발송
$subject = '['.$config['cf_title'].'] 인증확인 메일입니다.';

$mb_name = get_member_name($mb);

// 어떠한 회원정보도 포함되지 않은 일회용 난수를 생성하여 인증에 사용 (CSPRNG 사용)
$mb_md5 = get_email_certify_token();

sql_query(" update {$g5['member_table']} set mb_email_certify2 = '$mb_md5' where mb_id = '{$esc_mb_id}' ");

$certify_href = g5_clean_url($security_mail_url.'/'.G5_BBS_DIR.'/email_certify.php?mb_id='.$mb_id.'&amp;mb_md5='.$mb_md5);

ob_start();
include_once ('./register_form_update_mail3.php');
$content = ob_get_contents();
ob_end_clean();

mailer($config['cf_admin_email_name'], $config['cf_admin_email'], $mb_email, $subject, $content, 1);

$sql = " update {$g5['member_table']} set mb_email = '$mb_email' where mb_id = '{$esc_mb_id}' ";
sql_query($sql);

alert("인증메일을 {$mb_email} 메일로 다시 보내 드렸습니다.\\n\\n잠시후 {$mb_email} 메일을 확인하여 주십시오.", G5_URL);
