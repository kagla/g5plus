<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 자주 묻는 질문. items : array(질문, 답). 비워 두면 site.php 의 faq 를 쓴다.
$items = $s['items'] ? $s['items'] : (array) get_site('faq');
if (!empty($s['count'])) $items = array_slice($items, 0, $s['count']);
?>
<div class="s_faqs">
    <?php foreach ($items as $i => $item) { ?>
    <details<?php if (!$i) echo ' open'; ?>><summary><?php echo $item[0]; ?></summary><p><?php echo $item[1]; ?></p></details>
    <?php } ?>
</div>
