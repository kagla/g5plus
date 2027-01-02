<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
include_once(G5_CAPTCHA_PATH.'/captcha.lib.php');

include_once(G5_LIB_PATH.'/spam_guard.lib.php');

$captcha_html = "";
if ($member['mb_level'] >= $board['bo_comment_level'] && ($is_guest || g5_spam_guard_needs_captcha())) {
    $captcha_html = captcha_html('_comment');
}

$c_id = isset($_GET['c_id']) ? preg_replace('/[\'",]/', '', clean_xss_tags($_GET['c_id'], 1, 1)) : '';
$c_wr_content = '';

@include_once($board_theme_path.'/view_comment.head.php');

// 비회원이 새로 쓰는 댓글은 비밀번호를 메일로 다시 정할 수 있게 이메일을 받는다.
$email_required = $is_guest && $config['cf_email_use'] ? 'required' : '';

$list = array();

$is_comment_write = false;
if ($member['mb_level'] >= $board['bo_comment_level'])
    $is_comment_write = true;

// 코멘트 출력
//$sql = " select * from {$write_table} where wr_parent = '{$wr_id}' and wr_is_comment = 1 order by wr_comment desc, wr_comment_reply ";
$sql = " select * from $write_table where wr_parent = '$wr_id' and wr_is_comment = 1
            order by wr_comment, (wr_comment_reply <> ''), wr_id ".($board['bo_reply_order'] ? '' : 'desc');
$result = sql_query($sql);
$comment_has_reply = array(); // 답글이 달린 댓글 묶음
$comment_path = array();      // 예전에 여러 단계로 단 답글이 누구에게 쓴 것인지 찾는 데 쓴다.
for ($i=0; $row=sql_fetch_array($result); $i++)
{
    $list[$i] = $row;

    //$list[$i]['name'] = get_sideview($row['mb_id'], cut_str($row['wr_name'], 20, ''), $row['wr_email'], $row['wr_homepage']);

    $tmp_name = get_text(cut_str($row['wr_name'], $config['cf_cut_name'])); // 설정된 자리수 만큼만 이름 출력
    if ($board['bo_use_sideview'])
        $list[$i]['name'] = get_sideview($row['mb_id'], $tmp_name, $row['wr_email'], $row['wr_homepage']);
    else
        $list[$i]['name'] = '<span class="'.($row['mb_id']?'member':'guest').'">'.$tmp_name.'</span>';



    // 공백없이 연속 입력한 문자 자르기 (way 보드 참고. way.co.kr)
    //$list[$i]['content'] = eregi_replace("[^ \n<>]{130}", "\\0\n", $row['wr_content']);

    $list[$i]['content'] = $list[$i]['content1']= '비밀글 입니다.';
    if (strpos($row['wr_option'], 'secret') === false ||
        $is_admin ||
        ($write['mb_id']===$member['mb_id'] && $member['mb_id']) ||
        ($row['mb_id']===$member['mb_id'] && $member['mb_id'])) {
        $list[$i]['content1'] = $row['wr_content'];
        $list[$i]['content'] = conv_content($row['wr_content'], 0, 'wr_content');
        $list[$i]['content'] = search_font($stx, $list[$i]['content']);
    } else {
        if (!g5_has_secret_auth($bo_table, $list[$i]))
            $list[$i]['content'] = '<a href="'.G5_BBS_URL.'/password.php?w=sc&amp;bo_table='.$bo_table.'&amp;wr_id='.$list[$i]['wr_id'].$qstr.'" class="s_cmt">댓글내용 확인</a>';
        else {
            $list[$i]['content'] = conv_content($row['wr_content'], 0, 'wr_content');
            $list[$i]['content'] = search_font($stx, $list[$i]['content']);
        }
    }

    $list[$i]['datetime'] = substr($row['wr_datetime'],2,14);

    // 관리자가 아니라면 중간 IP 주소를 감춘후 보여줍니다.
    $list[$i]['ip'] = $row['wr_ip'];
    if (!$is_admin)
        $list[$i]['ip'] = preg_replace("/([0-9]+).([0-9]+).([0-9]+).([0-9]+)/", G5_IP_DISPLAY, $row['wr_ip']);

    $list[$i]['is_reply'] = false;
    $list[$i]['is_edit'] = false;
    $list[$i]['is_del']  = false;
    if ($is_comment_write || $is_admin)
    {
        $token = '';

        if ($member['mb_id'])
        {
            if ($row['mb_id'] === $member['mb_id'] || $is_admin)
            {
                set_session('ss_delete_comment_'.$row['wr_id'].'_token', $token = uniqid(time()));
                $list[$i]['del_link']  = G5_BBS_URL.'/delete_comment.php?bo_table='.$bo_table.'&amp;comment_id='.$row['wr_id'].'&amp;token='.$token.'&amp;page='.$page.$qstr;
                $list[$i]['is_edit']   = true;
                $list[$i]['is_del']    = true;
            }
        }
        else
        {
            if (!$row['mb_id']) {
                $list[$i]['del_link'] = G5_BBS_URL.'/password.php?w=x&amp;bo_table='.$bo_table.'&amp;comment_id='.$row['wr_id'].'&amp;page='.$page.$qstr;
                $list[$i]['is_del']   = true;
            }
        }

        $list[$i]['is_reply'] = true;
    }

    if ($row['wr_comment_reply'] !== '')
        $comment_has_reply[$row['wr_comment']] = true;

    // 지금 다는 답글은 모두 같은 표시를 쓰므로 가장 먼저 쓴 것이 예전 답글이다.
    $path = $row['wr_comment'].'-'.$row['wr_comment_reply'];
    if (!isset($comment_path[$path]) || $row['wr_id'] < $comment_path[$path]['wr_id'])
        $comment_path[$path] = array('wr_id' => $row['wr_id'], 'wr_name' => $row['wr_name']);
}

