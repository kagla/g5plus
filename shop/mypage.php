<?php
include_once('./_common.php');

if (!$is_member)
    goto_url(G5_BBS_URL."/login.php?url=".urlencode(G5_SHOP_URL."/mypage.php"));

// 읽지 않은 쪽지수
$memo_not_read = isset($member['mb_memo_cnt']) ? (int) $member['mb_memo_cnt'] : 0;

// 위시리스트 삭제용 1회용 토큰(삭제는 POST로만 처리)
$wish_delete_token = g5_get_form_token('wish_delete', $member['mb_id']);

$g5['title'] = '마이페이지';
include_once('./_head.php');

include_once(get_theme_path('shop/mypage.php'));

include_once('./_tail.php');
