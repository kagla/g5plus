<?php
include_once('./_common.php');
include_once(G5_LIB_PATH.'/board_password.lib.php');

if (!isset($_SERVER['REQUEST_METHOD']) || $_SERVER['REQUEST_METHOD'] !== 'POST') alert('올바른 방법으로 이용해 주십시오.', G5_URL);
check_request_origin(G5_BBS_URL);

if (empty($board['bo_table'])) alert('존재하지 않는 게시판입니다.', G5_URL);
g5_require_board_access($board, true);
if (!g5_write_password_usable($write)) alert('이메일을 적은 비회원 글과 댓글만 비밀번호를 다시 정할 수 있습니다. 관리자에게 문의해 주십시오.', G5_URL);

$write_kind = empty($write['wr_is_comment']) ? '글' : '댓글';
$comment_hash = empty($write['wr_is_comment']) ? '' : '#c_'.(int)$write['wr_id'];
$form_url = G5_BBS_URL.'/write_password.php?bo_table='.$bo_table.'&wr_id='.(int)$write['wr_id'];
$return_url = short_url_clean(G5_HTTP_BBS_URL.'/board.php?bo_table='.$bo_table.'&amp;wr_id='.(int)$write['wr_parent']).$comment_hash;

// 메일로 받은 링크에서 새 비밀번호를 정한다.
if (isset($_POST['token'])) {
    if (!g5_write_password_check($bo_table, $write, $_POST['token']))
        alert('이미 사용했거나 시간이 지난 링크입니다. 메일을 다시 받아 주십시오.', $form_url);

    $new_password = isset($_POST['wr_password']) && is_string($_POST['wr_password']) ? $_POST['wr_password'] : '';
    if ($msg = valid_guest_password($new_password)) alert($msg);
    if (!isset($_POST['wr_password_re']) || $_POST['wr_password_re'] !== $new_password) alert('새 비밀번호와 비밀번호 확인이 다릅니다.');

    $changed = g5_write_password_change($write_table, $write, $new_password);
    if (!$changed || !check_password($new_password, $changed['wr_password'])) alert('비밀번호를 바꾸지 못했습니다. 메일을 다시 받아 주십시오.', $form_url);

    // 메일로 본인을 확인했으므로 비밀글이면 바로 보여 준다.
    g5_grant_secret_auth($bo_table, $changed);
    alert('비밀번호를 바꾸었습니다.', $return_url, false);
}

if ($comment_hash) g5_require_board_read($board, get_write($write_table, $write['wr_parent']));

// 링크를 메일로 보낸다. 요청 횟수는 회원 비밀번호 찾기와 같은 설정으로 제한한다.
include_once(G5_LIB_PATH.'/mailer.lib.php');
include_once(G5_LIB_PATH.'/abuse_rate.lib.php');

if (!$config['cf_email_use']) alert('메일을 보내지 않는 사이트입니다. 관리자에게 문의해 주십시오.', $return_url);

$rate_allowed = g5_password_lost_rate_allow('ip', $_SERVER['REMOTE_ADDR']);
if ($rate_allowed === null) alert('지금은 메일을 보낼 수 없습니다. 관리자에게 문의해 주십시오.');
if (!$rate_allowed) alert('요청이 많습니다. 잠시 후 다시 이용해 주십시오.');

include_once(G5_CAPTCHA_PATH.'/captcha.lib.php');
if (!chk_captcha())
    alert(G5_CAPTCHA_DIR === 'kcaptcha' ? '자동등록방지 숫자가 틀렸습니다.' : '자동등록방지 확인에 실패했습니다. 다시 시도해 주십시오.');
$mail_base_url = g5_require_security_mail_url();

$email = isset($_POST['wr_email']) && is_string($_POST['wr_email']) ? get_email_address(trim($_POST['wr_email'])) : '';
if (!$email) alert('이메일을 바르게 입력해 주십시오.');

// 이메일이 맞는지 알 수 없게 언제나 같은 안내를 한다.
$done_message = '입력하신 이메일이 '.$write_kind.'을 쓸 때 적은 것과 같으면 비밀번호를 다시 정하는 링크를 메일로 보냅니다.\\n메일함과 스팸함을 확인하고, 메일이 없으면 5분쯤 뒤에 다시 요청해 주십시오.';

if (strcasecmp(trim($write['wr_email']), $email) !== 0) alert($done_message, $return_url, false);

$reservation = array();
if (g5_password_lost_mail_allow($write['wr_email'], $reservation) !== true) alert($done_message, $return_url, false);

$href = g5_clean_url($mail_base_url.'/'.G5_BBS_DIR.'/write_password.php?bo_table='.$bo_table.'&wr_id='.(int)$write['wr_id'].'&token='.g5_write_password_token($bo_table, $write));
$limit_minutes = (int)(G5_WRITE_PASSWORD_TTL / 60);

ob_start();
include G5_BBS_PATH.'/write_password_mail.php';
$content = ob_get_clean();

$sent = mailer($config['cf_admin_email_name'], $config['cf_admin_email'], $write['wr_email'], '['.$config['cf_title'].'] '.$write_kind.' 비밀번호를 다시 정해 주세요', $content, 1);
if (!$sent) {
    g5_password_lost_mail_failed($reservation);
    error_log('[g5 write password] Mail could not be sent.');
}

alert($done_message, $return_url, false);
