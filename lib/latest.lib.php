<?php
if (!defined('_GNUBOARD_')) exit;
@include_once(G5_LIB_PATH.'/thumbnail.lib.php');

// 최신글 추출
// $form 모양 : 테마의 latest 폴더 안에 있는 폴더 이름
// $cache_time 캐시 갱신시간
function latest($form='', $bo_table='', $rows=10, $subject_len=40, $cache_time=1, $options='')
{
    global $g5;

    $time_unit = 3600;  // 1시간으로 고정

    $form = get_theme_form('latest', $form);
    $latest_theme_path = get_theme_path('latest/'.$form);
    $latest_theme_url  = get_theme_url('latest/'.$form);

    // 본문/이미지를 출력하는 화면과 캐시 적중에도 같은 권한을 적용한다.
    $board = get_board_db($bo_table, true);
    if (!$board || !g5_board_visible($board, true)) return '';
    // 미리보기 테마의 주소가 방문자용 캐시에 섞이지 않게 미리보기에서는 캐시를 쓰지 않는다.
    $use_cache = G5_USE_CACHE && !defined('G5_THEME_PREVIEW') && g5_board_public($board);
    $caches = false;

    if($use_cache) {
        $cache_file_name = "latest-{$bo_table}-access-v2-{$form}-{$rows}-{$subject_len}-".g5_cache_secret_key();
        $caches = g5_get_cache($cache_file_name, (int) $time_unit * (int) $cache_time);
        $cache_list = isset($caches['list']) ? $caches['list'] : array();
        g5_latest_cache_data($bo_table, $cache_list);
    }

    if( $caches === false ){

        $list = array();

        $board = get_board_db($bo_table, true);

        if( ! $board ){
            return '';
        }

        $bo_subject = get_text($board['bo_subject']);

        $tmp_write_table = $g5['write_prefix'] . $bo_table; // 게시판 테이블 전체이름
        $sql = " select * from {$tmp_write_table} where wr_is_comment = 0 order by wr_num limit 0, {$rows} ";
        
        $result = sql_query($sql);
        for ($i=0; $row = sql_fetch_array($result); $i++) {
            try {
                unset($row['wr_password']);     //패스워드 저장 안함( 아예 삭제 )
            } catch (Exception $e) {
            }
            $row['wr_email'] = '';              //이메일 저장 안함
            if (strpos($row['wr_option'], 'secret') !== false){           // 비밀글일 경우 내용, 링크, 파일 저장 안함
                $row['wr_content'] = $row['wr_link1'] = $row['wr_link2'] = '';
                $row['file'] = array('count'=>0);
            }
            $list[$i] = get_list($row, $board, $latest_theme_url, $subject_len);

            $list[$i]['first_file_thumb'] = (isset($row['wr_file']) && $row['wr_file']) ? get_board_file_db($bo_table, $row['wr_id'], 'bf_file, bf_content', "and bf_type in (1, 2, 3, 18) ", true) : array('bf_file'=>'', 'bf_content'=>'');
            $list[$i]['bo_table'] = $bo_table;
            // 썸네일 추가
            if($options && is_string($options)) {
                $options_arr = explode(',', $options);
                $thumb_width = $options_arr[0];
                $thumb_height = $options_arr[1];
                $thumb = get_list_thumbnail($bo_table, $row['wr_id'], $thumb_width, $thumb_height, false, true);
                // 이미지 썸네일
                if($thumb['src']) {
                    $img_content = '<img src="'.$thumb['src'].'" alt="'.$thumb['alt'].'" width="'.$thumb_width.'" height="'.$thumb_height.'">';
                    $list[$i]['img_thumbnail'] = '<a href="'.$list[$i]['href'].'" class="lt_img">'.$img_content.'</a>';
                // } else {
                //     $img_content = '<img src="'. G5_IMG_URL.'/no_img.png'.'" alt="'.$thumb['alt'].'" width="'.$thumb_width.'" height="'.$thumb_height.'" class="no_img">';
                }
            }

            if(! isset($list[$i]['icon_file'])) $list[$i]['icon_file'] = '';
        }
        g5_latest_cache_data($bo_table, $list);

        if($use_cache) {

            $caches = array(
                'list' => $list,
                'bo_subject' => sql_escape_string($bo_subject),
            );

            g5_set_cache($cache_file_name, $caches, (int) $time_unit * (int) $cache_time);
        }
    } else {
        $list = $cache_list;
        $bo_subject = (is_array($caches) && isset($caches['bo_subject'])) ? $caches['bo_subject'] : '';
    }

    ob_start();
    include $latest_theme_path.'/latest.php';
    $content = ob_get_contents();
    ob_end_clean();

    return $content;
}

