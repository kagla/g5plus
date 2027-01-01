<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 영업시간. site.php 의 hours, lunch, hours_note 를 쓴다.
if (!get_site('hours')) return;
list($s_open, $s_text) = get_site_today();
?>
<?php if ($s_text) { ?><p class="s_now<?php if ($s_open) echo ' is_open'; ?>"><?php echo $s_text; ?></p><?php } ?>
<?php print_site_hours(); ?>
