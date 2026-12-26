<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 첫 화면이 아닌 커뮤니티 화면의 오른쪽 칸. 베이직 테마의 parts/tail.php 가 불러온다.
if ($page_class === 'is_home') return;
?>
<aside id="side">
    <?php if ($popular = get_theme_popular_posts(10)) { ?>
    <section class="dk_col">
        <h2>인기글</h2>
        <ol class="dk_rank">
            <?php foreach ($popular as $i => $post) { ?>
            <li><b><?php echo $i + 1; ?></b><a href="<?php echo $post['href']; ?>"><?php echo $post['subject']; ?></a></li>
            <?php } ?>
        </ol>
    </section>
    <?php } ?>
    <section class="dk_col">
        <h2>새 글</h2>
        <ul class="dk_rank is_new">
            <?php foreach (array_slice(get_recent_posts(), 0, 8) as $post) { ?>
            <li><a href="<?php echo $post['href']; ?>"><?php echo $post['subject']; ?></a> <small><?php echo $post['bo_subject']; ?></small></li>
            <?php } ?>
        </ul>
    </section>
</aside>
