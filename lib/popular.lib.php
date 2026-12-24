<?php
if (!defined('_GNUBOARD_')) exit;

// 인기검색어 출력
// $pop_cnt : 검색어 몇개
// $date_cnt : 몇일 동안
function popular($pop_cnt=7, $date_cnt=3)
{
    global $config, $g5;

    $date_gap = date("Y-m-d", G5_SERVER_TIME - ($date_cnt * 86400));
    $sql = " select pp_word, count(*) as cnt from {$g5['popular_table']} where pp_date between '$date_gap' and '".G5_TIME_YMD."' group by pp_word order by cnt desc, pp_word limit 0, $pop_cnt ";
    $result = sql_query($sql);
    for ($i=0; $row=sql_fetch_array($result); $i++) {
        $list[$i] = $row;
        // 스크립트등의 실행금지
        //$list[$i]['pp_word'] = get_text($list[$i]['pp_word']);
    }

    $popular_theme_path = get_theme_path('popular');
    $popular_theme_url  = get_theme_url('popular');

    ob_start();
    include_once ($popular_theme_path.'/popular.php');
    $content = ob_get_contents();
    ob_end_clean();

    return $content;
}