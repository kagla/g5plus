<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 가격표. groups : 묶음 이름 => array(array(이름, 가격, 설명), ...), note : 아래의 글
$s += array('groups' => array(), 'note' => '');
?>
<div class="s_price">
    <?php foreach ($s['groups'] as $name => $rows) { ?>
    <section>
        <h3><?php echo $name; ?></h3>
        <ul>
            <?php foreach ($rows as $row) { ?>
            <li><span class="n"><?php echo $row[0]; ?></span><i aria-hidden="true"></i><b><?php echo $row[1]; ?></b><?php if (!empty($row[2])) { ?><span class="d"><?php echo $row[2]; ?></span><?php } ?></li>
            <?php } ?>
        </ul>
    </section>
    <?php } ?>
</div>
<?php if ($s['note']) { ?><p class="s_note"><?php echo $s['note']; ?></p><?php } ?>
