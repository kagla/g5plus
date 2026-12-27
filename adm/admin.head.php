<?php
if (!defined('_GNUBOARD_')) {
    exit;
}

$g5_debug['php']['begin_time'] = $begin_time = get_microtime();

$files = glob(G5_ADMIN_PATH . '/css/admin_extend_*');
if (is_array($files)) {
    foreach ((array) $files as $k => $css_file) {

        $fileinfo = pathinfo($css_file);
        $ext = $fileinfo['extension'];

        if ($ext !== 'css') {
            continue;
        }

        $css_file = str_replace(G5_ADMIN_PATH, G5_ADMIN_URL, $css_file);
        add_stylesheet('<link rel="stylesheet" href="' . $css_file . '">', $k);
    }
}

require_once G5_PATH . '/head.sub.php';

function print_menu1($key, $no = '')
{
    global $menu;

    $str = print_menu2($key, $no);

    return $str;
}

function print_menu2($key, $no = '')
{
    global $menu, $auth_menu, $is_admin, $auth, $g5, $sub_menu;

    $str = "<ul>";
    for ($i = 1; $i < count($menu[$key]); $i++) {
        if (!isset($menu[$key][$i])) {
            continue;
        }

        if ($is_admin != 'super' && (!array_key_exists($menu[$key][$i][0], $auth) || strpos($auth[$menu[$key][$i][0]], 'r') === false)) {
            continue;
        }

        $gnb_grp_div = $gnb_grp_style = '';

        if (isset($menu[$key][$i][4])) {
            if (($menu[$key][$i][4] == 1 && $gnb_grp_style == false) || ($menu[$key][$i][4] != 1 && $gnb_grp_style == true)) {
                $gnb_grp_div = 'gnb_grp_div';
            }

            if ($menu[$key][$i][4] == 1) {
                $gnb_grp_style = 'gnb_grp_style';
            }
        }

        $current_class = '';

        if ($menu[$key][$i][0] == $sub_menu) {
            $current_class = ' on';
        }

        $str .= '<li data-menu="' . $menu[$key][$i][0] . '"><a href="' . $menu[$key][$i][2] . '" class="gnb_2da ' . $gnb_grp_style . ' ' . $gnb_grp_div . $current_class . '">' . $menu[$key][$i][1] . '</a></li>';

        $auth_menu[$menu[$key][$i][0]] = $menu[$key][$i][1];
    }
    $str .= "</ul>";

    return $str;
}

// 메뉴에 붙는 그림 (선 하나로 그린 24x24 그림)
function admin_icon($name, $size = 20)
{
    $path = array(
        '100'   => '<path d="M4 7h10M18 7h2M4 17h2M10 17h10"/><circle cx="16" cy="7" r="2"/><circle cx="8" cy="17" r="2"/>',
        '200'   => '<circle cx="12" cy="8" r="4"/><path d="M4.5 20a7.5 7.5 0 0 1 15 0"/>',
        '300'   => '<path d="M9 7h11M9 12h11M9 17h11M4.5 7h.01M4.5 12h.01M4.5 17h.01"/>',
        '400'   => '<path d="M3 4h2.5l2 11h10l2-8H6.3"/><circle cx="9" cy="19.5" r="1.3"/><circle cx="16.5" cy="19.5" r="1.3"/>',
        '500'   => '<path d="M5 20V11M12 20V4M19 20v-6M3 20h18"/>',
        '900'   => '<rect x="3.5" y="5.5" width="17" height="13" rx="1"/><path d="M4 7l8 6 8-6"/>',
        'etc'   => '<rect x="4" y="4" width="6.5" height="6.5" rx="1"/><rect x="13.5" y="4" width="6.5" height="6.5" rx="1"/><rect x="4" y="13.5" width="6.5" height="6.5" rx="1"/><rect x="13.5" y="13.5" width="6.5" height="6.5" rx="1"/>',
        'menu'  => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'close' => '<path d="M7 20l5-5 5 5M7 4l5 5 5-5"/>',
        'open'  => '<path d="M7 15l5 5 5-5M7 9l5-5 5 5"/>',
        'name'  => '<rect x="3.5" y="4.5" width="17" height="15" rx="1.5"/><path d="M9.5 4.5v15"/><path class="arrow" d="M16.5 9.5L14 12l2.5 2.5"/>',
        'down'  => '<path d="M6 9l6 6 6-6"/>',
        'top'   => '<path d="M12 19.5V5M5.5 11.5L12 5l6.5 6.5"/>',
        'find'  => '<circle cx="11" cy="11" r="6.5"/><path d="M16 16l4.5 4.5"/>',
        'eye'     => '<path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12z"/><circle cx="12" cy="12" r="2.8"/>',
        'eye_off' => '<path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12z"/><circle cx="12" cy="12" r="2.8"/><path d="M4.5 4.5l15 15"/>',
        'sun'   => '<circle cx="12" cy="12" r="4.2" fill="currentColor"/><path d="M12 2.2v2.2M12 19.6v2.2M2.2 12h2.2M19.6 12h2.2M5.07 5.07l1.56 1.56M17.37 17.37l1.56 1.56M5.07 18.93l1.56-1.56M17.37 6.63l1.56-1.56"/>',
        'moon'  => '<path d="M20 14.5A8.5 8.5 0 0 1 9.5 4a8.5 8.5 0 1 0 10.5 10.5z"/>',
    );
    $name = isset($path[$name]) ? $name : 'etc';

    return '<svg class="ico ico_' . $name . '" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $path[$name] . '</svg>';
}

