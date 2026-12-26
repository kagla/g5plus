<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

// 왼쪽 목록의 글 한 줄. 첫 줄은 글쓴이와 날짜, 다음 줄은 제목, 그 아래는 본문 앞부분이다. $bo_name : 게시판이나 분류 이름
function print_split_row($post, $bo_name='')
{
?>
<li class="<?php echo !empty($post['is_now']) ? 'is_now' : ''; echo !empty($post['is_new']) ? ' is_new' : ''; ?>"<?php if (!empty($post['depth'])) echo ' style="--depth:'.$post['depth'].'"'; ?>>
    <p class="who">
        <?php echo isset($post['check']) ? $post['check'] : ''; ?>
        <span class="name"><?php echo $post['name']; ?></span>
        <?php if ($bo_name) { ?><span class="bo"><?php echo $bo_name; ?></span><?php } ?>
        <span class="d"><?php echo $post['date']; ?></span>
    </p>
    <p class="tit"><?php if ($post['is_secret']) { ?><i class="fa fa-lock" aria-hidden="true"></i><span class="sound_only">비밀글</span> <?php } ?><a href="<?php echo $post['href']; ?>"<?php if (!empty($post['is_now'])) echo ' aria-current="page"'; ?>><?php echo $post['subject']; ?></a><?php echo get_theme_marks($post); ?></p>
    <?php if ($post['excerpt']) { ?><p class="ex"><?php echo $post['excerpt']; ?></p><?php } ?>
</li>
<?php
}

// 오른쪽 칸에 펼쳐 보여 주는 글
function print_split_article($post)
{
?>
<article class="sp_art">
    <p class="who"><?php echo $post['bo_subject']; ?> · <?php echo $post['name']; ?> · <?php echo get_theme_ago($post['wr_datetime']); ?> · 조회 <?php echo number_format($post['wr_hit']); ?></p>
    <h3><a href="<?php echo $post['href']; ?>"><?php echo $post['subject']; ?></a><?php echo get_theme_marks($post); ?></h3>
    <?php if ($post['thumb']) { ?><a href="<?php echo $post['href']; ?>" tabindex="-1" aria-hidden="true"><img src="<?php echo $post['thumb']; ?>" alt="" width="640" height="360"<?php echo get_img_loading_attr('lazy'); ?>></a><?php } ?>
    <?php if ($post['excerpt']) { ?><p class="ex"><?php echo $post['excerpt']; ?></p><?php } ?>
</article>
<?php
}

// 글을 눌러 화면이 바뀌어도 왼쪽 목록은 보던 자리에 머문다.
function print_split_script()
{
?>
<script>
jQuery(function($){
    var list = document.querySelector(".sp_list"), key = "sp_list " + location.host;
    if (!list || !window.sessionStorage) return;

    var saved = (sessionStorage.getItem(key) || "").split(" "), now = list.querySelector(".is_now");

    // 목록에서 눌러서 온 글이면 그 자리로, 아니면 보고 있는 글이 보이는 곳으로
    if (now && saved[1] === location.pathname) list.scrollTop = saved[0];
    if (now) {
        var top = now.getBoundingClientRect().top - list.getBoundingClientRect().top;
        if (top < 0 || top > list.clientHeight - 80) list.scrollTop += top - 80;
    }
    $(list).on("click", "a", function() {
        sessionStorage.setItem(key, list.scrollTop + " " + this.pathname);
    });
});
</script>
<?php
}
