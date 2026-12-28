<?php
if (!defined('_INDEX_')) define('_INDEX_', true);
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

if(G5_COMMUNITY_USE === false) {
    include_once(get_theme_path('shop/index.php'));
    return;
}

include_once(get_theme_path('head.php'));
include_once(G5_THEME_PATH.'/books.php');

$home = get_site('home');
$books = get_book_list();
$count = count($books);
if (!$count) {
    print_site_starter();
    include_once(get_theme_path('tail.php'));
    return;
}
$now = $count ? (int) date('z', G5_SERVER_TIME) % $count : 0; // 하루에 한 권씩 앞에 선다
foreach ($books as $i => $book) $books[$i]['choices'] = get_book_choices($book);
$get_size = function ($text) { return round(sqrt(1 / max(8, mb_strlen(html_entity_decode($text, ENT_QUOTES, 'UTF-8'), 'UTF-8'))), 4); }; // 문장이 길수록 글자가 작아진다
$board = get_board_db('next', true);
$can_write = $is_member && $board['bo_table'] && $member['mb_level'] >= $board['bo_write_level'];
?>

<?php if ($count) { $book = $books[$now]; ?>
<!-- 첫 문장을 읽고 다음 문장을 맞힌다. 책등에는 제목 대신 첫 낱말을 적는다. 자료는 books.php, 움직임은 js/home.js -->
<section class="bk_now" data-now="<?php echo $now; ?>" data-wrong="<?php echo $home['wrong']; ?>" style="--c:<?php echo $book['color']; ?>;--k:<?php echo $book['ink']; ?>">
    <div class="flood" aria-hidden="true"></div>
    <h2 class="first" style="--n:<?php echo $get_size($book['first']); ?>"><?php echo $book['first']; ?></h2>
    <div class="turn">
        <div class="ask"><b><?php echo $home['ask'][0]; ?></b><span><?php echo $home['ask'][1]; ?></span></div>
        <ol class="choices"><?php foreach ($book['choices'] as $choice) { ?><li><a href="<?php echo $choice['href']; ?>"><span><?php echo $choice['text']; ?></span></a></li><?php } ?></ol>
        <div class="answer" aria-live="polite" hidden></div>
    </div>
    <p class="count"><b>0</b>권 맞힘, 모두 <?php echo $count; ?>권</p>
    <ol class="shelf" aria-label="책 고르기"><?php foreach ($books as $i => $book) { ?><li style="--c:<?php echo $book['color']; ?>;--k:<?php echo $book['ink']; ?>;--h:<?php echo min(100, max(70 + crc32($book['word']) % 31, mb_strlen($book['word'], 'UTF-8') * 19)); ?>%;--w:<?php echo 10 + min(8, strlen($book['second']) >> 5) + crc32($book['first']) % 4; ?>"><a href="<?php echo $book['item']['href']; ?>" data-book="<?php echo $i; ?>"<?php if ($i === $now) echo ' aria-current="true"'; ?>><span><?php echo $book['word']; ?></span></a></li><?php } ?></ol>
</section>

<?php if ($board['bo_table']) { ?>
<!-- 이어 쓰기: 회원은 여기서 바로 한 줄을 적는다 -->
<section class="bk_write">
    <h2><?php echo $home['write'][0]; ?></h2>
    <?php if ($can_write) { ?>
    <form name="fnext" action="<?php echo G5_HTTPS_BBS_URL; ?>/write_update.php" method="post" autocomplete="off">
        <input type="hidden" name="uid" value="<?php echo get_uniqid(); ?>"><input type="hidden" name="w" value=""><input type="hidden" name="bo_table" value="next"><input type="hidden" name="wr_content" value=""><input type="hidden" name="ca_name" value="<?php echo $books[$now]['word']; ?>">
        <p class="before"><?php echo $books[$now]['first']; ?></p>
        <div class="line"><input type="text" name="wr_subject" required maxlength="70" aria-label="이어 쓸 문장" placeholder="다음 문장"><button type="submit" class="t_btn">보태기</button></div>
    </form>
    <?php } else { ?>
    <p class="before"><?php echo $books[$now]['first']; ?></p>
    <a href="<?php echo G5_BBS_URL; ?>/login.php?url=<?php echo urlencode(G5_URL.'/'); ?>" class="line is_guest"><span>다음 문장</span><i class="t_btn">로그인하고 적기</i></a>
    <?php } ?>
    <p class="note"><?php echo $home['write'][1]; ?></p>
</section>
<?php } ?>

<?php
// 추천을 많이 받은 이어 쓰기
$fakes = array();
foreach ($books as $book) foreach ($book['next'] as $post) $fakes[] = $post + array('first' => $book['first'], 'color' => $book['color']);
usort($fakes, function ($a, $b) { return $b['wr_good'] - $a['wr_good']; });
if ($fakes) {
?>
<section class="bk_fake">
    <header><h2><?php echo $home['fake'][0]; ?></h2><p><?php echo $home['fake'][1]; ?></p></header>
    <ol><?php foreach (array_slice($fakes, 0, 4) as $post) { ?><li style="--c:<?php echo $post['color']; ?>"><a href="<?php echo $post['href']; ?>"><span class="before"><?php echo get_book_line($post['first'], 46); ?></span><b><?php echo $post['subject']; ?></b><i><?php echo $post['name']; ?>, 추천 <?php echo number_format($post['wr_good']); ?><?php if ($post['wr_comment']) echo ', 댓글 '.$post['wr_comment']; ?></i></a></li><?php } ?></ol>
    <a href="<?php echo get_pretty_url('next'); ?>" class="more">이어 쓴 문장 모두 보기<?php echo get_site_icon('arrow-right'); ?></a>
</section>
<?php } ?>

<!-- 표지로 보는 책 -->
<section class="bk_books">
    <header><h2><?php echo $home['books'][0]; ?></h2><p><?php echo $home['books'][1]; ?></p></header>
    <ul><?php foreach ($books as $book) { ?><li><a href="<?php echo $book['item']['href']; ?>"><span class="cover"><?php echo $book['item']['photo']; ?></span><b><?php echo $book['item']['name']; ?></b><i><?php echo $book['by'].', '.$book['year']; ?></i></a><p><em><?php echo $book['item']['price']; ?></em><?php print_site_cart_button($book['item'], '담기', 'add'); ?></p></li><?php } ?></ul>
</section>

<?php
// 이번 주 낭독: 정한 요일마다 책이 한 권씩 넘어간다
$night = $home['night'];
$night_time = strtotime(G5_TIME_YMD) + 86400 * (($night['week'] - (int) date('w', G5_SERVER_TIME) + 7) % 7);
$book = $books[(int) ($night_time / 604800) % $count];
$weeks = array('일', '월', '화', '수', '목', '금', '토');
?>
<section class="bk_night" style="--c:<?php echo $book['color']; ?>;--k:<?php echo $book['ink']; ?>">
    <p class="when"><?php echo date('n월 j일', $night_time).' '.$weeks[$night['week']].'요일, '.$night['time']; ?></p>
    <h2 style="--n:<?php echo $get_size($book['first']); ?>"><?php echo $book['first']; ?></h2>
    <p class="text"><?php echo $night['text']; ?></p>
    <a href="<?php echo get_site_url('join').(strpos(get_site_url('join'), '?') === false ? '?' : '&amp;'); ?>fill[0]=<?php echo date('Y-m-d', $night_time); ?>" class="go"><?php echo get_site('form')['button']; ?></a>
</section>

<section class="bk_last">
    <?php if ($posts = get_site_posts('read', 4, 640, 0, 90)) { ?>
    <div class="read"><h2><?php echo $home['read'][0]; ?></h2><p><?php echo $home['read'][1]; ?></p>
        <ul><?php foreach ($posts as $post) { ?><li><a href="<?php echo $post['href']; ?>"><b><?php echo $post['subject']; ?><?php if ($post['wr_comment']) echo ' <small>('.$post['wr_comment'].')</small>'; ?></b><span><?php echo $post['excerpt']; ?></span><i><?php echo $post['name']; ?></i></a></li><?php } ?></ul>
        <a href="<?php echo get_site_write_url('read'); ?>" class="more">나도 쓰기<?php echo get_site_icon('arrow-right'); ?></a></div>
    <?php } if ($gifts = get_site_items(4, '20')) { ?>
    <div class="gift"><h2><?php echo $home['gift'][0]; ?></h2><p><?php echo $home['gift'][1]; ?></p>
        <ul><?php foreach ($gifts as $item) { ?><li><a href="<?php echo $item['href']; ?>" class="pic" tabindex="-1" aria-hidden="true"><?php echo $item['photo']; ?></a><h3><a href="<?php echo $item['href']; ?>"><?php echo $item['name']; ?></a></h3><p><em><?php echo $item['price']; ?></em><?php print_site_cart_button($item, '담기', 'add'); ?></p></li><?php } ?></ul></div>
    <?php } ?>
</section>
<script type="application/json" id="bk_data"><?php
echo json_encode(array_map(function ($b) use ($get_size) { return array('id' => $b['item']['it_id'], 'word' => $b['word'], 'title' => $b['item']['name'], 'by' => $b['by'], 'year' => $b['year'], 'first' => $b['first'], 'second' => $b['second'], 'n' => $get_size($b['first']), 'color' => $b['color'], 'ink' => $b['ink'], 'href' => $b['item']['href'], 'price' => $b['item']['price'], 'off' => $b['item']['is_soldout'], 'img' => preg_match('/src="([^"]+)"/', $b['item']['photo'], $m) ? $m[1] : '', 'choices' => $b['choices']); }, $books), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);
?></script>
<?php } ?>

<?php
include_once(get_theme_path('tail.php'));
