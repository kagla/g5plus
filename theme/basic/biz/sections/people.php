<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 사람. items : array('img' => 사진, 'name' => 이름, 'role' => 직함, 'text' => 한마디, 'list' => 경력들)
?>
<ul class="s_people">
    <?php foreach ($s['items'] as $item) { $item += array('img' => '', 'text' => '', 'list' => array()); ?>
    <li<?php if (!$item['img']) echo ' class="is_plain"'; ?>>
        <?php echo $item['img'] && ($img = get_site_img($item['img'], $item['name'])) ? $img : '<span class="no_img">'.mb_substr($item['name'], 0, 1, 'UTF-8').'</span>'; ?>
        <div>
            <h3><?php echo $item['name']; ?> <small><?php echo $item['role']; ?></small></h3>
            <?php if ($item['text']) { ?><p class="say"><?php echo $item['text']; ?></p><?php } ?>
            <?php if ($item['list']) { ?><ul><?php foreach ($item['list'] as $p) echo '<li>'.$p.'</li>'; ?></ul><?php } ?>
        </div>
    </li>
    <?php } ?>
</ul>
