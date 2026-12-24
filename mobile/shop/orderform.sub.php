<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
include_once(G5_LIB_PATH.'/shop_order_access.lib.php');

// 화면은 theme/테마명/shop/orderform.php 한 벌을 PC와 모바일이 함께 쓰고,
// 이 파일은 모바일 결제 모듈이 주문서에 넣는 부분만 담당한다.
// 결제 모듈의 출력을 자리별로 $order_pay 에 담아 두면 화면이 정해진 곳에 출력한다.
//   before  : 주문서 폼 앞 (결제 모듈 설정, 별도 폼)
//   fields  : 주문서 폼 안의 숨은 입력값
//   buttons : 주문 단추
//   after   : 주문서 폼 뒤 (결제창 호출 스크립트)
$order_pay = array('fields' => '');

ob_start();

require_once(G5_MSHOP_PATH.'/settle_'.$default['de_pg_service'].'.inc.php');

if( empty($inicis_pro_use) && is_inicis_simple_pay() ){   //이니시스 삼성페이 또는 Lpay 사용시
    require_once(G5_MSHOP_PATH.'/samsungpay/incSamsungpayCommon.php');
}

if(function_exists('is_use_easypay') && is_use_easypay('global_nhnkcp')){  // 타 PG 사용시 NHN KCP 네이버페이 사용이 설정되어 있다면
    require_once(G5_MSHOP_PATH.'/kcp/global_m_nhn_kcp.php');
}

$tablet_size = "1.0"; // 화면 사이즈 조정 - 기기화면에 맞게 수정(갤럭시탭,아이패드 - 1.85, 스마트폰 - 1.0)

// 개인결제번호제거
set_session('ss_personalpay_id', '');
set_session('ss_personalpay_hash', '');
?>

<div id="sod_approval_frm">
<?php
// 결제대행사별 코드 include (결제등록 필드)
require_once(G5_MSHOP_PATH.'/'.$default['de_pg_service'].'/orderform.1.php');

if( empty($inicis_pro_use) && is_inicis_simple_pay() ){   //이니시스 삼성페이 또는 lpay 사용시
    require_once(G5_MSHOP_PATH.'/samsungpay/orderform.1.php');
}

if(function_exists('is_use_easypay') && is_use_easypay('global_nhnkcp')){  // 타 PG 사용시 NHN KCP 네이버페이 사용이 설정되어 있다면
    require_once(G5_MSHOP_PATH.'/kcp/easypay_form.1.php');
}
?>
</div>

<?php
$order_pay['before'] = ob_get_clean();

ob_start();

// 결제대행사별 코드 include (결제대행사 정보 필드 및 주분버튼)
require_once(G5_MSHOP_PATH.'/'.$default['de_pg_service'].'/orderform.2.php');

if( empty($inicis_pro_use) && is_inicis_simple_pay() ){   //삼성페이 또는 L.pay 사용시
    require_once(G5_MSHOP_PATH.'/samsungpay/orderform.2.php');
}

if(function_exists('is_use_easypay') && is_use_easypay('global_nhnkcp')){  // 타 PG 사용시 NHN KCP 네이버페이 사용이 설정되어 있다면
    require_once(G5_MSHOP_PATH.'/kcp/easypay_form.2.php');
}
?>

<div id="show_progress" style="display:none;">
    <img src="<?php echo G5_MOBILE_URL; ?>/shop/img/loading.gif" alt="">
    <span>주문완료 중입니다. 잠시만 기다려 주십시오.</span>
</div>

<?php
$order_pay['buttons'] = ob_get_clean();

ob_start();

if ($default['de_escrow_use']) {
    // 결제대행사별 코드 include (에스크로 안내)
    require_once(G5_MSHOP_PATH.'/'.$default['de_pg_service'].'/orderform.3.php');

    if( empty($inicis_pro_use) && is_inicis_simple_pay() ){   //삼성페이 사용시
        require_once(G5_MSHOP_PATH.'/samsungpay/orderform.3.php');
    }
}

