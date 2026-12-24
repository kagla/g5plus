<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

include_once(get_theme_path('shop/shop.head.php'));

// 상품유형별 진열. 출력 여부, 모양, 개수는 쇼핑몰설정에서 정한다.
$index_types = array(5=>'할인상품', 3=>'최신상품', 1=>'히트상품', 2=>'추천상품');
?>

<div class="idx_main">
    <?php echo display_banner('메인', 'mainbanner.10.php'); // 메인배너 ?>

    <?php
    foreach ($index_types as $key => $val) {
        if (!$default['de_type'.$key.'_list_use']) continue;
    ?>
    <section id="idx_type<?php echo $key; ?>" class="sct_wrap">
        <h2 class="bx_tit"><?php echo $val; ?> <a href="<?php echo shop_type_url($key); ?>">더보기</a></h2>
        <?php
        $list = new item_list();
        $list->set_type($key);
        $list->set_view('it_id', false);
        $list->set_view('it_name', true);
        $list->set_view('it_basic', false);
        $list->set_view('it_cust_price', true);
        $list->set_view('it_price', true);
        $list->set_view('it_icon', false);
        $list->set_view('sns', false);
        $list->set_view('star', false);
        $list->set_view('wish', false);
        echo $list->run();
        ?>
    </section>
    <?php } ?>

    <?php include_once(get_theme_path('shop/boxevent.php')); // 이벤트 ?>
</div>

<div class="idx_side">
    <?php echo outlogin(); // 외부 로그인 ?>

    <?php $today_items = array_slice(get_view_today_items(true), 0, 4); ?>
    <section class="bx">
        <h2 class="bx_tit">오늘 본 상품</h2>
        <?php if ($today_items) { ?>
        <ul class="bx_pic">
            <?php foreach ($today_items as $row) { ?>
            <li><a href="<?php echo shop_item_url($row['it_id']); ?>">
                <?php echo get_it_image($row['it_id'], 128, 128); ?>
                <span>
                    <span class="t"><?php echo get_text($row['it_name']); ?></span>
                    <span class="p"><?php echo display_price(get_price($row), $row['it_tel_inq']); ?></span>
                </span>
            </a></li>
            <?php } ?>
        </ul>
        <?php } else { ?>
        <p class="bx_empty">아직 본 상품이 없습니다.</p>
        <?php } ?>
    </section>

    <?php
    // 최근 사용후기
    $sql = " select a.is_id, a.it_id, a.is_subject
                from {$g5['g5_shop_item_use_table']} a join {$g5['g5_shop_item_table']} b on (a.it_id = b.it_id)
                where a.is_confirm = '1' and ".shop_item_visibility_sql('b')."
                order by a.is_id desc
                limit 4 ";
    $result = sql_query($sql);
    if (sql_num_rows($result)) {
    ?>
    <section class="bx">
        <h2 class="bx_tit">사용후기 <a href="<?php echo G5_SHOP_URL; ?>/itemuselist.php">더보기</a></h2>
        <ul class="bx_pic">
            <?php while ($row = sql_fetch_array($result)) { ?>
            <li><a href="<?php echo shop_item_url($row['it_id']); ?>">
                <?php echo get_it_image($row['it_id'], 128, 128); ?>
                <span class="t"><?php echo get_text($row['is_subject']); ?></span>
            </a></li>
            <?php } ?>
        </ul>
    </section>
    <?php } ?>
</div>

<?php
include_once(get_theme_path('shop/shop.tail.php'));
