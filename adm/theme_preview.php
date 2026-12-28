<?php
$sub_menu = "100280";
define('_THEME_PREVIEW_', true);
include_once('./_common.php');

$theme_dir = get_theme_dir();

if(!$theme || !in_array($theme, $theme_dir))
    alert_close('테마가 존재하지 않거나 올바르지 않습니다.');

include_once(G5_LIB_PATH.'/theme_site.lib.php');

$info = get_theme_info($theme);

$arr_mode = array('index', 'list', 'view', 'shop', 'ca_list', 'item');
$mode = isset($_GET['mode']) ? substr(strip_tags($_GET['mode']), 0, 20) : '';

if(!in_array($mode, $arr_mode))
    $mode = 'index';

if((defined('G5_COMMUNITY_USE') && G5_COMMUNITY_USE === false) || $mode == 'shop' || $mode == 'ca_list' || $mode == 'item')
    define('_SHOP_', true);

$qstr_index   = '&amp;mode=index';
$qstr_list    = '&amp;mode=list';
$qstr_view    = '&amp;mode=view';
$qstr_shop    = '&amp;mode=shop';
$qstr_ca_list = '&amp;mode=ca_list';
$qstr_item    = '&amp;mode=item';

// 업종 테마는 자기 게시판과 상품이 있어야 첫 화면이 차므로 예시 자료를 담아 보여 준다. 실제 자료는 바뀌지 않는다.
// 이미 쓰고 있는 테마는 사이트의 자료로 보여 준다.
$conf = sql_fetch(" select cf_theme from {$g5['config_table']} ");
$is_sample = $conf['cf_theme'] !== $theme && preview_theme_sample($theme);

$sql = " select bo_table, wr_parent from {$g5['board_new_table']} order by bn_id desc limit 1 ";
$row = sql_fetch($sql);
$bo_table = $row['bo_table'];
$board = sql_fetch(" select * from {$g5['board_table']} where bo_table = '{$bo_table}' ");
$write_table = $g5['write_prefix'] . $bo_table;

$tconfig = get_theme_config_value($theme);

// 쇼핑몰초기화면 변수 재설정
for($i=1; $i<=5; $i++) {
    $default['de_type'.$i.'_list_use']          = (isset($tconfig['de_type'.$i.'_list_use']) && $tconfig['de_type'.$i.'_list_use']) ? $tconfig['de_type'.$i.'_list_use'] : $default['de_type'.$i.'_list_use'];
    $default['de_type'.$i.'_list_skin']         = (isset($tconfig['de_type'.$i.'_list_skin']) && $tconfig['de_type'.$i.'_list_skin']) ? $tconfig['de_type'.$i.'_list_skin'] : $default['de_type'.$i.'_list_skin'];
    $default['de_type'.$i.'_list_mod']          = (isset($tconfig['de_type'.$i.'_list_mod']) && $tconfig['de_type'.$i.'_list_mod']) ? $tconfig['de_type'.$i.'_list_mod'] : $default['de_type'.$i.'_list_mod'];
    $default['de_type'.$i.'_list_row']          = (isset($tconfig['de_type'.$i.'_list_row']) && $tconfig['de_type'.$i.'_list_row']) ? $tconfig['de_type'.$i.'_list_row'] : $default['de_type'.$i.'_list_row'];
    $default['de_type'.$i.'_img_width']         = (isset($tconfig['de_type'.$i.'_img_width']) && $tconfig['de_type'.$i.'_img_width']) ? $tconfig['de_type'.$i.'_img_width'] : $default['de_type'.$i.'_img_width'];
    $default['de_type'.$i.'_img_height']        = (isset($tconfig['de_type'.$i.'_img_height']) && $tconfig['de_type'.$i.'_img_height']) ? $tconfig['de_type'.$i.'_img_height'] : $default['de_type'.$i.'_img_height'];
}

// 상품상세 이미지 사이즈 재설정
$default['de_mimg_width']  = (isset($tconfig['de_mimg_width']) && $tconfig['de_mimg_width']) ? $tconfig['de_mimg_width'] : $default['de_mimg_width'];
$default['de_mimg_height'] = (isset($tconfig['de_mimg_height']) && $tconfig['de_mimg_height']) ? $tconfig['de_mimg_height'] : $default['de_mimg_height'];

if (defined('G5_USE_SHOP') && G5_USE_SHOP) {
    // 테마 경로 설정
    if(defined('G5_THEME_PATH')) {
        define('G5_THEME_SHOP_PATH',   G5_THEME_PATH.'/'.G5_SHOP_DIR);
        define('G5_THEME_SHOP_URL',    G5_THEME_URL.'/'.G5_SHOP_DIR);
    }
}

$name = get_text($info['theme_name']);
if($conf['cf_theme'] != $theme) {
    $btn_active = '<li><button type="button" class="theme_sl theme_active" data-theme="'.$theme.'" '.'data-name="'.$name.'"'.(is_theme_site($theme) ? ' data-site="1"' : '').(($sample = get_theme_sample()) ? ' data-sample="'.get_text(get_theme_info($sample['theme'])['theme_name']).'"' : '').'>테마적용</button></li>';
} else {
    $btn_active = '';
}

