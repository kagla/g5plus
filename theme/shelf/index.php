<?php
if (!defined('_INDEX_')) define('_INDEX_', true);
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

if(G5_COMMUNITY_USE === false) {
    include_once(get_theme_path('shop/index.php'));
    return;
}

include_once(G5_THEME_PATH.'/wall.php');

$home = get_site('home');
$sw_board = get_board_db($home['board'], true);
$sw_get = function($name) { return isset($_GET[$name]) && is_string($_GET[$name]) ? $_GET[$name] : ''; };
$sw_open = preg_match('/^(i[0-9A-Za-z_\-]{1,20}|s[0-9]{1,10})$/', $sw_get('o')) ? $sw_get('o') : '';

// 벽에서 부르는 요청: 하나를 열거나(part=open), 끝까지 밀어서 더 부른다(part=more)
if ($sw_get('part') !== '') {
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store');
    if ($sw_get('part') === 'open' && $sw_open) print_wall_open($sw_board, $sw_open);
    if ($sw_get('part') === 'more') {
        $posts = $sw_get('num') !== '' ? get_wall_posts($sw_board, " wr_num > '".(int) $sw_get('num')."' ", $home['posts']) : array();
        $items = get_wall_items(' 1 ', max(0, (int) $sw_get('skip')).', '.$home['items']);
        foreach (get_wall_order($posts, $items) as $key) print_wall_tile($key, $posts, $items);
    }
    exit;
}

$posts = get_wall_posts($sw_board, ' 1 ', $home['posts']);
$items = get_wall_items(' 1 ', $home['items']);
$is_more = count($posts) >= $home['posts'] || count($items) >= $home['items'];

// 이 주소를 메신저로 보내면 그 물건이나 쪽지가 나온다
if ($sw_open) {
    $one = $sw_open[0] === 'i' ? get_wall_items(" it_id = '".sql_real_escape_string(substr($sw_open, 1))."' ", 1) : get_wall_posts($sw_board, " wr_id = '".(int) substr($sw_open, 1)."' ", 1);
    if (!$one) $sw_open = '';
    else {
        $one = $one[$sw_open];
        $g5['title'] = $sw_open[0] === 'i' ? $one['name'] : $one['title'];
        $photo = $sw_open[0] === 'i' ? (preg_match('/src="([^"]+)"/', get_it_image($one['it_id'], 900, 0), $m) ? $m[1] : '') : ($one['photo'] ? $one['photo'][0] : '');
        add_stylesheet('<meta property="og:title" content="'.$g5['title'].'"><meta property="og:description" content="'.($sw_open[0] === 'i' ? get_text($one['it_basic']) : $one['short']).'">'.($photo ? '<meta property="og:image" content="'.$photo.'">' : ''), 0);
    }
}

$sw_write = get_site_write_url($home['board']);
$sw_can = $is_member && !empty($sw_board['bo_table']) && $member['mb_level'] >= $sw_board['bo_write_level'];
include_once(get_theme_path('head.php'));
?>

<h2 class="sound_only"><?php echo get_site('slogan'); ?></h2>

<div id="wall" data-board="<?php echo $home['board']; ?>" data-open="<?php echo $sw_open; ?>" data-more="<?php echo $is_more ? 1 : 0; ?>">
    <script>document.documentElement.classList.add("is_wall");</script>
    <div class="all">
        <?php foreach (get_wall_order($posts, $items) as $n => $key) {
            if ($n === 13) { // 가게도 벽에 쪽지 한 장을 붙인다 ?>
        <section class="t is_info"><?php include(get_theme_path('foot.php')); ?></section>
            <?php }
            print_wall_tile($key, $posts, $items);
        } ?>
    </div>
</div>

<p id="w_hint" aria-hidden="true"><?php echo $home['hint']; ?></p>
<nav id="w_bar" aria-label="벽에서 볼 것">
    <?php foreach ($home['views'] as $i => $name) { ?><button type="button" data-view="<?php echo $i; ?>" aria-pressed="<?php echo $i ? 'false' : 'true'; ?>"><?php echo $name; ?></button><?php } ?>
    <a href="<?php echo $sw_write; ?>" id="w_write"><?php echo $home['write']; ?></a>
</nav>
<div id="w_map" aria-hidden="true"><canvas></canvas><i></i></div>
<aside id="w_open" aria-label="펼쳐 보기" hidden><div class="in_box"></div></aside>

<?php if ($sw_can) { ?>
<form id="w_paper" class="c0" action="<?php echo G5_BBS_URL; ?>/write_update.php" method="post" enctype="multipart/form-data" hidden>
    <input type="hidden" name="w" value=""><input type="hidden" name="bo_table" value="<?php echo $home['board']; ?>"><input type="hidden" name="wr_subject" value="">
    <fieldset><legend class="sound_only">종류</legend><?php foreach (array_filter(explode('|', $sw_board['bo_category_list']), 'strlen') as $i => $name) { ?><label class="c<?php echo $i; ?>"><input type="radio" name="ca_name" value="<?php echo get_text($name); ?>"<?php if (!$i) echo ' checked'; ?>><span><?php echo get_text($name); ?></span></label><?php } ?></fieldset>
    <label class="sound_only" for="w_text">내용</label>
    <textarea name="wr_content" id="w_text" rows="4" maxlength="400" required placeholder="<?php echo $home['paper'][0]; ?>"></textarea>
    <img alt="" hidden>
    <div class="row">
        <label class="sound_only" for="w_thing">어떤 물건</label>
        <select name="wr_1" id="w_thing"><option value="">어떤 물건인지 고르기</option><?php foreach (get_wall_items(' 1 ', 300) as $item) echo '<option>'.$item['name'].'</option>'; ?></select>
        <label class="photo"><?php echo get_site_icon('camera'); ?><span class="sound_only">사진 붙이기</span><input type="file" name="bf_file[]" accept="image/*"></label>
    </div>
    <div class="row"><button type="button" class="no">그만두기</button><button type="submit" class="yes"><?php echo $home['paper'][1]; ?></button></div>
</form>
<?php } ?>

<?php
include_once(get_theme_path('tail.php'));
