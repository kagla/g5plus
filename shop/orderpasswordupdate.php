<?php
include_once('./_common.php');
include_once(G5_LIB_PATH.'/shop_order_password.lib.php');

$form_url = G5_SHOP_URL.'/orderpassword.php';

if ($is_member) alert('로그아웃한 뒤 이용해 주십시오.', G5_SHOP_URL);
if (!isset($_SERVER['REQUEST_METHOD']) || $_SERVER['REQUEST_METHOD'] !== 'POST') alert('올바른 방법으로 이용해 주십시오.', $form_url);
check_request_origin(G5_SHOP_URL);

$post_od_id = isset($_POST['od_id']) && is_string($_POST['od_id']) ? trim($_POST['od_id']) : '';

// 메일로 받은 링크에서 새 비밀번호를 정한다.
if (isset($_POST['token'])) {
    $od = shop_order_password_check($post_od_id, $_POST['token']);
    if (!$od) alert('이미 사용했거나 시간이 지난 링크입니다. 메일을 다시 받아 주십시오.', $form_url);

    $new_password = isset($_POST['od_pwd']) && is_string($_POST['od_pwd']) ? $_POST['od_pwd'] : '';
    if ($msg = valid_guest_password($new_password)) alert($msg);
    if (!isset($_POST['od_pwd_re']) || $_POST['od_pwd_re'] !== $new_password) alert('새 비밀번호와 비밀번호 확인이 다릅니다.');

    // 그 사이 다른 창에서 바꾸었으면 바꾸지 않는다.
    sql_query(" update {$g5['g5_shop_order_table']}
                    set od_pwd = '".get_encrypt_string($new_password)."'
                    where od_id = '{$od['od_id']}' and mb_id = '' and od_pwd = '".sql_escape_string($od['od_pwd'])."' ");
    $changed = shop_order_password_order($od['od_id']);
    if (!$changed || !check_password($new_password, $changed['od_pwd'])) alert('비밀번호를 바꾸지 못했습니다. 메일을 다시 받아 주십시오.', $form_url);

    // 메일로 본인을 확인했으므로 바로 주문을 보여 준다.
    $uid = get_shop_uid('order', $od['od_id'], $od['od_time'], $od['od_ip']);
    set_session('ss_orderview_uid', $uid);
    alert('비밀번호를 바꾸었습니다.', G5_SHOP_URL.'/orderinquiryview.php?od_id='.$od['od_id'].'&uid='.$uid, false);
}

// 링크를 메일로 보낸다. 요청 횟수는 회원 비밀번호 찾기와 같은 설정으로 제한한다.
include_once(G5_LIB_PATH.'/mailer.lib.php');
include_once(G5_LIB_PATH.'/abuse_rate.lib.php');

if (!$config['cf_email_use']) alert('메일을 보내지 않는 쇼핑몰입니다. 고객센터로 문의해 주십시오.', G5_SHOP_URL);

$rate_allowed = g5_password_lost_rate_allow('ip', $_SERVER['REMOTE_ADDR']);
if ($rate_allowed === null) alert('지금은 메일을 보낼 수 없습니다. 고객센터로 문의해 주십시오.');
if (!$rate_allowed) alert('요청이 많습니다. 잠시 후 다시 이용해 주십시오.');

include_once(G5_CAPTCHA_PATH.'/captcha.lib.php');
if (!chk_captcha())
    alert(G5_CAPTCHA_DIR === 'kcaptcha' ? '자동등록방지 숫자가 틀렸습니다.' : '자동등록방지 확인에 실패했습니다. 다시 시도해 주십시오.');
$mail_base_url = g5_require_security_mail_url();

$email = isset($_POST['od_email']) && is_string($_POST['od_email']) ? get_email_address(trim($_POST['od_email'])) : '';
if ($post_od_id === '' || !$email) alert('주문서번호와 이메일을 바르게 입력해 주십시오.');

// 주문이 있는지, 이메일이 맞는지 알 수 없게 언제나 같은 안내를 한다.
$done_message = '입력하신 주문서번호와 이메일이 맞으면 비밀번호를 다시 정하는 링크를 메일로 보냅니다.\\n메일함과 스팸함을 확인하고, 메일이 없으면 5분쯤 뒤에 다시 요청해 주십시오.';
$inquiry_url = G5_BBS_URL.'/login.php?url='.urlencode(G5_SHOP_URL.'/orderinquiry.php');

$od = shop_order_password_order($post_od_id);
if (!$od || strcasecmp(trim($od['od_email']), $email) !== 0) alert($done_message, $inquiry_url, false);

$reservation = array();
if (g5_password_lost_mail_allow($od['od_email'], $reservation) !== true) alert($done_message, $inquiry_url, false);

$href = g5_clean_url($mail_base_url.'/'.G5_SHOP_DIR.'/orderpassword.php?od_id='.$od['od_id'].'&token='.shop_order_password_token($od));
$limit_minutes = (int)(G5_ORDER_PASSWORD_TTL / 60);

ob_start();
include G5_SHOP_PATH.'/mail/orderpassword.mail.php';
$content = ob_get_clean();

$sent = mailer($config['cf_admin_email_name'], $config['cf_admin_email'], $od['od_email'], '['.$config['cf_title'].'] 주문 비밀번호를 다시 정해 주세요', $content, 1);
if (!$sent) {
    g5_password_lost_mail_failed($reservation);
    error_log('[g5 order password] Mail could not be sent.');
}

alert($done_message, $inquiry_url, false);