// 비밀번호와 비밀 키를 적는 칸. 값은 가려져 있고 눈 단추를 누르면 보인다. (눈 단추는 admin.js)
// 비밀번호에는 < 도 들어갈 수 있어서, 태그를 지우는 get_sanitize_input() 을 쓰지 않는다.
function admin_secret_input($name, $label, $value, $attr = '')
{
    return '<span class="pw_box">'
        . '<input type="password" name="' . $name . '" value="' . htmlspecialchars((string) $value, ENT_QUOTES, 'utf-8') . '" id="' . $name . '" class="frm_input" autocomplete="new-password" ' . $attr . '>'
        . '<button type="button" class="btn_eye" aria-label="' . $label . ' 보기" aria-pressed="false">' . admin_icon('eye') . admin_icon('eye_off') . '</button>'
        . '</span>';
}

// 메뉴의 상태는 쿠키에 있으며, 화면이 그려진 뒤에 바뀌어 깜빡이지 않도록 여기에서 정한다.
// g5_admin_btn_gnb  : 값이 있으면 메뉴명을 숨기고 그림만 보인다.
// g5_admin_gnb_open : 펼쳐 둔 메뉴의 번호 (예: 100.300). 전부 닫으면 none 이고, 쿠키가 없으면 지금 화면의 메뉴만 펼친다.
$gnb_small = !empty($_COOKIE['g5_admin_btn_gnb']);
$gnb_open  = isset($_COOKIE['g5_admin_gnb_open']) ? explode('.', (string) $_COOKIE['g5_admin_gnb_open']) : null;

$gnb_list = array();
foreach ($amenu as $key => $value) {
    if (empty($menu['menu' . $key][0][2])) {
        continue;
    }

    // 권한이 없어 하위 메뉴가 하나도 없는 묶음은 보이지 않는다.
    $sub_html = print_menu1('menu' . $key, 1);
    if (strpos($sub_html, '<li') === false) {
        continue;
    }

    // 첫 화면(100000)은 어느 메뉴에도 들어 있지 않다.
    $is_current = isset($sub_menu) && $sub_menu !== '100000' && substr($sub_menu, 0, 3) === substr($menu['menu' . $key][0][0], 0, 3);

    $gnb_list[$key] = array(
        'name'    => $menu['menu' . $key][0][1],
        'current' => $is_current,
        'open'    => is_array($gnb_open) ? in_array((string) $key, $gnb_open, true) : $is_current,
        'sub'     => $sub_html,
    );
}

$gnb_any_open = false;
foreach ($gnb_list as $row) {
    $gnb_any_open = $gnb_any_open || $row['open'];
}
$gnb_any_open  = $gnb_any_open && !$gnb_small;
$gnb_all_text  = $gnb_any_open ? '전체메뉴 닫기' : '전체메뉴 열기';
$gnb_name_text = $gnb_small ? '메뉴명 보이기' : '메뉴명 숨기기';
?>

<script>
    var g5_admin_csrf_token_key = "<?php echo (function_exists('admin_csrf_token_key')) ? admin_csrf_token_key() : ''; ?>";
    var tempX = 0;
    var tempY = 0;

    function imageview(id, w, h) {

        menu(id);

        var el_id = document.getElementById(id);

        //submenu = eval(name+".style");
        submenu = el_id.style;
        submenu.left = tempX - (w + 11);
        submenu.top = tempY - (h / 2);

        selectBoxVisible();

        if (el_id.style.display != 'none')
            selectBoxHidden(id);
    }
</script>

<div id="to_content"><a href="#container">본문 바로가기</a></div>

