<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 약장 서랍. 서랍을 누르면 옆에 치료 방법이 나온다. site.php 의 home 에 있는 drawers 를 쓴다.
$home = get_site('home');
?>
<div class="hb_box" data-tabs>
    <div class="chest">
        <?php foreach ($home['drawers'] as $i => $row) { ?>
        <button type="button" data-tab="<?php echo $i; ?>" aria-pressed="<?php echo $i ? 'false' : 'true'; ?>"><span aria-hidden="true"><?php echo $row[1]; ?></span><?php echo $row[0]; ?></button>
        <?php } ?>
    </div>
    <div class="paper">
        <?php foreach ($home['drawers'] as $i => $row) { ?>
        <div data-panel="<?php echo $i; ?>"<?php if ($i) echo ' hidden'; ?>>
            <h3><?php echo $row[0]; ?></h3>
            <p><?php echo $row[2]; ?></p>
            <dl><dt>치료</dt><dd><?php echo $row[3]; ?></dd><dt>횟수</dt><dd><?php echo $row[4]; ?></dd><dt>비용</dt><dd><?php echo $row[5]; ?></dd></dl>
        </div>
        <?php } ?>
        <a href="<?php echo get_site_url('reserve'); ?>" class="t_btn">진료 예약</a>
    </div>
</div>
