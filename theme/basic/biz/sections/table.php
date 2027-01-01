<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 표. head : 머리칸들, rows : 줄마다 칸들, note : 표 아래의 글. 좁은 화면에서는 옆으로 민다.
$s += array('head' => array(), 'rows' => array(), 'note' => '');
?>
<div class="s_scroll" tabindex="0"><table class="s_tbl">
    <?php if ($s['head']) { ?><thead><tr><?php foreach ($s['head'] as $cell) echo '<th scope="col">'.$cell.'</th>'; ?></tr></thead><?php } ?>
    <tbody>
        <?php foreach ($s['rows'] as $row) { ?>
        <tr><?php foreach ($row as $i => $cell) echo $i ? '<td>'.$cell.'</td>' : '<th scope="row">'.$cell.'</th>'; ?></tr>
        <?php } ?>
    </tbody>
</table></div>
<?php if ($s['note']) { ?><p class="s_note"><?php echo $s['note']; ?></p><?php } ?>
