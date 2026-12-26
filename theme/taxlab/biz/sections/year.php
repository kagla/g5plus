<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 열두 달의 세금 날짜. site.php 의 home 에 있는 days 를 쓴다. 이번 달에 표시가 붙는다.
$home = get_site('home');
?>
<ol class="tx_year">
    <?php for ($month = 1; $month <= 12; $month++) { ?>
    <li<?php if ($month == (int) date('n', G5_SERVER_TIME)) echo ' class="is_now"'; ?>><h3><?php echo $month; ?>월</h3><ul>
        <?php foreach ($home['days'] as $row) if ($row[0] == $month) echo '<li><b>'.$row[1].'일</b><span>'.$row[2].'<small>'.$row[3].'</small></span></li>'; ?>
        <?php foreach ($home['days'] as $row) if (!$row[0]) echo '<li class="every"><b>'.$row[1].'일</b><span>'.$row[2].'</span></li>'; ?>
    </ul></li>
    <?php } ?>
</ol>
