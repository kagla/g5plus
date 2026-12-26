<?php
if (!defined('_INDEX_')) define('_INDEX_', true);
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

if(G5_COMMUNITY_USE === false) {
    include_once(get_theme_path('shop/index.php'));
    return;
}

include_once(get_theme_path('head.php'));
include_once(get_theme_path('sky.php'));

$home = get_site('home');
$news = get_site_posts('notice', 1);
$week = array('일', '월', '화', '수', '목', '금', '토');

// 다음 그믐밤의 하늘
$night = get_dark_night(G5_SERVER_TIME);
$place = get_site('place');
$zero = $night['day'] - 43200; // 그날의 0시. 시각은 여기서부터 세므로 이튿날 새벽 두 시는 26 이다
$planets = get_planets($night['day'] + 43200);
$set = ($night['set'] - $zero) / 3600;
$rise = ($night['rise'] - $zero) / 3600;
$that_day = date('n월 j일', $night['day']);

// 관측 일지: 글에 적은 시각에 나타난다. 적지 않았거나 낮이면 차례대로 벌려 놓는다
$logs = get_site_posts('log', 4, 640, 640, 90);
foreach ($logs as $i => $post) {
    $hour = preg_match('/(\d{1,2})\s*[:시]\s*(\d{1,2})?/u', $post['wr_1'], $m) ? $m[1] + (isset($m[2]) ? $m[2] : 0) / 60 : 0;
    if ($hour && $hour < 12) $hour += 24;
    if ($hour < $set + 1.7 || $hour > $rise + 0.0 - 1.2) $hour = 0;
    $logs[$i]['hour'] = $hour ? $hour : 19.6 + $i * 2.6;
    $logs[$i]['clock'] = sprintf('%d:%02d', floor($logs[$i]['hour']) % 24, round(fmod($logs[$i]['hour'], 1) * 60) % 60);
    $logs[$i]['spot'] = get_sky_spot($post['wr_2'], $planets);
}
usort($logs, function($a, $b) { return $a['hour'] < $b['hour'] ? -1 : ($a['hour'] > $b['hour'] ? 1 : 0); });
?>

<!-- 스크롤한 만큼 밤이 간다. 해가 지고, 별이 돌고, 해가 뜬다. 하늘은 다음 그믐밤의 실제 자리다. 망원경, 접안렌즈, 사진 장비는 쇼핑몰의 상품이고,
     별 옆에 나타나는 사진은 관측 일지의 새 글이다. 글에 적은 시각과 본 것에 맞춰 걸린다. 움직임은 js/home.js, 3D 는 js/sky.js, 날짜 셈은 sky.php -->
<section class="st_night" data-scene data-day="<?php echo date('Y-m-d', $night['day']); ?>" data-lat="<?php echo $place[0]; ?>" data-star="<?php echo round(get_star_time($zero), 5); ?>" data-set="<?php echo round($set, 3); ?>" data-dawn="<?php echo round($rise, 3); ?>" data-planets="<?php echo get_text(json_encode(array_map(function($name, $row) { return array_merge(array($name), $row); }, array_keys($planets), $planets), JSON_UNESCAPED_UNICODE)); ?>" style="--long:<?php echo 1 + (4.75 + count($logs)) * 1.05; ?>">
    <div class="stage">
        <canvas aria-hidden="true"></canvas>
        <svg class="tie" aria-hidden="true"><path/><circle r="13"/></svg>
        <div class="names" aria-hidden="true"></div>
        <div class="hello">
            <h2><?php echo $home['title']; ?></h2><p><?php echo sprintf($home['lead'], '<b>'.$that_day.'</b>'); ?></p>
            <?php if ($news) { ?><a href="<?php echo $news[0]['href']; ?>" class="news"><b><?php echo $home['news']; ?></b><?php echo $news[0]['subject']; ?></a><?php } ?>
        </div>
        <?php foreach ($logs as $post) { ?><a href="<?php echo $post['href']; ?>" class="log<?php if (!$post['thumb']) echo ' is_text'; ?>" data-hour="<?php echo round($post['hour'], 3); ?>" data-spot="<?php echo implode(',', $post['spot']); ?>"><?php if ($post['thumb']) { ?><img src="<?php echo $post['thumb']; ?>" alt=""><?php } ?><span><small><?php echo $post['clock']; ?><?php if ($post['wr_2']) echo ' '.get_text($post['wr_2']); ?></small><b><?php echo $post['subject']; ?></b><?php if ($post['wr_comment']) echo ' ('.$post['wr_comment'].')'; ?><em><?php echo $post['excerpt']; ?></em></span></a><?php } ?>
        <?php foreach ($home['gear'] as $key => $row) { ?>
        <div class="pick" data-part="<?php echo $key; ?>" data-hour="<?php echo $row[3]; ?>">
            <div class="say"><h3><?php echo $row[0]; ?></h3><p><?php echo $row[1]; ?></p></div>
            <ul><?php $no = 0; foreach (get_site_items(8, $row[2], 0, 200) as $item) { if (!$item['it_1'] || $no > 2) continue; ?>
                <li><button type="button" data-look="<?php echo get_text($item['it_1']); ?>" data-id="<?php echo $item['is_soldout'] ? '' : $item['it_id']; ?>" data-price="<?php echo (int) $item['it_price']; ?>" data-name="<?php echo $item['name']; ?>" aria-pressed="<?php echo $no++ ? 'false' : 'true'; ?>"><?php echo $item['photo']; ?><span><b><?php echo $item['name']; ?></b><?php echo $item['price']; ?></span></button></li>
            <?php } ?></ul>
        </div>
        <?php } ?>
        <div class="pick last" data-part="">
            <div class="say"><h3><?php echo $home['end'][0]; ?></h3><p><?php echo $home['end'][1]; ?></p></div>
            <p class="go"><a href="<?php echo get_site_write_url('log'); ?>"><?php echo $home['end'][2]; ?></a><a href="<?php echo get_pretty_url('log'); ?>"><?php echo $home['end'][3]; ?></a></p>
        </div>
        <div class="total" aria-live="polite"><p><b></b><span></span></p><button type="button" data-cart="" data-names="">이대로 담기</button></div>
        <div class="finder" aria-hidden="true"><i></i><i></i><i></i><i></i><span></span></div>
        <div class="clock"><p><b></b><span>보이는 별 <em>0</em>개</span></p><button type="button" aria-pressed="false"><?php echo get_site_icon('town'); ?><span>마을 불 켜기</span></button></div>
    </div>
