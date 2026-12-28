<?php
include_once('./_common.php');

$good = isset($_REQUEST['good']) ? preg_replace('/[^a-z0-9]/i', '', $_REQUEST['good']) : '';

// 게시물 보기(bbs/view.php)가 추천·비추천 링크에 붙인 이 회원·게시물 전용 토큰을 확인한다.
// 다른 사이트의 링크·이미지·폼으로 보낸 요청은 토큰이 없어 추천되지 않는다.
// 스킨의 자바스크립트는 링크 주소로 POST하므로 토큰은 주소(GET)로도 받는다. 같은 화면에서 다시 누를 수 있도록 소모하지 않는다.
$good_token = isset($_POST['token']) ? $_POST['token'] : (isset($_GET['token']) ? $_GET['token'] : '');
$good_token_ok = $is_member && $bo_table && $wr_id
    && g5_peek_form_token('good_'.$bo_table.'_'.(int)$wr_id, $member['mb_id'], $good_token, 7200);
$good_token_error = '올바른 방법으로 이용해 주십시오. 게시물 화면을 새로고침한 뒤 다시 시도해 주십시오.';

// 추천·비추천을 누를 때마다 바꾼다. 누른 뒤의 상태(good, nogood, 취소했으면 빈 값)를 돌려준다.
//   처음 누르면 추가, 같은 것을 다시 누르면 취소, 다른 것을 누르면 그쪽으로 옮긴다.
// 회원 한 명은 글마다 한 줄만 가진다(UNIQUE KEY bo_table, wr_id, mb_id).
// 거의 동시에 들어온 요청이 숫자를 두 번 바꾸지 않도록, 그 줄이 실제로 바뀌었을 때만 글의 숫자를 고친다.
function toggle_board_good($bo_table, $wr_id, $mb_id, $good)
{
    global $g5;

    $other = $good === 'good' ? 'nogood' : 'good';
    $write_table = $g5['write_prefix'].$bo_table;
    $where = " bo_table = '{$bo_table}' and wr_id = '{$wr_id}' and mb_id = '{$mb_id}' ";
    $add = " wr_{$good} = wr_{$good} + 1 ";

    $row = sql_fetch(" select bg_flag from {$g5['board_good_table']} where {$where} ");
    $flag = isset($row['bg_flag']) ? $row['bg_flag'] : '';

    if ($flag === $good) {
        sql_query(" delete from {$g5['board_good_table']} where {$where} and bg_flag = '{$good}' ");
        $set = " wr_{$good} = if(wr_{$good} > 0, wr_{$good} - 1, 0) ";
        $flag = '';
    } else if ($flag === $other) {
        sql_query(" update {$g5['board_good_table']} set bg_flag = '{$good}', bg_datetime = '".G5_TIME_YMDHIS."' where {$where} and bg_flag = '{$other}' ");
        $set = $add.", wr_{$other} = if(wr_{$other} > 0, wr_{$other} - 1, 0) ";
        $flag = $good;
    } else {
        sql_query(" insert ignore into {$g5['board_good_table']} set bo_table = '{$bo_table}', wr_id = '{$wr_id}', mb_id = '{$mb_id}', bg_flag = '{$good}', bg_datetime = '".G5_TIME_YMDHIS."' ");
        $set = $add;
        $flag = $good;
    }

    if (get_sql_affected_rows() > 0)
        sql_query(" update {$write_table} set {$set} where wr_id = '{$wr_id}' ");

    return $flag;
}

run_event('bbs_good_before', $bo_table, $wr_id, $good);

@include_once($board_theme_path.'/good.head.php');

