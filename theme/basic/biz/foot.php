<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 업종 테마의 맨 아래: 연락처, 시간, 회사 정보와 휴대폰에서 늘 보이는 단추 줄. bottom.php 가 불러온다.
$s_form = get_site('form');
$s_company = array_filter(array(
    get_site('company') ? get_site('company') : get_site('name'),
    get_site('owner') ? get_site('owner_word').' '.get_site('owner') : '',
    get_site('address'),
    get_site('biz_no') ? '사업자등록번호 '.get_site('biz_no') : '',
    get_site('extra_no'),
    get_site('fax') ? '팩스 '.get_site('fax') : '',
    get_site('email'),
));
?>
<!-- 하단 시작 { -->
<div id="ft">
    <div id="ft_wr">
        <div class="ft_call">
            <strong class="ft_name" style="--len:<?php echo mb_strlen(get_site('name'), 'UTF-8'); ?>"><?php echo get_site('name'); ?></strong>
            <a href="<?php echo get_site_url('tel'); ?>" class="ft_tel"><?php echo get_site('tel'); ?></a>
            <?php if (get_site('sns')) { ?>
            <ul class="ft_sns"><?php foreach (get_site('sns') as $s_name => $s_href) echo '<li><a href="'.$s_href.'" target="_blank" rel="noopener">'.$s_name.'</a></li>'; ?></ul>
            <?php } ?>
        </div>
        <?php if (get_site('hours')) { ?><div class="ft_hours"><?php print_site_hours(); ?></div><?php } ?>
        <div class="ft_info">
            <ul id="ft_link">
                <?php foreach ((array) get_site('foot_links') as $s_name => $s_to) echo '<li><a href="'.get_site_url($s_to).'">'.$s_name.'</a></li>'; ?>
                <li><a href="<?php echo get_pretty_url('content', 'provision'); ?>">이용약관</a></li>
                <li><a href="<?php echo get_pretty_url('content', 'privacy'); ?>"><b>개인정보처리방침</b></a></li>
            </ul>
            <p id="ft_company"><?php foreach ($s_company as $text) echo '<span>'.$text.'</span> '; ?></p>
        </div>
    </div>
</div>

<nav id="s_bar" aria-label="빠른 연결">
    <a href="<?php echo get_site_url('tel'); ?>"><?php echo get_site_icon('phone'); ?>전화</a>
    <?php if (get_site('sns_chat')) { ?><a href="<?php echo get_site('sns_chat'); ?>" target="_blank" rel="noopener"><?php echo get_site_icon('message-circle'); ?>톡 상담</a><?php } ?>
    <a href="<?php echo get_site_url('location'); ?>"><?php echo get_site_icon('map-pin'); ?>오시는 길</a>
    <?php if ($s_form) { ?><a href="<?php echo get_site_url($s_form['page']); ?>" class="is_main"><?php echo get_site_icon('calendar-check'); ?><?php echo $s_form['button']; ?></a><?php } ?>
</nav>

<button type="button" id="top_btn"><i class="fa fa-arrow-up" aria-hidden="true"></i><span class="sound_only">상단으로</span></button>
<script src="<?php echo get_versioned_asset_url(get_theme_url('biz/biz.js')); ?>"></script>
<?php if (get_site('motion')) { ?>
<script src="<?php echo get_versioned_asset_url(get_theme_url('biz/motion.js')); ?>"></script>
<?php } ?>
<?php if (defined('_INDEX_') && !defined('_SHOP_') && is_file(G5_THEME_PATH.'/js/home.js')) { ?><script src="<?php echo get_versioned_asset_url(G5_THEME_URL.'/js/home.js'); ?>"></script><?php } ?>

<!-- } 하단 끝 -->
