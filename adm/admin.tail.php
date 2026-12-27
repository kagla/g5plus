<?php
if (!defined('_GNUBOARD_')) {
    exit;
}

// 그누보드5.4.5.5 버전과 영카트5.4.5.5.1 버전이 통합됨에 따라 그누보드 버전만 표시
// $print_version = defined('G5_YOUNGCART_VER') ? 'YoungCart Version '.G5_YOUNGCART_VER : 'Version '.G5_GNUBOARD_VER;
$print_version = ($is_admin == 'super') ? 'Version ' . G5_GNUBOARD_VER : '';
?>

<noscript>
    <p>
        귀하께서 사용하시는 브라우저는 현재 <strong>자바스크립트를 사용하지 않음</strong>으로 설정되어 있습니다.<br>
        <strong>자바스크립트를 사용하지 않음</strong>으로 설정하신 경우는 수정이나 삭제시 별도의 경고창이 나오지 않으므로 이점 주의하시기 바랍니다.
    </p>
</noscript>
</div>
<footer id="ft">
    <p>
        Copyright &copy; <?php echo htmlspecialchars($_SERVER['HTTP_HOST']); ?>. All rights reserved. <?php echo $print_version; ?>
    </p>
</footer>
<button type="button" id="top_btn" class="scroll_top" title="맨 위로"><?php echo admin_icon('top'); ?><span class="sound_only">맨 위로</span></button>

<!-- 공통 레이어 팝업 컨테이너 -->
<div id="adminPopupContainer">
    <div id="popupOverlay" class="popup-overlay is-hidden" onclick="PopupManager.close('popupOverlay')">
        <div class="popup-content" onclick="event.stopPropagation()">
            <div class="popup-header">
                <strong id="popupTitle" class="popup-title"></strong>
                <button type="button" class="popup-close-btn" onclick="PopupManager.close('popupOverlay')">
                    <i class="fa fa-close"></i><span class="sound_only">팝업 닫기</span>
                </button>
            </div>
            <div class="popup-body" id="popupBody">
                <!-- 동적으로 내용 주입 -->
            </div>
            <div class="popup-footer" id="popupFooter">
                <!-- 버튼 등 동적으로 -->
            </div>
        </div>
    </div>
</div>

<script>
    $(function() {
        var $top_btn = $("#top_btn");

        // 조금 내려온 뒤에만 보이고, 아래에 붙는 저장 막대를 가리지 않는다.
        function show_top_btn() {
            $top_btn.toggleClass("is_on", $(window).scrollTop() > 200)
                .css("bottom", ($(".btn_save:visible").last().outerHeight() || 0) + 20);
        }

        $(".scroll_top").on("click", function() {
            $("body,html").animate({
                scrollTop: 0
            }, 400);
        });
        $(window).on("scroll resize", show_top_btn);
        show_top_btn();
    });
</script>

<!-- <p>실행시간 : <?php echo get_microtime() - $begin_time; ?> -->

<script src="<?php echo get_versioned_asset_url(G5_ADMIN_URL.'/admin.js'); ?>"></script>
<script src="<?php echo get_versioned_asset_url(G5_JS_URL.'/jquery.anchorScroll.js'); ?>"></script>
<script>
    $(function() {

        // 위에 붙어 있는 막대와 항목 탭에 가리지 않는 자리까지 옮긴다.
        // 항목 탭은 주소에 #이 남도록 브라우저가 옮기게 둔다. 멈추는 자리는 admin.css 의 scroll-padding-top 이다.
        var admin_head_height = $("#hd_top").outerHeight() + ($(".anchor").outerHeight() || 0) + 12;

        $("a[href^='#']").not(".anchor a").anchorScroll({
            scrollSpeed: 0, // scroll speed
            offsetTop: admin_head_height, // offset for fixed top bars (defaults to 0)
            onScroll: function() {
                // callback on scroll start
            },
            scrollEnd: function() {
                // callback on scroll end
            }
        });

        // 폰트 리사이즈 쿠키있으면 실행
        var font_resize_act = get_cookie("ck_font_resize_act");
        if (font_resize_act != "") {
            font_resize("container", font_resize_act);
        }
    });
</script>

<?php
require_once G5_PATH . '/tail.sub.php';
