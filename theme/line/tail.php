<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

if(G5_COMMUNITY_USE === false) {
    include_once(get_theme_path('shop/shop.tail.php'));
    return;
}
?>
    </div>
</div>
<!-- } 콘텐츠 끝 -->

<?php include_once(get_theme_path('bottom.php')); ?>

<script>
$(function() {
    // 폰트 리사이즈 쿠키있으면 실행
    font_resize("container", get_cookie("ck_font_resize_rmv_class"), get_cookie("ck_font_resize_add_class"));
});
</script>

<?php
include_once(get_theme_path('tail.sub.php'));
