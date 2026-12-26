/*
 * 주문서의 배송지
 *
 * 저장된 배송지가 있으면 카드로 보여주고, 변경을 누르면 배송지를 고르거나 적는 칸을 연다.
 * 주문자를 따로 묻지 않고 받는 분을 주문자(od_name, od_tel, od_hp, od_zip, od_addr...)로 함께 저장한다.
 * 본인을 알고 받는 분 이름이 본인과 다르면 본인을 주문자로 저장한다.
 * 결제 모듈과 orderformupdate.php 는 예전처럼 od_ 값을 그대로 쓴다.
 */
var order_people = {
    // 회원정보나 기본배송지에서 알아낸 본인 정보. shop/orderform.php 의 $order_self
    self: {name: "", phone: "", zip: "", addr1: "", addr2: "", addr3: "", jibeon: ""},
    deposit_touched: false,
    default_touched: false,
    // 고른 배송지에 전화번호와 휴대폰이 따로 있으면 번호를 고치기 전까지 전화번호도 지킨다.
    // 기타에 적어 둔 요청사항. 다른 것을 골랐다가 돌아와도 남아 있게 한다.
    memo_etc: "",
    // 마지막으로 카드에 보여준 배송지. 적다 말고 닫으면 이 배송지로 돌아간다.
    carded: null,
    picked: {name: "", phone: "", tel: "", saved: false, is_default: false},

    init: function(self) {
        var f = document.forderform;
        this.self = $.extend(this.self, self);
        this.self.phone = this.phone_ok(this.self.phone) ? this.hyphen(this.self.phone) : "";

        var $checked = $("input[name=ad_sel_addr]:checked");
        if ($checked.length && $checked.val() != "new")
            this.pick($checked.val().split(String.fromCharCode(30)), true);
        else {
            this.fill_self();
            if (this.complete())
                this.carded = {addr: [f.od_b_name.value, "", f.od_b_hp.value, f.od_b_zip.value, "", f.od_b_addr1.value, f.od_b_addr2.value, f.od_b_addr3.value, f.od_b_addr_jibeon.value, ""], is_default: false, $radio: $checked};
            this.card(this.complete());
        }

        $("input[name=ad_sel_addr]").on("click", function() {
            if (this.value == "new")
                order_people.pick([], false);
            else
                order_people.pick(this.value.split(String.fromCharCode(30)), $(this).data("default") == 1);
        });

        $("#od_addr_edit").on("click", function() {
            order_people.toggle();
        });

        $("#ad_default").on("click", function() {
            order_people.default_touched = true;
        });

        $("#od_b_hp").on("focus", function() {
            $(this).data("last", this.value);
        }).on("input", function() {
            order_people.hyphen_input(this);
            $(this).data("last", this.value);
        });

        $("#od_memo_pick").on("change", function() {
            order_people.memo();
            if (this.value == "etc")
                f.od_memo.focus();
        });
        if ($("#od_memo_pick").val() == "etc") // 뒤로 와서 브라우저가 되살린 글
            this.memo_etc = f.od_memo.value;
        this.memo();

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

    digits: function(tel) {
        return tel.replace(/[-\s.()]/g, "");
    },

    // 국내 번호의 가장 긴 자릿수. 국내 번호가 아니면 0
    phone_max: function(n) {
        if (!/^\d+$/.test(n)) return 0;
        if (/^1[5-8]/.test(n)) return 8;
        if (/^02/.test(n))     return 10;
        if (/^050/.test(n))    return 12;
        return n.charAt(0) == "0" ? 11 : 0;
    },

    // 자릿수가 맞는 번호인지. 해외 번호는 +로 시작해야 한다.
    phone_ok: function(tel) {
        var n = this.digits(tel), max = this.phone_max(n);
        if (!max)
            return /^\+\d{7,15}$/.test(n);
        return n.length <= max && n.length >= (max == 8 || /^010/.test(n) ? max : max - 1);
    },

    // 전화번호에 -를 넣는다. 적는 도중의 번호도 앞에서부터 나눈다.
    // 숫자가 아닌 글자가 있거나 국내 번호가 아니면 적은 그대로 둔다.
    hyphen: function(tel) {
        var n = this.digits(tel), m;
        if (/^1[5-8]\d{0,6}$/.test(n))             // 1588-0000
            m = n.match(/^(\d{4})(\d+)$/);
        else if (/^02\d{0,8}$/.test(n))            // 02-000-0000, 02-0000-0000
            m = n.match(n.length > 9 ? /^(\d{2})(\d{4})(\d+)$/ : /^(\d{2})(\d{1,3})(\d*)$/);
        else if (/^050\d{0,9}$/.test(n))           // 0507-0000-0000
            m = n.match(n.length > 11 ? /^(\d{4})(\d{4})(\d+)$/ : /^(\d{4})(\d{1,3})(\d*)$/);
        else if (/^010\d{0,8}$/.test(n))           // 010-0000-0000
            m = n.match(/^(\d{3})(\d{1,4})(\d*)$/);
        else if (/^0[1-9]\d{0,9}$/.test(n))        // 031-000-0000, 031-0000-0000
            m = n.match(n.length > 10 ? /^(\d{3})(\d{4})(\d+)$/ : /^(\d{3})(\d{1,3})(\d*)$/);
        else
            return tel;
        return m ? $.grep(m.slice(1), function(v) { return v; }).join("-") : n;
    },

    // 적는 칸의 번호를 고치고 커서를 같은 숫자 뒤에 둔다. 자릿수가 차면 더 적히지 않는다.
    hyphen_input: function(fld) {
        var n = this.digits(fld.value), max = this.phone_max(n), last = $(fld).data("last") || "", at = 0;
        if (max && n.length > max) {
            if (this.digits(last).length == max) {
                at = Math.max(0, fld.selectionStart - (fld.value.length - last.length));
                fld.value = last;
                fld.setSelectionRange(at, at);
                return;
            }
            fld.value = n.slice(0, max);
        }

        var value = this.hyphen(fld.value);
        if (value == fld.value)
            return;
        var left = fld.value.slice(0, fld.selectionStart).replace(/[^0-9]/g, "").length;
        for (; at < value.length && left > 0; at++)
            if (value.charAt(at) != "-") left--;
        fld.value = value;
        if (document.activeElement == fld)
            fld.setSelectionRange(at, at);
    },

    // 배송지를 받는 분 칸에 넣는다. 값의 순서는 배송지 목록(orderaddress.php)과 같다.
    // 이름, 전화번호, 휴대폰, 우편번호 앞, 뒤, 기본주소, 상세주소, 참고항목, 지번구분, 배송지 이름
    pick: function(addr, is_default) {
        var f = document.forderform, saved = addr.length > 0;
        for (var i=0; i<10; i++)
            addr[i] = addr[i] || "";

        addr[1] = this.hyphen(addr[1]);
        addr[2] = this.hyphen(addr[2]);
        this.default_touched = false;
        this.picked = {name: addr[0], phone: addr[2] || addr[1], tel: addr[1] || addr[2], saved: saved, is_default: is_default};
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
        // 배송지 이름과 기본배송지는 새 배송지를 적을 때만 묻는다.
        $("#od_addr_save").toggle(!saved);
        this.sync();
        if (saved && this.complete())
            this.carded = {addr: addr, is_default: is_default, $radio: $("input[name=ad_sel_addr]:checked")};
        this.card(saved && this.complete());
    },

    // 기본배송지는 그대로 기본으로 두고, 첫 배송지도 기본으로 저장한다.
    // 다른 분의 주소는 저절로 기본배송지가 되지 않게 한다.
    mark_default: function(other) {
        var f = document.forderform;
        if (!f.ad_default || this.default_touched)
            return;
        var first = !this.picked.saved && !$("input[name=ad_sel_addr][data-default=1]").length;
        f.ad_default.checked = this.picked.is_default ? this.same_name(f.od_b_name.value, this.picked.name) : first && !other;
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

    // 배송지를 다 적었는지
    complete: function() {
        var f = document.forderform;
        return $.trim(f.od_b_name.value) != "" && this.phone_ok(f.od_b_hp.value) && f.od_b_zip.value != "" && f.od_b_addr1.value != "";
    },

    // 배송지를 카드로 보여주거나(on) 고르고 적는 칸을 연다.
    card: function(on) {
        var f = document.forderform;
        if (on) {
            $("#od_addr_card b").text(f.od_b_name.value);
            $("#od_addr_card em").toggle(!!f.ad_default && f.ad_default.checked);
            $("#od_addr_card .od_card_tel").text(f.od_b_hp.value);
            $("#od_addr_card .od_card_addr").text("(" + f.od_b_zip.value + ") " + f.od_b_addr1.value + (f.od_b_addr2.value ? ", " + f.od_b_addr2.value : "") + " " + $.trim(f.od_b_addr3.value));
        }
        var focused = $.contains($("#od_addr_form")[0], document.activeElement);
        $("#od_addr_card").toggle(on);
        $("#od_addr_form").toggle(!on);
        $("#od_addr_edit").toggle(on || this.carded != null).text(on ? "변경" : "닫기").attr("aria-expanded", !on);
        if (on && focused)
            $("#od_addr_edit").trigger("focus");
    },

    toggle: function() {
        if ($("#od_addr_card").is(":visible"))
            this.card(false);
        else if (this.complete())
            this.card(true);
        else {
            this.carded.$radio.prop("checked", true);
            this.pick(this.carded.addr, this.carded.is_default);
        }
    },

    // 고른 배송 요청사항을 od_memo 에 넣고, 기타일 때만 적는 칸을 보여준다.
    memo: function() {
        var pick = $("#od_memo_pick").val(), $memo = $("#od_memo"), was_etc = $memo.is(":visible");
        if (was_etc)
            this.memo_etc = $memo.val();
        $memo.toggle(pick == "etc");
        if (pick != "etc")
            $memo.val(pick);
        else if (!was_etc)
            $memo.val(this.memo_etc);
    },

    // 받는 분과 다른 주문자. 받는 분과 같으면 null
    orderer: function() {
        var f = document.forderform, s = this.self, name = f.od_b_name.value;
        // 받는 분을 주문자로 저장하면 주문 알림 문자가 받는 분께 가므로 본인을 주문자로 저장한다.
        if (s.name && s.phone && name && !this.same_name(name, s.name))
            return {name: s.name, phone: s.phone};
        return null;
    },

    // 주문자 값을 맞춘다.
    sync: function() {
        var f = document.forderform, s = this.self, o = this.orderer();
        var other = o && !this.same_name(o.name, f.od_b_name.value);

        f.od_b_tel.value = f.od_b_hp.value == this.picked.phone ? this.picked.tel : f.od_b_hp.value;

        f.od_name.value        = o ? o.name  : f.od_b_name.value;
        f.od_tel.value         = o ? o.phone : f.od_b_tel.value;
        f.od_hp.value          = o ? o.phone : f.od_b_hp.value;
        f.od_zip.value         = other ? s.zip    : f.od_b_zip.value;
        f.od_addr1.value       = other ? s.addr1  : f.od_b_addr1.value;
        f.od_addr2.value       = other ? s.addr2  : f.od_b_addr2.value;
        f.od_addr3.value       = other ? s.addr3  : f.od_b_addr3.value;
        f.od_addr_jibeon.value = other ? s.jibeon : f.od_b_addr_jibeon.value;

        this.mark_default(other);

        if (f.od_deposit_name && !this.deposit_touched)
            f.od_deposit_name.value = f.od_name.value;
    },

    // 필수 입력 확인. shop/orderform.sub.php 와 mobile/shop/orderform.sub.php 가 부른다.
    check: function(f) {
        check_field(f.od_b_name, "받는 분 이름을 입력해 주세요.");
        check_field(f.od_b_hp, "받는 분 휴대폰 번호를 입력해 주세요.");
        if (f.od_b_hp.value && !this.phone_ok(f.od_b_hp.value))
            error_field(f.od_b_hp, "받는 분 휴대폰 번호의 자릿수가 맞지 않습니다.");
        check_field(f.od_b_zip, "");
        check_field(f.od_b_addr1, "주소 검색으로 받는 분 주소를 입력해 주세요.");

        if (typeof(f.od_hope_date) != "undefined") {
            clear_field(f.od_hope_date);
            if (!f.od_hope_date.value)
                error_field(f.od_hope_date, "희망배송일을 선택해 주세요.");
        }

        clear_field(f.od_email);
        if (f.od_email.value.search(/(\S+)@(\S+)\.(\S+)/) == -1)
            error_field(f.od_email, "이메일을 바르게 입력해 주세요.");

        if (typeof(f.od_pwd) != "undefined") {
            clear_field(f.od_pwd);
            if (f.od_pwd.value.length < 3 || f.od_pwd.value.search(/([^A-Za-z0-9]+)/) != -1)
                error_field(f.od_pwd, "주문 조회 비밀번호를 영문과 숫자로 3자리 이상 입력해 주세요.");
        }

        this.sync();
    }
};
