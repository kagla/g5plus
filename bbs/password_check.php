<?php
include_once('./_common.php');

g5_require_board_access($board, true);
if ($w !== 's' && $w !== 'sc') alert('w 값이 제대로 넘어오지 않았습니다.');
$wr = get_write($write_table, $wr_id);
if (empty($wr['wr_id']) || !g5_is_secret_write($wr) ||
    ($w === 's' && !empty($wr['wr_is_comment'])) ||
    ($w === 'sc' && empty($wr['wr_is_comment']))) {
    alert('비밀글 인증 대상이 올바르지 않습니다.');
}
if ($w === 'sc') {
    g5_require_board_read($board, get_write($write_table, $wr['wr_parent']));
}

// 회원이 쓴 글은 로그인해야 볼 수 있다. 글 비밀번호 칸으로 회원의 로그인 비밀번호를 확인하지 않는다.
// 관리자가 비회원 글에 단 비밀 답변처럼 글 비밀번호가 따로 있으면 그 비밀번호로 볼 수 있다.
$password_hash = $wr['wr_password'];
if (!$password_hash && $wr['mb_id']) {
    alert('회원이 쓴 비밀글입니다. 글을 쓴 회원으로 로그인해 주십시오.', G5_BBS_URL.'/login.php?url='.urlencode(get_pretty_url($bo_table, $w === 'sc' ? $wr['wr_parent'] : $wr['wr_id'])));
}

$wr_password = isset($_POST['wr_password']) && is_string($_POST['wr_password']) ? $_POST['wr_password'] : '';
include_once(G5_LIB_PATH.'/abuse_rate.lib.php');
g5_password_try_check($bo_table.':'.$wr['wr_id']);
if (!$password_hash || !check_password($wr_password, $password_hash)) {
    $password_write = $wr;
    $password_write['wr_password'] = $password_hash;
    run_event('password_is_wrong', 'bbs', $password_write, $qstr);
    alert('비밀번호가 틀립니다.');
}

g5_grant_secret_auth($bo_table, $wr);
$return_id = $w === 'sc' ? (int)$wr['wr_parent'] : (int)$wr['wr_id'];
goto_url(get_pretty_url($bo_table, $return_id));
