<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

// 주문서 화면. PC와 모바일이 함께 쓴다.
// 상품, 금액, 결제수단 자료는 shop/orderform.php 가, 결제 모듈이 넣는 부분($order_pay)은
// 접속한 기기에 따라 shop/orderform.sub.php 또는 mobile/shop/orderform.sub.php 가 만든다.

// add_stylesheet('css 구문', 출력순서); 숫자가 작을 수록 먼저 출력됨
add_stylesheet('<link rel="stylesheet" href="'.get_theme_url('shop/style.css').'">', 0);
?>

<?php echo $order_pay['before']; ?>

<script src="<?php echo G5_JS_URL; ?>/shop.order-state.js"></script>
<form name="forderform" id="forderform" method="post" action="<?php echo $order_action_url; ?>" autocomplete="off">
<?php echo shop_order_checkout_fields((string)$od_id, false); ?>
<div id="sod_frm">
    <!-- 주문상품 확인 시작 { -->
    <div class="tbl_head03 tbl_wrap tbl_stack od_prd_list">
        <table id="sod_list">
        <thead>
        <tr>
            <th scope="col">상품명</th>
            <th scope="col">총수량</th>
            <th scope="col">판매가</th>
            <th scope="col">옵션가</th>
            <th scope="col">소계</th>
            <th scope="col">포인트</th>
            <th scope="col">배송비</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($order_items as $i => $item) { ?>
        <tr class="sod_item">
            <td class="td_prd">
                <div class="sod_img"><?php echo $item['image']; ?></div>
                <div class="sod_name">
                    <input type="hidden" name="it_id[<?php echo $i; ?>]"    value="<?php echo $item['it_id']; ?>">
                    <input type="hidden" name="it_name[<?php echo $i; ?>]"  value="<?php echo get_text($item['it_name']); ?>">
                    <input type="hidden" name="it_price[<?php echo $i; ?>]" value="<?php echo $item['sell_price']; ?>">
                    <input type="hidden" name="cp_id[<?php echo $i; ?>]" value="">
                    <input type="hidden" name="cp_price[<?php echo $i; ?>]" value="0">
                    <?php if($default['de_tax_flag_use']) { ?>
                    <input type="hidden" name="it_notax[<?php echo $i; ?>]" value="<?php echo $item['it_notax']; ?>">
                    <?php } ?>
                    <b><?php echo get_text(stripslashes($item['it_name'])); ?></b>
                    <?php if ($item['options']) { ?><div class="sod_opt"><?php echo $item['options']; ?></div><?php } ?>
                    <?php if ($item['use_coupon']) { ?><button type="button" class="cp_btn">쿠폰적용</button><?php } ?>
                </div>
            </td>
            <td class="td_num" data-label="총수량"><?php echo number_format($item['qty']); ?></td>
            <td class="td_numbig text_right" data-label="판매가"><?php echo number_format($item['price']); ?></td>
            <td class="td_numbig text_right" data-label="옵션가"><?php echo number_format($item['option_price']); ?></td>
            <td class="td_numbig text_right" data-label="소계"><span class="total_price"><?php echo number_format($item['sell_price']); ?></span></td>
            <td class="td_numbig text_right" data-label="포인트"><?php echo number_format($item['point']); ?></td>
            <td class="td_dvr" data-label="배송비"><?php echo $item['send_cost']; ?></td>
        </tr>
        <?php } ?>
        </tbody>
        </table>
    </div>
    <!-- } 주문상품 확인 끝 -->

    <div class="sod_left">
        <input type="hidden" name="od_price"    value="<?php echo $tot_sell_price; ?>">
        <input type="hidden" name="org_od_price"    value="<?php echo $tot_sell_price; ?>">
        <input type="hidden" name="od_send_cost" value="<?php echo $send_cost; ?>">
        <input type="hidden" name="od_send_cost2" value="0">
        <input type="hidden" name="item_coupon" value="0">
        <input type="hidden" name="od_coupon" value="0">
        <input type="hidden" name="od_send_coupon" value="0">
        <input type="hidden" name="od_goods_name" value="<?php echo get_text($goods); ?>">
        <?php echo $order_pay['fields']; ?>

        <!-- 주문자는 따로 묻지 않는다. js/shop.orderform.js 가 받는 분이나 본인으로 채운다. -->
        <input type="hidden" name="od_name" value="">
        <input type="hidden" name="od_tel" value="">
        <input type="hidden" name="od_hp" value="">
        <input type="hidden" name="od_zip" value="">
        <input type="hidden" name="od_addr1" value="">
        <input type="hidden" name="od_addr2" value="">
        <input type="hidden" name="od_addr3" value="">
        <input type="hidden" name="od_addr_jibeon" value="">

        <!-- 받는 분 입력 시작 { -->
        <section id="sod_frm_taker" class="od_people">
            <div class="od_people_hd">
                <h2>배송지</h2>
                <button type="button" id="od_addr_edit" aria-expanded="false" aria-controls="od_addr_form" style="display:none">변경</button>
            </div>

            <?php // 배송지를 다 알면 카드로 보여주고, 변경을 누르면 아래 칸을 연다. ?>
            <div id="od_addr_card" style="display:none">
                <b></b> <em>기본배송지</em>
                <span class="od_card_tel"></span>
                <span class="od_card_addr"></span>
            </div>

            <div id="od_addr_form">
                <?php if ($order_addresses) { ?>
                <div class="od_addr_pick" role="group" aria-label="배송지 선택">
                    <?php foreach ($order_addresses as $i => $row) { ?>
                    <input type="radio" name="ad_sel_addr" value="<?php echo get_text($row['value']); ?>" id="ad_sel_addr_<?php echo $i; ?>" data-default="<?php echo $row['default']; ?>"<?php echo $row['checked'] ? ' checked' : ''; ?>>
                    <label for="ad_sel_addr_<?php echo $i; ?>"><?php echo get_text($row['label']); ?></label>
                    <?php } ?>
                    <input type="radio" name="ad_sel_addr" value="new" id="ad_sel_addr_new"<?php echo $order_addresses[0]['checked'] ? '' : ' checked'; ?>>
                    <label for="ad_sel_addr_new">새 배송지</label>
                    <a href="<?php echo G5_SHOP_URL; ?>/orderaddress.php" id="order_address">배송지 목록</a>
                </div>
                <?php } ?>

                <div class="od_pair">
                    <div class="od_field">
                        <label for="od_b_name">받는 분 이름<strong class="sound_only"> 필수</strong></label>
                        <input type="text" name="od_b_name" id="od_b_name" required class="frm_input required" maxlength="20">
                    </div>
                    <div class="od_field">
                        <label for="od_b_hp">휴대폰<strong class="sound_only"> 필수</strong></label>
                        <input type="tel" name="od_b_hp" id="od_b_hp" required class="frm_input required" maxlength="20">
                        <input type="hidden" name="od_b_tel" value="">
                    </div>
                </div>

                <div class="od_field" id="sod_frm_addr">
                    <label for="od_b_zip">주소<strong class="sound_only"> 우편번호 필수</strong></label>
                    <div class="od_zip">
                        <input type="text" name="od_b_zip" id="od_b_zip" required class="frm_input required" maxlength="6" inputmode="numeric" placeholder="우편번호">
                        <button type="button" class="btn_address" onclick="win_zip('forderform', 'od_b_zip', 'od_b_addr1', 'od_b_addr2', 'od_b_addr3', 'od_b_addr_jibeon');">주소 검색</button>
                    </div>
                    <label for="od_b_addr1" class="sound_only">기본주소<strong> 필수</strong></label>
                    <input type="text" name="od_b_addr1" id="od_b_addr1" required class="frm_input required" placeholder="기본주소">
                    <label for="od_b_addr2" class="sound_only">상세주소</label>
                    <input type="text" name="od_b_addr2" id="od_b_addr2" class="frm_input" placeholder="상세주소">
                    <input type="hidden" name="od_b_addr3" value="">
                    <input type="hidden" name="od_b_addr_jibeon" value="">
                </div>

                <?php if ($is_member) { ?>
                <div id="od_addr_save">
                    <div class="od_field">
                        <label for="ad_subject">배송지 이름 <span>(선택)</span></label>
                        <input type="text" name="ad_subject" id="ad_subject" class="frm_input" maxlength="20" placeholder="예: 집, 회사">
                    </div>
                    <label class="od_chk"><input type="checkbox" name="ad_default" id="ad_default" value="1"> 기본배송지로 저장</label>
                </div>
                <?php } ?>
            </div>

            <?php if ($default['de_hope_date_use']) { // 배송희망일 사용 ?>
            <div class="od_field">
                <label for="od_hope_date">희망배송일<strong class="sound_only"> 필수</strong></label>
                <input type="text" name="od_hope_date" value="" id="od_hope_date" required class="frm_input required" maxlength="10" readonly="readonly" placeholder="이 날짜 이후로 배송">
            </div>
            <?php } ?>

            <div class="od_field">
                <label for="od_memo_pick">배송 요청사항</label>
                <?php // 고른 문장을 js/shop.orderform.js 가 od_memo 에 넣는다. 기타를 고를 때만 직접 적는다. ?>
                <select id="od_memo_pick" class="frm_input">
                    <option value="">요청사항 없음</option>
                    <?php foreach (array('문 앞에 놓아 주세요', '직접 받을게요. 부재 시 문 앞에 놓아 주세요', '경비실에 맡겨 주세요', '택배함에 넣어 주세요', '배송 전에 연락해 주세요') as $memo) { ?>
                    <option value="<?php echo $memo; ?>"><?php echo $memo; ?></option>
                    <?php } ?>
                    <option value="etc">기타 (직접 입력)</option>
                </select>
                <input type="text" name="od_memo" id="od_memo" class="frm_input" style="display:none" maxlength="100" aria-label="배송 요청사항 직접 입력" placeholder="요청사항을 적어 주세요">
            </div>
        </section>
        <!-- } 받는 분 입력 끝 -->

        <!-- 주문 확인 시작 { -->
        <?php if ($is_member && preg_match('/^\S+@\S+\.\S+$/', $member['mb_email'])) { ?>
        <input type="hidden" name="od_email" value="<?php echo get_text($member['mb_email']); ?>">
        <?php } else { // 비회원이거나 회원정보에 이메일이 없을 때만 묻는다. ?>
        <section id="sod_frm_orderer" class="od_people">
            <div class="od_people_hd"><h2>주문 확인</h2></div>
            <?php if (!$is_member) { ?>
            <p>비회원 주문은 주문번호와 비밀번호로 다시 찾아볼 수 있습니다.</p>
            <?php } ?>
            <div class="od_pair">
                <div class="od_field">
                    <label for="od_email">이메일<strong class="sound_only"> 필수</strong></label>
                    <input type="email" name="od_email" value="" id="od_email" required class="frm_input required" maxlength="100">
                </div>
                <?php if (!$is_member) { ?>
                <div class="od_field">
                    <label for="od_pwd">주문 조회 비밀번호<strong class="sound_only"> 필수</strong></label>
                    <input type="password" name="od_pwd" id="od_pwd" autocomplete="new-password" required class="frm_input required" maxlength="20" placeholder="영문, 숫자 8~20자">
                </div>
                <?php } ?>
            </div>
        </section>
        <?php } ?>
        <!-- } 주문 확인 끝 -->

        <!-- 할인 시작 { -->
        <?php if ($oc_cnt > 0 || $sc_cnt > 0 || $use_point) { ?>
        <section id="sod_frm_dc" class="od_people">
            <div class="od_people_hd"><h2>할인</h2></div>
            <?php if ($oc_cnt > 0) { ?>
            <div class="od_dc">
                <span class="od_dc_tit">주문 쿠폰</span>
                <strong id="od_cp_price">0</strong>원
                <input type="hidden" name="od_cp_id" value="">
                <button type="button" id="od_coupon_btn" class="btn_frmline">쿠폰적용</button>
            </div>
            <?php } ?>
            <?php if ($sc_cnt > 0) { ?>
            <div class="od_dc">
                <span class="od_dc_tit">배송비 쿠폰</span>
                <strong id="sc_cp_price">0</strong>원
                <input type="hidden" name="sc_cp_id" value="">
                <button type="button" id="sc_coupon_btn" class="btn_frmline">쿠폰적용</button>
            </div>
            <?php } ?>
            <?php if ($use_point) { // 회원이면서 포인트사용이면 ?>
            <div class="od_field">
                <label for="od_temp_point">포인트 <span>보유 <?php echo display_point($member['mb_point']); ?>, 최대 <em id="use_max_point"><?php echo display_point($temp_point); ?></em> 사용</span></label>
                <div class="od_point">
                    <input type="hidden" name="max_temp_point" value="<?php echo $temp_point; ?>">
                    <input type="text" name="od_temp_point" value="0" id="od_temp_point" class="frm_input" inputmode="numeric" maxlength="9">
                    <button type="button" id="od_point_all">모두 사용</button>
                </div>
            </div>
            <?php } ?>
        </section>
        <?php } ?>
        <!-- } 할인 끝 -->

        <!-- 결제수단 시작 { -->
        <section id="sod_frm_pay" class="od_people">
            <div class="od_people_hd"><h2>결제수단</h2></div>

            <?php if ($settle_cases || $easypay_buttons) { ?>
            <fieldset id="sod_frm_paysel">
                <legend class="sound_only">결제수단 선택</legend>
                <?php foreach ($settle_cases as $key => $row) { ?>
                <input type="radio" id="od_settle_<?php echo $key; ?>" name="od_settle_case" value="<?php echo $row['value']; ?>"> <label for="od_settle_<?php echo $key; ?>" class="lb_icon <?php echo $key; ?>_icon"><?php echo $row['label']; ?></label>
                <?php } ?>
                <?php echo $easypay_buttons; ?>
            </fieldset>
            <?php } else { ?>
            <p>결제할 방법이 없습니다. 운영자에게 알려 주세요.</p>
            <?php } ?>

            <?php if ($default['de_bank_use']) { ?>
            <div id="settle_bank" style="display:none">
                <div class="od_field">
                    <?php if (count($bank_accounts) <= 1) { ?>
                    <b>입금 계좌</b>
                    <input type="hidden" name="od_bank_account" value="<?php echo $bank_accounts[0]; ?>"><?php echo $bank_accounts[0]; ?>
                    <?php } else { ?>
                    <label for="od_bank_account">입금 계좌</label>
                    <select name="od_bank_account" id="od_bank_account" class="frm_input">
                        <option value="">계좌를 골라 주세요</option>
                        <?php foreach ($bank_accounts as $account) { ?>
                        <option value="<?php echo $account; ?>"><?php echo $account; ?></option>
                        <?php } ?>
                    </select>
                    <?php } ?>
                </div>
                <div class="od_field">
                    <label for="od_deposit_name">입금자명</label>
                    <input type="text" name="od_deposit_name" id="od_deposit_name" class="frm_input" maxlength="20">
                </div>
            </div>
            <?php } ?>

            <?php if ($is_member && $tot_point > 0 && !$default['de_card_point']) { ?>
            <p id="sod_frm_pt_alert">무통장입금으로 결제할 때만 포인트가 적립됩니다.</p>
            <?php } ?>
        </section>
        <!-- } 결제수단 끝 -->
    </div>

    <div class="sod_right">
        <!-- 결제 금액 시작 { -->
        <section id="sod_frm_sum">
            <h2>결제 금액</h2>
            <dl>
                <div><dt>상품 금액</dt><dd><?php echo number_format($tot_sell_price); ?>원</dd></div>
                <div id="od_sum_coupon" style="display:none"><dt>쿠폰 할인</dt><dd>-<span>0</span>원</dd></div>
                <div id="od_sum_point" style="display:none"><dt>포인트 사용</dt><dd>-<span>0</span>원</dd></div>
                <div><dt>배송비</dt><dd><?php echo number_format($send_cost); ?>원</dd></div>
                <div id="od_sum_cost2" style="display:none"><dt>지역 추가 배송비</dt><dd><span>0</span>원</dd></div>
                <div id="od_tot_price"><dt>총 결제 금액</dt><dd><strong class="print_price"><?php echo number_format($tot_price); ?></strong>원</dd></div>
                <?php if ($is_member && $tot_point > 0) { ?>
                <div class="od_sum_save"><dt>적립 예정 포인트</dt><dd><?php echo number_format($tot_point); ?>점</dd></div>
                <?php } ?>
            </dl>
        </section>
        <!-- } 결제 금액 끝 -->

        <?php echo $order_pay['buttons']; ?>
    </div>