</section>
<script src="<?php echo get_versioned_asset_url(G5_THEME_URL.'/js/sky.js'); ?>"></script>

<!-- 앞으로 30일의 달. 달이 없는 밤에 동그라미를 친다 -->
<section class="st_moon">
    <header><h2><?php echo $home['moon'][0]; ?></h2><p><?php echo $home['moon'][1]; ?></p><a href="<?php echo get_site_url('book'); ?>" class="b">자리 예약</a></header>
    <ul><?php $noon = strtotime(date('Y-m-d 12:00:00', G5_SERVER_TIME)); $lead = (int) date('w', $noon); for ($i = 0; $i < 30; $i++) { $day = $noon + $i * 86400; list($phase) = get_moon_phase($day + 32400); $is_open = is_dark_night($day + 32400); $w = (int) date('w', $day); ?>
        <li<?php if ($is_open) echo ' class="is_open"'; ?><?php if (!$i) echo ' style="--first:'.($lead + 1).'"'; ?>><svg viewBox="-1.06 -1.06 2.12 2.12" aria-hidden="true"><circle r="1"/><path d="<?php echo get_moon_path($phase); ?>"/></svg><time datetime="<?php echo date('Y-m-d', $day); ?>"><?php echo !$i || date('j', $day) === '1' ? date('n.j', $day) : date('j', $day); ?><i><?php echo $week[$w]; ?></i></time><?php if ($is_open) { ?><span class="sound_only">여는 밤</span><?php } ?></li>
    <?php } ?></ul>
</section>

<?php if ($seen = get_night_list($night, $planets, 9)) { $from = floor($set); $wide = ceil($rise) - $from; ?>
<!-- 그날 밤 보이는 것: 뜨고 지는 때를 셈해서 막대로 그린다 -->
<section class="st_seen" data-pass style="--from:<?php echo $from; ?>;--wide:<?php echo $wide; ?>">
    <header><h2><?php echo $home['night'][0]; ?></h2><p><b><?php echo $that_day.' '.$week[date('w', $night['day'])]; ?>요일.</b> 해가 <?php echo date('G시 i분', $night['set']); ?>에 지고 <?php echo date('G시 i분', $night['rise']); ?>에 뜹니다. <?php echo $home['night'][1]; ?></p></header>
    <div class="table">
        <ol aria-hidden="true"><?php for ($h = $from + 1; $h < $from + $wide; $h += 2) { ?><li style="--h:<?php echo $h; ?>"><?php echo $h % 24; ?>시</li><?php } ?></ol>
        <ul><?php foreach ($seen as $row) { ?><li>
            <p><b><?php echo $row['name']; ?></b><small><?php echo $row['gear']; ?></small></p>
            <div><i style="--a:<?php echo round($row['from'], 2); ?>;--b:<?php echo round($row['to'], 2); ?>"><u style="--t:<?php echo round(($row['best'] - $row['from']) / max(0.1, $row['to'] - $row['from']), 3); ?>"></u></i><span class="sound_only"><?php echo floor($row['from']) % 24; ?>시부터 <?php echo floor($row['to']) % 24; ?>시까지</span></div>
            <em><?php echo $row['text']; ?></em>
        </li><?php } ?></ul>
    </div>
</section>
<?php } ?>

