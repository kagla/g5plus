<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 화면 맨 아래. 좁은 화면에서는 단추 다섯 개가 늘 보인다. 첫 화면의 회사 정보는 마지막 장에 있다.
$s_is_home = defined('_INDEX_') && !defined('_SHOP_');
$s_board = get_site('home')['board'];
$s_is_write = basename($_SERVER['SCRIPT_NAME']) === 'write.php';
$s_tabs = array(
    array(G5_URL.'/', 'gallery-vertical', '넘겨 보기', $s_is_home),
    array(get_pretty_url($s_board), 'layout-grid', '모아 보기', !empty($bo_table) && $bo_table === $s_board && !$s_is_write),
    array(get_site_write_url($s_board), 'plus', '올리기', !empty($bo_table) && $bo_table === $s_board && $s_is_write),
);
if ($use_shop) $s_tabs[] = array(G5_SHOP_URL.'/', 'shopping-bag', get_site('shop_name'), $is_shop_page);
if (!$s_is_home) include(get_theme_path('foot.php'));
?>
<nav id="s_bar" aria-label="빠른 연결">
    <?php foreach ($s_tabs as $i => $tab) echo '<a href="'.$tab[0].'"'.($i === 2 ? ' class="is_main"' : '').($tab[3] ? ' aria-current="page"' : '').'>'.get_site_icon($tab[1]).$tab[2].'</a>'; ?>
    <button type="button" class="t_open" aria-expanded="false" aria-controls="t_all"><?php echo get_site_icon('menu'); ?><b>메뉴</b></button>
</nav>

<button type="button" id="top_btn"><i class="fa fa-arrow-up" aria-hidden="true"></i><span class="sound_only">상단으로</span></button>
<script src="<?php echo get_versioned_asset_url(get_theme_url('biz/biz.js')); ?>"></script>
<?php if ($s_is_home) { ?><script src="<?php echo get_versioned_asset_url(G5_THEME_URL.'/js/home.js'); ?>"></script><?php } ?>
<?php if ($config['cf_analytics']) echo $config['cf_analytics']; ?>
