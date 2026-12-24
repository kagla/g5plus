<?php
include_once('./_common.php');

$sql_common = " from {$g5['g5_shop_coupon_zone_table']}
                where cz_start <= '".G5_TIME_YMD."'
                  and cz_end >= '".G5_TIME_YMD."' ";

$sql_order  = " order by cz_id desc ";

add_javascript('<script>var g5_couponzone_token = "'.get_token().'";</script>', 99);
add_javascript('<script src="'.G5_JS_URL.'/shop.couponzone.js"></script>', 100);

$g5['title'] = '쿠폰존';
include_once(G5_SHOP_PATH.'/_head.php');

if ($is_admin)
    echo '<div class="sct_admin"><a href="'.G5_ADMIN_URL.'/shop_admin/couponzonelist.php" class="btn_admin btn"><span class="sound_only">쿠폰존 관리</span><i class="fa fa-cog fa-spin fa-fw"></i></a></div>';

include_once(get_theme_path('shop/couponzone.10.php'));

include_once(G5_SHOP_PATH.'/_tail.php');