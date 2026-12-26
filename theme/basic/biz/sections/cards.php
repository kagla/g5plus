<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 카드. items : array('icon' 또는 'img', 'title', 'text', 'to' => 주소, 'meta' => 작은 글), cols : 한 줄에 놓는 수
$s += array('cols' => 3);
?>
<ul class="s_grid" style="--cols:<?php echo $s['cols']; ?>">
    <?php foreach ($s['items'] as $item) { $item += array('icon' => '', 'img' => '', 'text' => '', 'to' => '', 'meta' => ''); ?>
    <li class="s_card<?php if ($item['img']) echo ' has_img'; ?>">
        <?php if ($item['img']) echo get_site_img($item['img']); else if ($item['icon']) echo get_site_icon($item['icon']); ?>
        <h3><?php echo $item['to'] ? '<a href="'.get_site_url($item['to']).'">'.$item['title'].'</a>' : $item['title']; ?></h3>
        <?php if ($item['text']) { ?><p><?php echo $item['text']; ?></p><?php } ?>
        <?php if ($item['meta']) { ?><p class="meta"><?php echo $item['meta']; ?></p><?php } ?>
    </li>
    <?php } ?>
</ul>
