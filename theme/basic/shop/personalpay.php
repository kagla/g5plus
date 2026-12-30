<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

// add_stylesheet('css 구문', 출력순서); 숫자가 작을 수록 먼저 출력됨
add_stylesheet('<link rel="stylesheet" href="'.get_theme_url('shop/style.css').'">', 0);
?>

<?php
for ($i=1; $row=sql_fetch_array($result); $i++) {

    if ($i == 1) {
        echo "<ul class=\"sct sct_pv\" style=\"--cols:{$list_mod}\">\n";
    }

    $href = G5_SHOP_URL.'/personalpayform.php?pp_id='.$row['pp_id'].'&amp;page='.$page;
?>
    <li class="sct_li">
        <div class="sct_img"><a href="<?php echo $href; ?>" class="sct_a"><img src="<?php echo get_theme_url('shop/img/personal.jpg'); ?>" alt=""></a></div>
        <div class="sct_txt"><a href="<?php echo $href; ?>" class="sct_a"><?php echo get_text($is_admin === 'super' ? $row['pp_name'] : shop_mask_name($row['pp_name'])).'님 개인결제'; ?></a></div>
        <div class="sct_cost"><?php echo display_price($row['pp_price']); ?></div>
    </li>
<?php
}

if ($i > 1) echo "</ul>\n";

if($i == 1) echo "<p class=\"sct_noitem\">등록된 개인결제가 없습니다.</p>\n";