</div>
</form>

<?php echo $order_pay['after']; ?>

<script>
var zipcode = "";

$(function() {
    var $cp_btn_el;
    var $cp_row_el;

    $(".cp_btn").click(function() {
        $cp_btn_el = $(this);
        $cp_row_el = $(this).closest(".sod_item");
        $("#cp_frm").remove();
        var it_id = $cp_row_el.find("input[name^=it_id]").val();

        $.post(
            g5_shop_url+"/orderitemcoupon.php",
            { it_id: it_id,  sw_direct: "<?php echo $sw_direct; ?>", order_sheet: "<?php echo $order_sheet; ?>" },
            function(data) {
                $cp_btn_el.after(data);
            }
        );
    });

    $(document).on("click", ".cp_apply", function() {
        var $el = $(this).closest("tr");
        var cp_id = $el.find("input[name='f_cp_id[]']").val();
        var price = $el.find("input[name='f_cp_prc[]']").val();
        var subj = $el.find("input[name='f_cp_subj[]']").val();
        var sell_price;

        if(parseInt(price) == 0) {
            if(!confirm(subj+"쿠폰의 할인 금액은 "+price+"원입니다.\n쿠폰을 적용하시겠습니까?")) {
                return false;
            }
        }

        // 이미 사용한 쿠폰이 있는지
        var cp_dup = false;
        var cp_dup_idx;
        var $cp_dup_el;
        $("input[name^=cp_id]").each(function(index) {
            var id = $(this).val();

            if(id == cp_id) {
                cp_dup_idx = index;
                cp_dup = true;
                $cp_dup_el = $(this).closest(".sod_item");

                return false;
            }
        });

        if(cp_dup) {
            var it_name = $("input[name='it_name["+cp_dup_idx+"]']").val();
            if(!confirm(subj+ "쿠폰은 "+it_name+"에 사용되었습니다.\n"+it_name+"의 쿠폰을 취소한 후 적용하시겠습니까?")) {
                return false;
            } else {
                coupon_cancel($cp_dup_el);
                $("#cp_frm").remove();
                $cp_dup_el.find(".cp_btn").text("쿠폰적용").focus();
                $cp_dup_el.find(".cp_cancel").remove();
            }
        }

        var $s_el = $cp_row_el.find(".total_price");
        sell_price = parseInt($cp_row_el.find("input[name^=it_price]").val());
        sell_price = sell_price - parseInt(price);
        if(sell_price < 0) {
            alert("쿠폰할인금액이 상품 주문금액보다 크므로 쿠폰을 적용할 수 없습니다.");
            return false;
        }
        $s_el.text(number_format(String(sell_price)));
        $cp_row_el.find("input[name^=cp_id]").val(cp_id);
        $cp_row_el.find("input[name^=cp_price]").val(price);

        calculate_total_price();
        $("#cp_frm").remove();
        $cp_btn_el.text("변경").focus();
        if(!$cp_row_el.find(".cp_cancel").length)
            $cp_btn_el.after("<button type=\"button\" class=\"cp_cancel\">취소</button>");
    });

    $(document).on("click", "#cp_close", function() {
        $("#cp_frm").remove();
        $cp_btn_el.focus();
    });

    $(document).on("click", ".cp_cancel", function() {
        coupon_cancel($(this).closest(".sod_item"));
        calculate_total_price();
        $("#cp_frm").remove();
        $(this).closest(".sod_item").find(".cp_btn").text("쿠폰적용").focus();
        $(this).remove();
    });

    $("#od_coupon_btn").click(function() {
        if( $("#od_coupon_frm").parent(".od_coupon_wrap").length ){
            $("#od_coupon_frm").parent(".od_coupon_wrap").remove();
        }
        $("#od_coupon_frm").remove();
        var $this = $(this);
        var price = parseInt($("input[name=org_od_price]").val()) - parseInt($("input[name=item_coupon]").val());
        if(price <= 0) {
            alert('상품금액이 0원이므로 쿠폰을 사용할 수 없습니다.');
            return false;
        }
        $.post(
            g5_shop_url+"/ordercoupon.php",
            { price: price },
            function(data) {
                $this.after(data);
            }
        );
    });

    $(document).on("click", ".od_cp_apply", function() {
        var $el = $(this).closest("tr");
        var cp_id = $el.find("input[name='o_cp_id[]']").val();
        var price = parseInt($el.find("input[name='o_cp_prc[]']").val());
        var subj = $el.find("input[name='o_cp_subj[]']").val();
        var send_cost = $("input[name=od_send_cost]").val();
        var item_coupon = parseInt($("input[name=item_coupon]").val());
        var od_price = parseInt($("input[name=org_od_price]").val()) - item_coupon;

        if(price == 0) {
            if(!confirm(subj+"쿠폰의 할인 금액은 "+price+"원입니다.\n쿠폰을 적용하시겠습니까?")) {
                return false;
            }
        }

        if(od_price - price <= 0) {
            alert("쿠폰할인금액이 주문금액보다 크므로 쿠폰을 적용할 수 없습니다.");
            return false;
        }

        // 현재 주문금액이 쿠폰 최소 주문금액보다 적으면 적용하지 않는다 (orderformupdate.php 와 같은 기준)
        var cp_min = parseInt($el.find("input[name='o_cp_min[]']").val() || 0);
        if(cp_min > 0 && od_price < cp_min) {
            alert(subj+" 쿠폰은 "+number_format(String(cp_min))+"원 이상 주문할 때 사용할 수 있습니다.\n쿠폰을 다시 선택해 주세요.");
            return false;
        }

        // 배송비 쿠폰 목록은 열 때의 주문금액 기준이므로 주문 쿠폰이 바뀌면 닫는다
        $("input[name=sc_cp_id]").val("");
        $("#sc_coupon_btn").text("쿠폰적용");
        $("#sc_coupon_cancel").remove();
        $("#sc_coupon_frm").remove();

        $("input[name=od_price]").val(od_price - price);
        $("input[name=od_cp_id]").val(cp_id);
        $("input[name=od_coupon]").val(price);
        $("input[name=od_send_coupon]").val(0);
        $("#od_cp_price").text(number_format(String(price)));
        $("#sc_cp_price").text(0);
        calculate_order_price();
        if( $("#od_coupon_frm").parent(".od_coupon_wrap").length ){
            $("#od_coupon_frm").parent(".od_coupon_wrap").remove();
        }
        $("#od_coupon_frm").remove();
        $("#od_coupon_btn").text("변경").focus();
        if(!$("#od_coupon_cancel").length)
            $("#od_coupon_btn").after("<button type=\"button\" id=\"od_coupon_cancel\" class=\"cp_cancel\">취소</button>");
    });

    $(document).on("click", "#od_coupon_close", function() {
        if( $("#od_coupon_frm").parent(".od_coupon_wrap").length ){
            $("#od_coupon_frm").parent(".od_coupon_wrap").remove();
        }
        $("#od_coupon_frm").remove();
        $("#od_coupon_btn").focus();
    });

    $(document).on("click", "#od_coupon_cancel", function() {
        var org_price = $("input[name=org_od_price]").val();
        var item_coupon = parseInt($("input[name=item_coupon]").val());
        $("input[name=od_price]").val(org_price - item_coupon);
        $("input[name=sc_cp_id]").val("");
        $("input[name=od_coupon]").val(0);
        $("input[name=od_send_coupon]").val(0);
        $("#od_cp_price").text(0);
        $("#sc_cp_price").text(0);
        calculate_order_price();
        if( $("#od_coupon_frm").parent(".od_coupon_wrap").length ){
            $("#od_coupon_frm").parent(".od_coupon_wrap").remove();
        }
        $("#od_coupon_frm").remove();
        $("#od_coupon_btn").text("쿠폰적용").focus();
        $(this).remove();
        $("#sc_coupon_btn").text("쿠폰적용");
        $("#sc_coupon_cancel").remove();
        $("#sc_coupon_frm").remove();
    });

    $("#sc_coupon_btn").click(function() {
        $("#sc_coupon_frm").remove();
        var $this = $(this);
        var price = parseInt($("input[name=od_price]").val());
        var send_cost = parseInt($("input[name=od_send_cost]").val());
        $.post(
            g5_shop_url+"/ordersendcostcoupon.php",
            { price: price, send_cost: send_cost },
            function(data) {
                $this.after(data);
            }
        );
    });

    $(document).on("click", ".sc_cp_apply", function() {
        var $el = $(this).closest("tr");
        var cp_id = $el.find("input[name='s_cp_id[]']").val();
        var price = parseInt($el.find("input[name='s_cp_prc[]']").val());
        var subj = $el.find("input[name='s_cp_subj[]']").val();
        var send_cost = parseInt($("input[name=od_send_cost]").val());
        var od_price = parseInt($("input[name=od_price]").val());

        // 현재 주문금액(주문 쿠폰 적용 후)이 쿠폰 최소 주문금액보다 적으면 적용하지 않는다 (orderformupdate.php 와 같은 기준)
        var cp_min = parseInt($el.find("input[name='s_cp_min[]']").val() || 0);
        if(cp_min > 0 && od_price < cp_min) {
            alert(subj+" 쿠폰은 "+number_format(String(cp_min))+"원 이상 주문할 때 사용할 수 있습니다.\n쿠폰을 다시 선택해 주세요.");
            return false;
        }

        if(parseInt(price) == 0) {
            if(!confirm(subj+"쿠폰의 할인 금액은 "+price+"원입니다.\n쿠폰을 적용하시겠습니까?")) {
                return false;
            }
        }

        $("input[name=sc_cp_id]").val(cp_id);
        $("input[name=od_send_coupon]").val(price);
        $("#sc_cp_price").text(number_format(String(price)));
        calculate_order_price();
        $("#sc_coupon_frm").remove();
        $("#sc_coupon_btn").text("변경").focus();
        if(!$("#sc_coupon_cancel").length)
            $("#sc_coupon_btn").after("<button type=\"button\" id=\"sc_coupon_cancel\" class=\"cp_cancel\">취소</button>");
    });

    $(document).on("click", "#sc_coupon_close", function() {
        $("#sc_coupon_frm").remove();
        $("#sc_coupon_btn").focus();
    });

    $(document).on("click", "#sc_coupon_cancel", function() {
        $("input[name=od_send_coupon]").val(0);
        $("#sc_cp_price").text(0);
        calculate_order_price();
        $("#sc_coupon_frm").remove();
        $("#sc_coupon_btn").text("쿠폰적용").focus();
        $(this).remove();
    });

    $("#od_b_addr2").focus(function() {
        var zip = $("#od_b_zip").val().replace(/[^0-9]/g, "");
        if(zip == "")
            return false;

        var code = String(zip);

        if(zipcode == code)
            return false;

        zipcode = code;
        calculate_sendcost(code);
    });

    // 포인트: 쓸 수 있는 만큼, 정해진 단위로 맞춘다.
    $("#od_temp_point").on("focus", function() {
        if(this.value == "0") this.value = "";
    }).on("input", function() {
        this.value = this.value.replace(/[^0-9]/g, "");
        calculate_order_sum();
    }).on("blur", function() {
        this.value = order_point();
        calculate_order_sum();
    });
    $("#od_point_all").on("click", function() {
        $("#od_temp_point").val($("input[name=max_temp_point]").val());
        calculate_order_sum();
    });

    $("#od_settle_bank").on("click", function() {
        $("#settle_bank").show();
        // 모바일 결제 모듈은 결제등록과 주문하기 단추가 나뉘어 있다.
        $("#show_req_btn").hide();
        $("#show_pay_btn").show();
    });

    $("input[name=od_settle_case]:not(#od_settle_bank):not(#od_settle_point)").on("click", function() {
        $("#settle_bank").hide();
        $("#show_req_btn").show();
        $("#show_pay_btn").hide();
    });

    // 결제수단이 하나뿐이면 골라 둔다.
    var $settle = $("#sod_frm_paysel input");
    if($settle.length == 1) $settle.trigger("click");

    // 받는 분과 주문자
    order_people.init(<?php echo json_encode($order_self, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>);

    // 배송지목록
    $("#order_address").on("click", function() {
        var url = this.href;
        window.open(url, "win_address", "left=100,top=100,width=800,height=600,scrollbars=1");
        return false;
    });
});

function coupon_cancel($el)
{
    var $dup_sell_el = $el.find(".total_price");
    var $dup_price_el = $el.find("input[name^=cp_price]");
    var org_sell_price = $el.find("input[name^=it_price]").val();

    $dup_sell_el.text(number_format(String(org_sell_price)));
    $dup_price_el.val(0);
    $el.find("input[name^=cp_id]").val("");
}

function calculate_total_price()
{
    var $it_prc = $("input[name^=it_price]");
    var $cp_prc = $("input[name^=cp_price]");
    var tot_sell_price = sell_price = tot_cp_price = 0;
    var it_price, cp_price, it_notax;
    var tot_mny = comm_tax_mny = comm_vat_mny = comm_free_mny = tax_mny = vat_mny = 0;
    var send_cost = parseInt($("input[name=od_send_cost]").val());

    $it_prc.each(function(index) {
        it_price = parseInt($(this).val());
        cp_price = parseInt($cp_prc.eq(index).val());
        sell_price += it_price;
        tot_cp_price += cp_price;
    });

    tot_sell_price = sell_price - tot_cp_price + send_cost;

    $("input[name=good_mny]").val(tot_sell_price);
    $("input[name=od_price]").val(sell_price - tot_cp_price);
    $("input[name=item_coupon]").val(tot_cp_price);
    $("input[name=od_coupon]").val(0);
    $("input[name=od_send_coupon]").val(0);
    <?php if($oc_cnt > 0) { ?>
    $("input[name=od_cp_id]").val("");
    $("#od_cp_price").text(0);
    if($("#od_coupon_cancel").length) {
        $("#od_coupon_btn").text("쿠폰적용");
        $("#od_coupon_cancel").remove();
    }
    <?php } ?>
    <?php if($sc_cnt > 0) { ?>
    $("input[name=sc_cp_id]").val("");
    $("#sc_cp_price").text(0);
    if($("#sc_coupon_cancel").length) {
        $("#sc_coupon_btn").text("쿠폰적용");
        $("#sc_coupon_cancel").remove();
    }
    <?php } ?>
    $("input[name=od_temp_point]").val(0);
    // 주문, 배송비 쿠폰 목록은 열 때의 금액 기준이므로 상품 쿠폰이 바뀌면 닫는다
    $("#od_coupon_frm").closest(".od_coupon_wrap").remove();
    $("#od_coupon_frm, #sc_coupon_frm").remove();
    <?php if($temp_point > 0 && $is_member) { ?>
    calculate_temp_point();
    <?php } ?>
    calculate_order_price();
}

function calculate_order_price()
{
    var sell_price = parseInt($("input[name=od_price]").val());
    var send_cost = parseInt($("input[name=od_send_cost]").val());
    var send_cost2 = parseInt($("input[name=od_send_cost2]").val());
    var send_coupon = parseInt($("input[name=od_send_coupon]").val());
    var tot_price = sell_price + send_cost + send_cost2 - send_coupon;

    $("form[name=sm_form] input[name=good_mny], form[name=forderform] input[name=good_mny]").val(tot_price);
    <?php if($temp_point > 0 && $is_member) { ?>
    calculate_temp_point();
    <?php } ?>
    calculate_order_sum();
}

// 실제로 쓰게 될 포인트
function order_point()
{
    var $point = $("input[name=od_temp_point]");
    if(!$point.length) return 0;

    var unit = <?php echo max(1, $point_unit); ?>;
    var point = Math.min(parseInt($point.val()) || 0, parseInt($("input[name=max_temp_point]").val()) || 0);
    return Math.floor(point / unit) * unit;
}

// 오른쪽 결제 금액
function calculate_order_sum()
{
    var won = function(name) { return parseInt($("form[name=forderform] input[name="+name+"]").val()) || 0; };
    var show = function(id, price) { $(id).toggle(price > 0).find("dd span").text(number_format(String(price))); };
    var point = order_point();

    show("#od_sum_coupon", won("item_coupon") + won("od_coupon") + won("od_send_coupon"));
    show("#od_sum_cost2", won("od_send_cost2"));
    show("#od_sum_point", point);
    $("#od_tot_price .print_price").text(number_format(String(won("od_price") + won("od_send_cost") + won("od_send_cost2") - won("od_send_coupon") - point)));
}

function calculate_temp_point()
{
    var sell_price = parseInt($("input[name=od_price]").val());
    var mb_point = parseInt(<?php echo $member['mb_point']; ?>);
    var max_point = parseInt(<?php echo $default['de_settle_max_point']; ?>);
    var point_unit = parseInt(<?php echo $default['de_settle_point_unit']; ?>);
    var temp_point = max_point;

    if(temp_point > sell_price)
        temp_point = sell_price;

    if(temp_point > mb_point)
        temp_point = mb_point;

    temp_point = parseInt(temp_point / point_unit) * point_unit;

    $("#use_max_point").text(number_format(String(temp_point))+"점");
    $("input[name=max_temp_point]").val(temp_point);
    $("input[name=od_temp_point]").val(order_point());
}

function calculate_sendcost(code)
{
    $.post(
        g5_shop_url+"/ordersendcost.php",
        { zipcode: code },
        function(data) {
            $("input[name=od_send_cost2]").val(data);
            zipcode = code;

            calculate_order_price();
        }
    );
}

function calculate_tax()
{
    var $it_prc = $("input[name^=it_price]");
    var $cp_prc = $("input[name^=cp_price]");
    var sell_price = tot_cp_price = 0;
    var it_price, cp_price, it_notax;
    var tot_mny = comm_free_mny = tax_mny = vat_mny = 0;
    var send_cost = parseInt($("input[name=od_send_cost]").val());
    var send_cost2 = parseInt($("input[name=od_send_cost2]").val());
    var od_coupon = parseInt($("input[name=od_coupon]").val());
    var send_coupon = parseInt($("input[name=od_send_coupon]").val());
    var temp_point = 0;

    $it_prc.each(function(index) {
        it_price = parseInt($(this).val());
        cp_price = parseInt($cp_prc.eq(index).val());
        sell_price += it_price;
        tot_cp_price += cp_price;
        it_notax = $("input[name^=it_notax]").eq(index).val();
        if(it_notax == "1") {
            comm_free_mny += (it_price - cp_price);
        } else {
            tot_mny += (it_price - cp_price);
        }
    });

    if($("input[name=od_temp_point]").length)
        temp_point = parseInt($("input[name=od_temp_point]").val()) || 0;

    tot_mny += (send_cost + send_cost2 - od_coupon - send_coupon - temp_point);
    if(tot_mny < 0) {
        comm_free_mny = comm_free_mny + tot_mny;
        tot_mny = 0;
    }

    tax_mny = Math.round(tot_mny / 1.1);
    vat_mny = tot_mny - tax_mny;
    $("input[name=comm_tax_mny]").val(tax_mny);
    $("input[name=comm_vat_mny]").val(vat_mny);
    $("input[name=comm_free_mny]").val(comm_free_mny);
}

<?php if ($default['de_hope_date_use']) { ?>
$(function(){
    $("#od_hope_date").datepicker({ changeMonth: true, changeYear: true, dateFormat: "yy-mm-dd", showButtonPanel: true, yearRange: "c-99:c+99", minDate: "+<?php echo (int)$default['de_hope_date_after']; ?>d;", maxDate: "+<?php echo (int)$default['de_hope_date_after'] + 6; ?>d;" });
});
<?php } ?>
</script>
