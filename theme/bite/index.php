<?php
if (!defined('_INDEX_')) define('_INDEX_', true);
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

if(G5_COMMUNITY_USE === false) {
    include_once(get_theme_path('shop/index.php'));
    return;
}

include_once(G5_THEME_PATH.'/slides.php');

$home = get_site('home');
$bt_board = get_board_db($home['board'], true);
$bt_cates = array_values(array_filter(array_map('trim', explode('|', isset($bt_board['bo_category_list']) && $bt_board['bo_use_category'] ? $bt_board['bo_category_list'] : '')), 'strlen'));
$bt_ca = isset($_GET['ca']) && is_string($_GET['ca']) && in_array($_GET['ca'], $bt_cates, true) ? $_GET['ca'] : '';
$bt_get = function($name) { return isset($_GET[$name]) && is_string($_GET[$name]) ? (int) $_GET[$name] : 0; };

// 넘기다가 더 불러오는 요청. 장만 출력하고 끝낸다. id 가 있으면 그 글 하나
if (isset($_GET['part'])) {
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store');
    $option = $bt_get('id') ? array('id' => $bt_get('id'), 'count' => 1) : array('ca' => $bt_ca, 'after' => $bt_get('after'), 'not' => $bt_get('not'), 'count' => $home['count']);
    foreach (get_bite_posts($bt_board, $option) as $post) print_bite_slide($bt_board, $post);
    exit;
}

// 주소에 글 번호(b)가 있으면 그 글을 맨 앞에 놓고 새 글부터 잇는다
$bt_first = $bt_get('b') ? get_bite_posts($bt_board, array('id' => $bt_get('b'), 'count' => 1)) : array();
$bt_not = $bt_first ? $bt_first[0]['id'] : 0;
$bt_posts = get_bite_posts($bt_board, array('ca' => $bt_ca, 'not' => $bt_not, 'count' => $home['count']));
$bt_more = count($bt_posts) >= $home['count'];
$bt_posts = array_merge($bt_first, $bt_posts);

// 이 주소를 메신저로 보내면 그 글의 사진과 이름이 나온다
if ($bt_first) {
    $g5['title'] = $bt_first[0]['title'];
    add_stylesheet('<meta property="og:title" content="'.$bt_first[0]['title'].'"><meta property="og:description" content="'.$bt_first[0]['text'].'">'.($bt_first[0]['photo'] ? '<meta property="og:image" content="'.$bt_first[0]['photo'].'">' : ''), 0);
}

include_once(get_theme_path('head.php'));
if (empty($bt_board['bo_table'])) {
    print_site_starter();
    include_once(get_theme_path('tail.php'));
    return;
}
?>

<h2 class="sound_only"><?php echo $bt_board ? get_text($bt_board['bo_subject']) : ''; ?></h2>

<!-- 왼쪽: 음식 이름이 굴러가는 줄과 고르는 단추. 좁은 화면에서는 위쪽 줄이 된다 -->
<aside class="bt_side">
    <nav class="roll" aria-label="지금 넘기는 것"><ol><?php foreach ($bt_posts as $i => $post) { ?><li<?php if (!$i) echo ' class="is_on"'; ?>><a href="#b<?php echo $post['id']; ?>"><?php echo $post['title']; ?></a></li><?php } ?></ol></nav>
    <div class="sort">
        <?php if ($bt_cates) { ?>
        <ul class="t_scroll" aria-label="종류">
            <li><a href="<?php echo G5_URL; ?>/"<?php if ($bt_ca === '') echo ' aria-current="true"'; ?>>전부</a></li>
            <?php foreach ($bt_cates as $name) { ?><li><a href="<?php echo G5_URL; ?>/?ca=<?php echo urlencode($name); ?>"<?php if ($bt_ca === $name) echo ' aria-current="true"'; ?>><?php echo get_text($name); ?></a></li><?php } ?>
        </ul>
        <?php } ?>
        <?php if (count($bt_posts) > 1) { ?><button type="button" id="bt_pick"><?php echo $home['pick']; ?></button><?php } ?>
    </div>
</aside>

<div id="bt_list" tabindex="-1" data-board="<?php echo $home['board']; ?>" data-ca="<?php echo get_text($bt_ca); ?>" data-not="<?php echo $bt_not; ?>" data-more="<?php echo $bt_more ? 1 : 0; ?>" data-member="<?php echo $is_member ? 1 : 0; ?>">
<?php foreach ($bt_posts as $i => $post) print_bite_slide($bt_board, $post, !$i); ?>
    <section class="bt is_end">
        <div class="end">
            <?php $end = $bt_posts ? $home['end'] : $home['empty']; ?>
            <h2><?php echo $end[0]; ?></h2>
            <p><?php echo $end[1]; ?></p>
            <p class="btns">
                <a href="<?php echo get_site_write_url($home['board']); ?>" class="t_btn">올리기</a>
                <?php if (count($bt_posts) > 1) { ?><button type="button" class="t_btn line" id="bt_top">처음부터 다시</button><?php } else if ($bt_ca !== '') { ?><a href="<?php echo G5_URL; ?>/" class="t_btn line">전부 보기</a><?php } ?>
            </p>
        </div>
        <?php include(get_theme_path('foot.php')); ?>
    </section>
</div>

<?php
include_once(get_theme_path('tail.php'));
