<?php
// 이 파일은 새로운 파일 생성시 반드시 포함되어야 함
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

$g5_debug['php']['begin_time'] = $begin_time = get_microtime();

if (!isset($g5['title'])) {
    $g5['title'] = $config['cf_title'];
    $g5_head_title = $g5['title'];
}
else {
    // 상태바에 표시될 제목
    $g5_head_title = implode(' | ', array_filter(array($g5['title'], $config['cf_title'])));
}

$g5['title'] = strip_tags($g5['title']);
$g5_head_title = strip_tags($g5_head_title);

// 현재 접속자: 접속자 수만 집계하며 위치와 주소는 기록하지 않는다. (KVE-2026-3200)
$g5['lo_location'] = '';
$g5['lo_url'] = '';

/*
// 만료된 페이지로 사용하시는 경우
header("Cache-Control: no-cache"); // HTTP/1.1
header("Expires: 0"); // rfc2616 - Section 14.21
header("Pragma: no-cache"); // HTTP/1.0
*/
?>
<!doctype html>
<?php $color_mode = get_color_mode(); // 고른 색상이 없으면 기기 설정을 따른다. ?>
<html lang="ko" data-accent="<?php echo get_theme_color(); ?>" data-color="<?php echo $color_mode ? $color_mode : 'light'; ?>" data-color-follow="<?php echo $color_mode ? 'user' : 'system'; ?>">
<head>
<meta charset="utf-8">
<?php if (!$color_mode) { // 화면이 그려지기 전에 정해야 깜빡이지 않는다. ?>
<script>if (window.matchMedia && matchMedia("(prefers-color-scheme: dark)").matches) document.documentElement.setAttribute("data-color", "dark");</script>
<?php } ?>
<meta name="viewport" id="meta_viewport" content="width=device-width,initial-scale=1">
<meta name="format-detection" content="telephone=no">
<?php
if($config['cf_add_meta'])
    echo $config['cf_add_meta'].PHP_EOL;
?>
<title><?php echo $g5_head_title; ?></title>
<?php
// 글꼴. 테마의 theme.config.php 에 있는 주소를 불러온다. 둘 이상이면 띄어쓰기로 나눈다. 비워 두면 css 의 --font 에 있는 다음 글꼴로 보인다.
if (defined('G5_THEME_FONT_URL') && G5_THEME_FONT_URL) {
    if (strpos(G5_THEME_FONT_URL, 'fonts.googleapis.com') !== false)
        echo '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>'.PHP_EOL;
    foreach (explode(' ', G5_THEME_FONT_URL) as $font_url) echo '<link rel="stylesheet" href="'.$font_url.'">'.PHP_EOL;
}
// 쇼핑몰은 커뮤니티와 같은 default.css 에 쇼핑몰 화면용 default_shop.css 를 더해서 쓴다.
foreach (defined('_SHOP_') ? array('default', 'default_shop') : array('default') as $head_css) {
    echo '<link rel="stylesheet" href="'.get_versioned_asset_url(run_replace('head_css_url', get_theme_url('css/'.$head_css.'.css'), G5_THEME_URL)).'">'.PHP_EOL;
}
// 테마들이 함께 쓰는 부품(parts 폴더)의 모양. theme.config.php 에서 G5_THEME_PARTS 를 켠 테마만 불러온다.
if (defined('G5_THEME_PARTS') && G5_THEME_PARTS)
    echo '<link rel="stylesheet" href="'.get_versioned_asset_url(get_theme_url('css/parts.css')).'">'.PHP_EOL;
// 업종 테마(theme.config.php 의 G5_THEME_PARTS 가 biz)가 함께 쓰는 모양
if (defined('G5_THEME_PARTS') && G5_THEME_PARTS === 'biz')
    echo '<link rel="stylesheet" href="'.get_versioned_asset_url(get_theme_url('css/biz.css')).'">'.PHP_EOL;
