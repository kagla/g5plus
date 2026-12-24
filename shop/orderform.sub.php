<?php
include_once(G5_LIB_PATH.'/kcp_rest.lib.php');
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
include_once(G5_LIB_PATH.'/shop_order_access.lib.php');

// 화면은 theme/테마명/shop/orderform.php 한 벌을 PC와 모바일이 함께 쓰고,
// 이 파일은 PC 결제 모듈이 주문서에 넣는 부분만 담당한다.
// 결제 모듈의 출력을 자리별로 $order_pay 에 담아 두면 화면이 정해진 곳에 출력한다.
//   before  : 주문서 폼 앞 (결제 모듈 설정, 별도 폼)
//   fields  : 주문서 폼 안의 숨은 입력값
//   buttons : 주문 단추
//   after   : 주문서 폼 뒤 (결제창 호출 스크립트)
$order_pay = array();

ob_start();

require_once(G5_SHOP_PATH.'/settle_'.$default['de_pg_service'].'.inc.php');

if( empty($inicis_pro_use) && ($default['de_inicis_lpay_use'] || $default['de_inicis_kakaopay_use']) ){   //이니시스 Lpay 또는 이니시스 카카오페이 사용시
    require_once(G5_SHOP_PATH.'/inicis/lpay_common.php');
}

if(function_exists('is_use_easypay') && is_use_easypay('global_nhnkcp')){  // 타 PG 사용시 NHN KCP 네이버페이 사용이 설정되어 있다면
    require_once(G5_SHOP_PATH.'/kcp/global_nhn_kcp.php');
}

// 결제대행사별 코드 include (스크립트 등)
require_once(G5_SHOP_PATH.'/'.$default['de_pg_service'].'/orderform.1.php');

if( empty($inicis_pro_use) && ($default['de_inicis_lpay_use'] || $default['de_inicis_kakaopay_use']) ){   //이니시스 L.pay 사용시
    require_once(G5_SHOP_PATH.'/inicis/lpay_form.1.php');
}

if(function_exists('is_use_easypay') && is_use_easypay('global_nhnkcp')){  // 타 PG 사용시 NHN KCP 네이버페이 사용이 설정되어 있다면
    require_once(G5_SHOP_PATH.'/kcp/global_nhn_kcp_form.1.php');
}

$order_pay['before'] = ob_get_clean();

ob_start();

// 결제대행사별 코드 include (결제대행사 정보 필드)
require_once(G5_SHOP_PATH.'/'.$default['de_pg_service'].'/orderform.2.php');

$order_pay['fields'] = ob_get_clean();

ob_start();

// 결제대행사별 코드 include (주문버튼)
require_once(G5_SHOP_PATH.'/'.$default['de_pg_service'].'/orderform.3.php');

if ($default['de_escrow_use']) {
    // 결제대행사별 코드 include (에스크로 안내)
    require_once(G5_SHOP_PATH.'/'.$default['de_pg_service'].'/orderform.4.php');
}

$order_pay['buttons'] = ob_get_clean();

ob_start();

if( empty($inicis_pro_use) && ($default['de_inicis_lpay_use'] || $default['de_inicis_kakaopay_use']) ){   //이니시스 L.pay 또는 이니시스 카카오페이 사용시
    require_once(G5_SHOP_PATH.'/inicis/lpay_order.script.php');
}
if(function_exists('is_use_easypay') && is_use_easypay('global_nhnkcp')){  // 타 PG 사용시 NHN KCP 네이버페이 사용이 설정되어 있다면
    require_once(G5_SHOP_PATH.'/kcp/global_nhn_kcp_order.script.php');
}
?>
<script>
var form_action_url = "<?php echo $order_action_url; ?>";

