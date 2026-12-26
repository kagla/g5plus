<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

include_once(get_theme_path('shop/shop.head.php'));

// 상품유형마다 가게가 보낸 말풍선 하나로 보여 준다.
$shop_name = get_text($config['cf_title']);
$words = array(5=>'지금 할인하는 상품이에요.', 4=>'요즘 많이 찾으시는 상품이에요.', 3=>'새로 들어왔어요.', 1=>'꾸준히 사랑받는 상품이에요.', 2=>'이 상품들은 어떠세요?');

ob_start();
echo display_banner('메인', 'mainbanner.10.php'); // 메인배너
$banner = trim(ob_get_clean());
?>

<?php if ($banner) { ?>
<article class="tk_msg is_shop_msg">
    <span class="t_av shop" aria-hidden="true"><i class="fa fa-shopping-bag"></i></span>
    <p class="who"><span class="name"><?php echo $shop_name; ?></span></p>
    <div class="bub"><h2>어서 오세요. 천천히 둘러보세요.</h2><?php echo $banner; ?></div>
</article>
<?php } ?>

<?php foreach (get_theme_item_types() as $type => $name) {
    if (!($html = get_theme_items($type, 4))) continue;
?>
<article class="tk_msg is_shop_msg">
    <span class="t_av shop" aria-hidden="true"><i class="fa fa-shopping-bag"></i></span>
    <p class="who"><span class="name"><?php echo $shop_name; ?></span></p>
    <div class="bub">
        <h2><?php echo $words[$type]; ?></h2>
        <?php echo $html; ?>
        <a href="<?php echo shop_type_url($type); ?>" class="more"><?php echo $name; ?> 모두 보기</a>
    </div>
</article>
<?php } ?>

<?php include_once(get_theme_path('shop/boxevent.php')); // 이벤트 ?>

<?php
include_once(get_theme_path('shop/shop.tail.php'));
