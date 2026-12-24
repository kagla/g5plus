<?php
include_once('./_common.php');

if (!$is_member)
    goto_url(G5_BBS_URL."/login.php?url=".urlencode(G5_SHOP_URL.'/wishlist.php'));

// 위시리스트 삭제용 1회용 토큰(삭제는 POST로만 처리)
$wish_delete_token = g5_get_form_token('wish_delete', $member['mb_id']);

$g5['title'] = "위시리스트";
include_once('./_head.php');

include_once(get_theme_path('shop/wishlist.php'));

include_once('./_tail.php');