if( empty($inicis_pro_use) && is_inicis_simple_pay() ){   //삼성페이 사용시
    require_once(G5_MSHOP_PATH.'/samsungpay/order.script.php');
}

if(function_exists('is_use_easypay') && is_use_easypay('global_nhnkcp')){  // 타 PG 사용시 NHN KCP 네이버페이 사용이 설정되어 있다면
    require_once(G5_MSHOP_PATH.'/kcp/m_order.script.php');
}
?>
<script>
/* 결제방법에 따른 처리 후 결제등록요청 실행 */
var settle_method = "";
var temp_point = 0;

function pay_approval()
{
    // 무통장 아닌 가상계좌, 계좌이체, 휴대폰, 신용카드, 기타 등등 을 처리한다.
    // 재고체크
    var stock_msg = order_stock_check();
    if(stock_msg != "") {
        alert(stock_msg);
        return false;
    }

    var f = document.sm_form;
    var pf = document.forderform;

    // 필드체크
    if(!orderfield_check(pf))
        return false;

    // 금액체크
    if(!payment_check(pf))
        return false;

    // pg 결제 금액에서 포인트 금액 차감
    if(settle_method != "무통장") {
        var od_price = parseInt(pf.od_price.value);
        var send_cost = parseInt(pf.od_send_cost.value);
        var send_cost2 = parseInt(pf.od_send_cost2.value);
        var send_coupon = parseInt(pf.od_send_coupon.value);
        f.good_mny.value = od_price + send_cost + send_cost2 - send_coupon - temp_point;
        if(pf.good_mny) {
            pf.good_mny.value = f.good_mny.value;
        }
    }
    

    var form_order_method = '';

    if( (settle_method == "삼성페이" || settle_method == "lpay" || settle_method == "inicis_kakaopay") && <?php echo !empty($inicis_pro_use) ? 'false' : 'true'; ?> ){
        form_order_method = 'samsungpay';
    } else if(settle_method == "간편결제") {
        if(jQuery("input[name='od_settle_case']:checked" ).attr("data-pay") === "naverpay"){
            form_order_method = 'nhnkcp_naverpay';
        }
    }

    if( jQuery(pf).triggerHandler("form_sumbit_order_"+form_order_method) !== false ) {
        <?php if($default['de_pg_service'] == 'kcp') { ?>
        f.buyr_name.value = pf.od_name.value;
        f.buyr_mail.value = pf.od_email.value;
        f.buyr_tel1.value = pf.od_tel.value;
        f.buyr_tel2.value = pf.od_hp.value;
        f.rcvr_name.value = pf.od_b_name.value;
        f.rcvr_tel1.value = pf.od_b_tel.value;
        f.rcvr_tel2.value = pf.od_b_hp.value;
        f.rcvr_mail.value = pf.od_email.value;
        f.rcvr_zipx.value = pf.od_b_zip.value;
        f.rcvr_add1.value = pf.od_b_addr1.value;
        f.rcvr_add2.value = pf.od_b_addr2.value;
        f.settle_method.value = settle_method;

        if(typeof f.payco_direct !== "undefined") f.payco_direct.value = "";
        if(typeof f.naverpay_direct !== "undefined") f.naverpay_direct.value = "A";
        if(typeof f.kakaopay_direct !== "undefined") f.kakaopay_direct.value = "A";
        if(typeof f.applepay_direct !== "undefined") f.applepay_direct.value = "A";
        if(typeof f.ActionResult !== "undefined") f.ActionResult.value = "";
        if(typeof f.pay_method !== "undefined") f.pay_method.value = "";

        if(settle_method == "간편결제"){
            var nhnkcp_easy_pay = jQuery("input[name='od_settle_case']:checked").attr("data-pay");

            if(nhnkcp_easy_pay === "naverpay"){
                if(typeof f.naverpay_direct !== "undefined"){
                    f.naverpay_direct.value = "Y";
                }
                
                var is_money = jQuery("input[name='od_settle_case']:checked").attr("data-money");
                
                if (is_money) {     // 머니/포인트 결제
                    jQuery(f).find("input[name='naverpay_point_direct']").val("Y");
                } else {    // 카드 결제
                    jQuery(f).find("input[name='naverpay_point_direct']").val("");
                }

            } else if(nhnkcp_easy_pay === "kakaopay"){
                if(typeof f.kakaopay_direct !== "undefined") f.kakaopay_direct.value = "Y";
            } else if(nhnkcp_easy_pay === "applepay"){
                if(typeof f.applepay_direct !== "undefined") f.applepay_direct.value = "Y";
            } else {
                if(typeof f.payco_direct !== "undefined") f.payco_direct.value = "Y";
            }

            if(typeof f.ActionResult !== "undefined") f.ActionResult.value = "CARD";    // 대소문자 구분
            if(typeof f.pay_method !== "undefined") f.pay_method.value = "card";        // 대소문자 구분

            //if(nhnkcp_easy_pay === "applepay"){
            //    if(typeof f.ActionResult !== "undefined") f.ActionResult.value = "card";
            //    if(typeof f.pay_method !== "undefined") f.pay_method.value = "CARD";
            //}
        }

        <?php } else if($default['de_pg_service'] == 'lg') { ?>
        var pay_method = "";
        var easy_pay = "";
        switch(settle_method) {
            case "계좌이체":
                pay_method = "SC0030";
                break;
            case "가상계좌":
                pay_method = "SC0040";
                break;
            case "휴대폰":
                pay_method = "SC0060";
                break;
            case "신용카드":
                pay_method = "SC0010";
                break;
            case "간편결제":
                easy_pay = "PAYNOW";
                break;
        }
        f.LGD_CUSTOM_FIRSTPAY.value = pay_method;
        f.LGD_BUYER.value = pf.od_name.value;
        f.LGD_BUYEREMAIL.value = pf.od_email.value;
        f.LGD_BUYERPHONE.value = pf.od_hp.value;
        f.LGD_AMOUNT.value = f.good_mny.value;
        f.LGD_EASYPAY_ONLY.value = easy_pay;
        <?php if($default['de_tax_flag_use']) { ?>
        f.LGD_TAXFREEAMOUNT.value = pf.comm_free_mny.value;
        <?php } ?>
        <?php } else if($default['de_pg_service'] == 'toss') { ?>
        var pay_method = "";
        switch(settle_method) {
            case "계좌이체":
                pay_method = "TRANSFER";
                break;
            case "가상계좌":
                pay_method = "VIRTUAL_ACCOUNT";
                break;
            case "휴대폰":
                pay_method = "MOBILE_PHONE";
                break;
            case "신용카드":
                pay_method = "CARD";
                break;
            case "간편결제":
                pay_method = "CARD";
                break;
        }
        f.method.value = pay_method;
        f.orderId.value = "<?php echo $od_id; ?>";
        f.orderName.value = <?php echo json_encode($goods, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;

        f.customerName.value = pf.od_name.value;
        f.customerEmail.value = pf.od_email.value;
        f.customerMobilePhone.value = pf.od_hp.value.replace(/[^0-9]/g, '');
        if (f.customerMobilePhone.value == '') {
            f.customerMobilePhone.value = pf.od_tel.value.replace(/[^0-9]/g, '');
        }

        f.cardUseCardPoint.value = false;
        f.cardUseAppCardOnly.value = false;

        <?php if($default['de_escrow_use']) { ?>
        f.cardUseEscrow.value = 'true';
        f.escrowProducts.value = JSON.stringify(<?php echo json_encode($escrow_products); ?>);
        <?php } ?>
        
        f.cardflowMode.value = 'DEFAULT';
        f.cardeasyPay.value = '';
        if(settle_method == "간편결제") {
            var provider = $("input[name=od_settle_case]:checked").attr("data-pay");
            var providers = <?php echo json_encode(shop_order_toss_providers()); ?>;
            if (providers.indexOf(provider) === -1) {
                alert('간편결제 수단을 다시 선택해 주세요.');
                return false;
            }
            f.cardflowMode.value = 'DIRECT';
            f.cardeasyPay.value = provider;
        }

        f.amountCurrency.value = 'KRW';
        f.amountValue.value = f.good_mny.value;
        if (pf && pf.amountValue) {
            pf.amountValue.value = f.good_mny.value;
        }
        
        <?php if($default['de_tax_flag_use']) { ?>
        f.taxFreeAmount.value = pf.comm_free_mny.value;
        <?php } ?>
        f.windowTarget.value = 'self';

        <?php } else if($default['de_pg_service'] == 'inicis') { ?>
        <?php if (empty($inicis_pro_use)) { ?>
        var paymethod = "";
        var width = 330;
        var height = 480;
        var xpos = (screen.width - width) / 2;
        var ypos = (screen.width - height) / 2;
        var position = "top=" + ypos + ",left=" + xpos;
        var features = position + ", width=320, height=440";
        var p_reserved = f.DEF_RESERVED.value;
        f.P_RESERVED.value = p_reserved;
        f.P_SKIP_TERMS.value = "";
        switch(settle_method) {
            case "계좌이체":
                paymethod = "bank";
                break;
            case "가상계좌":
                paymethod = "vbank";
                break;
            case "휴대폰":
                paymethod = "mobile";
                break;
            case "신용카드":
                paymethod = "wcard";
                f.P_RESERVED.value = f.P_RESERVED.value.replace("&useescrow=Y", "");
                break;
            case "간편결제":
                paymethod = "wcard";
                f.P_RESERVED.value = p_reserved+"&d_kpay=Y&d_kpay_app=Y";
                break;
            case "삼성페이":
                paymethod = "wcard";
                f.P_RESERVED.value = f.P_RESERVED.value.replace("&useescrow=Y", "")+"&d_samsungpay=Y";
                //f.DEF_RESERVED.value = f.DEF_RESERVED.value.replace("&useescrow=Y", "");
                f.P_SKIP_TERMS.value = "Y"; //약관을 skip 해야 제대로 실행됨
                break;
            case "lpay":
                paymethod = "wcard";
                f.P_RESERVED.value = f.P_RESERVED.value.replace("&useescrow=Y", "")+"&d_lpay=Y";
                //f.DEF_RESERVED.value = f.DEF_RESERVED.value.replace("&useescrow=Y", "");
                f.P_SKIP_TERMS.value = "Y"; //약관을 skip 해야 제대로 실행됨
                break;
            case "inicis_kakaopay":
                paymethod = "wcard";
                f.P_RESERVED.value = f.P_RESERVED.value.replace("&useescrow=Y", "")+"&d_kakaopay=Y";
                //f.DEF_RESERVED.value = f.DEF_RESERVED.value.replace("&useescrow=Y", "");
                f.P_SKIP_TERMS.value = "Y"; //약관을 skip 해야 제대로 실행됨
                break;
        }
        f.P_AMT.value = f.good_mny.value;
        f.P_UNAME.value = pf.od_name.value;
        f.P_MOBILE.value = pf.od_hp.value;
        f.P_EMAIL.value = pf.od_email.value;
        <?php if($default['de_tax_flag_use']) { ?>
        f.P_TAX.value = pf.comm_vat_mny.value;
        f.P_TAXFREE = pf.comm_free_mny.value;
        <?php } ?>
        f.P_RETURN_URL.value = "<?php echo $return_url.$od_id; ?>";
        f.action = "https://mobile.inicis.com/smart/" + paymethod + "/";
        <?php } ?>
        <?php } else if($default['de_pg_service'] == 'nicepay') { ?>

        f.Amt.value       = f.good_mny.value;
        f.BuyerName.value   = pf.od_name.value;
        f.BuyerEmail.value  = pf.od_email.value;
        f.BuyerTel.value    = pf.od_hp.value ? pf.od_hp.value : pf.od_tel.value;

        f.DirectShowOpt.value = "";     // 간편결제 요청 값 초기화
        f.DirectEasyPay.value = "";     // 간편결제 요청 값 초기화
        f.NicepayReserved.value = "";   // 간편결제 요청 값 초기화
        f.EasyPayMethod.value = "";   // 간편결제 요청 값 초기화

            <?php if ($default['de_escrow_use']) {  // 간편결제시 에스크로값이 0이 되므로 기본설정값을 지정 ?>
            f.TransType.value = "1";
            <?php } ?>

        switch(settle_method) {
            case "계좌이체":
                paymethod = "BANK";
                break;
            case "가상계좌":
                paymethod = "VBANK";
                break;
            case "휴대폰":
                paymethod = "CELLPHONE";
                break;
            case "신용카드":
                paymethod = "CARD";
                break;
            case "간편결제":
                paymethod = "CARD";
                f.DirectShowOpt.value = "CARD";
                f.TransType.value = "0";    // 간편결제의 경우 에스크로를 사용할수 없다.

                var nicepay_easy_pay = jQuery("input[name='od_settle_case']:checked" ).attr("data-pay");

                if(nicepay_easy_pay === "nice_naverpay"){
                    if(typeof f.DirectEasyPay !== "undefined") f.DirectEasyPay.value = "E020";
                    
                    <?php 
                        // * 카드 선택 시 전액 카드로 결제, 포인트 선택 시 전액 포인트로 결제.
                        // (카드와 포인트를 같이 사용하는 복합결제 형태의 결제는 불가함.)
                        // - 카드: EasyPayMethod=”E020=CARD”, 포인트: EasyPayMethod=”E020=POINT”
                    ?>
                    
                    if(typeof f.EasyPayMethod !== "undefined") f.EasyPayMethod.value = "E020=CARD";

                } else if(nicepay_easy_pay === "nice_kakaopay"){
                    if(typeof f.NicepayReserved !== "undefined") f.NicepayReserved.value = "DirectKakao=Y";
                } else if(nicepay_easy_pay === "nice_samsungpay"){
                    if(typeof f.DirectEasyPay !== "undefined") f.DirectEasyPay.value = "E021";
                } else if(nicepay_easy_pay === "nice_applepay"){
                    if(typeof f.DirectEasyPay !== "undefined") f.DirectEasyPay.value = "E022";
                } else if(nicepay_easy_pay === "nice_paycopay"){
                    if(typeof f.NicepayReserved !== "undefined") f.NicepayReserved.value = "DirectPayco=Y";
                } else if(nicepay_easy_pay === "nice_skpay"){
                    if(typeof f.NicepayReserved !== "undefined") f.NicepayReserved.value = "DirectPay11=Y";
                } else if(nicepay_easy_pay === "nice_ssgpay"){
                    if(typeof f.DirectEasyPay !== "undefined") f.DirectEasyPay.value = "E007";
                } else if(nicepay_easy_pay === "nice_lpay"){
                    if(typeof f.DirectEasyPay !== "undefined") f.DirectEasyPay.value = "E018";
                }

                break;
            default:
                paymethod = "무통장";
                break;
        }
        
        f.PayMethod.value = paymethod;

        <?php if($default['de_tax_flag_use']) { ?>
        f.SupplyAmt.value = pf.comm_tax_mny.value;
        f.GoodsVat.value = pf.comm_vat_mny.value;
        f.TaxFreeAmt.value = pf.comm_free_mny.value;
        <?php } ?>

        <?php } ?>

        // 주문 정보 임시저장
        <?php if ($default['de_pg_service'] == 'toss') { ?>
            // 복귀 페이지에서 요청값으로 덮어쓰지 않도록 PG 필드를 임시 저장 전에 동기화한다.
            $(f).serializeArray().forEach(function(field) {
                if (pf.elements[field.name]) pf.elements[field.name].value = field.value;
            });
            <?php } ?>
            var order_data = $(pf).serialize();
        var save_result = "결제 요청을 저장하지 못했습니다.";
        $.ajax({
            type: "POST",
            data: order_data,
            url: g5_url+"/shop/ajax.orderdatasave.php",
            cache: false,
            async: false,
            success: function(data, textStatus, xhr) {
                save_result = data || g5_order_state_accept(xhr);
            }
        });

        if(save_result) {
            alert(save_result);
            return false;
        }

        <?php if ($default['de_pg_service'] == 'inicis' && !empty($inicis_pro_use)) { ?>
        return inicis_pro_pay("<?php echo $od_id; ?>", "MOBILE");
        <?php } else if ($default['de_pg_service'] == 'inicis') { ?>
        if (!inicis_mobile_signature(f)) return false;
        <?php } ?>

        <?php if ($default['de_pg_service'] == 'nicepay') { ?>
        if (! nicepay_create_signdata(f)) {
            return false;
        }

        nicepayStart(f);
        return false;
        <?php } ?>

        f.submit();
    }

    return false;
}

function forderform_check()
{
    // 무통장만 여기에처 처리한다.
    // 재고체크
    var stock_msg = order_stock_check();
    if(stock_msg != "") {
        alert(stock_msg);
        return false;
    }

    var f = document.forderform;

    // 필드체크
    if(!orderfield_check(f))
        return false;

    // 금액체크
    if(!payment_check(f))
        return false;

    if(settle_method != "무통장" && f.res_cd.value != "0000") {
        alert("결제등록요청 후 주문해 주십시오.");
        return false;
    }

    document.getElementById("display_pay_button").style.display = "none";
    document.getElementById("show_progress").style.display = "block";

    setTimeout(function() {
        f.submit();
    }, 300);
}

// 주문폼 필드체크
function orderfield_check(f)
{
    errmsg = "";
    errfld = "";
    var deffld = "";

    check_field(f.od_name, "주문하시는 분 이름을 입력하십시오.");
    if (typeof(f.od_pwd) != 'undefined')
    {
        clear_field(f.od_pwd);
        if( (f.od_pwd.value.length<3) || (f.od_pwd.value.search(/([^A-Za-z0-9]+)/)!=-1) )
            error_field(f.od_pwd, "회원이 아니신 경우 주문서 조회시 필요한 비밀번호를 3자리 이상 입력해 주십시오.");
    }
    check_field(f.od_tel, "주문하시는 분 전화번호를 입력하십시오.");
    check_field(f.od_addr1, "주소검색을 이용하여 주문하시는 분 주소를 입력하십시오.");
    //check_field(f.od_addr2, " 주문하시는 분의 상세주소를 입력하십시오.");
    check_field(f.od_zip, "");

    clear_field(f.od_email);
    if(f.od_email.value=='' || f.od_email.value.search(/(\S+)@(\S+)\.(\S+)/) == -1)
        error_field(f.od_email, "E-mail을 바르게 입력해 주십시오.");

    if (typeof(f.od_hope_date) != "undefined")
    {
        clear_field(f.od_hope_date);
        if (!f.od_hope_date.value)
            error_field(f.od_hope_date, "희망배송일을 선택하여 주십시오.");
    }

    check_field(f.od_b_name, "받으시는 분 이름을 입력하십시오.");
    check_field(f.od_b_tel, "받으시는 분 전화번호를 입력하십시오.");
    check_field(f.od_b_addr1, "주소검색을 이용하여 받으시는 분 주소를 입력하십시오.");
    //check_field(f.od_b_addr2, "받으시는 분의 상세주소를 입력하십시오.");
    check_field(f.od_b_zip, "");

    var od_settle_bank = document.getElementById("od_settle_bank");
    if (od_settle_bank) {
        if (od_settle_bank.checked) {
            check_field(f.od_bank_account, "계좌번호를 선택하세요.");
            check_field(f.od_deposit_name, "입금자명을 입력하세요.");
        }
    }

    // 배송비를 받지 않거나 더 받는 경우 아래식에 + 또는 - 로 대입
    f.od_send_cost.value = parseInt(f.od_send_cost.value);

    if (errmsg)
    {
        alert(errmsg);
        errfld.focus();
        return false;
    }

    var settle_case = document.getElementsByName("od_settle_case");
    var settle_check = false;
    for (i=0; i<settle_case.length; i++)
    {
        if (settle_case[i].checked)
        {
            settle_check = true;
            settle_method = settle_case[i].value;
            break;
        }
    }
    if (!settle_check)
    {
        alert("결제방식을 선택하십시오.");
        return false;
    }

    return true;
}

// 결제체크
function payment_check(f)
{
    var max_point = 0;
    var od_price = parseInt(f.od_price.value);
    var send_cost = parseInt(f.od_send_cost.value);
    var send_cost2 = parseInt(f.od_send_cost2.value);
    var send_coupon = parseInt(f.od_send_coupon.value);
    temp_point = 0;

    if (typeof(f.max_temp_point) != "undefined")
        var max_point  = parseInt(f.max_temp_point.value);

    if (typeof(f.od_temp_point) != "undefined") {
        if (f.od_temp_point.value)
        {
            var point_unit = parseInt(<?php echo $default['de_settle_point_unit']; ?>);
            temp_point = parseInt(f.od_temp_point.value) || 0;

            if (temp_point < 0) {
                alert("포인트를 0 이상 입력하세요.");
                f.od_temp_point.select();
                return false;
            }

            if (temp_point > od_price) {
                alert("상품 주문금액(배송비 제외) 보다 많이 포인트결제할 수 없습니다.");
                f.od_temp_point.select();
                return false;
            }

            if (temp_point > <?php echo (int)$member['mb_point']; ?>) {
                alert("회원님의 포인트보다 많이 결제할 수 없습니다.");
                f.od_temp_point.select();
                return false;
            }

            if (temp_point > max_point) {
                alert(max_point + "점 이상 결제할 수 없습니다.");
                f.od_temp_point.select();
                return false;
            }

            if (parseInt(parseInt(temp_point / point_unit) * point_unit) != temp_point) {
                alert("포인트를 "+String(point_unit)+"점 단위로 입력하세요.");
                f.od_temp_point.select();
                return false;
            }
        }
    }

    var tot_price = od_price + send_cost + send_cost2 - send_coupon - temp_point;

    if (document.getElementById("od_settle_iche")) {
        if (document.getElementById("od_settle_iche").checked) {
            if (tot_price < 150) {
                alert("계좌이체는 150원 이상 결제가 가능합니다.");
                return false;
            }
        }
    }

    if (document.getElementById("od_settle_card")) {
        if (document.getElementById("od_settle_card").checked) {
            if (tot_price < 1000) {
                alert("신용카드는 1000원 이상 결제가 가능합니다.");
                return false;
            }
        }
    }

    if (document.getElementById("od_settle_hp")) {
        if (document.getElementById("od_settle_hp").checked) {
            if (tot_price < 350) {
                alert("휴대폰은 350원 이상 결제가 가능합니다.");
                return false;
            }
        }
    }

    <?php if($default['de_tax_flag_use']) { ?>
    calculate_tax();
    <?php } ?>

    return true;
}
</script>
<?php
$order_pay['after'] = ob_get_clean();
