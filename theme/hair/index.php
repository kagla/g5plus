<?php
if (!defined('_INDEX_')) define('_INDEX_', true);
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

if(G5_COMMUNITY_USE === false) {
    include_once(get_theme_path('shop/index.php'));
    return;
}

include_once(get_theme_path('head.php'));

$home = get_site('home');
$items = get_site_items(20);

// 큰 글자를 머리 왼쪽과 오른쪽으로 나눈다. | 가 없으면 첫 글자만 왼쪽에 둔다.
function print_hair_word($text)
{
    $part = strpos($text, '|') !== false ? explode('|', $text, 2) : array(mb_substr($text, 0, 1, 'UTF-8'), mb_substr($text, 1, null, 'UTF-8'));
    echo '<span>'.$part[0].'</span><span>'.$part[1].'</span>';
}

// 머리 모양과 어울리는 상품: 상품의 여분필드1에 머리 모양 이름을 적는다.
function print_hair_item($items, $look)
{
    foreach ($items as $item) {
        if ($item['it_1'] !== $look) continue;
        echo '<div class="with"><a href="'.$item['href'].'" class="pic" tabindex="-1" aria-hidden="true">'.$item['photo'].'</a><p><a href="'.$item['href'].'">'.$item['name'].'</a><b>'.$item['price'].'</b></p>';
        print_site_cart_button($item, '담기', 'add');
        echo '</div>';
        return;
    }
}
?>

<!-- 스크롤하면 머릿결이 바뀐다. 머리 모양은 site.php, 함께 나오는 상품은 쇼핑몰에서 가져온다. 움직임은 js/home.js -->
<section class="hr_top" data-scene style="--long:<?php echo count($home['looks']) + 3; ?>">
    <div class="stage">
        <canvas aria-hidden="true"></canvas>
        <div class="hello"><h2 class="word"><?php print_hair_word($home['title']); ?></h2><p class="info"><?php echo $home['lead']; ?></p></div>
        <?php foreach ($home['looks'] as $row) { ?><div class="look" data-look="<?php echo $row[0]; ?>" data-color="<?php echo $row[4]; ?>">
            <p class="word" aria-hidden="true"><?php print_hair_word($row[0]); ?></p>
            <div class="info"><h3><?php echo $row[1]; ?></h3><p><?php echo $row[2]; ?> · <?php echo $row[3]; ?></p><a href="<?php echo get_site_url('reserve'); ?>">예약하기</a></div>
            <?php print_hair_item($items, $row[0]); ?>
        </div><?php } ?>
        <div class="look dye">
            <p class="word" aria-hidden="true"><?php print_hair_word($home['dye'][0]); ?></p>
            <div class="info"><h3>색은 눌러 보세요</h3><p><?php echo $home['dye'][1]; ?> · <?php echo $home['dye'][2]; ?></p>
                <ul><?php foreach ($home['colors'] as $i => $row) { ?><li><button type="button" data-color="<?php echo $row[1].','.$row[2].','.$row[3]; ?>" aria-pressed="<?php echo $i ? 'false' : 'true'; ?>" style="--a:<?php echo $row[1]; ?>;--b:<?php echo $row[2]; ?>"><?php echo $row[0]; ?></button></li><?php } ?></ul></div>
        </div>
    </div>
</section>

<!-- 시술과 비용: 머리 길이를 누르면 값이 바뀐다 -->
<section class="hr_price">
    <header><h2 data-rise>시술과 비용</h2><div role="group" aria-label="머리 길이"><?php foreach (array('짧은 머리', '어깨', '긴 머리') as $i => $name) { ?><button type="button" data-long="<?php echo $i; ?>" aria-pressed="<?php echo $i == 1 ? 'true' : 'false'; ?>"><?php echo $name; ?></button><?php } ?></div></header>
    <ul><?php foreach ($home['price'] as $row) { ?><li><b><?php echo $row[0]; ?></b><span><?php echo $row[1]; ?></span><strong data-cost="<?php echo $row[2].','.$row[3].','.$row[4]; ?>"><?php echo number_format($row[3]); ?>원</strong></li><?php } ?></ul>
</section>

<?php if ($styles = get_site_posts('style', 8, 900, 0, 50)) { ?>
<!-- 사진 게시판의 새 글이 옆으로 지나간다 -->
<section class="hr_style" data-scene style="--long:3.4">
    <div class="stage">
        <div class="track">
            <header><h2><?php echo $home['style'][0]; ?></h2><p><?php echo $home['style'][1]; ?></p><a href="<?php echo get_site_write_url('style'); ?>">내 머리 올리기</a></header>
            <?php foreach ($styles as $post) { ?><a href="<?php echo $post['href']; ?>" class="card"><?php if ($post['thumb']) { ?><span class="pic"><img src="<?php echo $post['thumb']; ?>" alt=""<?php echo get_img_loading_attr('lazy'); ?>></span><?php } ?><b><?php echo $post['subject']; ?><?php if ($post['wr_comment']) echo ' <small>('.$post['wr_comment'].')</small>'; ?></b><em><?php echo $post['excerpt']; ?></em></a><?php } ?>
            <a href="<?php echo get_pretty_url('style'); ?>" class="more">모두 보기<?php echo get_site_icon('arrow-right'); ?></a>
        </div>
    </div>
</section>
<?php } ?>

<?php if ($asks = get_site_posts('ask', 4)) { ?>
<!-- 질문답변 게시판: 물은 글과 첫 답글을 나란히 -->
<section class="hr_ask">
    <header><h2 data-rise><?php echo $home['ask']; ?></h2><a href="<?php echo get_site_write_url('ask'); ?>">물어보기</a></header>
    <ul><?php foreach ($asks as $post) { $reply = get_site_reply('ask', $post['wr_id']); ?><li data-rise><a href="<?php echo $post['href']; ?>"><b><?php echo $post['subject']; ?></b><?php if ($reply) { ?><span class="re"><small><?php echo $reply['name']; ?></small><?php echo $reply['text']; ?></span><?php } else { ?><span class="re is_wait">답을 쓰고 있습니다</span><?php } ?></a></li><?php } ?></ul>
    <a href="<?php echo get_pretty_url('ask'); ?>" class="more">모두 보기<?php echo get_site_icon('arrow-right'); ?></a>
</section>
<?php } ?>

<?php print_site_section('items', array('title' => get_site('shop_name'), 'count' => 8, 'cols' => 4, 'more' => '모두 보기')); ?>

<!-- 글자가 반으로 잘려 어긋난다 -->
<a href="<?php echo get_site_url('reserve'); ?>" class="hr_last" data-pass><span class="cut"><?php echo $home['last']; ?></span><span class="cut" aria-hidden="true"><?php echo $home['last']; ?></span><span class="go">예약하기<?php echo get_site_icon('arrow-right'); ?></span></a>

<?php
include_once(get_theme_path('tail.php'));
