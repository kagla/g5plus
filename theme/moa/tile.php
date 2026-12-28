<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 글 타일과 분류 바로가기. 첫 화면, 게시판 목록, 쇼핑몰 첫 화면이 함께 쓴다.

/* 글 타일 하나를 출력한다. 사진이 없는 글은 사진 자리에 본문 앞부분을 넣는다.
   href, subject, name, wr_comment, date 는 꼭 넣고 나머지는 있으면 넣는다.
   bo_name, bo_href : 게시판이나 분류의 이름과 주소, excerpt : 본문 앞부분, thumb : 사진 주소,
   wr_good : 추천 수(쓰지 않으면 넣지 않는다), wr_hit : 조회 수, is_secret, is_new, is_now : 지금 읽는 글, check : 관리자 선택칸 */
function print_moa_tile($post)
{
    $post += array('bo_name' => '', 'bo_href' => '', 'excerpt' => '', 'thumb' => '', 'is_secret' => false, 'is_new' => false, 'is_now' => false, 'check' => '');
?>
<li class="moa_tile<?php if ($post['is_now']) echo ' is_now'; ?>">
    <a href="<?php echo $post['href']; ?>" class="pic" tabindex="-1" aria-hidden="true"><?php
        if ($post['is_secret']) echo '<span class="mark"><i class="fa fa-lock"></i>비밀글</span>';
        else if ($post['thumb']) echo '<img src="'.$post['thumb'].'" alt="" width="400" height="300"'.get_img_loading_attr().'>';
        else if ($post['excerpt']) echo '<span class="ex">'.$post['excerpt'].'</span>';
        else echo '<span class="mark"><i class="fa fa-file-text-o"></i></span>';
    ?></a>
    <h3><?php echo $post['check']; ?><a href="<?php echo $post['href']; ?>"><?php echo $post['subject']; ?></a><?php if ($post['wr_comment']) { ?> <a href="<?php echo $post['href']; ?>#bo_vc" class="cnt_cmt"><span class="sound_only">댓글 </span>(<?php echo number_format($post['wr_comment']); ?>)</a><?php } ?><?php if ($post['is_new']) { ?> <span class="new_icon">NEW<span class="sound_only">새글</span></span><?php } ?></h3>
    <p class="by"><?php if ($post['bo_name']) { ?><a href="<?php echo $post['bo_href']; ?>"><?php echo $post['bo_name']; ?></a><?php } ?><?php echo $post['name']; ?></p>
    <p class="cnt"><?php if (isset($post['wr_good'])) { ?><span>추천 <?php echo number_format($post['wr_good']); ?></span><?php } ?><span>조회 <?php echo number_format($post['wr_hit']); ?></span><span><?php echo $post['date']; ?></span></p>
</li>
<?php
}

// get_recent_post_details() 의 결과를 타일로 늘어놓는다.
function print_moa_posts($posts)
{
    echo '<ul class="moa_tiles">';
    foreach ($posts as $post) {
        $post['bo_name'] = $post['bo_subject'];
        $post['bo_href'] = get_pretty_url($post['bo_table']);
        print_moa_tile($post);
    }
    echo '</ul>';
}

// 상품 분류마다 대표로 보여 줄 상품. 많이 팔리고 많이 본 상품을 쓰고, 같은 상품이 겹치지 않게 고른다.
function get_moa_category_items($cates)
{
    global $g5;

    $items = $rows = array();
    $result = sql_query(" select it_id, ca_id, ca_id2, ca_id3 from {$g5['g5_shop_item_table']} where it_use = 1 and it_img1 <> '' order by it_sum_qty desc, it_hit desc limit 200 ");
    while ($row = sql_fetch_array($result)) $rows[] = $row;

    foreach ($cates as $cate) {
        if (empty($cate['text'])) continue;
        $ca_id = $cate['text']['ca_id'];

        $pick = '';
        foreach ($rows as $row) {
            if (strpos($row['ca_id'], $ca_id) !== 0 && strpos($row['ca_id2'], $ca_id) !== 0 && strpos($row['ca_id3'], $ca_id) !== 0) continue;
            if (!$pick) $pick = $row['it_id'];
            if (!in_array($row['it_id'], $items)) {
                $pick = $row['it_id'];
                break;
            }
        }
        if ($pick) $items[$ca_id] = $pick;
    }

    return $items;
}

// 상품 분류를 사진과 함께 늘어놓는다.
function print_moa_cates($cates)
{
    if (!$cates) return;
    $items = get_moa_category_items($cates);
?>
<nav class="moa_cates">
    <h2 class="sound_only">상품 분류</h2>
    <ul>
        <?php foreach ($cates as $cate) {
            if (empty($cate['text'])) continue;
            $ca_id = $cate['text']['ca_id'];
            $name = get_text($cate['text']['ca_name']);
        ?>
        <li><a href="<?php echo $cate['text']['url']; ?>"><span class="pic"><?php echo isset($items[$ca_id]) ? get_it_image($items[$ca_id], 160, 160) : mb_substr($name, 0, 1, 'UTF-8'); ?></span><?php echo $name; ?></a></li>
        <?php } ?>
    </ul>
</nav>
<?php
}
