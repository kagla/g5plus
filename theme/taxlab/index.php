<?php
if (!defined('_INDEX_')) define('_INDEX_', true);
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

if(G5_COMMUNITY_USE === false) {
    include_once(get_theme_path('shop/index.php'));
    return;
}

include_once(get_theme_path('head.php'));

$home = get_site('home');

// 오늘부터 가까운 순서로 세금 날짜를 세운다. 이번 달 달력에는 그달의 날짜만 표시한다.
$today = strtotime(date('Y-m-d', G5_SERVER_TIME));
$year = (int) date('Y', $today);
$month = (int) date('n', $today);
$dues = $marks = array();
foreach ($home['days'] as $row) {
    if ($row[0] == 0 || $row[0] == $month) $marks[$row[1]] = $row[2];
    foreach ($row[0] ? array(array($year, $row[0]), array($year + 1, $row[0])) : array(array($year, $month), array($year, $month + 1)) as $ym) {
        $time = mktime(0, 0, 0, $ym[1], $row[1], $ym[0]);
        if ($time >= $today) { $dues[] = array($time, $row[2], $row[3]); break; }
    }
}
usort($dues, function($a, $b) { return $a[0] - $b[0]; });
$first = (int) date('w', mktime(0, 0, 0, $month, 1, $year));
$last = (int) date('t', $today);
?>

<section class="tx_hero s_in">
    <div class="txt">
        <h2><?php echo $home['title']; ?></h2>
        <p><?php echo $home['text']; ?></p>
        <ol><?php foreach (array_slice($dues, 0, 4) as $due) { $left = (int) round(($due[0] - $today) / 86400); ?><li><b><?php echo $left ? 'D-'.$left : '오늘'; ?></b><span><?php echo $due[1]; ?><small><?php echo $due[2]; ?></small></span><time><?php echo date('n월 j일', $due[0]); ?></time></li><?php } ?></ol>
    </div>
    <div class="cal">
        <header><strong><?php echo $month; ?>월</strong><span><?php echo $year; ?></span></header>
        <table><thead><tr><?php foreach (array('일', '월', '화', '수', '목', '금', '토') as $name) echo '<th scope="col">'.$name.'</th>'; ?></tr></thead><tbody><tr>
            <?php for ($i = 0; $i < $first; $i++) echo '<td></td>'; for ($day = 1; $day <= $last; $day++) { $class = (isset($marks[$day]) ? 'is_due ' : '').($day == (int) date('j', $today) ? 'is_today' : ''); echo '<td'.($class ? ' class="'.trim($class).'"' : '').'><b>'.$day.'</b>'.(isset($marks[$day]) ? '<em>'.$marks[$day].'</em>' : '').'</td>'; if (($first + $day) % 7 == 0 && $day < $last) echo '</tr><tr>'; } ?>
        </tr></tbody></table>
        <p class="s_more"><a href="<?php echo get_site_url('calendar'); ?>">한 해 모두 보기<?php echo get_site_icon('arrow-right'); ?></a></p>
    </div>
</section>

<section class="tx_type s_sec"><div class="s_in">
    <header class="s_h"><h2>어떤 일을 하고 계세요?</h2></header>
    <ul><?php foreach ($home['types'] as $row) { ?><li><?php echo get_site_icon($row[0]); ?><h3><?php echo $row[1]; ?></h3><p><?php echo $row[2]; ?></p><ul><?php foreach ($row[3] as $text) echo '<li>'.get_site_icon('check').$text.'</li>'; ?></ul></li><?php } ?></ul>
</div></section>

<?php print_site_section('fee', array('title' => '맡기면 달마다 얼마일까요', 'lead' => '막대를 움직여 보세요. 상담 뒤에 달라지지 않습니다.', 'class' => 'is_soft')); ?>

<section class="tx_two s_sec"><div class="s_in">
    <figure><?php echo get_site_img('man'); ?></figure>
    <div><h2>담당자가 전화를 바로 받습니다</h2><p>한 명이 맡는 가게를 서른다섯 곳으로 정했습니다. 모르는 것은 확인해서 그날 안에 다시 전화드립니다.</p><p class="s_more"><a href="<?php echo get_site_url('about'); ?>">든든한 사람들<?php echo get_site_icon('arrow-right'); ?></a></p></div>
</div></section>

<?php
print_site_section('posts', array('title' => '절세 노트', 'board' => 'tips', 'count' => 6));
print_site_section('faq', array('title' => '자주 묻는 질문'));
print_site_section('cta', array('text' => '30분 동안 비용 없이 상담합니다', 'sub' => '맡기지 않으셔도 됩니다.'));

include_once(get_theme_path('tail.php'));
