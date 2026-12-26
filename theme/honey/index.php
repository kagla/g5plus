<?php
if (!defined('_INDEX_')) define('_INDEX_', true);
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

if(G5_COMMUNITY_USE === false) {
    include_once(get_theme_path('shop/index.php'));
    return;
}

include_once(get_theme_path('head.php'));
include_once(get_theme_path('bloom.php'));

$home = get_site('home');
$news = get_site_posts('notice', 1);
$tones = get_site('tones');
$flowers = get_site('flowers');

// 꽃 소식: 벌집의 방에 새 글 넷이 글에 적은 꽃의 색으로 찬다
$blooms = get_site_posts('bloom', 12, 560, 420, 90);
$cells = array_slice($blooms, 0, 4);
$honey = array();
foreach ($tones as $id => $row) $honey[$id] = array($row[0], $row[1]);
?>

<!-- 스크롤한 만큼 벌을 따라간다. 벌통에서 나와 꽃에 앉고, 벌집으로 돌아와 꿀을 채우고, 풀밭 식탁에서 병에 담는다. 꽃, 그릇, 곁들임은 쇼핑몰의 상품이고,
     벌집의 방은 꽃 소식 게시판의 새 글이다. 움직임은 js/home.js, 3D 는 js/hive.js -->
<section class="hn_fly" data-scene data-honey="<?php echo get_text(json_encode($honey)); ?>" style="--long:<?php echo 1 + (4.75 + max(1, count($cells))) * 1.05; ?>">
    <div class="stage">
        <canvas aria-hidden="true"></canvas>
        <svg class="tie" aria-hidden="true"><path/><circle r="6"/></svg>
        <div class="hello">
            <h2><?php echo $home['title']; ?></h2><p><?php echo $home['lead']; ?></p>
            <?php if ($news) { ?><a href="<?php echo $news[0]['href']; ?>" class="news"><b><?php echo $home['news']; ?></b><?php echo $news[0]['subject']; ?></a><?php } ?>
        </div>
        <?php foreach ($cells as $post) { $where = trim(get_text($post['wr_2']).' '.get_text($post['wr_3'])); ?><a href="<?php echo $post['href']; ?>" class="log" data-tone="<?php echo get_flower_id($post['wr_1'].' '.$post['ca_name']); ?>"><?php if ($post['thumb']) { ?><img src="<?php echo $post['thumb']; ?>" alt=""><?php } ?><span><small><?php echo get_text($post['wr_1'] ? $post['wr_1'] : $post['ca_name']); ?><?php if ($where) echo ', '.$where; ?></small><b><?php echo $post['subject']; ?></b><?php if ($post['wr_comment']) echo ' ('.$post['wr_comment'].')'; ?><?php if (!$post['thumb']) { ?><em><?php echo $post['excerpt']; ?></em><?php } ?></span></a><?php } ?>
        <div class="sheet">
            <?php foreach ($home['gear'] as $key => $row) { ?>
            <div class="pick" data-part="<?php echo $key; ?>">
                <h3><?php echo $row[0]; ?></h3><p><?php echo $row[1]; ?></p>
                <ul><?php $no = 0; foreach (get_site_items(8, $row[2], 0, 200) as $item) { if (!$item['it_1'] || $no > 2) continue; ?>
                    <li><button type="button" data-look="<?php echo get_text($item['it_1']); ?>" data-id="<?php echo $item['is_soldout'] ? '' : $item['it_id']; ?>" data-price="<?php echo (int) $item['it_price']; ?>" data-name="<?php echo $item['name']; ?>" aria-pressed="<?php echo $no++ ? 'false' : 'true'; ?>"><?php echo $item['photo']; ?><span><b><?php echo $item['name']; ?></b><?php echo $item['price']; ?></span></button></li>
                <?php } ?></ul>
            </div>
            <?php } ?>
            <div class="pick last" data-part="">
                <h3><?php echo $home['end'][0]; ?></h3><p><?php echo $home['end'][1]; ?></p>
                <ul class="got" aria-hidden="true"></ul>
                <p class="go"><a href="<?php echo get_site_write_url('bloom'); ?>"><?php echo $home['end'][2]; ?></a><a href="<?php echo get_pretty_url('bloom'); ?>"><?php echo $home['end'][3]; ?></a></p>
            </div>
            <div class="total" aria-live="polite"><p><b></b><span></span></p><button type="button" data-cart="" data-names="">이대로 담기</button></div>
        </div>
        <div class="meter"><p><b></b><span></span></p><button type="button" aria-pressed="false">벌의 눈으로 보기</button></div>
    </div>
</section>
<script src="<?php echo get_versioned_asset_url(G5_THEME_URL.'/js/hive.js'); ?>"></script>

