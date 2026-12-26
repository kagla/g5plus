<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

$list = array_values(array_filter((array) $list));
?>

<!-- 앞에 내세우는 상품 시작 { : 첫 상품은 크게, 나머지는 옆에 차례로 -->
<?php if ($list) {
    $row = $list[0];
    $name = get_text(stripslashes($row['it_name']));
?>
<div class="jn_pick">
    <a href="<?php echo shop_item_url($row['it_id']); ?>" class="pic" tabindex="-1" aria-hidden="true"><?php echo get_it_image($row['it_id'], 560, 560, '', '', ''); ?></a>
    <div class="txt">
        <h3><a href="<?php echo shop_item_url($row['it_id']); ?>"><?php echo $name; ?></a></h3>
        <?php if ($row['it_basic']) { ?><p class="jn_ex"><?php echo conv_content(stripslashes($row['it_basic']), 1); ?></p><?php } ?>
        <p class="price"><?php echo get_item_sale_rate($row).display_price(get_price($row), $row['it_tel_inq']); ?><?php if ($row['it_cust_price']) echo ' <del>'.display_price($row['it_cust_price']).'</del>'; ?></p>

        <?php if (count($list) > 1) { ?>
        <ol start="2">
            <?php foreach (array_slice($list, 1) as $i => $row) { ?>
            <li><a href="<?php echo shop_item_url($row['it_id']); ?>">
                <b><?php echo $i + 2; ?></b>
                <span class="t"><?php echo get_text(stripslashes($row['it_name'])); ?></span>
                <span class="p"><?php echo display_price(get_price($row), $row['it_tel_inq']); ?></span>
            </a></li>
            <?php } ?>
        </ol>
        <?php } ?>
    </div>
</div>
<?php } else { ?>
<p class="bx_empty">등록된 상품이 없습니다.</p>
<?php } ?>
<!-- } 앞에 내세우는 상품 끝 -->
