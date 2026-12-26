<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

include_once(get_theme_path('shop/shop.head.php'));

// 상품유형별 진열. 위쪽 단추로 골라 본다. 출력 여부와 줄 수는 쇼핑몰설정에서 정한다.
$index_types = array(5=>'할인상품', 3=>'최신상품', 1=>'히트상품', 2=>'추천상품');
foreach ($index_types as $key => $val) {
    if (!$default['de_type'.$key.'_list_use']) unset($index_types[$key]);
}
?>

<div class="fd_shop_top">
    <?php echo display_banner('메인', 'mainbanner.10.php'); // 메인배너 ?>

    <?php if ($default['de_type4_list_use']) { // 많이 팔린 순서
        $list = new item_list();
        $list->set_type(4);
        $list->set_order_by('it_sum_qty desc, it_order, it_id desc');
        $list->set_list_skin(get_theme_path('shop/main.60.php'));
        $list->set_list_mod(1);
        $list->set_list_row(4);
    ?>
    <section class="bx">
        <h2 class="bx_tit">인기상품 <a href="<?php echo shop_type_url(4); ?>">더보기</a></h2>
        <?php echo $list->run(); ?>
    </section>
    <?php } ?>
</div>

<?php if (count($index_types) > 1) { ?>
<div id="fd_types" role="tablist" aria-label="상품 유형">
    <?php foreach ($index_types as $key => $val) { ?>
    <button type="button" role="tab" id="fd_type_tab<?php echo $key; ?>" aria-controls="idx_type<?php echo $key; ?>" aria-selected="false"><?php echo $val; ?></button>
    <?php } ?>
</div>
<?php } ?>

<?php foreach ($index_types as $key => $val) {
    $list = new item_list();
    $list->set_type($key);
    $list->set_list_skin(get_theme_path('shop/main.10.php'));
    $list->set_list_mod(4);
    $list->set_list_row(max(2, (int) $default['de_type'.$key.'_list_row'])); // 하나씩 보여 주므로 두 줄은 채운다
    $list->set_view('it_id', false);
    $list->set_view('it_name', true);
    $list->set_view('it_basic', false);
    $list->set_view('it_cust_price', true);
    $list->set_view('it_price', true);
    $list->set_view('it_icon', false);
    $list->set_view('sns', false);
    $list->set_view('star', false);
    $list->set_view('wish', false);
?>
<section id="idx_type<?php echo $key; ?>" class="sct_wrap">
    <h2 class="bx_tit"><?php echo $val; ?> <a href="<?php echo shop_type_url($key); ?>">더보기</a></h2>
    <?php echo $list->run(); ?>
</section>
<?php } ?>

<script>
// 유형 단추를 누르면 그 상품만 보인다. 자바스크립트를 쓰지 않으면 모두 이어서 보인다.
jQuery(function($){
    var $tabs = $("#fd_types [role=tab]");

    function select(tab) {
        $tabs.each(function() {
            var is_on = this === tab;

            $(this).attr({"aria-selected": is_on, "tabindex": is_on ? 0 : -1});
            $("#" + this.getAttribute("aria-controls")).prop("hidden", !is_on);
        });
    }

    $tabs.on("click", function() { select(this); });
    $tabs.on("keydown", function(e) {
        var move = e.key === "ArrowRight" ? 1 : (e.key === "ArrowLeft" ? -1 : 0);
        if (!move) return;
        var tab = $tabs.get(($tabs.index(this) + move + $tabs.length) % $tabs.length);
        select(tab);
        tab.focus();
    });
    if ($tabs.length) {
        $(".sct_wrap").attr("role", "tabpanel");
        select($tabs[0]);
    }
});
</script>

<?php include_once(get_theme_path('shop/boxevent.php')); // 이벤트 ?>

<?php
include_once(get_theme_path('shop/shop.tail.php'));
