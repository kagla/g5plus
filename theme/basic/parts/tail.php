<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 테마의 tail.php 가 불러오는 공통 틀. 테마에 side.php 가 있으면 본문 옆에 넣는다.

if(G5_COMMUNITY_USE === false) {
    include_once(get_theme_path('shop/shop.tail.php'));
    return;
}
?>
        <?php if ($page_class === 'is_page') { ?></div><?php } ?>
    </div>
    <?php if (is_file(get_theme_path('side.php'))) include_once(get_theme_path('side.php')); ?>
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
