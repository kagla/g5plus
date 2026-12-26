<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 화면 맨 아래. 첫 화면의 회사 정보는 벽에 붙어 있다.
$s_is_home = defined('_INDEX_') && !defined('_SHOP_');
if (!$s_is_home) include(get_theme_path('foot.php'));
?>

<button type="button" id="top_btn"><i class="fa fa-arrow-up" aria-hidden="true"></i><span class="sound_only">상단으로</span></button>
<script src="<?php echo get_versioned_asset_url(get_theme_url('biz/biz.js')); ?>"></script>
<?php if ($s_is_home) { ?><script src="<?php echo get_versioned_asset_url(G5_THEME_URL.'/js/home.js'); ?>"></script><?php } ?>
<?php if ($config['cf_analytics']) echo $config['cf_analytics']; ?>
