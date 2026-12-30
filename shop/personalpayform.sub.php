<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
include_once(G5_LIB_PATH.'/shop_order_access.lib.php');

// 화면은 theme/테마명/shop/personalpayform.php 한 벌을 PC와 모바일이 함께 쓰고,
// 이 파일은 PC 결제 모듈이 주문서에 넣는 부분만 담당한다.
// 결제 모듈의 출력을 자리별로 $order_pay 에 담아 두면 화면이 정해진 곳에 출력한다.
//   before  : 주문서 폼 앞 (결제 모듈 설정, 별도 폼)
//   fields  : 주문서 폼 안의 숨은 입력값
//   buttons : 주문 단추
//   after   : 주문서 폼 뒤 (결제창 호출 스크립트)
$order_pay = array();

ob_start();

require_once(G5_SHOP_PATH.'/settle_'.$default['de_pg_service'].'.inc.php');

// 결제대행사별 코드 include (스크립트 등)
require_once(G5_SHOP_PATH.'/'.$default['de_pg_service'].'/orderform.1.php');

$order_pay['before'] = ob_get_clean();

ob_start();

// 결제대행사별 코드 include (결제대행사 정보 필드)
require_once(G5_SHOP_PATH.'/'.$default['de_pg_service'].'/orderform.2.php');

$order_pay['fields'] = ob_get_clean();

ob_start();

// 결제대행사별 코드 include (주문버튼)
require_once(G5_SHOP_PATH.'/'.$default['de_pg_service'].'/orderform.3.php');

$order_pay['buttons'] = ob_get_clean();

ob_start();

if ($default['de_escrow_use']) {
    // 결제대행사별 코드 include (에스크로 안내)
    require_once(G5_SHOP_PATH.'/'.$default['de_pg_service'].'/orderform.4.php');
}
?>
<script>
function forderform_check(f)
{
    // 결제한 사람의 이름과 연락처는 영수증과 입금 확인에 쓰이므로 결제창을 열기 전에 받는다.
    var need = [["pp_name", "이름을"], ["pp_hp", "휴대폰 번호를"], ["pp_email", "이메일을"]];
    for (var n=0; n<need.length; n++)
    {
        if (!$.trim(f[need[n][0]].value))
        {
            alert(need[n][1] + " 입력해 주세요.");
            f[need[n][0]].focus();
            return false;
        }
    }

    var settle_case = document.getElementsByName("pp_settle_case");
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
        alert("결제수단을 선택해 주세요.");
        $("#sod_frm_paysel input").first().trigger("focus");
        return false;
    }

    var tot_price = <?php echo (int)$pp['pp_price']; ?>;

    if (document.getElementById("pp_settle_iche")) {
        if (document.getElementById("pp_settle_iche").checked) {
            if (tot_price < 150) {
                alert("계좌이체는 150원 이상 결제가 가능합니다.");
                return false;
            }
        }
    }

    if (document.getElementById("pp_settle_card")) {
        if (document.getElementById("pp_settle_card").checked) {
            if (tot_price < 1000) {
                alert("신용카드는 1000원 이상 결제가 가능합니다.");
                return false;
            }
        }
    }

    if (document.getElementById("pp_settle_hp")) {
        if (document.getElementById("pp_settle_hp").checked) {
            if (tot_price < 350) {
                alert("휴대폰은 350원 이상 결제가 가능합니다.");
                return false;
            }
        }
    }

    // pay_method 설정
    <?php if($default['de_pg_service'] == 'kcp') { ?>
    switch(settle_method)
    {
        case "계좌이체":
            f.pay_method.value = "010000000000";
            break;
        case "가상계좌":
            f.pay_method.value = "001000000000";
            break;
        case "휴대폰":
            f.pay_method.value = "000010000000";
            break;
        case "신용카드":
            f.pay_method.value = "100000000000";
            break;
        default:
            f.pay_method.value = "무통장";
            break;
    }
    <?php } else if($default['de_pg_service'] == 'lg') { ?>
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
    <?php }  else if($default['de_pg_service'] == 'inicis') { ?>
    switch(settle_method)
    {
        case "계좌이체":
            f.gopaymethod.value = "onlydbank";
            break;
        case "가상계좌":
            f.gopaymethod.value = "onlyvbank";
            break;
        case "휴대폰":
            f.gopaymethod.value = "onlyhpp";
            break;
        case "신용카드":
            f.gopaymethod.value = "onlycard";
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
        default:
            f.PayMethod.value = "무통장";
            break;
    }
    <?php } ?>
    // 결제정보설정
    <?php if($default['de_pg_service'] == 'kcp') { ?>
    f.buyr_name.value = f.pp_name.value;
    f.buyr_mail.value = f.pp_email.value;
    f.buyr_tel1.value = f.pp_hp.value;
    f.buyr_tel2.value = f.pp_hp.value;
    f.rcvr_name.value = f.pp_name.value;
    f.rcvr_tel1.value = f.pp_hp.value;
    f.rcvr_tel2.value = f.pp_hp.value;
    f.rcvr_mail.value = f.pp_email.value;

    if(f.pay_method.value != "무통장") {
        jsf__pay( f );
    } else {
        f.submit();
    }
    <?php } ?>
    <?php if($default['de_pg_service'] == 'lg') { ?>
    f.LGD_BUYER.value = f.pp_name.value;
    f.LGD_BUYEREMAIL.value = f.pp_email.value;
    f.LGD_BUYERPHONE.value = f.pp_hp.value;
    f.LGD_AMOUNT.value = f.good_mny.value;
    f.LGD_TAXFREEAMOUNT.value = 0;

    if(f.LGD_CUSTOM_FIRSTPAY.value != "무통장") {
          launchCrossPlatform(f);
    } else {
        f.submit();
    }
    <?php } ?>
    <?php if($default['de_pg_service'] == 'toss') { ?>

    f.orderId.value = '<?=$od_id?>';
    f.orderName.value = <?php echo json_encode($goods, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;

    f.customerName.value = f.pp_name.value;
    f.customerEmail.value = f.pp_email.value;
    f.customerMobilePhone.value = f.pp_hp.value.replace(/[^0-9]/g, '');

    f.cardUseCardPoint.value = false;
    f.cardUseAppCardOnly.value = false;

    <?php if($default['de_escrow_use']) { ?>
    f.cardUseEscrow.value = 'true';
    f.escrowProducts.value = JSON.stringify(<?php echo json_encode($escrow_products, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>);
    <?php } ?>

    if(settle_method == "간편결제") {
        f.cardflowMode.value = 'DIRECT';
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
    f.buyername.value   = f.pp_name.value;
    f.buyeremail.value  = f.pp_email.value;
    f.buyertel.value    = f.pp_hp.value;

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
    f.BuyerName.value   = f.pp_name.value;
    f.BuyerEmail.value  = f.pp_email.value;
    f.BuyerTel.value    = f.pp_hp.value;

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
</script>
<?php
$order_pay['after'] = ob_get_clean();
