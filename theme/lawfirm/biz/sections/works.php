<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 업무 목록. 한 줄을 누르면 하는 일, 걸리는 시간, 비용이 펼쳐진다. site.php 의 home 에 있는 works 를 쓴다.
$home = get_site('home');
?>
<div class="lw_works">
    <?php foreach ($home['works'] as $i => $row) { ?>
    <details name="works"<?php if (!$i) echo ' open'; ?>>
        <summary><span><?php echo $row[0]; ?></span><em><?php echo $row[1]; ?></em></summary>
        <div>
            <dl><dt>이런 일들</dt><dd><?php echo $row[2]; ?></dd><dt>처음 할 일</dt><dd><?php echo $row[3]; ?></dd><dt>걸리는 시간</dt><dd><?php echo $row[4]; ?></dd><dt>비용</dt><dd><?php echo $row[5]; ?></dd></dl>
            <a href="<?php echo get_site_url('reserve'); ?>" class="t_btn line">상담 신청</a>
        </div>
    </details>
    <?php } ?>
</div>
