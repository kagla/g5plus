<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 오시는 길. site.php 의 address, map, ways 를 쓴다. map 의 embed 에 지도 퍼가기 코드를 넣으면 약도 대신 그 지도가 나온다.
$map = (array) get_site('map') + array('query' => get_site('address'), 'embed' => '', 'station' => '', 'marks' => array('', '', ''), 'roads' => array('', ''));
$query = urlencode($map['query']);
$marks = array_pad($map['marks'], 3, '');
?>
<div class="s_map">
    <div class="pic">
        <?php if ($map['embed']) { echo $map['embed']; } else { ?>
        <svg viewBox="0 0 800 460" role="img" aria-label="<?php echo get_site('name'); ?> 약도" preserveAspectRatio="xMidYMid slice">
            <g class="block"><rect x="40" y="36" width="196" height="118" rx="8"/><rect x="300" y="36" width="220" height="118" rx="8"/><rect x="590" y="36" width="190" height="118" rx="8"/><rect x="40" y="226" width="196" height="86" rx="8"/><rect x="590" y="226" width="190" height="86" rx="8"/><rect x="40" y="362" width="196" height="76" rx="8"/><rect x="300" y="362" width="220" height="76" rx="8"/><rect x="590" y="362" width="190" height="76" rx="8"/></g>
            <g class="road"><path d="M0 190H800" stroke-width="52"/><path d="M268 0V460" stroke-width="40"/><path d="M555 0V460" stroke-width="40"/><path d="M0 337H800" stroke-width="30"/></g>
            <g class="lane"><path d="M0 190H800"/></g>
            <?php if ($map['roads'][0]) { ?><text class="rd" x="690" y="196"><?php echo $map['roads'][0]; ?></text><?php } ?>
            <?php if ($map['roads'][1]) { ?><text class="rd" x="130" y="343"><?php echo $map['roads'][1]; ?></text><?php } ?>
            <?php foreach (array(array(138, 100), array(410, 100), array(685, 274)) as $i => $xy) if ($marks[$i]) echo '<text class="mk" x="'.$xy[0].'" y="'.$xy[1].'">'.$marks[$i].'</text>'; ?>
            <?php if ($map['station']) { ?><g class="st"><circle cx="268" cy="190" r="17"/><text x="268" y="196"><?php echo mb_substr($map['station'], 0, 1, 'UTF-8'); ?></text><text class="sn" x="294" y="146"><?php echo $map['station']; ?></text></g><?php } ?>
            <path class="walk" d="M268 208V330H430V300"/>
            <rect class="here_b" x="300" y="226" width="220" height="86" rx="8"/>
            <g class="here"><path d="M410 296c-20-26-30-40-30-54a30 30 0 0 1 60 0c0 14-10 28-30 54z"/><circle cx="410" cy="242" r="10"/></g>
        </svg>
        <?php } ?>
    </div>
    <div class="way">
        <p class="addr"><?php echo get_site('address'); ?></p>
        <?php if (get_site('near')) { ?><p class="near"><?php echo get_site('near'); ?></p><?php } ?>
        <div class="btns">
            <a href="https://map.naver.com/p/search/<?php echo $query; ?>" target="_blank" rel="noopener" class="t_btn line">네이버 지도</a>
            <a href="https://map.kakao.com/?q=<?php echo $query; ?>" target="_blank" rel="noopener" class="t_btn line">카카오맵</a>
            <button type="button" class="t_btn line" data-copy="<?php echo get_site('address'); ?>">주소 복사</button>
        </div>
        <?php if (get_site('ways')) { ?>
        <dl><?php foreach (get_site('ways') as $name => $text) echo '<dt>'.$name.'</dt><dd>'.$text.'</dd>'; ?></dl>
        <?php } ?>
    </div>
</div>
