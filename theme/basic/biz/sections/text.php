<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 사진과 글. text : 문단들, img : 사진 이름, list : 짧은 항목들, sign : 맺는 이름, side : 사진 자리(left, right, top)
$s += array('text' => array(), 'img' => '', 'alt' => '', 'list' => array(), 'sign' => '', 'side' => 'right');
?>
<div class="s_text is_<?php echo $s['img'] ? $s['side'] : 'plain'; ?>">
    <?php if ($s['img']) { ?><figure><?php echo get_site_img($s['img'], $s['alt']); ?></figure><?php } ?>
    <div class="txt">
        <?php if ($s['title']) { ?><h2><?php echo $s['title']; ?></h2><?php } ?>
        <?php foreach ((array) $s['text'] as $p) echo '<p>'.$p.'</p>'; ?>
        <?php if ($s['list']) { ?><ul class="s_checks"><?php foreach ($s['list'] as $p) echo '<li>'.get_site_icon('check').'<span>'.$p.'</span></li>'; ?></ul><?php } ?>
        <?php if ($s['sign']) { ?><p class="sign"><?php echo $s['sign']; ?></p><?php } ?>
    </div>
</div>
