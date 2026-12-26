<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 왼쪽의 좁은 줄. 좁은 화면에서는 위쪽 줄이 된다. 여기서 쓰는 값은 베이직 테마의 parts/start.php 에서 만든다.
include_once(get_theme_path('columns.php'));
$t_user = outlogin('links');

// 그림과 이름으로 된 바로가기. 게시판은 이름의 첫 글자를 그림으로 쓴다.
$dk_links = array(
    array('홈', G5_URL.'/', '<i class="fa fa-columns" aria-hidden="true"></i>', defined('_INDEX_') && !$is_shop_page),
    array('새글', G5_BBS_URL.'/new.php', '<i class="fa fa-clock-o" aria-hidden="true"></i>', $here_file === 'new'),
);
foreach ($t_menus as $menu)
    $dk_links[] = array($menu['name'], $menu['href'], '<span class="t_av '.get_theme_tone($menu['name']).'" aria-hidden="true">'.mb_substr(strip_tags($menu['name']), 0, 1, 'UTF-8').'</span>', $menu['is_here']);
if ($use_shop)
    $dk_links[] = array('쇼핑', G5_SHOP_URL.'/', '<i class="fa fa-shopping-bag" aria-hidden="true"></i>', $is_shop_page);
?>

<!-- 상단 시작 { -->
<header id="hd">
    <?php print_theme_hd_start(); ?>

    <div id="dk_rail">
        <a href="<?php echo G5_URL ?>/" class="t_logo"><?php echo $logo; ?></a>
        <button type="button" id="dk_sch_open" class="hd_icon" aria-expanded="false" aria-controls="t_sch" title="검색"><i class="fa fa-search" aria-hidden="true"></i></button>
        <nav id="dk_nav">
            <h2 class="sound_only">메뉴</h2>
            <ul class="t_scroll">
                <?php foreach ($dk_links as $link) { ?>
                <li><a href="<?php echo $link[1]; ?>"<?php if ($link[3]) echo ' aria-current="page"'; ?>><?php echo $link[2]; ?><span><?php echo $link[0]; ?></span></a></li>
                <?php } ?>
            </ul>
        </nav>
        <div class="tools">
            <?php print_theme_tools(); ?>
            <?php print_theme_menu_button(); ?>
        </div>
    </div>
    <?php print_theme_search(); ?>
</header>
<?php include(get_theme_path('parts/allmenu.php')); ?>

<script>
jQuery(function($){
    // 돋보기를 누르면 검색칸이 나온다.
    $("#dk_sch_open").on("click", function() {
        var is_open = $("#t_sch").toggleClass("is_open").hasClass("is_open");

        $(this).attr("aria-expanded", is_open);
        if (is_open) $("#sch_stx").focus();
    });
});
</script>
<!-- } 상단 끝 -->
