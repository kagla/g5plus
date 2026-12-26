<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

include_once(get_theme_path('shop/shop.head.php'));

// 첫 칸은 배너와 분류, 다음부터는 상품유형마다 한 칸
ob_start();
echo display_banner('메인', 'mainbanner.10.php');
echo '<ul class="dk_cates">';
print_theme_cates();
echo '</ul>';
echo '<ul class="links">';
print_theme_shop_links();
echo '</ul>';
$columns = array(array('id'=>'cate', 'name'=>'둘러보기', 'href'=>'', 'html'=>ob_get_clean()));

foreach (get_theme_item_types() as $type => $name) {
    if ($html = get_theme_items($type, 10, 240)) $columns[] = array('id'=>'type'.$type, 'name'=>$name, 'href'=>shop_type_url($type), 'html'=>$html);
}

print_deck_columns($columns);
?>

<?php include_once(get_theme_path('shop/boxevent.php')); // 이벤트 ?>

<?php
include_once(get_theme_path('shop/shop.tail.php'));
