<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 스크롤 3D 테마의 첫 화면 틀. 글은 site.php 의 home 에 있다: title, lead, news, gear(고르는 것: 이름, 설명, 상품 분류), end(마지막 판)
// 움직임은 biz/tour.js, 3D 바탕은 biz/space.js, 무엇을 그릴지는 테마의 js/home.js 가 정한다.

// $o: class 테마의 이름, posts 장면에 놓을 글, board 그 글의 게시판, end 장면이 끝나는 자리(js/home.js 의 자리와 같은 자), pace 한 자리의 길이(화면 몇 장), data(글) 꼬리표에 더할 값, note(글) 꼬리표의 작은 글, scene 테마의 3D 파일들
function print_site_tour($o)
{
    $home = get_site('home');
    $news = get_site_posts('notice', 1);
    add_stylesheet('<link rel="stylesheet" href="'.get_versioned_asset_url(get_theme_url('css/tour.css')).'">', 1);
?>
<section class="s_tour <?php echo $o['class']; ?>" data-scene data-end="<?php echo $o['end']; ?>"<?php if (isset($o['attr'])) foreach ($o['attr'] as $key => $value) echo ' data-'.$key.'="'.htmlspecialchars($value, ENT_QUOTES, 'UTF-8').'"'; ?> style="--long:<?php echo 1 + ($o['end'] + 0.25) * (isset($o['pace']) ? $o['pace'] : 1.05); ?>">
    <div class="stage">
        <canvas aria-hidden="true"></canvas>
        <svg class="tie" aria-hidden="true"><path/><circle r="6"/></svg>
        <div class="hello">
            <h2><?php echo implode(' <br>', (array) $home['title']); ?></h2><p><?php echo $home['lead']; ?></p>
            <?php if ($news) { ?><a href="<?php echo $news[0]['href']; ?>" class="news"><b><?php echo $home['news']; ?></b><?php echo $news[0]['subject']; ?></a><?php } ?>
        </div>
        <p class="meter" aria-hidden="true"><b></b><span></span></p>
        <?php foreach ($o['posts'] as $post) { $data = ''; foreach ($o['data']($post) as $key => $value) $data .= ' data-'.$key.'="'.htmlspecialchars($value, ENT_QUOTES, 'UTF-8').'"'; ?>
        <a href="<?php echo $post['href']; ?>" class="log"<?php echo $data; ?>><?php if ($post['thumb']) { ?><img src="<?php echo $post['thumb']; ?>" alt=""><?php } ?><span><small><?php echo $o['note']($post); ?></small><b><?php echo $post['subject']; ?></b><?php if ($post['wr_comment']) echo ' <u>('.$post['wr_comment'].')</u>'; ?><em><?php echo $post['excerpt']; ?></em></span></a>
        <?php } ?>
        <?php foreach ($home['gear'] as $key => $row) { ?>
        <div class="pick" data-part="<?php echo $key; ?>">
            <div class="say"><h3><?php echo $row[0]; ?></h3><p><?php echo $row[1]; ?></p></div>
            <ul><?php $no = 0; foreach (get_site_items(8, $row[2], 0, 200) as $item) { if (!$item['it_1'] || $no > 2) continue; ?>
                <li><button type="button" data-look="<?php echo get_text($item['it_1']); ?>" data-id="<?php echo $item['is_soldout'] ? '' : $item['it_id']; ?>" data-price="<?php echo (int) $item['it_price']; ?>" data-name="<?php echo $item['name']; ?>" aria-pressed="<?php echo $no++ ? 'false' : 'true'; ?>"><?php echo $item['photo']; ?><span><b><?php echo $item['name']; ?></b><?php echo $item['price']; ?></span></button></li>
            <?php } ?></ul>
        </div>
        <?php } ?>
        <div class="pick last" data-part="">
            <div class="say"><h3><?php echo $home['end'][0]; ?></h3><p><?php echo $home['end'][1]; ?></p></div>
            <p class="go"><a href="<?php echo get_site_write_url($o['board']); ?>"><?php echo $home['end'][2]; ?></a><a href="<?php echo get_pretty_url($o['board']); ?>"><?php echo $home['end'][3]; ?></a></p>
        </div>
        <div class="total" aria-live="polite"><p><b></b><span></span></p><button type="button" data-cart="" data-names="">이대로 담기</button></div>
    </div>
</section>
<?php foreach (array('biz/space.js', 'biz/tour.js') as $file) echo '<script src="'.get_versioned_asset_url(get_theme_url($file)).'"></script>'.PHP_EOL;
    foreach ($o['scene'] as $file) echo '<script src="'.get_versioned_asset_url(G5_THEME_URL.'/js/'.$file).'"></script>'.PHP_EOL;
}

// 물어보기: 질문과 첫 댓글(답)을 나란히. $title 은 array(제목, 설명), $wait 는 답이 없을 때의 글
function print_site_asks($title, $wait, $bo_table='ask')
{
    $list = get_site_posts($bo_table, 4, 0, 0, 120);
    if (!$list) return;
?>
<section class="t_part t_ask">
    <header><h2><?php echo $title[0]; ?></h2><p><?php echo $title[1]; ?></p><a href="<?php echo get_site_write_url($bo_table); ?>" class="b">질문 쓰기</a></header>
    <dl><?php foreach ($list as $post) { $reply = get_site_reply($bo_table, $post['wr_id'], 170); ?><div><dt><a href="<?php echo $post['href']; ?>"><?php echo $post['subject']; ?></a></dt><dd><?php echo $reply ? '<b>'.$reply['name'].'</b>'.$reply['text'] : $wait; ?></dd></div><?php } ?></dl>
</section>
<?php
}
