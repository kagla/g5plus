/*
 * 주문서의 받는 분과 보내는 분
 *
 * 주문자를 따로 묻지 않고 받는 분을 주문자(od_name, od_tel, od_hp, od_zip, od_addr...)로 함께 저장한다.
 * "다른 분께 보내요"를 고를 때만 보내는 분의 이름과 휴대폰을 더 받아 주문자로 저장한다.
 * 결제 모듈과 orderformupdate.php 는 예전처럼 od_ 값을 그대로 쓴다.
 */
var order_people = {
    // 회원정보나 기본배송지에서 알아낸 본인 정보. shop/orderform.php 의 $order_self
    self: {name: "", phone: "", zip: "", addr1: "", addr2: "", addr3: "", jibeon: ""},
    // 보내는 분 칸을 손으로 열거나 닫았으면 이름을 보고 저절로 바꾸지 않는다.
    gift_touched: false,
    deposit_touched: false,
    // 고른 배송지에 전화번호와 휴대폰이 따로 있으면 번호를 고치기 전까지 전화번호도 지킨다.
    picked: {phone: "", tel: "", saved: false, is_default: false},

    init: function(self) {
        var f = document.forderform;
        this.self = $.extend(this.self, self);

        var $checked = $("input[name=ad_sel_addr]:checked");
        if ($checked.length && $checked.val() != "new")
            this.pick($checked.val().split(String.fromCharCode(30)), true);
        else {
            this.fill_self();
            this.mark_default();
        }

        $("input[name=ad_sel_addr]").on("click", function() {
            if (this.value == "new")
                order_people.pick([], false);
            else
                order_people.pick(this.value.split(String.fromCharCode(30)), $(this).data("default") == 1);
        });

        $("#od_gift").on("click", function() {
            order_people.gift_touched = true;
            order_people.gift(this.checked);
        });

        $(f.od_b_name).on("change", function() {
            order_people.guess_gift();
        });

        $("#od_email_edit").on("click", function() {
            order_people.open_email();
            f.od_email.focus();
        });

        $(f.od_deposit_name).on("input", function() {
            order_people.deposit_touched = true;
        });

        $(f).on("input change", function() {
            order_people.sync();
        });

        this.sync();
    },

    same_name: function(a, b) {
        return a.replace(/\s/g, "") == b.replace(/\s/g, "");
    },

    // 배송지를 받는 분 칸에 넣는다. 값의 순서는 배송지 목록(orderaddress.php)과 같다.
    // 이름, 전화번호, 휴대폰, 우편번호 앞, 뒤, 기본주소, 상세주소, 참고항목, 지번구분, 배송지 이름
    pick: function(addr, is_default) {
        var f = document.forderform, saved = addr.length > 0;
        for (var i=0; i<10; i++)
            addr[i] = addr[i] || "";

        this.picked = {phone: addr[2] || addr[1], tel: addr[1] || addr[2], saved: saved, is_default: is_default};
        f.od_b_name.value        = addr[0];
        f.od_b_hp.value          = this.picked.phone;
        f.od_b_zip.value         = addr[3] + addr[4];
        f.od_b_addr1.value       = addr[5];
        f.od_b_addr2.value       = addr[6];
        f.od_b_addr3.value       = addr[7];
        f.od_b_addr_jibeon.value = addr[8];

        if (f.ad_subject) {
            f.ad_subject.value = addr[9];
        }

        this.sendcost();
        this.guess_gift();
        this.mark_default();
        this.sync();
    },

    // 기본배송지는 그대로 기본으로 두고, 첫 배송지도 기본으로 저장한다.
    // 다른 분의 주소는 기본배송지로 저장하지 않는다.
    mark_default: function() {
        var f = document.forderform, gift = $("#od_gift").is(":checked");
        if (!f.ad_default)
            return;
        var first = !this.picked.saved && !$("input[name=ad_sel_addr][data-default=1]").length;
        f.ad_default.checked = this.picked.is_default || (first && !gift);
        // 배송지 이름과 기본배송지는 본인의 새 배송지를 적을 때만 묻는다.
        $("#od_addr_save").toggle(!this.picked.saved && !gift);
    },

    // 배송지 목록 창에서 고른 배송지
    pick_from_list: function(addr, is_default) {
        $("input[name=ad_sel_addr]").prop("checked", false);
        this.pick(addr, is_default);
    },

    // 저장된 배송지가 없으면 회원정보로 채운다.
    fill_self: function() {
        var f = document.forderform, s = this.self;
        f.od_b_name.value        = s.name;
        f.od_b_hp.value          = s.phone;
        f.od_b_zip.value         = s.zip;
        f.od_b_addr1.value       = s.addr1;
        f.od_b_addr2.value       = s.addr2;
        f.od_b_addr3.value       = s.addr3;
        f.od_b_addr_jibeon.value = s.jibeon;
        this.sendcost();
    },

    sendcost: function() {
        var code = document.forderform.od_b_zip.value.replace(/[^0-9]/g, "");
        if (zipcode != code)
            calculate_sendcost(code);
    },

    // 보내는 분 칸을 열거나 닫는다.
    gift: function(on) {
        var f = document.forderform, s = this.self;
        $("#od_gift").prop("checked", on);
        $("#od_sender").toggle(on);

        if (on) {
            if (!f.od_sender_name.value) f.od_sender_name.value = s.name;
            if (!f.od_sender_hp.value)   f.od_sender_hp.value   = s.phone;

            // 받는 분에 본인이 들어 있으면 다른 분을 적을 수 있게 비운다.
            if (this.gift_touched && s.name && this.same_name(f.od_b_name.value, s.name)) {
                $("input[name=ad_sel_addr][value=new]").prop("checked", true);
                this.pick([], false);
            }
        } else if (this.gift_touched && !f.od_b_name.value && !f.od_b_addr1.value) {
            // 비워 둔 채로 되돌리면 본인 배송지를 다시 넣는다.
            var $default = $("input[name=ad_sel_addr][data-default=1]");
            if ($default.length)
                $default.prop("checked", true).each(function() {
                    order_people.pick(this.value.split(String.fromCharCode(30)), true);
                });
            else
                this.fill_self();
        }

        this.mark_default();
        this.sync();
    },

    // 본인 이름과 휴대폰을 아는데 받는 분 이름이 다르면 보내는 분 칸을 열어 둔다.
    // 그대로 두면 주문 알림 문자가 받는 분께 간다.
    guess_gift: function() {
        if (this.gift_touched || !this.self.name || !this.self.phone)
            return;
        var name = document.forderform.od_b_name.value;
        this.gift(name != "" && !this.same_name(name, this.self.name));
    },

    open_email: function() {
        $("#od_email_view").hide();
        $("#od_email_input").show();
    },

    // 주문자 값을 맞춘다.
    sync: function() {
        var f = document.forderform, s = this.self, gift = $("#od_gift").is(":checked");

        f.od_b_tel.value = f.od_b_hp.value == this.picked.phone ? this.picked.tel : f.od_b_hp.value;

        f.od_name.value        = gift ? f.od_sender_name.value : f.od_b_name.value;
        f.od_tel.value         = gift ? f.od_sender_hp.value   : f.od_b_tel.value;
        f.od_hp.value          = gift ? f.od_sender_hp.value   : f.od_b_hp.value;
        f.od_zip.value         = gift ? s.zip    : f.od_b_zip.value;
        f.od_addr1.value       = gift ? s.addr1  : f.od_b_addr1.value;
        f.od_addr2.value       = gift ? s.addr2  : f.od_b_addr2.value;
        f.od_addr3.value       = gift ? s.addr3  : f.od_b_addr3.value;
        f.od_addr_jibeon.value = gift ? s.jibeon : f.od_b_addr_jibeon.value;

        if (f.od_deposit_name && !this.deposit_touched)
            f.od_deposit_name.value = f.od_name.value;
    },

    // 필수 입력 확인. shop/orderform.sub.php 와 mobile/shop/orderform.sub.php 가 부른다.
    check: function(f) {
        if ($("#od_gift").is(":checked")) {
            check_field(f.od_sender_name, "보내는 분 이름을 입력해 주세요.");
            check_field(f.od_sender_hp, "보내는 분 휴대폰 번호를 입력해 주세요.");
        }

        check_field(f.od_b_name, "받는 분 이름을 입력해 주세요.");
        check_field(f.od_b_hp, "받는 분 휴대폰 번호를 입력해 주세요.");
        check_field(f.od_b_zip, "");
        check_field(f.od_b_addr1, "주소 검색으로 받는 분 주소를 입력해 주세요.");

        if (typeof(f.od_hope_date) != "undefined") {
            clear_field(f.od_hope_date);
            if (!f.od_hope_date.value)
                error_field(f.od_hope_date, "희망배송일을 선택해 주세요.");
        }

        clear_field(f.od_email);
        if (f.od_email.value.search(/(\S+)@(\S+)\.(\S+)/) == -1) {
            this.open_email();
            error_field(f.od_email, "이메일을 바르게 입력해 주세요.");
        }

        if (typeof(f.od_pwd) != "undefined") {
            clear_field(f.od_pwd);
            if (f.od_pwd.value.length < 3 || f.od_pwd.value.search(/([^A-Za-z0-9]+)/) != -1)
                error_field(f.od_pwd, "주문 조회 비밀번호를 영문과 숫자로 3자리 이상 입력해 주세요.");
        }

        this.sync();
    }
};
