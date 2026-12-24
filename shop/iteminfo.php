<?php
include_once('./_common.php');

// 예전에는 모바일에서 상품 상세정보를 새 창으로 보여주었다.
// 지금은 PC와 모바일 모두 상품 페이지의 탭에서 보여주므로 예전 주소로 들어오면 그 탭으로 보낸다.
$it_id = isset($_GET['it_id']) ? safe_replace_regex($_GET['it_id'], 'it_id') : '';
$info = isset($_GET['info']) ? preg_replace('/[^a-z]/', '', $_GET['info']) : '';

if ($it_id === '')
    goto_url(G5_SHOP_URL);

$anchors = array('use' => '#sit_use', 'qa' => '#sit_qa', 'dvr' => '#sit_dex');
goto_url(shop_item_url($it_id).(isset($anchors[$info]) ? $anchors[$info] : ''));