// 에디터로 쓴 내용의 모양. 에디터의 편집 화면도 이 파일을 쓴다.
echo '<link rel="stylesheet" href="'.get_versioned_asset_url(get_theme_url('css/editor_content.css')).'">'.PHP_EOL;
// 기본 테마의 모양에서 이 테마만 다르게 하는 것. add_stylesheet() 로 넣은 css 는 <title> 바로 뒤에 들어가므로 여기에 두면 맨 나중이 된다.
if (is_file(get_theme_path('css/theme.css')))
    echo '<link rel="stylesheet" href="'.get_versioned_asset_url(get_theme_url('css/theme.css')).'">'.PHP_EOL;
?>
<!--[if lte IE 8]>
<script src="<?php echo G5_JS_URL ?>/html5.js"></script>
<![endif]-->
<script>
// 자바스크립트에서 사용하는 전역변수 선언
var g5_url       = "<?php echo G5_URL ?>";
var g5_bbs_url   = "<?php echo G5_BBS_URL ?>";
var g5_is_member = "<?php echo isset($is_member)?$is_member:''; ?>";
var g5_is_admin  = "<?php echo isset($is_admin)?$is_admin:''; ?>";
var g5_is_mobile = "<?php echo is_mobile() ? 1 : ''; // 화면이 아니라 기기를 가린다. (본인확인 창 등) ?>";
var g5_bo_table  = "<?php echo isset($bo_table)?$bo_table:''; ?>";
var g5_sca       = "<?php echo isset($sca)?$sca:''; ?>";
var g5_editor    = "<?php echo ($config['cf_editor'] && $board['bo_use_dhtml_editor'])?$config['cf_editor']:''; ?>";
var g5_cookie_domain = "<?php echo G5_COOKIE_DOMAIN ?>";
var g5_php = "<?php echo g5_use_clean_url() ? '' : '.php'; ?>"; // 스크립트 파일에서 주소를 만들 때 붙이는 확장자
var g5_cookie_path = "<?php echo G5_COOKIE_PATH ?>";
<?php if (defined('G5_USE_SHOP') && G5_USE_SHOP) { ?>
var g5_shop_url = "<?php echo G5_SHOP_URL; ?>";
<?php } ?>
<?php if(defined('G5_IS_ADMIN')) { ?>
var g5_admin_url = "<?php echo G5_ADMIN_URL; ?>";
<?php } ?>
</script>
<?php
add_javascript('<script src="'.G5_JS_URL.'/jquery-1.12.4.min.js"></script>', 0);
add_javascript('<script src="'.G5_JS_URL.'/jquery-migrate-1.4.1.min.js"></script>', 0);
if (!defined('_SHOP_'))
    add_javascript('<script src="'.G5_JS_URL.'/jquery.menu.js"></script>', 0);
add_javascript('<script src="'.get_theme_url('js/color_mode.js').'"></script>', 0);
add_javascript('<script src="'.get_theme_url('js/head_search.js').'"></script>', 0);
add_javascript('<script src="'.G5_JS_URL.'/common.js"></script>', 0);
add_javascript('<script src="'.get_versioned_asset_url(G5_JS_URL.'/phone.js').'"></script>', 0);
add_javascript('<script src="'.get_versioned_asset_url(G5_JS_URL.'/password_eye.js').'"></script>', 0);
add_javascript('<script src="'.G5_JS_URL.'/wrest.js"></script>', 0);
add_javascript('<script src="'.G5_JS_URL.'/placeholders.min.js"></script>', 0);
add_stylesheet('<link rel="stylesheet" href="'.G5_JS_URL.'/font-awesome/css/font-awesome.min.css">', 0);

if(!defined('G5_IS_ADMIN'))
    echo $config['cf_add_script'];
?>
</head>
<body<?php echo isset($g5['body_script']) ? $g5['body_script'] : ''; ?>>
<?php
if ($is_member) { // 회원이라면 로그인 중이라는 메세지를 출력해준다.
    $sr_admin_msg = '';
    if ($is_admin == 'super') $sr_admin_msg = "최고관리자 ";
    else if ($is_admin == 'group') $sr_admin_msg = "그룹관리자 ";
    else if ($is_admin == 'board') $sr_admin_msg = "게시판관리자 ";

    echo '<div id="hd_login_msg">'.$sr_admin_msg.get_text($member['mb_nick']).'님 로그인 중 ';
    echo '<a href="'.g5_clean_url(G5_BBS_URL.'/logout.php').'">로그아웃</a></div>';
}