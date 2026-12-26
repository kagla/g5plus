<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 연락처와 회사 정보. 첫 화면에서는 벽에 붙은 쪽지 한 장이고, 다른 화면에서는 맨 아래에 나온다.
$s_company = array_filter(array(
    get_site('company') ? get_site('company') : get_site('name'),
    get_site('owner') ? get_site('owner_word').' '.get_site('owner') : '',
    get_site('address'), get_site('biz_no') ? '사업자등록번호 '.get_site('biz_no') : '', get_site('extra_no'), get_site('email'),
));
?>
<div id="ft">
    <div id="ft_wr">
        <a href="<?php echo get_site_url('tel'); ?>" class="ft_tel"><?php echo get_site('tel'); ?></a>
        <?php if (get_site('hours')) { ?><div class="ft_hours"><?php print_site_hours(); ?></div><?php } ?>
        <ul id="ft_link">
            <?php foreach ((array) get_site('foot_links') as $s_name => $s_to) echo '<li><a href="'.get_site_url($s_to).'">'.$s_name.'</a></li>'; ?>
            <?php foreach ((array) get_site('sns') as $s_name => $s_href) echo '<li><a href="'.$s_href.'" target="_blank" rel="noopener">'.$s_name.'</a></li>'; ?>
            <li><a href="<?php echo get_pretty_url('content', 'provision'); ?>">이용약관</a></li>
            <li><a href="<?php echo get_pretty_url('content', 'privacy'); ?>"><b>개인정보처리방침</b></a></li>
        </ul>
        <p id="ft_company"><?php foreach ($s_company as $text) echo '<span>'.$text.'</span> '; ?></p>
    </div>
</div>
