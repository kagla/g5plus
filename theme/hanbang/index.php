<?php
if (!defined('_INDEX_')) define('_INDEX_', true);
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

if(G5_COMMUNITY_USE === false) {
    include_once(get_theme_path('shop/index.php'));
    return;
}

include_once(get_theme_path('head.php'));

$home = get_site('home');

// 오늘의 절기와 그 무렵에 마시면 좋은 차. 월, 일, 절기, 차, 까닭
$terms = array(
    array(1, 5, '소한', '생강차', '속을 덥혀 추위를 견디게 합니다'), array(1, 20, '대한', '대추차', '잠을 돕고 속을 편하게 합니다'), array(2, 4, '입춘', '냉이차', '겨우내 무거워진 몸을 깨웁니다'), array(2, 19, '우수', '귤피차', '더부룩한 배를 풀어 줍니다'),
    array(3, 5, '경칩', '쑥차', '손발이 찬 분에게 좋습니다'), array(3, 20, '춘분', '민들레차', '뻑뻑한 눈을 편하게 합니다'), array(4, 5, '청명', '박하차', '머리를 맑게 합니다'), array(4, 20, '곡우', '녹차', '새잎이 가장 향기로울 때입니다'),
    array(5, 5, '입하', '오미자차', '땀으로 새는 기운을 붙잡습니다'), array(5, 21, '소만', '보리차', '열을 식히고 갈증을 풉니다'), array(6, 6, '망종', '매실차', '배탈을 막아 줍니다'), array(6, 21, '하지', '맥문동차', '마른 목을 적십니다'),
    array(7, 7, '소서', '옥수수수염차', '부기를 내립니다'), array(7, 23, '대서', '황기차', '더위에 지친 기운을 돋웁니다'), array(8, 7, '입추', '배도라지차', '마른기침을 달랩니다'), array(8, 23, '처서', '국화차', '눈의 열을 내립니다'),
    array(9, 7, '백로', '모과차', '뭉친 다리를 풀어 줍니다'), array(9, 23, '추분', '구기자차', '눈과 허리를 돕습니다'), array(10, 8, '한로', '둥굴레차', '속을 순하게 합니다'), array(10, 23, '상강', '계피차', '배를 따뜻하게 합니다'),
    array(11, 7, '입동', '유자차', '감기를 멀리합니다'), array(11, 22, '소설', '도라지차', '목을 부드럽게 합니다'), array(12, 7, '대설', '생강차', '속을 덥혀 추위를 견디게 합니다'), array(12, 22, '동지', '쌍화차', '지친 몸을 쉬게 합니다'),
);
$term = $terms[23];
foreach ($terms as $row) if (date('nd', G5_SERVER_TIME) >= $row[0].sprintf('%02d', $row[1])) $term = $row;
?>

<section class="hb_hero s_in">
    <h2><?php foreach ($home['title'] as $line) echo '<span>'.$line.'</span> '; ?></h2>
    <figure><?php echo get_site_img('cup', '', '', true); ?></figure>
    <div class="txt">
        <p><?php echo $home['text']; ?></p>
        <div class="btns"><a href="<?php echo get_site_url('reserve'); ?>" class="t_btn">진료 예약</a><a href="<?php echo get_site_url('tel'); ?>" class="t_btn line"><?php echo get_site('tel'); ?></a></div>
        <aside><b><?php echo $term[2]; ?></b><p>지금 마시기 좋은 차는 <strong><?php echo $term[3]; ?></strong>입니다. <?php echo $term[4]; ?>.</p></aside>
    </div>
</section>

<?php print_site_section('drawers', array('title' => '어디가 불편하신가요', 'lead' => '약장의 서랍을 열어 보세요.')); ?>

<section class="hb_herb s_sec"><div class="s_in">
    <?php echo get_site_img('rows'); ?>
    <div class="txt">
        <h2>약재는 눈으로 보여 드립니다</h2>
        <p>처방에 무엇이 왜 들어갔는지 풀어 적어 드리고, 궁금해하시면 서랍을 열어 만져 보게 해 드립니다. 식약처 규격품만 쓰고 두 달이 지난 약재는 버립니다.</p>
        <p class="s_more"><a href="<?php echo get_site_url('herbs'); ?>">약재 이야기<?php echo get_site_icon('arrow-right'); ?></a></p>
    </div>
    <?php echo get_site_img('root'); ?>
</div></section>

<?php print_site_section('posts', array('title' => '절기 편지', 'board' => 'letter', 'count' => 4, 'photo' => 1)); ?>

<section class="s_sec is_soft hb_last"><div class="s_in">
    <div><header class="s_h"><h2>진료 시간</h2></header><?php print_site_hours(); ?></div>
    <div><header class="s_h"><h2>알림</h2></header><?php $s = array('board' => 'notice', 'count' => 5); include get_theme_path('biz/sections/posts.php'); ?></div>
</div></section>

<?php
print_site_section('map', array('title' => '오시는 길'));

include_once(get_theme_path('tail.php'));