for ($i=0; $i<count($list); $i++)
{
    // 답글이 달린 첫 댓글은 수정, 삭제 불가
    if (!$is_admin && $list[$i]['wr_comment_reply'] === '' && isset($comment_has_reply[$list[$i]['wr_comment']]))
        $list[$i]['is_edit'] = $list[$i]['is_del'] = false;

    // 답글이 가리키는 댓글. reply_to_id 는 그 댓글로 가는 링크에, reply_to 는 본문에서 @닉네임을 찾는 데 쓴다.
    // 첫 댓글에 바로 단 답글과 예전에 여러 단계로 단 답글은 본문에 @닉네임이 없으므로 reply_to_add 를 켜서 화면에 붙이게 한다.
    $list[$i]['reply_to'] = '';
    $list[$i]['reply_to_id'] = 0;
    $list[$i]['reply_to_add'] = false;
    $target = null;
    $reply_len = strlen($list[$i]['wr_comment_reply']);
    if ($reply_len > 1 || ($reply_len === 1 && substr($list[$i]['wr_content'], 0, 1) !== '@')) {
        $path = $list[$i]['wr_comment'].'-'.substr($list[$i]['wr_comment_reply'], 0, -1);
        if (isset($comment_path[$path]) && $comment_path[$path]['wr_id'] < $list[$i]['wr_id']) {
            $target = $comment_path[$path];
            $list[$i]['reply_to_add'] = true;
        }
    } else if ($reply_len) {
        // 어느 댓글에 단 답글인지는 저장하지 않는다. 같은 묶음에서 그 닉네임이 이 답글 바로 앞에 쓴 댓글로 본다.
        foreach ($list as $row) {
            if ($row['wr_comment'] !== $list[$i]['wr_comment'] || $row['wr_id'] >= $list[$i]['wr_id']
                || !preg_match('/^@'.preg_quote($row['wr_name'], '/').'(\s|$)/', $list[$i]['wr_content']))
                continue;
            if (!$target || $row['wr_id'] > $target['wr_id'])
                $target = $row;
        }
    }
    if ($target) {
        $list[$i]['reply_to'] = $target['wr_name'];
        $list[$i]['reply_to_id'] = $target['wr_id'];
    }
}

//  코멘트수 제한 설정값
if ($is_admin)
{
    $comment_min = $comment_max = 0;
}
else
{
    $comment_min = (int)$board['bo_comment_min'];
    $comment_max = (int)$board['bo_comment_max'];
}

$comment_action_url = https_url(G5_BBS_DIR)."/write_comment_update.php";
$comment_common_url = short_url_clean(G5_BBS_URL.'/board.php?'.clean_query_string($_SERVER['QUERY_STRING']));

include_once(get_theme_path('board/view_comment.php'));

if (!$member['mb_id']) // 비회원일 경우에만
    echo '<script src="'.G5_JS_URL.'/md5.js"></script>'."\n";

@include_once($board_theme_path.'/view_comment.tail.php');