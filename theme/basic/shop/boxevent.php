<?php
if (!defined("_GNUBOARD_")) exit; // 개별 페이지 접근 불가

// 이벤트 정보
$hsql = " select ev_id, ev_subject, ev_subject_strong from {$g5['g5_shop_event_table']} where ev_use = '1' order by ev_id desc limit 3";
$hresult = sql_query($hsql);

if(sql_num_rows($hresult)) {
    // add_stylesheet('css 구문', 출력순서); 숫자가 작을 수록 먼저 출력됨
    add_stylesheet('<link rel="stylesheet" href="'.get_theme_url('shop/style.css').'">', 0);
?>
<section id="sev" class="bx">
    <h2 class="bx_tit">이벤트</h2>
    <?php
    while ($row = sql_fetch_array($hresult)) {
        $href = G5_SHOP_URL.'/event.php?ev_id='.$row['ev_id'];

        // 이벤트 상품
        $sql2 = " select b.*
            from `{$g5['g5_shop_event_item_table']}` a left join `{$g5['g5_shop_item_table']}` b on (a.it_id = b.it_id)
            where a.ev_id = '{$row['ev_id']}' and ".shop_item_visibility_sql('b')."
            order by it_id desc
            limit 0, 3 ";
        $result2 = sql_query($sql2);
    ?>
    <div class="sev_li">
        <a href="<?php echo $href; ?>" class="sev_tit"><?php
            if (is_file(G5_DATA_PATH.'/event/'.$row['ev_id'].'_m')) // 이벤트 이미지가 있다면 이미지 출력
                echo '<img src="'.G5_DATA_URL.'/event/'.$row['ev_id'].'_m" alt="'.get_text($row['ev_subject']).'"'.get_img_loading_attr().'>';
            else
                echo $row['ev_subject_strong'] ? '<strong>'.$row['ev_subject'].'</strong>' : $row['ev_subject'];
        ?></a>
        <?php if (sql_num_rows($result2)) { ?>
        <ul class="bx_pic">
            <?php while ($row2 = sql_fetch_array($result2)) { ?>
            <li><a href="<?php echo shop_item_url($row2['it_id']); ?>">
                <?php echo get_it_image($row2['it_id'], 128, 128); ?>
                <span>
                    <span class="t"><?php echo get_text(cut_str($row2['it_name'], 30)); ?></span>
                    <span class="p"><?php echo get_item_sale_rate($row2).display_price(get_price($row2), $row2['it_tel_inq']); ?></span>
                </span>
            </a></li>
            <?php } ?>
        </ul>
        <?php } ?>
    </div>
    <?php } ?>
</section>
<?php
}
