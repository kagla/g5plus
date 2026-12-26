<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 기장 비용 계산. site.php 의 fees 를 쓴다. 매출 막대를 움직이면 그 칸의 비용이 나온다.
$fees = get_site('fees');
?>
<form class="tx_fee" data-fees='<?php echo json_encode($fees); ?>'>
    <div class="ask">
        <div class="kind" role="radiogroup" aria-label="사업 형태"><label><input type="radio" name="tx_kind" value="1" checked><span>개인사업자</span></label><label><input type="radio" name="tx_kind" value="2"><span>법인</span></label></div>
        <label for="tx_sale">한 해 매출 <output for="tx_sale" class="sale"></output></label>
        <input type="range" id="tx_sale" min="1000" max="300000" step="1000" value="25000">
        <label for="tx_staff">직원 <output for="tx_staff" class="staff"></output></label>
        <input type="range" id="tx_staff" min="0" max="20" value="2">
    </div>
    <div class="answer"><p>달마다</p><strong class="fee"></strong><p>직원 급여와 4대보험 신고가 들어 있고 부가세는 따로입니다.</p><a href="<?php echo get_site_url('reserve'); ?>" class="t_btn">이 조건으로 상담하기</a></div>
</form>
<script>
jQuery(function($) {
    $(".tx_fee").on("input change", function() {
        var f = this, fees = $(f).data("fees"), sale = +$("#tx_sale").val(), staff = +$("#tx_staff").val(), kind = +$(f).find("[name=tx_kind]:checked").val();
        var row = fees.filter(function(v) { return sale <= v[0]; })[0] || fees[fees.length - 1], won = Math.floor(sale / 10000), rest = sale % 10000;
        $(f).find(".sale").text((won ? won + "억 " : "") + (rest ? rest.toLocaleString() + "만" : "") + "원");
        $(f).find(".staff").text(staff ? staff + "명" : "없음");
        $(f).find(".fee").text((row[kind] + Math.max(0, staff - 3) * 10000).toLocaleString() + "원");
    }).on("submit", function(e) { e.preventDefault(); }).trigger("input");
});
</script>
