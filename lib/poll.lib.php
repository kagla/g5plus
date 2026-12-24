<?php
if (!defined('_GNUBOARD_')) exit;

// 설문조사
function poll($form='basic', $po_id=false)
{
    global $config, $member, $g5, $is_admin;

    // 투표번호가 넘어오지 않았다면 가장 큰(최근에 등록한) 투표번호를 얻는다
    if (!$po_id) {
        $row = sql_fetch(" select MAX(po_id) as max_po_id from {$g5['poll_table']} where po_use = 1 ", false);
        $po_id = isset($row['max_po_id']) ? $row['max_po_id'] : 0;
    }

    if(!$po_id)
        return;

    $form = get_theme_form('poll', $form);
    $poll_theme_path = get_theme_path('poll/'.$form);
    $poll_theme_url  = get_theme_url('poll/'.$form);

    $po = sql_fetch(" select * from {$g5['poll_table']} where po_id = '$po_id' and po_use = 1 ");

    ob_start();
    include_once ($poll_theme_path.'/poll.php');
    $content = ob_get_contents();
    ob_end_clean();

    return $content;
}