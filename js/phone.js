/*
 * 전화번호·휴대폰번호 칸 (input type="tel")
 *
 * 적는 동안 자릿수에 맞춰 -를 넣고, 이미 들어 있는 번호도 -를 넣어 보여 준다.
 * -가 들어가면 안 되는 번호(카드, 현금영수증 등)의 칸은 type="tel"을 쓰지 않는다.
 */
var g5_phone = {
    digits: function(tel) {
        return tel.replace(/[-\s.()]/g, "");
    },

    // 국내 번호의 가장 긴 자릿수. 국내 번호가 아니면 0
    max: function(n) {
        if (!/^\d+$/.test(n)) return 0;
        if (/^1[5-8]/.test(n)) return 8;
        if (/^02/.test(n))     return 10;
        if (/^050/.test(n))    return 12;
        return n.charAt(0) == "0" ? 11 : 0;
    },

    // 자릿수가 맞는 번호인지. 해외 번호는 +로 시작해야 한다.
    ok: function(tel) {
        var n = this.digits(tel), max = this.max(n);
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

    // 적는 칸의 번호를 고치고 커서를 같은 숫자 뒤에 둔다. 자릿수가 차면 더 적히지 않는다. last 는 적기 전의 값
    input: function(fld, last) {
        var n = this.digits(fld.value), max = this.max(n), at = 0;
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
    }
};

(function() {
    var before = {fld: null, value: ""};

    function is_phone(el) {
        return !!el && el.tagName == "INPUT" && el.type == "tel";
    }

    // 폼에 걸린 다른 input 처리보다 먼저 고치도록 문서에서 내려가는 길에 받는다.
    document.addEventListener("beforeinput", function(e) {
        if (is_phone(e.target))
            before = {fld: e.target, value: e.target.value};
    }, true);

    document.addEventListener("input", function(e) {
        if (!is_phone(e.target))
            return;
        g5_phone.input(e.target, before.fld == e.target ? before.value : "");
        before = {fld: null, value: ""};
    }, true);

    // 저장된 번호. 자릿수가 맞는 번호만 고친다.
    $(function() {
        $("input[type=tel]").each(function() {
            if (this.value && g5_phone.ok(this.value))
                this.value = g5_phone.hyphen(this.value);
        });
    });
})();