<?php print_site_section('items', array('title' => get_site('shop_name'), 'lead' => get_site('shop_lead'), 'count' => 8, 'cols' => 4, 'more' => '모두 보기')); ?>

<?php if ($shots = get_site_posts('shot', 7, 640, 640, 90)) { ?>
<!-- 찍은 별: 둥근 사진을 별자리처럼 잇는다. 선은 js/home.js 가 사진의 자리를 재어 긋는다 -->
<section class="st_shot">
    <header><h2><?php echo $home['shot'][0]; ?></h2><p><?php echo $home['shot'][1]; ?></p><p class="go"><a href="<?php echo get_site_write_url('shot'); ?>" class="b">사진 올리기</a><a href="<?php echo get_pretty_url('shot'); ?>">모두 보기<?php echo get_site_icon('arrow-right'); ?></a></p></header>
    <div class="map"><svg aria-hidden="true"><path/></svg>
        <ul><?php foreach ($shots as $post) { ?><li data-rise><a href="<?php echo $post['href']; ?>"><?php if ($post['thumb']) { ?><img src="<?php echo $post['thumb']; ?>" alt=""<?php echo get_img_loading_attr('lazy'); ?>><?php } else { ?><i aria-hidden="true"><?php echo get_site_icon('star'); ?></i><?php } ?><span><b><?php echo $post['subject']; ?><?php if ($post['wr_comment']) echo ' <u>('.$post['wr_comment'].')</u>'; ?></b><small><?php echo $post['name']; ?></small></span></a></li><?php } ?></ul>
    </div>
</section>
<?php } ?>

<?php if ($mates = get_site_posts('mate', 4, 0, 0, 90)) { ?>
<!-- 같이 봐요: 여분필드 1 이 날, 2 가 남은 자리 -->
<section class="st_mate">
    <header><h2 data-rise><?php echo $home['mate'][0]; ?></h2><p><?php echo $home['mate'][1]; ?></p></header>
    <ul><?php foreach ($mates as $post) { $seat = min(6, (int) $post['wr_2']); ?><li><a href="<?php echo $post['href']; ?>"><em><?php echo $post['wr_1'] ? $post['wr_1'] : $post['date']; ?></em><b><?php echo $post['subject']; ?><?php if ($post['wr_comment']) echo ' <i>('.$post['wr_comment'].')</i>'; ?></b><p><?php echo $post['excerpt']; ?></p><small><?php echo $post['name']; ?><?php if ($seat) { ?><strong><?php echo str_repeat(get_site_icon('star'), $seat); ?><?php echo $seat; ?>자리 남음</strong><?php } ?></small></a></li><?php } ?></ul>
    <p class="go"><a href="<?php echo get_site_write_url('mate'); ?>" class="b">같이 갈 사람 찾기</a><a href="<?php echo get_pretty_url('mate'); ?>">모두 보기<?php echo get_site_icon('arrow-right'); ?></a></p>
</section>
<?php } ?>

<?php if ($asks = get_site_posts('ask', 4, 0, 0, 120)) { ?>
<!-- 물어보기: 질문과 답을 나란히 -->
<section class="st_ask">
    <header><h2 data-rise><?php echo $home['ask'][0]; ?></h2><p><?php echo $home['ask'][1]; ?></p><a href="<?php echo get_site_write_url('ask'); ?>" class="b">질문 쓰기</a></header>
    <dl><?php foreach ($asks as $post) { $reply = get_site_reply('ask', $post['wr_id'], 170); ?><div><dt><a href="<?php echo $post['href']; ?>"><?php echo $post['subject']; ?></a></dt><dd><?php if ($reply) { ?><b><?php echo $reply['name']; ?></b><?php echo $reply['text']; ?><?php } else { ?>저녁에 답을 쓰겠습니다.<?php } ?></dd></div><?php } ?></dl>
</section>
<?php } ?>

<!-- 마지막: 보고 있는 동안 별이 늘어난다 -->
<a href="<?php echo get_site_url('book'); ?>" class="st_last"><canvas aria-hidden="true"></canvas><b><?php echo $home['last'][0]; ?></b><span><?php echo $home['last'][1]; ?></span><i aria-hidden="true">별 <em>0</em>개</i></a>

<?php
include_once(get_theme_path('tail.php'));
