<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 첫 화면에서는 벽 위에 뜬 작은 칸 둘(이름, 메뉴와 단추)이고, 안쪽 화면에서는 한 줄이다. 메뉴는 관리자화면의 메뉴설정을 쓴다.
$t_user = outlogin('links');

// 상품 사진은 모양이 제각각이다. 벽에서는 그대로 두고, 상품 목록처럼 네모로 줄을 맞추는 곳에서는 흰 여백을 두르지 않고 가운데를 잘라 채운다.
if (function_exists('get_it_image')) {
    add_replace('get_it_image_tag', function($img, $thumb, $it_id, $width, $height, $anchor, $img_id, $img_alt, $is_crop) {
        return !$is_crop && $thumb && $width == $height ? str_replace('<img ', '<img style="aspect-ratio:1;object-fit:cover" ', get_it_image($it_id, $width, 0, $anchor, $img_id, $img_alt, true)) : $img;
    }, 10, 9);
    // 상품 상세의 큰 사진은 원래 모양 그대로, 그 아래 작은 사진은 네모로
    add_replace('get_it_thumbnail_tag', function($tag, $img, $width, $height, $id, $is_crop) {
        return !$is_crop && $width == $height ? get_it_thumbnail($img, $width, $width > 200 ? 0 : $height, $id, $width <= 200, $width > 200 ? 'eager' : 'lazy') : $tag;
    }, 10, 6);
}
?>

<!-- 상단 시작 { -->
<header id="hd">
    <?php print_theme_hd_start(); ?>
    <div class="in">
        <a href="<?php echo G5_URL ?>/" class="t_logo"><?php echo $logo; ?></a>
        <div class="side">
            <nav><h2 class="sound_only">메뉴</h2><ul class="s_gnb"><?php print_site_menus(); ?></ul></nav>
            <div class="tools"><?php print_theme_tools(); print_theme_menu_button(); ?></div>
        </div>
    </div>
</header>
<?php include(get_theme_path('parts/allmenu.php')); ?>
<!-- } 상단 끝 -->
