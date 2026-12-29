<?php
include_once('./_common.php');
include_once(G5_LIB_PATH.'/board_password.lib.php');

// 비회원 글과 댓글의 비밀번호 다시 정하기. 메일로 받은 링크로 들어오면 새 비밀번호를 정하는 화면이 나온다.
if (empty($board['bo_table'])) alert('존재하지 않는 게시판입니다.', G5_URL);
g5_require_board_access($board, true);

$list_url = short_url_clean(G5_HTTP_BBS_URL.'/board.php?bo_table='.$bo_table);
if (!$config['cf_email_use']) alert('메일을 보내지 않는 사이트입니다. 관리자에게 문의해 주십시오.', $list_url);
if (!g5_write_password_usable($write)) alert('이메일을 적은 비회원 글과 댓글만 비밀번호를 다시 정할 수 있습니다. 관리자에게 문의해 주십시오.', $list_url);

$write_kind = empty($write['wr_is_comment']) ? '글' : '댓글';
$comment_hash = empty($write['wr_is_comment']) ? '' : '#c_'.(int)$write['wr_id'];
$form_url = G5_BBS_URL.'/write_password.php?bo_table='.$bo_table.'&wr_id='.(int)$write['wr_id'];
$action_url = G5_BBS_URL.'/write_password_update.php';
$return_url = short_url_clean(G5_HTTP_BBS_URL.'/board.php?bo_table='.$bo_table.'&amp;wr_id='.(int)$write['wr_parent']).$comment_hash;
$token = isset($_GET['token']) && is_string($_GET['token']) ? $_GET['token'] : '';
$captcha_html = $captcha_js = '';

if ($token !== '') {
    // 링크가 다른 사이트에 전해지지 않게 한다.
    header('Referrer-Policy: same-origin');
    if (!g5_write_password_check($bo_table, $write, $token))
        alert('이미 사용했거나 시간이 지난 링크입니다. 메일을 다시 받아 주십시오.', $form_url);
} else {
    // 비밀글에 달린 댓글은 그 글을 볼 수 있는 사람만 요청할 수 있다. 메일로 받은 링크는 그 자체로 본인을 확인한다.
    if ($comment_hash) g5_require_board_read($board, get_write($write_table, $write['wr_parent']));

    include_once(G5_CAPTCHA_PATH.'/captcha.lib.php');
    $captcha_html = captcha_html();
    $captcha_js = chk_captcha_js();
}

$g5['title'] = $write_kind.' 비밀번호 다시 정하기';
include_once(G5_PATH.'/head.sub.php');

include_once($member_theme_path.'/write_password.php');

include_once(G5_PATH.'/tail.sub.php');
