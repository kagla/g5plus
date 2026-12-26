<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 벽에 붙은 글이면 맨 위에 벽으로 가는 링크를 두고, 적어 둔 물건 이름을 담을 수 있는 상품으로 바꿔 보여 준다. 나머지는 베이직 테마의 글보기와 같다.
$sw_thing = '';
if ($bo_table === get_site('home')['board']) {
    include_once(G5_THEME_PATH.'/wall.php');
    if (trim($view['wr_1']) !== '' && $items = get_wall_items(" it_name = '".sql_real_escape_string(trim($view['wr_1']))."' ", 1)) {
        ob_start();
        print_wall_thing(key($items), current($items));
        $sw_thing = ob_get_clean();
    }
    echo '<p class="sw_back"><a href="'.G5_URL.'/?o=s'.$view['wr_id'].'">벽에서 보기</a></p>';
}

ob_start();
include(G5_PATH.'/'.G5_THEME_DIR.'/'.G5_DEFAULT_THEME.'/board/view.php');
$sw_page = ob_get_clean();
echo $sw_thing ? preg_replace_callback('#<dl class="s_vf">.*?</dl>#s', function() use ($sw_thing) { return $sw_thing; }, $sw_page, 1) : $sw_page;