// 여러 게시판의 최근 원글을 새글 순서로 가져온다. 새글 화면과 같은 자료를 쓰며, 볼 수 있는 게시판의 글만 담는다.
// 본문은 담지 않고 제목, 글쓴이, 날짜, 조회수, 댓글수만 담는다.
function get_recent_posts($limit=200, $from='', $to='')
{
    global $g5, $config;

    $list = $wr_ids = array();

    $sql = " select a.bo_table, a.wr_id, b.bo_subject
                from {$g5['board_new_table']} a join {$g5['board_table']} b on (a.bo_table = b.bo_table)
                where a.wr_id = a.wr_parent
                  and b.bo_use_search = 1
                  and a.bo_table in (".g5_visible_board_ids().")
                  ".($from ? "and a.bn_datetime between '".sql_real_escape_string($from)." 00:00:00' and '".sql_real_escape_string($to)." 23:59:59'" : "")."
                order by a.bn_id desc
                limit ".(int) $limit;
    $result = sql_query($sql);
    while ($row = sql_fetch_array($result)) {
        $list[$row['bo_table'].'-'.$row['wr_id']] = $row;
        $wr_ids[$row['bo_table']][] = (int) $row['wr_id'];
    }

    // 글은 게시판마다 한 번씩만 읽는다.
    foreach ($wr_ids as $bo_table => $ids) {
        $sql = " select wr_id, wr_num, wr_reply, wr_subject, wr_option, wr_comment, wr_hit, wr_name, wr_datetime
                    from {$g5['write_prefix']}{$bo_table}
                    where wr_id in (".implode(',', $ids).") and wr_is_comment = 0 ";
        $result = sql_query($sql);
        while ($row = sql_fetch_array($result)) {
            $post = &$list[$bo_table.'-'.$row['wr_id']];
            $post += $row;
            $post['bo_subject'] = get_text($post['bo_subject']);
            $post['subject'] = conv_subject($row['wr_subject'], 100, '…');
            $post['name'] = get_text(cut_str($row['wr_name'], $config['cf_cut_name']));
            $post['href'] = get_pretty_url($bo_table, $row['wr_id']);
            $post['is_secret'] = strpos($row['wr_option'], 'secret') !== false;
            $post['date'] = substr($row['wr_datetime'], 0, 10) === G5_TIME_YMD ? substr($row['wr_datetime'], 11, 5) : substr($row['wr_datetime'], 5, 5);
            unset($post);
        }
    }

    // 새글 자료에는 있지만 글이 이미 지워진 것은 뺀다.
    return array_values(array_filter($list, function($post) { return isset($post['wr_subject']); }));
}

// get_recent_posts() 의 결과를 많은 순서로 늘어놓는다. $field : wr_hit(조회수), wr_comment(댓글수)
function sort_recent_posts($list, $field)
{
    usort($list, function($a, $b) use ($field) {
        if ($a[$field] != $b[$field]) return $a[$field] < $b[$field] ? 1 : -1;
        return strcmp($b['wr_datetime'], $a['wr_datetime']);
    });

    return $list;
}

// get_recent_posts() 의 결과에 본문 앞부분, 사진, 추천수, 회원아이디를 더한다. 화면에 보일 글만 잘라서 넘긴다.
// 읽기 권한이 없는 게시판의 글과 비밀글은 본문과 사진을 비워 둔다.
function get_recent_post_details($list, $thumb_width, $thumb_height, $length=120)
{
    global $g5;

    $wr_ids = $rows = array();
    foreach ($list as $post)
        $wr_ids[$post['bo_table']][] = (int) $post['wr_id'];

    foreach ($wr_ids as $bo_table => $ids) {
        $can_read = g5_board_visible(get_board_db($bo_table, true), true);
        $result = sql_query(" select wr_id, wr_option, wr_good, wr_file, mb_id".($can_read ? ", wr_content" : "")." from {$g5['write_prefix']}{$bo_table} where wr_id in (".implode(',', $ids).") ");
        while ($row = sql_fetch_array($result))
            $rows[$bo_table.'-'.$row['wr_id']] = $row + array('wr_content' => null);
    }

    foreach ($list as &$post) {
        $row = isset($rows[$post['bo_table'].'-'.$post['wr_id']]) ? $rows[$post['bo_table'].'-'.$post['wr_id']] : array('wr_content' => null, 'wr_good' => 0, 'mb_id' => '');
        $post['wr_good'] = (int) $row['wr_good'];
        $post['mb_id'] = $row['mb_id'];
        $post['excerpt'] = $post['thumb'] = $post['thumb_alt'] = '';
        if ($row['wr_content'] === null || $post['is_secret']) continue;

        $post['excerpt'] = get_post_excerpt($row['wr_content'], $length);

        $thumb = get_list_thumbnail($post['bo_table'], $post['wr_id'], $thumb_width, $thumb_height, false, true);
        $post['thumb'] = $thumb['src'];
        $post['thumb_alt'] = $thumb['alt'];
    }

    return $list;
}