<?php
// 꽃 지도: 칸마다 위도로 어림한 날을 적어 두고, js/home.js 가 날짜를 옮기며 칠한다
$map = get_bloom_places();
$W = 17.32; // 육각 칸의 폭. 줄 사이는 15
$seen = array();
foreach ($blooms as $post) {
    $id = get_flower_id($post['wr_1'].' '.$post['ca_name']);
    $cell = get_place_cell($post['wr_2']);
    $day = get_year_day($post['wr_3']);
    if (isset($flowers[$id]) && $cell && $day) $seen[] = array('id' => $id, 'x' => $cell[0], 'y' => $cell[1], 'place' => $cell[2], 'day' => $day, 'post' => $post);
}
usort($seen, function($a, $b) { return $a['day'] - $b['day']; });
$cols = 18;
$rows = 0;
foreach ($map['cells'] as $c) $rows = max($rows, $c[1] + 1);
?>
<section class="hn_map" data-scene style="--long:3.4">
    <div class="stage">
        <header><h2><?php echo $home['map'][0]; ?></h2><p><?php echo $home['map'][1]; ?></p>
            <div class="tabs" role="group" aria-label="꽃"><?php $no = 0; foreach ($flowers as $id => $row) { ?><button type="button" data-flower="<?php echo $id; ?>" data-long="<?php echo $row[3]; ?>" aria-pressed="<?php echo $no++ ? 'false' : 'true'; ?>"><?php echo $row[0]; ?></button><?php } ?></div>
        </header>
        <div class="when"><b></b><p></p>
            <ol><?php foreach ($seen as $row) { ?><li data-flower="<?php echo $row['id']; ?>" data-day="<?php echo $row['day']; ?>"><a href="<?php echo $row['post']['href']; ?>"><small><?php echo $row['place']; ?> <?php echo get_day_name($row['day']); ?></small><?php echo $row['post']['subject']; ?><?php if ($row['post']['wr_comment']) echo ' <i>('.$row['post']['wr_comment'].')</i>'; ?></a></li><?php } ?></ol>
            <p class="key"><span class="k0">아직</span><span class="k1">피었음</span><span class="k2">꿀이 됨</span></p>
        </div>
        <svg viewBox="-1 -1 <?php echo $cols * $W + 2; ?> <?php echo $rows * 15 + 7; ?>" role="img" aria-label="꽃이 피는 날을 칠한 우리나라 지도">
            <defs><path id="hn_cell" d="M<?php echo $W / 2; ?> .7L<?php echo $W - 0.6; ?> 5.35V14.65L<?php echo $W / 2; ?> 19.3L.6 14.65V5.35Z"/></defs>
            <?php foreach ($map['cells'] as $c) { $days = array(); foreach ($flowers as $id => $row) $days[] = get_bloom_day($id, $c[3], $c[4]); ?><use href="#hn_cell" x="<?php echo round(($c[0] + ($c[1] % 2 ? 0.5 : 0)) * $W, 1); ?>" y="<?php echo $c[1] * 15; ?>" data-d="<?php echo implode(',', $days); ?>" data-n="<?php echo $c[2]; ?>"/><?php } ?>
            <?php foreach ($seen as $row) { ?><circle r="4.6" cx="<?php echo round(($row['x'] + ($row['y'] % 2 ? 0.5 : 0) + 0.5) * $W, 1); ?>" cy="<?php echo $row['y'] * 15 + 10; ?>" data-flower="<?php echo $row['id']; ?>" data-day="<?php echo $row['day']; ?>"/><?php } ?>
        </svg>
    </div>
</section>

<?php $goods = array(); foreach (get_site_items(12, '10', 0, 80) as $item) if ($item['it_1']) $goods[$item['it_1']] = $item; ?>
<!-- 꿀의 색: 누르면 겨울을 난 뒤의 모습이 된다 -->
<section class="hn_tone">
    <header><h2><?php echo $home['tone'][0]; ?></h2><p><?php echo $home['tone'][1]; ?></p><button type="button" class="b" aria-pressed="false">겨울 부엌에 두기</button></header>
    <ul><?php foreach ($tones as $id => $row) { $item = isset($goods[$id]) ? $goods[$id] : null; ?><li style="--c:<?php echo $row[1]; ?>;--h:<?php echo $row[2]; ?>;--s:<?php echo $row[3]; ?>"><?php if ($item) echo '<a href="'.$item['href'].'">'; ?><i aria-hidden="true"></i><span><b><?php echo $row[0]; ?></b><?php if ($item) echo '<em>'.$item['price'].'</em>'; ?><?php echo $row[4]; ?></span><?php if ($item) echo '</a>'; ?></li><?php } ?></ul>
</section>

<?php print_site_section('items', array('title' => get_site('shop_name'), 'lead' => get_site('shop_lead'), 'count' => 8, 'cols' => 4, 'more' => '모두 보기')); ?>