// 첫 화면에서 더 불러오는 요청(bite, shelf)에는 그 부분만 보낸다.
if($is_sample && isset($_GET['part'])) {
    include(G5_PATH.'/index.php');
    exit;
}

$g5['title'] = get_text($info['theme_name']).' 테마 미리보기';
require_once(G5_PATH.'/head.sub.php');
?>

<link rel="stylesheet" href="<?php echo G5_ADMIN_URL; ?>/css/theme.css">
<script src="<?php echo G5_ADMIN_URL; ?>/theme.js"></script>

<section id="preview_item">
    <ul>
        <li><a href="./theme_preview.php?theme=<?php echo $theme.$qstr_index; ?>">인덱스 화면</a></li>
        <li><a href="./theme_preview.php?theme=<?php echo $theme.$qstr_list; ?>">게시글 리스트</a></li>
        <li><a href="./theme_preview.php?theme=<?php echo $theme.$qstr_view; ?>">게시글 보기</a></li>
        <?php if(defined('G5_USE_SHOP') && G5_USE_SHOP) { ?>
        <?php if(defined('G5_COMMUNITY_USE') == false || G5_COMMUNITY_USE) { ?>
        <li><a href="./theme_preview.php?theme=<?php echo $theme.$qstr_shop; ?>">쇼핑몰</a></li>
        <?php } ?>
        <li><a href="./theme_preview.php?theme=<?php echo $theme.$qstr_ca_list; ?>">상품리스트</a></li>
        <li><a href="./theme_preview.php?theme=<?php echo $theme.$qstr_item; ?>">상품상세</a></li>
        <?php } ?>
        <?php echo $btn_active; ?>
        <?php if ($is_sample) { ?><li class="note">예시 자료로 보여 드립니다</li><?php } ?>
    </ul>
</section>

<section id="preview_content">
    <?php
    switch($mode) {
        case 'list':
            include(G5_BBS_PATH.'/board.php');
            break;
        case 'view':
            $wr_id = $row['wr_parent'];
            $write = sql_fetch(" select * from {$write_table} where wr_id = '{$wr_id}' ");
            include(G5_BBS_PATH.'/board.php');
            break;
        case 'shop':
            include(G5_SHOP_PATH.'/index.php');
            break;
        case 'ca_list':
            $sql = " select ca_id from {$g5['g5_shop_category_table']} where ca_use = '1' order by ca_id limit 1 ";
            $tmp = sql_fetch($sql);
            $_REQUEST['ca_id'] = $ca_id = $tmp['ca_id'];
            $sort = $sortodr = ''; // 정렬은 고르지 않은 상태
            include(G5_SHOP_PATH.'/list.php');
            break;
        case 'item':
            $sql = " select it_id from {$g5['g5_shop_item_table']} where it_use = '1' order by it_id desc limit 1 ";
            $tmp = sql_fetch($sql);
            $_GET['it_id'] = $tmp['it_id'];
            include(G5_SHOP_PATH.'/item.php');
            break;
        default:
            include(G5_PATH.'/index.php');
            break;
    }
    ?>
</section>

<script>
// 화면 위에 붙는 머리글이 미리보기 단추에 가리지 않게 그만큼 내린다.
$(function() {
    $("#preview_content").find("#hd, header, nav").each(function() {
        var style = getComputedStyle(this);
        if (/fixed|sticky|absolute/.test(style.position) && this.getBoundingClientRect().top + window.pageYOffset < 50 && parseInt(style.top, 10) < 50) this.style.top = parseInt(style.top, 10) + 50 + "px";
    });
});
</script>
<?php if ($is_sample) { ?>
<script>
// 예시 게시판과 상품은 실제로는 없으므로, 눌러도 다른 화면으로 가지 않게 한다. 화면을 바꾸는 단추는 위에 있다.
$(function() {
    var fetch_page = window.fetch, note = document.querySelector("#preview_item .note");
    // 첫 화면에서 더 불러오는 테마는 이 미리보기 주소로 부르므로 테마 이름을 붙인다.
    window.fetch = function(url, option) {
        if (typeof url === "string" && url.indexOf(location.pathname + "?part=") === 0) url += "&theme=<?php echo $theme; ?>";
        return fetch_page.call(window, url, option);
    };
    function stop(event) {
        if (event.isDefaultPrevented()) return;
        event.preventDefault();
        note.textContent = "미리보기에서는 위의 단추로 화면을 바꿉니다";
    }
    $(document).on("click", "#preview_content a[href]", function(event) {
        if (!/^(#|javascript:)/.test(this.getAttribute("href"))) stop(event);
    }).on("submit", "#preview_content form", stop);
});
</script>
<?php } ?>

<?php
require_once(G5_PATH.'/tail.sub.php');