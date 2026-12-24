<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

if (!function_exists('get_mshop_category')) {
    function get_mshop_category($ca_id, $len)
    {
        global $g5;

        $sql = " select ca_id, ca_name from {$g5['g5_shop_category_table']}
                    where ca_use = '1' ";
        if($ca_id)
            $sql .= " and ca_id like '$ca_id%' ";
        $sql .= " and length(ca_id) = '$len' order by ca_order, ca_id ";

        return $sql;
    }
}

if (!function_exists('get_shop_category_menu')) {
    // 하위분류 목록의 HTML을 만든다. 공통 분류 배열은 3단계까지이므로 4, 5단계는 DB에서 읽는다.
    function get_shop_category_menu($categories, $depth)
    {
        $html = '';

        foreach ($categories as $key => $cate) {
            if (empty($cate) || $key === 'text') continue;

            $row = $cate['text'];
            $name = get_text($row['ca_name']);
            $sub = $depth < 3 ? get_shop_category_menu($cate, $depth + 1) : '';

            if ($depth === 3 || $depth === 4) {
                $children = array();
                $result = sql_query(get_mshop_category($row['ca_id'], ($depth + 1) * 2));
                while ($child = sql_fetch_array($result))
                    $children[$child['ca_id']] = array('text' => array_merge($child, array('url' => shop_category_url($child['ca_id']))));
                $sub = get_shop_category_menu($children, $depth + 1);
            }

            $html .= '<li class="cate_li_'.$depth.'"><a href="'.$row['url'].'" class="cate_li_'.$depth.'_a">'.$name.'</a>';
            if ($sub)
                $html .= '<button type="button" class="sub_ct_toggle" aria-expanded="false"><span class="sound_only">'.$name.' 하위분류 열기</span></button>'.$sub;
            $html .= '</li>'.PHP_EOL;
        }

        if ($html === '') return '';

        return '<ul class="'.($depth === 1 ? 'cate' : 'sub_cate sub_cate'.($depth - 1)).'">'.PHP_EOL.$html.'</ul>'.PHP_EOL;
    }
}

$category_menu = get_shop_category_menu(get_shop_category_array(true), 1);
?>
<div id="category">
    <h2>전체메뉴</h2>
    <?php echo $category_menu ? $category_menu : '<p class="no-cate">등록된 분류가 없습니다.</p>'.PHP_EOL; ?>
    <button type="button" class="close_btn"><i class="fa fa-times" aria-hidden="true"></i><span class="sound_only">카테고리 닫기</span></button>
</div>
<div id="category_all_bg"></div>
<script>
jQuery(function($){
    var $category = $("#category, #category_all_bg");

    $("#menu_open").on("click", function() {
        $category.toggle();
    });

    $("#category .close_btn, #category_all_bg").on("click", function() {
        $category.hide();
    });

    // 하위분류 펼치기, 접기
    $("#category .sub_ct_toggle").on("click", function() {
        var is_open = $(this).parent("li").toggleClass("is_open").hasClass("is_open"),
            $text = $(this).attr("aria-expanded", is_open).children("span");

        $text.text($text.text().replace(is_open ? /열기$/ : /닫기$/, is_open ? "닫기" : "열기"));
    });
});
</script>