// 자바스크립트 사용가능할 때
if(isset($_POST['js']) && $_POST['js'] === "on") {
    $error = $count = "";

    function print_result($error, $count)
    {
        echo '{ "error": "' . $error . '", "count": "' . $count . '" }';
        if($error)
            exit;
    }

    if (!$is_member)
    {
        $error = '회원만 가능합니다.';
        print_result($error, $count);
    }

    if (!($bo_table && $wr_id)) {
        $error = '값이 제대로 넘어오지 않았습니다.';
        print_result($error, $count);
    }

    if (!$good_token_ok) {
        print_result($good_token_error, $count);
    }

    $ss_name = 'ss_view_'.$bo_table.'_'.$wr_id;
    if (!get_session($ss_name)) {
        $error = '해당 게시물에서만 추천 또는 비추천 하실 수 있습니다.';
        print_result($error, $count);
    }

    // 게시판과 글은 common.php가 읽어 둔 값으로 확인한다(게시판 전체 글 수를 세지 않는다).
    if (empty($board['bo_table']) || empty($write['wr_id'])) {
        $error = '존재하는 게시판이 아닙니다.';
        print_result($error, $count);
    }

    if ($good == 'good' || $good == 'nogood')
    {
        if((string)$write['mb_id'] === (string)$member['mb_id']) {
            $error = '자신의 글에는 추천 또는 비추천 하실 수 없습니다.';
            print_result($error, $count);
        }

        if (!$board['bo_use_good'] && $good == 'good') {
            $error = '이 게시판은 추천 기능을 사용하지 않습니다.';
            print_result($error, $count);
        }

        if (!$board['bo_use_nogood'] && $good == 'nogood') {
            $error = '이 게시판은 비추천 기능을 사용하지 않습니다.';
            print_result($error, $count);
        }

        $flag = toggle_board_good($bo_table, $wr_id, $member['mb_id'], $good);
        $row = sql_fetch(" select wr_good, wr_nogood from {$g5['write_prefix']}{$bo_table} where wr_id = '{$wr_id}' ");

        run_event($flag ? 'bbs_increase_good_json' : 'bbs_decrease_good_json', $bo_table, $wr_id, $good);

        // count 는 누른 단추의 숫자다. 한쪽을 누르면 다른 쪽 숫자도 바뀔 수 있어 둘 다 보낸다.
        echo json_encode(array(
            'error' => '',
            'count' => (string) $row['wr_'.$good],
            'flag' => $flag,
            'good' => (string) $row['wr_good'],
            'nogood' => (string) $row['wr_nogood']
        ));
    }
} else {
    include_once(G5_PATH.'/head.sub.php');

    if (!$is_member)
    {
        $href = G5_BBS_URL.'/login.php?'.$qstr.'&amp;url='.urlencode(get_pretty_url($bo_table, $wr_id));

        alert('회원만 가능합니다.', $href);
    }

    if (!($bo_table && $wr_id))
        alert('값이 제대로 넘어오지 않았습니다.');

    if (!$good_token_ok)
        alert($good_token_error);

    $ss_name = 'ss_view_'.$bo_table.'_'.$wr_id;
    if (!get_session($ss_name))
        alert('해당 게시물에서만 추천 또는 비추천 하실 수 있습니다.');

    // 게시판과 글은 common.php가 읽어 둔 값으로 확인한다(게시판 전체 글 수를 세지 않는다).
    if (empty($board['bo_table']) || empty($write['wr_id']))
        alert('존재하는 게시판이 아닙니다.');

    if ($good == 'good' || $good == 'nogood')
    {
        if((string)$write['mb_id'] === (string)$member['mb_id'])
            alert('자신의 글에는 추천 또는 비추천 하실 수 없습니다.');

        if (!$board['bo_use_good'] && $good == 'good')
            alert('이 게시판은 추천 기능을 사용하지 않습니다.');

        if (!$board['bo_use_nogood'] && $good == 'nogood')
            alert('이 게시판은 비추천 기능을 사용하지 않습니다.');

        $flag = toggle_board_good($bo_table, $wr_id, $member['mb_id'], $good);
        $status = $good == 'good' ? '추천' : '비추천';
        $href = get_pretty_url($bo_table, $wr_id);

        run_event($flag ? 'bbs_increase_good_html' : 'bbs_decrease_good_html', $bo_table, $wr_id, $good, $href);

        alert($flag ? "이 글을 $status 하셨습니다." : "{$status}을 취소하셨습니다.", '', false);
    }
}

run_event('bbs_good_after', $bo_table, $wr_id, $good);

@include_once($board_theme_path.'/good.tail.php');