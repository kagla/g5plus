<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

if(G5_COMMUNITY_USE === false) {
    define('G5_IS_COMMUNITY_PAGE', true);
    include_once(get_theme_path('shop/shop.head.php'));
    return;
}
include_once(get_theme_path('head.sub.php'));
include_once(G5_LIB_PATH.'/latest.lib.php');
include_once(G5_LIB_PATH.'/outlogin.lib.php');
include_once(G5_LIB_PATH.'/poll.lib.php');
include_once(G5_LIB_PATH.'/visit.lib.php');
include_once(G5_LIB_PATH.'/connect.lib.php');
include_once(G5_LIB_PATH.'/popular.lib.php');
?>

<!-- 상단 시작 { -->
<div id="hd">
    <h1 id="hd_h1"><?php echo $g5['title'] ?></h1>
    <div id="skip_to_container"><a href="#container">본문 바로가기</a></div>

    <?php
    if(defined('_INDEX_')) { // index에서만 실행
        include G5_BBS_PATH.'/newwin.inc.php'; // 팝업레이어
    }
    ?>
    <div id="hd_wrapper">

        <div id="logo"><a href="<?php echo G5_URL ?>"><?php echo get_text($config['cf_title']); ?></a></div>

        <div class="hd_sch_wr">
            <fieldset id="hd_sch">
                <legend>통합 검색</legend>
                <form name="fsearchbox" method="get" action="<?php echo G5_BBS_URL ?>/search.php" onsubmit="return fsearchbox_submit(this);">
                <input type="hidden" name="sfl" value="wr_subject||wr_content">
                <input type="hidden" name="sop" value="and">
                <label for="sch_stx" class="sound_only">검색어 필수</label>
                <input type="text" name="stx" value="<?php echo isset($g5['search_word']) ? $g5['search_word'] : ''; ?>" id="sch_stx" maxlength="20" placeholder="통합 검색">
                <button type="submit" id="sch_submit" value="검색"><i class="fa fa-search" aria-hidden="true"></i><span class="sound_only">검색</span></button>
                </form>

                <script>
                function fsearchbox_submit(f)
                {
                    var stx = f.stx.value.trim();
                    if (stx.length < 2) {
                        alert("검색어는 두글자 이상 입력하십시오.");
                        f.stx.select();
                        f.stx.focus();
                        return false;
                    }

                    // 검색에 많은 부하가 걸리는 경우 이 주석을 제거하세요.
                    var cnt = 0;
                    for (var i = 0; i < stx.length; i++) {
                        if (stx.charAt(i) == ' ')
                            cnt++;
                    }

                    if (cnt > 1) {
                        alert("빠른 검색을 위하여 검색어에 공백은 한개만 입력할 수 있습니다.");
                        f.stx.select();
                        f.stx.focus();
                        return false;
                    }
                    f.stx.value = stx;

                    return true;
                }
                </script>

            </fieldset>
                
            <button type="button" class="hd_icon hd_sch_close" title="검색창 닫기"><i class="fa fa-times" aria-hidden="true"></i><span class="sound_only">검색창 닫기</span></button>
            <?php echo popular(3); // 인기검색어 ?>
        </div>
        <div class="hd_user">
        <ul class="hd_login">
            <?php if ($is_member) {  ?>
            <li class="hd_edit"><a href="<?php echo G5_BBS_URL ?>/member_confirm.php?url=<?php echo G5_BBS_URL ?>/register_form.php">정보수정</a></li>
            <li><a href="<?php echo G5_BBS_URL ?>/logout.php">로그아웃</a></li>
            <?php if ($is_admin) {  ?>
            <li class="tnb_admin"><a href="<?php echo correct_goto_url(G5_ADMIN_URL); ?>">관리자</a></li>
            <?php }  ?>
            <?php } else {  ?>
            <li><a href="<?php echo G5_BBS_URL ?>/register.php">회원가입</a></li>
            <li><a href="<?php echo G5_BBS_URL ?>/login.php">로그인</a></li>
            <?php }  ?>
        </ul>
        <button type="button" class="hd_icon hd_sch_open" title="검색" aria-expanded="false" aria-controls="hd_sch"><i class="fa fa-search" aria-hidden="true"></i><span class="sound_only">검색창 열기</span></button>
        <?php if (defined('G5_USE_SHOP') && G5_USE_SHOP) { ?>
        <a href="<?php echo G5_SHOP_URL ?>/cart.php" class="hd_icon hd_cart"><i class="fa fa-shopping-cart" aria-hidden="true"></i><span class="sound_only">장바구니</span><?php if ($cart_count = get_boxcart_datas_count()) echo '<span class="count">'.$cart_count.'</span>'; ?></a>
        <?php } ?>
        <button type="button" id="btn_color_mode" class="hd_icon" title="다크모드로 보기"><i class="fa fa-moon-o" aria-hidden="true"></i><i class="fa fa-sun-o" aria-hidden="true"></i></button>
        </div>
    </div>

    <nav id="gnb">
        <h2>메인메뉴</h2>
        <div class="gnb_wrap">
            <div class="gnb_row">
            <button type="button" class="gnb_menu_btn" title="전체메뉴"><i class="fa fa-bars" aria-hidden="true"></i><span class="sound_only">전체메뉴열기</span></button>
            <ul id="gnb_1dul">
                <?php
                // 지금 보는 게시판이나 내용 페이지를 메뉴에 표시한다.
                $gnb_here = !empty($bo_table) ? get_pretty_url($bo_table) : (!empty($co_id) ? get_pretty_url('content', $co_id) : '');
                // 메뉴설정에 쇼핑몰이 없으면 마지막에 붙인다.
                $gnb_shop = defined('G5_USE_SHOP') && G5_USE_SHOP;
				$menu_datas = get_menu_db('all', true);
				$gnb_zindex = 999; // gnb_1dli z-index 값 설정용
                $i = 0;
                foreach( $menu_datas as $row ){
                    if( empty($row) ) continue;
                    if (rtrim($row['me_link'], '/') === G5_SHOP_URL) $gnb_shop = false;
                    $is_here = $gnb_here && in_array($gnb_here, array_merge(array($row['me_link']), array_column((array) $row['sub'], 'me_link')), true);
                    $add_class = ($is_here ? 'gnb_here ' : '').((isset($row['sub']) && $row['sub']) ? 'gnb_al_li_plus ' : '').(isset($row['device_class']) ? $row['device_class'] : '');
                ?>
                <li class="gnb_1dli <?php echo $add_class; ?>" style="z-index:<?php echo $gnb_zindex--; ?>">
                    <a href="<?php echo $row['me_link']; ?>" target="_<?php echo $row['me_target']; ?>" class="gnb_1da"<?php if ($is_here) echo ' aria-current="page"'; ?>><?php echo $row['me_name'] ?></a>
                    <?php
                    $k = 0;
                    foreach( (array) $row['sub'] as $row2 ){

                        if( empty($row2) ) continue; 

                        if($k == 0)
                            echo '<span class="bg">하위분류</span><div class="gnb_2dul"><ul class="gnb_2dul_box">'.PHP_EOL;
                    ?>
                        <li class="gnb_2dli <?php echo isset($row2['device_class']) ? $row2['device_class'] : ''; ?>"><a href="<?php echo $row2['me_link']; ?>" target="_<?php echo $row2['me_target']; ?>" class="gnb_2da"><?php echo $row2['me_name'] ?></a></li>
                    <?php
                    $k++;
                    }   //end foreach $row2

                    if($k > 0)
                        echo '</ul></div>'.PHP_EOL;
                    ?>
                </li>
                <?php
                $i++;
                }   //end foreach $row

                if ($i == 0) {  ?>
                    <li class="gnb_empty">메뉴 준비 중입니다.<?php if ($is_admin) { ?> <a href="<?php echo G5_ADMIN_URL; ?>/menu_list.php">관리자모드 &gt; 환경설정 &gt; 메뉴설정</a>에서 설정하실 수 있습니다.<?php } ?></li>
                <?php }
                if ($gnb_shop) { ?>
                <li class="gnb_1dli"><a href="<?php echo G5_SHOP_URL ?>/" class="gnb_1da">쇼핑몰</a></li>
                <?php } ?>
            </ul>
            <ul id="hd_qnb">
                <li><a href="<?php echo G5_BBS_URL ?>/new.php">새글</a></li>
                <li><a href="<?php echo G5_BBS_URL ?>/faq.php">FAQ</a></li>
                <li><a href="<?php echo G5_BBS_URL ?>/qalist.php">1:1문의</a></li>
                <li>접속자 <?php echo connect(); // 현재 접속자수 ?></li>
            </ul>
            </div>
            <div id="gnb_all">
                <h2>전체메뉴</h2>
                <ul class="gnb_al_ul">
                    <?php
                    
                    $i = 0;
                    foreach( $menu_datas as $row ){
                    ?>
                    <li class="gnb_al_li <?php echo isset($row['device_class']) ? $row['device_class'] : ''; ?>">
                        <a href="<?php echo $row['me_link']; ?>" target="_<?php echo $row['me_target']; ?>" class="gnb_al_a"><?php echo $row['me_name'] ?></a>
                        <?php
                        $k = 0;
                        foreach( (array) $row['sub'] as $row2 ){
                            if($k == 0)
                                echo '<ul>'.PHP_EOL;
                        ?>
                            <li class="<?php echo isset($row2['device_class']) ? $row2['device_class'] : ''; ?>"><a href="<?php echo $row2['me_link']; ?>" target="_<?php echo $row2['me_target']; ?>"><?php echo $row2['me_name'] ?></a></li>
                        <?php
                        $k++;
                        }   //end foreach $row2

                        if($k > 0)
                            echo '</ul>'.PHP_EOL;
                        ?>
                    </li>
                    <?php
                    $i++;
                    }   //end foreach $row

                    if ($i == 0) {  ?>
                        <li class="gnb_empty">메뉴 준비 중입니다.<?php if ($is_admin) { ?> <br><a href="<?php echo G5_ADMIN_URL; ?>/menu_list.php">관리자모드 &gt; 환경설정 &gt; 메뉴설정</a>에서 설정하실 수 있습니다.<?php } ?></li>
                    <?php } ?>
                </ul>
                <button type="button" class="gnb_close_btn"><i class="fa fa-times" aria-hidden="true"></i></button>
            </div>
            <div id="gnb_all_bg"></div>
        </div>
    </nav>
    <script>
    
    $(function(){
        $(".gnb_menu_btn").click(function(){
            $("#gnb_all, #gnb_all_bg").show();
        });
        $(".gnb_close_btn, #gnb_all_bg").click(function(){
            $("#gnb_all, #gnb_all_bg").hide();
        });
    });

    </script>
</div>
<!-- } 상단 끝 -->


<hr>

<!-- 콘텐츠 시작 { -->
<div id="wrapper">
    <div id="container_wr">
   
    <div id="container"<?php if (defined('_INDEX_')) echo ' class="is_index"'; ?>>
        <?php if (!defined("_INDEX_") && !defined("_BOARD_")) { // 게시판 목록과 글은 board 에서 제목을 넣는다 ?><h2 id="container_title"><span title="<?php echo get_text($g5['title']); ?>"><?php echo get_head_title($g5['title']); ?></span></h2><?php }