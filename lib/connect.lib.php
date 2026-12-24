<?php
if (!defined('_GNUBOARD_')) exit;

// 현재 접속자수 출력
function connect()
{
    global $config, $g5;

    // 회원, 방문객 카운트
    $sql = " select sum(IF(mb_id<>'',1,0)) as mb_cnt, count(*) as total_cnt from {$g5['login_table']}  where mb_id <> '{$config['cf_admin']}' ";
    $row = sql_fetch($sql);

    $connect_theme_path = get_theme_path('connect');
    $connect_theme_url  = get_theme_url('connect');

    ob_start();
    include_once ($connect_theme_path.'/connect.php');
    $content = ob_get_contents();
    ob_end_clean();

    return $content;
}