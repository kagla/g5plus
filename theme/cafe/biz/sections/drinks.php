<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 메뉴판. site.php 의 drinks 를 쓴다. 넓은 화면에서는 이름에 마우스를 올리면 사진이 따라오고, 좁은 화면에서는 사진이 옆에 나온다.
?>
<div class="cf_menu" data-tabs>
    <div class="pick"><?php $i = 0; foreach (get_site('drinks') as $name => $rows) { ?><button type="button" data-tab="d<?php echo $i; ?>" aria-pressed="<?php echo $i ? 'false' : 'true'; ?>"><?php echo $name; ?></button><?php $i++; } ?></div>
    <?php $i = 0; foreach (get_site('drinks') as $name => $rows) { ?>
    <ul data-panel="d<?php echo $i; ?>"<?php if ($i++) echo ' hidden'; ?>>
        <?php foreach ($rows as $row) { ?>
        <li><span class="heat"><?php echo $row[1]; ?></span><h3><?php echo $row[0]; ?></h3><p><?php echo $row[3]; ?></p><b><?php echo $row[2]; ?></b><?php echo get_site_img($row[4]); ?></li>
        <?php } ?>
    </ul>
    <?php } ?>
</div>
<script>
// 마우스를 따라오는 사진
jQuery(function($) {
    if (!window.matchMedia("(hover: hover) and (min-width: 1025px)").matches) return;
    $(".cf_menu li").on("mousemove", function(e) {
        var box = this.getBoundingClientRect();
        this.style.setProperty("--x", (e.clientX - box.left) + "px");
        this.style.setProperty("--y", (e.clientY - box.top) + "px");
    });
});
</script>
