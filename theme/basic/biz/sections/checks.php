<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 짧은 확인 목록. items : 글들
?>
<ul class="s_checks" style="--cols:<?php echo isset($s['cols']) ? $s['cols'] : 2; ?>">
    <?php foreach ($s['items'] as $item) echo '<li>'.get_site_icon('check').'<span>'.$item.'</span></li>'; ?>
</ul>