function forderform_check(f)
{
    // 재고체크
    var stock_msg = order_stock_check();
    if(stock_msg != "") {
        alert(stock_msg);
        return false;
    }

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
    var settle_method = "";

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

    var od_price = parseInt(f.od_price.value);
    var send_cost = parseInt(f.od_send_cost.value);
    var send_cost2 = parseInt(f.od_send_cost2.value);
    var send_coupon = parseInt(f.od_send_coupon.value);

    var max_point = 0;
    if (typeof(f.max_temp_point) != "undefined")
        max_point  = parseInt(f.max_temp_point.value);

    var temp_point = 0;
    if (typeof(f.od_temp_point) != "undefined") {
        var point_unit = parseInt(<?php echo $default['de_settle_point_unit']; ?>);
        temp_point = parseInt(f.od_temp_point.value) || 0;

        if (f.od_temp_point.value)
        {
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

        // pg 결제 금액에서 포인트 금액 차감
        if(settle_method != "무통장") {
            f.good_mny.value = od_price + send_cost + send_cost2 - send_coupon - temp_point;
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

    <?php if($default['de_pg_service'] == 'inicis') { ?>
    if( f.action != form_action_url ){
        f.action = form_action_url;
        f.removeAttribute("target");
        f.removeAttribute("accept-charset");
    }
    <?php } ?>


    var form_order_method = '';

    if( (settle_method == "lpay" || settle_method == "inicis_kakaopay") && <?php echo !empty($inicis_pro_use) ? 'false' : 'true'; ?> ){      //이니시스 L.pay 또는 이니시스 카카오페이 이면 ( 이니시스의 삼성페이는 모바일에서만 단독실행 가능함 )
        form_order_method = 'samsungpay';
    } else if(settle_method == "간편결제") {
        if(jQuery("input[name='od_settle_case']:checked" ).attr("data-pay") === "naverpay"){
            form_order_method = 'nhnkcp_naverpay';
        }
    }

    if( jQuery(f).triggerHandler("form_sumbit_order_"+form_order_method) !== false ) {
        
        // pay_method 설정
        <?php if($default['de_pg_service'] == 'kcp') { ?>
        f.site_cd.value = f.def_site_cd.value;
        if(typeof f.payco_direct !== "undefined") f.payco_direct.value = "";
        if(typeof f.naverpay_direct !== "undefined") f.naverpay_direct.value = "A";
        if(typeof f.kakaopay_direct !== "undefined") f.kakaopay_direct.value = "A";
        switch(settle_method)
        {
            case "계좌이체":
                f.pay_method.value   = "010000000000";
                break;
            case "가상계좌":
                f.pay_method.value   = "001000000000";
                break;
            case "휴대폰":
                f.pay_method.value   = "000010000000";
                break;
            case "신용카드":
                f.pay_method.value   = "100000000000";
                break;
            case "간편결제":
                f.pay_method.value   = "100000000000";
                
                var nhnkcp_easy_pay = jQuery("input[name='od_settle_case']:checked").attr("data-pay");
                
                if(nhnkcp_easy_pay === "naverpay"){
                    if(typeof f.naverpay_direct !== "undefined") f.naverpay_direct.value = "Y";
                    
                    var is_money = jQuery("input[name='od_settle_case']:checked").attr("data-money");
                    
                    if (is_money) {     // 머니/포인트 결제
                        jQuery(f).find("input[name='naverpay_point_direct']").val("Y");
                    } else {    // 카드 결제
                        jQuery(f).find("input[name='naverpay_point_direct']").val("");
                    }
                    
                } else if(nhnkcp_easy_pay === "kakaopay"){
                    if(typeof f.kakaopay_direct !== "undefined") f.kakaopay_direct.value = "Y";
                } else {
                    if(typeof f.payco_direct !== "undefined") f.payco_direct.value = "Y";
                    <?php if($default['de_card_test'] && !(kcp_rest_enabled())) { ?>
                    f.site_cd.value      = "S6729";
                    <?php } ?>
                }

                break;
            default:
                f.pay_method.value   = "무통장";
                break;
        }
        <?php } else if($default['de_pg_service'] == 'lg') { ?>
        f.LGD_EASYPAY_ONLY.value = "";
        if(typeof f.LGD_CUSTOM_USABLEPAY === "undefined") {
            var input = document.createElement("input");
            input.setAttribute("type", "hidden");
            input.setAttribute("name", "LGD_CUSTOM_USABLEPAY");
            input.setAttribute("value", "");
            f.LGD_EASYPAY_ONLY.parentNode.insertBefore(input, f.LGD_EASYPAY_ONLY);
        }

        switch(settle_method)
        {
            case "계좌이체":
                f.LGD_CUSTOM_FIRSTPAY.value = "SC0030";
                f.LGD_CUSTOM_USABLEPAY.value = "SC0030";
                break;
            case "가상계좌":
                f.LGD_CUSTOM_FIRSTPAY.value = "SC0040";
                f.LGD_CUSTOM_USABLEPAY.value = "SC0040";
                break;
            case "휴대폰":
                f.LGD_CUSTOM_FIRSTPAY.value = "SC0060";
                f.LGD_CUSTOM_USABLEPAY.value = "SC0060";
                break;
            case "신용카드":
                f.LGD_CUSTOM_FIRSTPAY.value = "SC0010";
                f.LGD_CUSTOM_USABLEPAY.value = "SC0010";
                break;
            case "간편결제":
                var elm = f.LGD_CUSTOM_USABLEPAY;
                if(elm.parentNode)
                    elm.parentNode.removeChild(elm);
                f.LGD_EASYPAY_ONLY.value = "PAYNOW";
                break;
            default:
                f.LGD_CUSTOM_FIRSTPAY.value = "무통장";
                break;
        }
        <?php } else if($default['de_pg_service'] == 'toss') { ?>
            switch(settle_method)
            {
                case "계좌이체":
                    f.method.value = "TRANSFER";
                    break;
                case "가상계좌":
                    f.method.value = "VIRTUAL_ACCOUNT";
                    break;
                case "휴대폰":
                    f.method.value = "MOBILE_PHONE";
                    break;
                case "신용카드":
                    f.method.value = "CARD";
                    break;
                case "간편결제":
                    f.method.value = "CARD";
                    break;
                default:
                    f.method.value = "무통장";
                    break;
            }
        <?php } else if($default['de_pg_service'] == 'inicis') { ?>
        f.acceptmethod.value = f.acceptmethod.value.replace(/:cardonly/g, '');
        switch(settle_method)
        {
            case "계좌이체":
                f.gopaymethod.value = "DirectBank";
                break;
            case "가상계좌":
                f.gopaymethod.value = "VBank";
                break;
            case "휴대폰":
                f.gopaymethod.value = "HPP";
                break;
            case "신용카드":
                f.gopaymethod.value = "Card";
                f.acceptmethod.value = f.acceptmethod.value.replace(":useescrow", "");
                break;
            case "삼성페이":
                f.gopaymethod.value = "Card";
                f.acceptmethod.value = f.acceptmethod.value.replace(":useescrow", "");
                break;
            case "간편결제":
                f.gopaymethod.value = "Kpay";
                break;
            case "lpay":
                f.gopaymethod.value = "onlylpay";
                f.acceptmethod.value = f.acceptmethod.value+":cardonly";
                break;
            case "inicis_kakaopay":
                f.gopaymethod.value = "onlykakaopay";
                f.acceptmethod.value = f.acceptmethod.value+":cardonly";
                break;
            default:
                f.gopaymethod.value = "무통장";
                break;
        }
        <?php } else if($default['de_pg_service'] == 'nicepay') { ?>
        f.DirectShowOpt.value = "";     // 간편결제 요청 값 초기화
        f.DirectEasyPay.value = "";     // 간편결제 요청 값 초기화
        f.NicepayReserved.value = "";   // 간편결제 요청 값 초기화
        f.EasyPayMethod.value = "";   // 간편결제 요청 값 초기화

            <?php if ($default['de_escrow_use']) {  // 간편결제시 에스크로값이 0이 되므로 기본설정값을 지정 ?>
            f.TransType.value = "1";
            <?php } ?>
        switch(settle_method)
        {
            case "계좌이체":
                f.PayMethod.value = "BANK";
                break;
            case "가상계좌":
                f.PayMethod.value = "VBANK";
                break;
            case "휴대폰":
                f.PayMethod.value = "CELLPHONE";
                break;
            case "신용카드":
                f.PayMethod.value = "CARD";
                break;
            case "간편결제":
                f.PayMethod.value = "CARD";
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
                f.PayMethod.value = "무통장";
                break;
        }
        <?php } ?>
        // 결제정보설정
        <?php if($default['de_pg_service'] == 'kcp') { ?>
        f.buyr_name.value = f.od_name.value;
        f.buyr_mail.value = f.od_email.value;
        f.buyr_tel1.value = f.od_tel.value;
        f.buyr_tel2.value = f.od_hp.value;
        f.rcvr_name.value = f.od_b_name.value;
        f.rcvr_tel1.value = f.od_b_tel.value;
        f.rcvr_tel2.value = f.od_b_hp.value;
        f.rcvr_mail.value = f.od_email.value;
        f.rcvr_zipx.value = f.od_b_zip.value;
        f.rcvr_add1.value = f.od_b_addr1.value;
        f.rcvr_add2.value = f.od_b_addr2.value;

        if(f.pay_method.value != "무통장") {
            jsf__pay( f );
        } else {
            f.submit();
        }
        <?php } ?>
        <?php if($default['de_pg_service'] == 'lg') { ?>
        f.LGD_BUYER.value = f.od_name.value;
        f.LGD_BUYEREMAIL.value = f.od_email.value;
        f.LGD_BUYERPHONE.value = f.od_hp.value;
        f.LGD_AMOUNT.value = f.good_mny.value;
        f.LGD_RECEIVER.value = f.od_b_name.value;
        f.LGD_RECEIVERPHONE.value = f.od_b_hp.value;
        <?php if($default['de_escrow_use']) { ?>
        f.LGD_ESCROW_ZIPCODE.value = f.od_b_zip.value;
        f.LGD_ESCROW_ADDRESS1.value = f.od_b_addr1.value;
        f.LGD_ESCROW_ADDRESS2.value = f.od_b_addr2.value;
        f.LGD_ESCROW_BUYERPHONE.value = f.od_hp.value;
        <?php } ?>
        <?php if($default['de_tax_flag_use']) { ?>
        f.LGD_TAXFREEAMOUNT.value = f.comm_free_mny.value;
        <?php } ?>

        if(f.LGD_CUSTOM_FIRSTPAY.value != "무통장") {
            launchCrossPlatform(f);
        } else {
            f.submit();
        }
        <?php } ?>
        <?php if($default['de_pg_service'] == 'toss') { ?>

        f.orderId.value = '<?=$od_id?>';
        f.orderName.value = <?php echo json_encode($goods, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;

        f.customerName.value = f.od_name.value;
        f.customerEmail.value = f.od_email.value;
        f.customerMobilePhone.value = f.od_hp.value.replace(/[^0-9]/g, '');
        if (f.customerMobilePhone.value == '') {
            f.customerMobilePhone.value = f.od_tel.value.replace(/[^0-9]/g, '');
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
        <?php if($default['de_tax_flag_use']) { ?>
        f.taxFreeAmount.value = f.comm_free_mny.value;
        <?php } ?>
        f.windowTarget.value = 'iframe';

        if(f.method.value != "무통장") {
            // 주문정보 임시저장
            var order_data = $(f).serialize();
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

            launchCrossPlatform(f);
        } else {
            f.submit();
        }
        <?php } ?>
        <?php if($default['de_pg_service'] == 'inicis') { ?>
        f.price.value       = f.good_mny.value;
        <?php if($default['de_tax_flag_use']) { ?>
        f.tax.value         = f.comm_vat_mny.value;
        f.taxfree.value     = f.comm_free_mny.value;
        <?php } ?>
        f.buyername.value   = f.od_name.value;
        f.buyeremail.value  = f.od_email.value;
        f.buyertel.value    = f.od_hp.value ? f.od_hp.value : f.od_tel.value;
        f.recvname.value    = f.od_b_name.value;
        f.recvtel.value     = f.od_b_hp.value ? f.od_b_hp.value : f.od_b_tel.value;
        f.recvpostnum.value = f.od_b_zip.value;
        f.recvaddr.value    = f.od_b_addr1.value + " " +f.od_b_addr2.value;

        if(f.gopaymethod.value != "무통장") {
            // 주문정보 임시저장
            var order_data = $(f).serialize();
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

            <?php if (!empty($inicis_pro_use)) { ?>
            return inicis_pro_pay("<?php echo $od_id; ?>", "WEB");
            <?php } else { ?>
            if(!make_signature(f))
                return false;

            paybtn(f);
            <?php } ?>
        } else {
            f.submit();
        }
        <?php } ?>
        <?php if($default['de_pg_service'] == 'nicepay') { ?>
        f.Amt.value       = f.good_mny.value;
        <?php if($default['de_tax_flag_use']) { ?>
        f.SupplyAmt.value         = f.comm_tax_mny.value;
        f.GoodsVat.value     = f.comm_vat_mny.value;
        f.TaxFreeAmt.value     = f.comm_free_mny.value;
        <?php } ?>
        f.BuyerName.value   = f.od_name.value;
        f.BuyerEmail.value  = f.od_email.value;
        f.BuyerTel.value    = f.od_hp.value ? f.od_hp.value : f.od_tel.value;

        if(f.PayMethod.value != "무통장") {
            // 주문정보 임시저장
            var order_data = $(f).serialize();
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

            if(!nicepay_create_signdata(f))
                return false;
            
            nicepayStart(f);
        } else {
            f.submit();
        }

        <?php } ?>
    }

}
</script>
<?php
$order_pay['after'] = ob_get_clean();
