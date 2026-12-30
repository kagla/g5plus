// 한 번 누르는 캡챠 (한 화면에 하나). 같은 파일을 화면과 계산용 워커에서 함께 쓴다.

// 소금값(32글자) 뒤에 숫자를 붙인 글의 SHA-256 이 hash 와 같은 숫자를 from 부터 찾는다. to 까지 없으면 -1.
// http 사이트에서는 브라우저의 암호 기능(crypto.subtle)을 쓸 수 없어 직접 계산한다.
var g5_clickcaptcha_find = (function() {
    var K = [], first = [], n = 2, i, prime;
    // 소수의 세제곱근·제곱근 소수 부분에서 상수를 만든다.
    while (K.length < 64) {
        for (prime = true, i = 2; i * i <= n; i++) if (n % i === 0) { prime = false; break; }
        if (prime) {
            if (first.length < 8) first.push((Math.pow(n, 1 / 2) % 1) * 4294967296 | 0);
            K.push((Math.pow(n, 1 / 3) % 1) * 4294967296 | 0);
        }
        n++;
    }

    return function(salt, hash, from, to) {
        var W = new Int32Array(64), want = [], text, number, i, s0, s1, t1, t2, a, b, c, d, e, f, g, h;
        for (i = 0; i < 8; i++) want.push((parseInt(hash.substr(i * 8, 8), 16) | 0) - first[i] | 0);

        for (number = from; number <= to; number++) {
            text = salt + number;
            for (i = 0; i < 16; i++) W[i] = 0;
            for (i = 0; i < text.length; i++) W[i >> 2] |= text.charCodeAt(i) << (24 - (i & 3) * 8);
            W[i >> 2] |= 128 << (24 - (i & 3) * 8);
            W[15] = text.length * 8;
            for (i = 16; i < 64; i++) {
                s0 = W[i - 15]; s1 = W[i - 2];
                s0 = (s0 >>> 7 | s0 << 25) ^ (s0 >>> 18 | s0 << 14) ^ s0 >>> 3;
                s1 = (s1 >>> 17 | s1 << 15) ^ (s1 >>> 19 | s1 << 13) ^ s1 >>> 10;
                W[i] = W[i - 16] + s0 + W[i - 7] + s1 | 0;
            }
            a = first[0]; b = first[1]; c = first[2]; d = first[3]; e = first[4]; f = first[5]; g = first[6]; h = first[7];
            for (i = 0; i < 64; i++) {
                t1 = h + ((e >>> 6 | e << 26) ^ (e >>> 11 | e << 21) ^ (e >>> 25 | e << 7)) + (e & f ^ ~e & g) + K[i] + W[i] | 0;
                t2 = ((a >>> 2 | a << 30) ^ (a >>> 13 | a << 19) ^ (a >>> 22 | a << 10)) + (a & b ^ a & c ^ b & c) | 0;
                h = g; g = f; f = e; e = d + t1 | 0; d = c; c = b; b = a; a = t1 + t2 | 0;
            }
            if (a === want[0] && b === want[1] && c === want[2] && d === want[3] && e === want[4] && f === want[5] && g === want[6] && h === want[7]) return number;
        }
        return -1;
    };
})();

if (typeof window === "undefined") {
    self.onmessage = function(e) {
        self.postMessage(g5_clickcaptcha_find(e.data.salt, e.data.hash, 0, e.data.max));
    };
} else if (!window.g5_clickcaptcha) { // 답글을 눌러 댓글 칸을 옮기면 jQuery 가 이 파일을 다시 실행할 수 있다.
    var g5_clickcaptcha_src = document.currentScript ? document.currentScript.src : "";
    var g5_clickcaptcha = {state:"", run:0, until:0};

    // state: "" 누르기 전, wait 확인 중, done 끝남, fail 못 함
    function g5_clickcaptcha_show(state, text)
    {
        var box = document.getElementById("clickcaptcha_box"), key = document.getElementById("captcha_key");
        g5_clickcaptcha.state = state;
        if (state !== "done" && key) key.value = "";
        if (!box) return;
        box.className = state ? "is_" + state : "";
        box.setAttribute("aria-checked", state === "done" ? "true" : "false");
        box.querySelector(".clickcaptcha_text").textContent = text;
    }

    function g5_clickcaptcha_reset()
    {
        g5_clickcaptcha.run++;
        g5_clickcaptcha_show("", "로봇이 아닙니다");
    }

    // 워커를 못 쓰는 브라우저에서는 화면이 멈추지 않게 조금씩 나누어 계산한다.
    function g5_clickcaptcha_solve(quiz, done)
    {
        function slowly() {
            var from = 0;
            (function part() {
                var number = g5_clickcaptcha_find(quiz.salt, quiz.hash, from, Math.min(from + 1999, quiz.max));
                from += 2000;
                if (number >= 0 || from > quiz.max) done(number);
                else setTimeout(part, 0);
            })();
        }

        var worker;
        try {
            worker = new Worker(g5_clickcaptcha_src);
        } catch (e) {
            return slowly();
        }
        worker.onmessage = function(e) { worker.terminate(); done(e.data); };
        worker.onerror = function() { worker.terminate(); slowly(); };
        worker.postMessage(quiz);
    }

    function g5_clickcaptcha_start()
    {
        if (g5_clickcaptcha.state === "wait" || g5_clickcaptcha.state === "done") return;

        var run = ++g5_clickcaptcha.run, started = Date.now();
        function fail() {
            if (run === g5_clickcaptcha.run) g5_clickcaptcha_show("fail", "실패했습니다. 다시 눌러 주세요.");
        }
        g5_clickcaptcha_show("wait", "확인 중입니다");

        jQuery.ajax({type:"POST", url:document.getElementById("captcha").getAttribute("data-url"), dataType:"json", cache:false, timeout:15000})
            .fail(fail)
            .done(function(quiz) {
                if (!quiz || !quiz.id) return fail();
                g5_clickcaptcha_solve(quiz, function(number) {
                    if (run !== g5_clickcaptcha.run) return;
                    if (number < 0) return fail();
                    document.getElementById("captcha_key").value = quiz.id + "." + number;
                    g5_clickcaptcha.until = started + (quiz.time - 60) * 1000;
                    g5_clickcaptcha_show("done", "확인했습니다");
                });
            });
    }

    // 등록 단추를 누를 때 부른다.
    function chk_captcha()
    {
        // 확인하고 오래 두면 서버에서 받아 주지 않으므로 다시 누르게 한다.
        if (g5_clickcaptcha.state === "done" && Date.now() > g5_clickcaptcha.until) g5_clickcaptcha_reset();
        if (g5_clickcaptcha.state === "done") return true;

        alert(g5_clickcaptcha.state === "wait"
            ? "자동등록방지 확인이 아직 끝나지 않았습니다. 잠시 뒤 다시 눌러 주세요."
            : "자동등록방지의 \"로봇이 아닙니다\"를 눌러 주세요.");
        var box = document.getElementById("clickcaptcha_box");
        if (box) box.focus();
        return false;
    }

    jQuery(document).on("click", "#clickcaptcha_box", g5_clickcaptcha_start);

    // 뒤로 가기로 돌아온 화면에는 이미 쓴 답이 남아 있을 수 있으므로 새로 누르게 한다.
    jQuery(window).on("pageshow", function(e) {
        if ((e.originalEvent && e.originalEvent.persisted) || g5_clickcaptcha.state === "") g5_clickcaptcha_reset();
    });
}
