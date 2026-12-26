<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

// 글을 쪽지 한 장으로 보여 준다. 쪽지 색은 게시판이나 분류 이름마다 정해진다.
function print_memo_note($post, $label, $label_href='')
{
?>
<article class="mm_note <?php echo get_theme_tone($label); ?>"<?php if (!empty($post['depth'])) echo ' data-reply'; ?>>
    <?php if (isset($post['check'])) echo $post['check']; ?>
    <?php if ($label) { ?><p class="lab"><?php echo $label_href ? '<a href="'.$label_href.'">'.$label.'</a>' : $label; ?></p><?php } ?>
    <h3><?php if ($post['is_secret']) { ?><i class="fa fa-lock" aria-hidden="true"></i><span class="sound_only">비밀글</span> <?php } ?><a href="<?php echo $post['href']; ?>"><?php echo $post['subject']; ?></a><?php echo get_theme_marks($post); ?></h3>
    <?php if ($post['thumb']) { ?><img src="<?php echo $post['thumb']; ?>" alt="" width="480" height="320"<?php echo get_img_loading_attr('lazy'); ?>><?php } ?>
    <?php if ($post['excerpt']) { ?><p class="ex"><?php echo $post['excerpt']; ?></p><?php } ?>
    <p class="who"><span class="name"><?php echo $post['name']; ?></span> <span><?php echo get_theme_ago($post['wr_datetime']); ?></span></p>
</article>
<?php
}

// 쪽지의 길이가 저마다 달라도 빈틈없이 붙인다. 줄 순서는 그대로이고, 스크립트가 없으면 줄을 맞춘 격자로 나온다.
function print_memo_script()
{
?>
<script>
(function() {
    var wall = document.querySelector(".mm_wall"), unit = 4, gap = 18;
    if (!wall) return;

    var notes = Array.prototype.slice.call(wall.children);
    function lay() {
        var spans = notes.map(function(note) { return Math.ceil((note.offsetHeight + gap) / unit); });
        notes.forEach(function(note, i) { note.style.gridRowEnd = "span " + spans[i]; });
    }
    wall.classList.add("is_on");
    lay();

    // 글꼴이나 사진이 늦게 와서 쪽지 길이가 바뀌면 다시 맞춘다.
    if (!window.ResizeObserver) { window.addEventListener("resize", lay); window.addEventListener("load", lay); return; }
    var observer = new ResizeObserver(lay);
    notes.forEach(function(note) { observer.observe(note); });
})();
</script>
<?php
}
