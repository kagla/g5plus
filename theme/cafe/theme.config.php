<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

// 커뮤니티 사용없이 쇼핑몰이 초기화면이라면 false로 설정
if(! defined('G5_COMMUNITY_USE')) define('G5_COMMUNITY_USE', true);

// 글꼴을 불러오는 css 주소. 글꼴 이름은 css/theme.css 의 --font 에 있다.
if(! defined('G5_THEME_FONT_URL')) define('G5_THEME_FONT_URL', 'https://cdn.jsdelivr.net/gh/wanteddev/wanted-sans@v1.0.3/packages/wanted-sans/fonts/webfonts/variable/split/WantedSansVariable.min.css https://fonts.googleapis.com/css2?family=Bagel+Fat+One&amp;display=swap');

// 업종 테마: 베이직 테마의 parts, biz 폴더에 있는 부품과 css/parts.css, css/biz.css 를 쓴다. 업체 정보와 화면 내용은 site.php 에 있다.
if(! defined('G5_THEME_PARTS')) define('G5_THEME_PARTS', 'biz');

// 관리자화면 > 환경설정 > 테마설정에서 고를 수 있는 강조색. 맨 위의 색이 기본값이다.
// 실제 색은 css/color.css 의 html[data-accent="이름"] 에 있다. 색을 더하려면 두 곳에 같은 이름으로 추가한다.
$theme_colors = array(
    'tomato' => array('토마토', '#b8371a', '#ff6a45'),
    'leaf' => array('찻잎', '#3f6a2c', '#6c9f52'),
    'ice' => array('얼음', '#17647f', '#2f9bc0'),
);

// 게시판관리와 쇼핑몰설정의 "테마설정 가져오기" 에서 쓰는 값
$theme_config = array(
    'bo_gallery_cols'     => 3,
    'bo_gallery_width'    => 300,
    'bo_gallery_height'   => 300,
    'bo_image_width'      => 640,
    'de_type1_list_use'   => 1,
    'de_type1_list_skin'  => 'main.10.php',
    'de_type1_list_mod'   => 4,
    'de_type1_list_row'   => 2,
    'de_type1_img_width'  => 270,
    'de_type1_img_height' => 270,
    'de_type2_list_use'   => 1,
    'de_type2_list_skin'  => 'main.10.php',
    'de_type2_list_mod'   => 4,
    'de_type2_list_row'   => 2,
    'de_type2_img_width'  => 270,
    'de_type2_img_height' => 270,
    'de_type3_list_use'   => 1,
    'de_type3_list_skin'  => 'main.10.php',
    'de_type3_list_mod'   => 4,
    'de_type3_list_row'   => 2,
    'de_type3_img_width'  => 270,
    'de_type3_img_height' => 270,
    'de_type4_list_use'   => 1,
    'de_type4_list_skin'  => 'main.10.php',
    'de_type4_list_mod'   => 4,
    'de_type4_list_row'   => 2,
    'de_type4_img_width'  => 270,
    'de_type4_img_height' => 270,
    'de_type5_list_use'   => 1,
    'de_type5_list_skin'  => 'main.10.php',
    'de_type5_list_mod'   => 4,
    'de_type5_list_row'   => 2,
    'de_type5_img_width'  => 270,
    'de_type5_img_height' => 270,
    'de_rel_list_use'     => 1,
    'de_rel_list_skin'    => 'relation.10.php',
    'de_rel_list_mod'     => 4,
    'de_rel_img_width'    => 270,
    'de_rel_img_height'   => 270,
    'de_search_list_skin' => 'list.10.php',
    'de_search_list_mod'  => 4,
    'de_search_list_row'  => 6,
    'de_search_img_width' => 270,
    'de_search_img_height'=> 270,
    'de_mimg_width'       => 480,
    'de_mimg_height'      => 480,
    'ca_skin'             => 'list.10.php',
    'ca_img_width'        => 270,
    'ca_img_height'       => 270,
    'ca_list_mod'         => 4,
    'ca_list_row'         => 6,
    'ev_skin'             => 'list.10.php',
    'ev_img_width'        => 270,
    'ev_img_height'       => 270,
    'ev_list_mod'         => 4,
    'ev_list_row'         => 6,
);