<?php
// 벌통의 무게: 벌통 일지에 적은 무게와 잰 날을 이어 그린다
$points = get_hive_weights(get_site_posts('hive', 24, 0, 0, 90));
if (count($points) > 2) {
    $top = 0;
    foreach ($points as $post) $top = max($top, $post['kg']);
    $top = ceil(($top + 3) / 10) * 10;
    $best = 0;
    $line = array();
    foreach ($points as $i => $post) {
        if ($post['kg'] > $points[$best]['kg']) $best = $i;
        $points[$i]['x'] = round(($post['day'] - 1) / 364 * 1000, 1);
        $points[$i]['y'] = round((1 - $post['kg'] / $top) * 100, 2);
        $line[] = $points[$i]['x'].' '.$points[$i]['y'];
    }
    $low = 0;
    foreach ($points as $i => $post) if ($post['kg'] < $points[$low]['kg']) $low = $i;
?>
<section class="hn_scale">
    <header><h2><?php echo $home['scale'][0]; ?></h2><p><?php echo $home['scale'][1]; ?></p><a href="<?php echo get_pretty_url('hive'); ?>" class="more">벌통 일지<?php echo get_site_icon('arrow-right'); ?></a></header>
    <div class="chart" style="--top:<?php echo $top; ?>">
        <ol class="grid" aria-hidden="true"><?php for ($kg = 0; $kg <= $top; $kg += 10) { ?><li style="--kg:<?php echo $kg; ?>"><?php echo $kg; ?><?php if ($kg == $top) echo '킬로'; ?></li><?php } ?></ol>
        <svg viewBox="0 0 1000 100" preserveAspectRatio="none" aria-hidden="true"><path class="fill" d="M<?php echo $points[0]['x']; ?> 100L<?php echo implode('L', $line); ?>L<?php echo $points[count($points) - 1]['x']; ?> 100Z"/><path class="line" d="M<?php echo implode('L', $line); ?>"/></svg>
        <ul><?php foreach ($points as $i => $post) { ?><li style="--x:<?php echo $post['x'] / 10; ?>%;--y:<?php echo $post['y']; ?>%"<?php if ($i === $best) echo ' class="is_now is_high"'; ?>><a href="<?php echo $post['href']; ?>" data-kg="<?php echo rtrim(rtrim(number_format($post['kg'], 1), '0'), '.'); ?>" data-day="<?php echo get_day_name($post['day']); ?>"><span class="sound_only"><?php echo get_day_name($post['day']); ?>, <?php echo $post['kg']; ?>킬로, </span><b><?php echo $post['subject']; ?><?php if ($post['wr_comment']) echo ' ('.$post['wr_comment'].')'; ?></b><em><?php echo $post['excerpt']; ?></em></a><?php if ($i === $best || $i === $low) { ?><u aria-hidden="true"><?php echo rtrim(rtrim(number_format($post['kg'], 1), '0'), '.'); ?></u><?php } ?></li><?php } ?></ul>
        <ol class="months" aria-hidden="true"><?php for ($n = 1; $n <= 12; $n++) { ?><li><?php echo $n; ?><i>월</i></li><?php } ?></ol>
        <a class="tip" href="<?php echo $points[$best]['href']; ?>" tabindex="-1" aria-hidden="true"></a>
    </div>
</section>
<?php } ?>

<?php if ($asks = get_site_posts('ask', 4, 0, 0, 120)) { ?>
<!-- 물어보기 -->
<section class="hn_ask">
    <header><h2><?php echo $home['ask'][0]; ?></h2><p><?php echo $home['ask'][1]; ?></p><p class="go"><a href="<?php echo get_site_write_url('ask'); ?>" class="b">질문 쓰기</a><a href="<?php echo get_pretty_url('ask'); ?>" class="more">모두 보기<?php echo get_site_icon('arrow-right'); ?></a></p></header>
    <ul><?php foreach ($asks as $post) { $reply = get_site_reply('ask', $post['wr_id'], 170); ?><li><a href="<?php echo $post['href']; ?>"><b><?php echo $post['subject']; ?></b><span><?php if ($reply) { ?><em><?php echo $reply['name']; ?></em><?php echo $reply['text']; ?><?php } else { ?>저녁에 답을 쓰겠습니다.<?php } ?></span></a></li><?php } ?></ul>
</section>
<?php } ?>

<!-- 마지막: 벌 열두 마리가 와서 찻숟가락 하나를 채운다 -->
<a href="<?php echo get_site_url('book'); ?>" class="hn_last"><canvas aria-hidden="true"></canvas><b><?php echo $home['last'][0]; ?></b><span><?php echo $home['last'][1]; ?></span></a>

<?php
include_once(get_theme_path('tail.php'));
