<?php
$sub_menu = "100280";
include_once('./_common.php');

if ($is_admin != 'super')
    alert('최고관리자만 접근 가능합니다.');

// 테마 필드 추가

include_once(G5_LIB_PATH.'/theme_site.lib.php');

$sample = get_theme_sample(); // 넣어 둔 예시 자료
$sample_name = $sample ? get_text(get_theme_info($sample['theme'])['theme_name']) : '';

$theme = get_theme_dir();
if($config['cf_theme'] && in_array($config['cf_theme'], $theme))
    array_unshift($theme, $config['cf_theme']);
$theme = array_values(array_unique($theme));
$total_count = count($theme);

// 설정된 테마가 존재하지 않는다면 cf_theme 초기화
if($config['cf_theme'] && !in_array($config['cf_theme'], $theme))
    sql_query(" update {$g5['config_table']} set cf_theme = '' ");

$g5['title'] = "테마설정";
include_once('./admin.head.php');
?>

<script src="<?php echo G5_ADMIN_URL; ?>/theme.js"></script>
<div class="local_wr">
    <span class="btn_ov01"><span class="ov_txt">설치된 테마</span><span class="ov_num">  <?php echo number_format($total_count); ?></span></span>

</div>

<?php if($total_count > 0) { ?>
<ul id="theme_list">
    <?php
    for($i=0; $i<$total_count; $i++) {
        $info = get_theme_info($theme[$i]);

        $name = get_text($info['theme_name']);
        if($info['screenshot'])
            $screenshot = '<img src="'.$info['screenshot'].'" alt="'.$name.'">';
        else
            $screenshot = '<img src="'.G5_ADMIN_URL.'/img/theme_img.jpg" alt="">';

        if($config['cf_theme'] == $theme[$i]) {
            $btn_active = '<span class="theme_sl theme_sl_use">사용중</span>';
            // 기본 테마는 화면 파일이 모두 들어 있는 바탕이라 해제할 수 없다.
            if($theme[$i] !== G5_DEFAULT_THEME)
                $btn_active .= '<button type="button" class="theme_sl theme_deactive" data-theme="'.$theme[$i].'" '.'data-name="'.$name.'"'.($sample ? ' data-sample="'.$sample_name.'"' : '').'>사용안함</button>';
            if($sample && $sample['theme'] === $theme[$i])
                $btn_active .= '<button type="button" class="theme_sl theme_sample_remove" data-name="'.$name.'">예시 자료 빼기</button>';
            else if(is_theme_site($theme[$i]))
                $btn_active .= '<button type="button" class="theme_sl theme_active" data-theme="'.$theme[$i].'" data-name="'.$name.'" data-site="1" data-now="1"'.($sample ? ' data-sample="'.$sample_name.'"' : '').'>예시 자료 넣기</button>';
        } else {
            $btn_active = '<button type="button" class="theme_sl theme_active" data-theme="'.$theme[$i].'" '.'data-name="'.$name.'"'.(is_theme_site($theme[$i]) ? ' data-site="1"' : '').($sample ? ' data-sample="'.$sample_name.'"' : '').'>테마적용</button>';
        }
    ?>
    <li>
        <div class="tmli_if">
            <?php echo $screenshot; ?>
            <div class="tmli_tit">
                <p><?php echo get_text($info['theme_name']); ?></p>
            </div>
        </div>
        <?php echo $btn_active; ?>
        <a href="./theme_preview.php?theme=<?php echo $theme[$i]; ?>" class="theme_pr" target="theme_preview">미리보기</a>
        <button type="button" class="tmli_dt theme_preview" data-theme="<?php echo $theme[$i]; ?>">상세보기</button>
    </li>
    <?php
    }
    ?>
</ul>
<?php } else { ?>
<p class="no_theme">설치된 테마가 없습니다.</p>
<?php } ?>

<?php
// 강조색: 지금 쓰는 테마가 색 목록을 제공할 때만 보여 준다.
$theme_colors = get_theme_colors();
if ($theme_colors) {
    $theme_color = get_theme_color();
?>
<section id="theme_color">
    <h2 class="h2_frm">강조색</h2>
    <p>메뉴, 단추, 링크에 쓰는 색입니다. 누르면 바로 바뀝니다.</p>
    <ul>
        <?php foreach ($theme_colors as $key => $color) { ?>
        <li><button type="button" class="theme_color_btn" data-color="<?php echo $key; ?>" aria-pressed="<?php echo $key === $theme_color ? 'true' : 'false'; ?>">
            <span class="theme_color_chip" style="background:<?php echo $color[1]; ?>"></span><span class="theme_color_chip" style="background:<?php echo $color[2]; ?>"></span>
            <?php echo get_text($color[0]); ?>
        </button></li>
        <?php } ?>
    </ul>
</section>
<?php } ?>

<?php
include_once ('./admin.tail.php');