<header id="hd">
    <div id="hd_top">
        <div id="hd_left">
            <button type="button" id="btn_gnb" title="메뉴" aria-label="메뉴" aria-controls="gnb" aria-expanded="false"><?php echo admin_icon('menu', 22); ?></button>
            <div id="logo"><a href="<?php echo correct_goto_url(G5_ADMIN_URL); ?>">관리자</a></div>
            <button type="button" id="btn_gnb_all" class="<?php echo $gnb_any_open ? 'is_open' : ''; ?>" title="<?php echo $gnb_all_text; ?>" aria-label="<?php echo $gnb_all_text; ?>"><?php echo admin_icon('close') . admin_icon('open'); ?></button>
            <button type="button" id="btn_gnb_name" title="<?php echo $gnb_name_text; ?>" aria-label="<?php echo $gnb_name_text; ?>"><?php echo admin_icon('name'); ?></button>
        </div>

        <div id="hd_find" role="search">
            <label for="gnb_find" class="sound_only">메뉴 찾기</label>
            <input type="search" id="gnb_find" placeholder="메뉴 찾기" autocomplete="off" role="combobox" aria-expanded="false" aria-controls="gnb_find_list">
            <?php echo admin_icon('find'); ?>
            <ul id="gnb_find_list" role="listbox" aria-label="찾은 메뉴" hidden></ul>
        </div>

        <ul id="tnb">
            <li><a href="<?php echo G5_URL ?>/" target="_blank">커뮤니티</a></li>
            <?php if (defined('G5_USE_SHOP') && G5_USE_SHOP) { ?>
                <li><a href="<?php echo G5_SHOP_URL ?>/" target="_blank">쇼핑몰</a></li>
            <?php } ?>
            <li><a href="<?php echo G5_ADMIN_URL ?>/member_form.php?w=u&amp;mb_id=<?php echo $member['mb_id'] ?>">관리자정보</a></li>
            <li id="tnb_logout"><a href="<?php echo G5_BBS_URL ?>/logout.php">로그아웃</a></li>
        </ul>
        <button type="button" id="btn_color_mode" title="화면 색상 바꾸기" aria-label="화면 색상 바꾸기"><?php echo admin_icon('moon') . admin_icon('sun'); ?></button>
    </div>

    <nav id="gnb" class="<?php echo $gnb_small ? 'gnb_small' : ''; ?>" aria-label="관리자 주메뉴">
        <ul class="gnb_ul">
            <?php
            $jj = 1;
            foreach ($gnb_list as $key => $row) {
            ?>
                <li class="gnb_li<?php echo ($row['current'] ? ' on' : '') . ($row['open'] ? ' is_open' : ''); ?>" data-key="<?php echo $key; ?>">
                    <button type="button" class="btn_op menu-<?php echo $key; ?> menu-order-<?php echo $jj; ?>" aria-expanded="<?php echo $row['open'] && !$gnb_small ? 'true' : 'false'; ?>">
                        <?php echo admin_icon($key); ?><span class="gnb_name"><?php echo $row['name']; ?></span><?php echo admin_icon('down', 16); ?>
                    </button>
                    <div class="gnb_oparea">
                        <strong class="gnb_oparea_tit"><?php echo $row['name']; ?></strong>
                        <?php echo $row['sub']; ?>
                    </div>
                </li>
            <?php
                $jj++;
            }     //end foreach
            ?>
        </ul>
        <ul class="gnb_util">
            <li><a href="<?php echo G5_URL ?>/" target="_blank">커뮤니티</a></li>
            <?php if (defined('G5_USE_SHOP') && G5_USE_SHOP) { ?>
                <li><a href="<?php echo G5_SHOP_URL ?>/" target="_blank">쇼핑몰</a></li>
            <?php } ?>
            <li><a href="<?php echo G5_ADMIN_URL ?>/member_form.php?w=u&amp;mb_id=<?php echo $member['mb_id'] ?>">관리자정보</a></li>
            <li><a href="<?php echo G5_BBS_URL ?>/logout.php">로그아웃</a></li>
        </ul>
    </nav>
    <button type="button" id="gnb_back" aria-label="메뉴 닫기" tabindex="-1"></button>
</header>

<div id="wrapper">

    <div id="container" class="<?php echo $gnb_small ? 'container-small' : ''; ?>">

        <h1 id="container_title"><?php echo $g5['title'] ?></h1>
        <div class="container_wr">
<?php if ($is_admin === 'super') {
    include_once G5_LIB_PATH.'/abuse_rate.lib.php';
    // MyISAM·Aria는 이름 잠금 방식으로 정상 동작하므로 안내하지 않는다. 상세 진단은 DB 업그레이드 화면에서만 한다.
    $abuse_rate_state = g5_abuse_rate_storage_state();
    if (!$abuse_rate_state['ready']) {
        $abuse_rate_messages = g5_abuse_rate_storage_messages($abuse_rate_state); ?>
        <div class="local_desc01 local_desc" role="alert">
            <p><strong>비밀번호 찾기 요청 제한 저장소를 확인할 수 없습니다.</strong>
            <?php echo htmlspecialchars($abuse_rate_messages['reason'], ENT_QUOTES, 'UTF-8'); ?>
            <a href="<?php echo G5_ADMIN_URL; ?>/dbupgrade.php#abuse_rate_storage">DB 업그레이드</a>의 저장소 점검에서 조치 방법을 확인해 주세요.
            준비 전에는 비밀번호 찾기가 제한됩니다.</p>
        </div>
<?php }
} ?>
