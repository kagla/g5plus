<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 순서. items : array(제목, 설명, 걸리는 시간)
?>
<ol class="s_step" style="--cols:<?php echo count($s['items']); ?>">
    <?php foreach ($s['items'] as $i => $item) { ?>
    <li><b class="no"><?php echo $i + 1; ?></b><h3><?php echo $item[0]; ?></h3><p><?php echo $item[1]; ?></p><?php if (!empty($item[2])) { ?><p class="meta"><?php echo $item[2]; ?></p><?php } ?></li>
    <?php } ?>
</ol>
