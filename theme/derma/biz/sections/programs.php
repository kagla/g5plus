<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 고민으로 걸러 보는 프로그램 목록. site.php 의 programs 와 home 의 needs 를 쓴다. 첫 화면과 프로그램 화면이 함께 쓴다.
$home = get_site('home');
?>
<div class="dm_prog" data-filter>
    <div class="need t_scroll"><?php foreach ($home['needs'] as $key => $name) echo '<button type="button" data-key="'.$key.'" aria-pressed="'.($key === '' ? 'true' : 'false').'">'.$name.'</button>'; ?></div>
    <ul>
        <?php foreach (get_site('programs') as $row) { ?>
        <li data-in="<?php echo $row[5]; ?>">
            <?php echo get_site_img($row[4]); ?>
            <h3><?php echo $row[0]; ?></h3>
            <p><?php echo $row[1]; ?></p>
            <span class="time"><?php echo $row[2]; ?></span>
            <b><?php echo $row[3]; ?></b>
        </li>
        <?php } ?>
    </ul>
</div>
