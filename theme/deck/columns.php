<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

/* 세로 칸을 옆으로 늘어놓는다. 칸마다 따로 위아래로 움직이고, 좁은 화면에서는 한 칸씩 옆으로 넘긴다.
   $columns 의 한 칸 : id, name(제목), href(제목의 주소), html(내용), write(글쓰기 주소. 없어도 된다) */
function print_deck_columns($columns)
{
?>
<div id="dk_tabs" class="t_scroll" aria-label="칸 바로가기">
    <?php foreach ($columns as $i => $column) { ?><a href="#dk_<?php echo $column['id']; ?>"<?php if (!$i) echo ' aria-current="true"'; ?>><?php echo $column['name']; ?></a><?php } ?>
</div>

<div id="dk_cols">
    <?php foreach ($columns as $column) { ?>
    <section id="dk_<?php echo $column['id']; ?>" class="dk_col" tabindex="0" aria-label="<?php echo $column['name']; ?>">
        <h2><?php echo $column['href'] ? '<a href="'.$column['href'].'">'.$column['name'].' <i class="fa fa-angle-right" aria-hidden="true"></i></a>' : $column['name']; ?>
            <?php if (!empty($column['write'])) { ?><a href="<?php echo $column['write']; ?>" class="write" title="<?php echo $column['name']; ?> 글쓰기"><i class="fa fa-pencil" aria-hidden="true"></i><span class="sound_only">글쓰기</span></a><?php } ?>
        </h2>
        <?php echo $column['html']; ?>
    </section>
    <?php } ?>
</div>

<script>
// 좁은 화면: 칸 이름을 누르면 그 칸으로 가고, 옆으로 넘기면 보이는 칸의 이름을 표시한다.
jQuery(function($){
    var $cols = $("#dk_cols"), $tabs = $("#dk_tabs a"), timer;

    function go(index) {
        var col = $cols.children()[index];
        $cols[0].scrollTo({left: col.offsetLeft - $cols[0].offsetLeft, behavior: "smooth"});
    }

    $tabs.on("click", function(e) {
        e.preventDefault();
        go($tabs.index(this));
    });
    $cols.on("scroll", function() {
        clearTimeout(timer);
        timer = setTimeout(function() {
            var index = Math.round($cols[0].scrollLeft / $cols.children()[0].offsetWidth),
                tab = $tabs.removeAttr("aria-current").eq(index).attr("aria-current", "true")[0];

            if (tab) $("#dk_tabs")[0].scrollTo({left: tab.offsetLeft - 60, behavior: "smooth"});
        }, 80);
    });
});
</script>
<?php
}

// 글 하나. $bo_name : 게시판이나 분류 이름을 보여 준다.
function print_deck_card($post, $bo_name='')
{
?>
<article class="dk_card<?php if (!empty($post['is_now'])) echo ' is_now'; ?>"<?php if (!empty($post['depth'])) echo ' style="--depth:'.$post['depth'].'"'; ?>>
    <p class="who">
        <?php echo isset($post['check']) ? $post['check'] : ''; ?>
        <span class="name"><?php echo $post['name']; ?></span>
        <?php if ($bo_name) { ?><span class="bo"><?php echo $bo_name; ?></span><?php } ?>
        <?php echo get_theme_ago($post['wr_datetime']); ?>
    </p>
    <h3><?php if ($post['is_secret']) { ?><i class="fa fa-lock" aria-hidden="true"></i><span class="sound_only">비밀글</span> <?php } ?><a href="<?php echo $post['href']; ?>"><?php echo $post['subject']; ?></a><?php echo get_theme_marks($post); ?></h3>
    <?php if ($post['excerpt']) { ?><p class="ex"><?php echo $post['excerpt']; ?></p><?php } ?>
    <?php if ($post['thumb']) { ?><img src="<?php echo $post['thumb']; ?>" alt="" width="480" height="270"<?php echo get_img_loading_attr('lazy'); ?>><?php } ?>
    <p class="cnt"><span>조회 <?php echo number_format($post['wr_hit']); ?></span><?php if (!empty($post['wr_good'])) { ?><span>추천 <?php echo number_format($post['wr_good']); ?></span><?php } ?></p>
</article>
<?php
}
