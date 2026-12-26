<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

include_once(get_theme_path('shop/shop.head.php'));
?>

<?php echo display_banner('메인', 'mainbanner.10.php'); // 메인배너 ?>

<?php print_theme_item_sections(5, 290); ?>

<?php include_once(get_theme_path('shop/boxevent.php')); // 이벤트 ?>

<?php
include_once(get_theme_path('shop/shop.tail.php'));
