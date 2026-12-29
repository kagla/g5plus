<?php
include_once('./_common.php');

$g5['title'] = '비밀번호 입력';

if (empty($board['bo_table'])) alert('존재하지 않는 게시판입니다.', G5_URL);
g5_require_board_access($board, true);

$comment_id = isset($_REQUEST['comment_id']) ? preg_replace('/[^0-9]/', '', $_REQUEST['comment_id']) : 0;

switch ($w) {
    case 'u' :
        $action = G5_HTTP_BBS_URL.'/write.php';
        $return_url = short_url_clean(G5_HTTP_BBS_URL.'/board.php?bo_table='.$bo_table.'&amp;wr_id='.$wr_id);
        break;
    case 'd' :
        set_session('ss_delete_token', $token = uniqid(time()));
        $action = https_url(G5_BBS_DIR).'/delete.php?token='.$token;
        $return_url = short_url_clean(G5_HTTP_BBS_URL.'/board.php?bo_table='.$bo_table.'&amp;wr_id='.$wr_id);
        break;
    case 'x' :
        set_session('ss_delete_comment_'.$comment_id.'_token', $token = uniqid(time()));
        $action = https_url(G5_BBS_DIR).'/delete_comment.php?token='.$token;
        $row = sql_fetch(" select wr_parent from $write_table where wr_id = '$comment_id' ");
        if (empty($row['wr_parent'])) alert('댓글이 없습니다. 이미 삭제되었을 수 있습니다.', short_url_clean(G5_HTTP_BBS_URL.'/board.php?bo_table='.$bo_table));
        $return_url = short_url_clean(G5_HTTP_BBS_URL.'/board.php?bo_table='.$bo_table.'&amp;wr_id='.$row['wr_parent']);
        break;
    case 's' :
        // 비밀번호 창에서 로그인 하는 경우 관리자 또는 자신의 글이면 바로 글보기로 감
        if ($is_admin || (isset($write['mb_id']) && $write['mb_id'] && (string)$member['mb_id'] === (string)$write['mb_id']))
            goto_url(short_url_clean(G5_HTTP_BBS_URL.'/board.php?bo_table='.$bo_table.'&amp;wr_id='.$wr_id));
        else {
            $action = https_url(G5_BBS_DIR).'/password_check.php';
            $return_url = short_url_clean(G5_HTTP_BBS_URL.'/board.php?bo_table='.$bo_table);
        }
        break;
    case 'sc' :
        // 비밀번호 창에서 로그인 하는 경우 관리자 또는 자신의 글이면 바로 글보기로 감
        if ($is_admin || (isset($write['mb_id']) && $write['mb_id'] && (string)$member['mb_id'] === (string)$write['mb_id']))
            goto_url(short_url_clean(G5_HTTP_BBS_URL.'/board.php?bo_table='.$bo_table.'&amp;wr_id='.$wr_id));
        else {
            $action = https_url(G5_BBS_DIR).'/password_check.php';
            $return_url = short_url_clean(G5_HTTP_BBS_URL.'/board.php?bo_table='.$bo_table.'&amp;wr_id='.$wr_id);
        }
        break;
    default :
        alert('w 값이 제대로 넘어오지 않았습니다.');
}

include_once(G5_PATH.'/head.sub.php');

//if ($board['bo_include_head'] && is_include_path_check($board['bo_content_head'])) { @include ($board['bo_include_head']); }
//if ($board['bo_content_head']) { echo html_purifier(stripslashes($board['bo_content_head'])); }

/* 비밀글의 제목을 가져옴 지운아빠 2013-01-29 */
if (isset($write['wr_num'])) {
    $sql = " select wr_subject from {$write_table}
                        where wr_num = '{$write['wr_num']}'
                        and wr_reply = ''
                        and wr_is_comment = 0 ";
    $row = sql_fetch($sql);

    $g5['title'] = get_text((string)$row['wr_subject']);
}

// 비밀번호를 계속 바꿔 넣지 못하게 캡챠를 함께 받는다.
include_once(G5_CAPTCHA_PATH.'/captcha.lib.php');
$captcha_html = captcha_html();
$captcha_js   = chk_captcha_js();

// 글을 쓸 때 이메일을 적은 비회원은 비밀번호를 메일로 다시 정할 수 있다.
$write_password_url = '';
if ($config['cf_email_use']) {
    include_once(G5_LIB_PATH.'/board_password.lib.php');
    if ($target_id = g5_write_password_target($write_table, $w == 'x' ? get_write($write_table, $comment_id) : $write))
        $write_password_url = G5_BBS_URL.'/write_password.php?bo_table='.$bo_table.'&amp;wr_id='.$target_id;
}

include_once($member_theme_path.'/password.php');

//if ($board['bo_content_tail']) { echo html_purifier(stripslashes($board['bo_content_tail'])); }
//if ($board['bo_include_tail'] && is_include_path_check($board['bo_content_tail'])) { @include ($board['bo_include_tail']); }

include_once(G5_PATH.'/tail.sub.php');