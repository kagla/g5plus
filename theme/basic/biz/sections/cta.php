<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 끝맺음 띠: 한마디와 예약 단추. text : 한마디, sub : 작은 글
$s += array('text' => '', 'sub' => '');
$form = get_site('form');
?>
<div class="s_cta">
    <div><h2><?php echo $s['text']; ?></h2><?php if ($s['sub']) { ?><p><?php echo $s['sub']; ?></p><?php } ?></div>
    <div class="btns">
        <?php if ($form) { ?><a href="<?php echo get_site_url($form['page']); ?>" class="t_btn"><?php echo $form['button']; ?></a><?php } ?>
        <a href="<?php echo get_site_url('tel'); ?>" class="t_btn line"><?php echo get_site_icon('phone'); ?><?php echo get_site('tel'); ?></a>
    </div>
</div>
