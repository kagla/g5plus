// 필라테스 첫 화면: 누르고 있는 동안 글자가 굵어지고(들숨) 놓으면 가늘어진다(날숨). 세 번 재면 수업을 권한다. 자료는 index.php 끝의 #sm_data
(function() {
    var box = document.querySelector(".sm_now"), data = document.getElementById("sm_data");
    if (!box || !data) return;
    data = JSON.parse(data.textContent);
    var word = box.querySelector(".word"), how = box.querySelector(".how"), live = box.querySelector(".live"), done = box.querySelector(".done"), num = live.querySelector("b"), marks = live.querySelectorAll("li"), state = live.querySelector("ol + span");
    var THIN = 45, THICK = 920, LONGEST = 20, breaths = [], w = THIN, from = 0, t0 = 0, mode = "", timer = 0, frame = 0;

    function show(el) { [how, live, done].forEach(function(x) { x.hidden = x !== el; }); }
    function paint() {
        box.style.setProperty("--w", w.toFixed(1));
        box.style.setProperty("--air", ((w - THIN) / (THICK - THIN) * 100).toFixed(1) + "%");
    }
    function tick() {
        var t = (performance.now() - t0) / 1000;
        if (mode === "in") {
            w = THICK - (THICK - from) * Math.exp(-t / 2.4);
            num.textContent = t.toFixed(1);
            if (t > LONGEST) return release();
        } else {
            w = THIN + (from - THIN) * Math.exp(-t / 1.5);
            if (w - THIN < 1) { w = THIN; paint(); frame = 0; return; }
        }
        paint();
        frame = requestAnimationFrame(tick);
    }
    function start(next) { mode = next; from = w; t0 = performance.now(); cancelAnimationFrame(frame); frame = requestAnimationFrame(tick); }

    function press() {
        if (mode === "in") return;
        clearTimeout(timer);
        if (!box.classList.contains("is_held")) { // 저절로 쉬던 굵기에서 이어받는다
            w = parseFloat(getComputedStyle(word).fontWeight) || THIN;
            box.classList.add("is_held");
        }
        if (!done.hidden) { breaths = []; marks.forEach(function(li) { li.textContent = ""; }); }
        state.textContent = "들이쉬는 중";
        show(live);
        start("in");
    }
    function release() {
        if (mode !== "in") return;
        var sec = (performance.now() - t0) / 1000;
        start("out");
        if (sec < 0.6) state.textContent = "조금 더 길게 눌러 보세요";
        else {
            marks[breaths.length].textContent = sec.toFixed(1);
            breaths.push(sec);
            state.textContent = breaths.length < 3 ? "다 내쉬면 다시 누르세요" : "내쉬는 중";
            if (breaths.length === 3) { timer = setTimeout(finish, 2200); return; }
        }
        timer = setTimeout(function() { rest(); show(how); breaths = []; marks.forEach(function(li) { li.textContent = ""; }); }, 15000);
    }
    function cancel() { // 화면을 밀려고 짚은 것은 숨으로 세지 않는다
        if (mode !== "in") return;
        start("out");
        timer = setTimeout(function() { if (!breaths.length) { rest(); show(how); } }, breaths.length ? 0 : 900);
        if (breaths.length) state.textContent = "다 내쉬면 다시 누르세요";
    }
    function rest() { mode = ""; box.classList.remove("is_held"); }

    function finish() {
        var mean = breaths.reduce(function(a, b) { return a + b; }) / 3, fit = null, sec = Math.max(2, Math.min(8, Math.round(mean))) + "초", select = document.forms.fbreath && document.forms.fbreath.ca_name;
        data.fits.forEach(function(x) { if (mean >= x.from) fit = x; });
        done.innerHTML = "<h2>들숨 " + mean.toFixed(1) + "초" + (fit ? ",<br>" + fit.name + "부터" : "") + "</h2>" + (fit ? "<p>" + fit.who + "께 권하는 수업입니다. 가장 가까운 시간은 " + fit.when + "입니다.</p>" : "") + '<p class="go">' + (fit ? '<a class="t_btn">자리 잡기</a>' : "") + (document.getElementById("diary") ? '<a href="#diary" class="t_btn is_line">일기에 적기</a>' : "") + "</p>";
        if (fit) done.querySelector(".go a").href = fit.href;
        if (select) {
            select.value = sec;
            done.querySelector(".is_line").addEventListener("click", function() { setTimeout(function() { document.forms.fbreath.wr_subject.focus(); }, 60); });
        }
        box.style.setProperty("--t", (mean * 2.4).toFixed(1) + "s"); // 이제 글자는 재어 본 박자로 쉰다
        show(done);
        rest();
    }

    word.addEventListener("pointerdown", function(e) { if (e.button) return; word.setPointerCapture(e.pointerId); press(); });
    word.addEventListener("pointerup", release);
    word.addEventListener("pointercancel", cancel);
    word.addEventListener("contextmenu", function(e) { e.preventDefault(); });
    word.addEventListener("keydown", function(e) { if (e.key === " " || e.key === "Enter") { e.preventDefault(); if (!e.repeat) press(); } });
    word.addEventListener("keyup", function(e) { if (e.key === " " || e.key === "Enter") release(); });
    word.addEventListener("blur", release);

    // 요일 고르기
    var tabs = [].slice.call(document.querySelectorAll(".sm_day .days a"));
    tabs.forEach(function(a, i) {
        a.addEventListener("click", function(e) {
            e.preventDefault();
            tabs.forEach(function(b) {
                b.setAttribute("aria-selected", b === a);
                document.getElementById(b.getAttribute("aria-controls")).hidden = b !== a;
            });
        });
        a.addEventListener("keydown", function(e) {
            var next = tabs[i + (e.key === "ArrowRight" ? 1 : e.key === "ArrowLeft" ? -1 : 0)];
            if (next && next !== a) { next.focus(); next.click(); e.preventDefault(); }
        });
    });

    // 보이지 않는 동안에는 쉬지 않는다
    if (window.IntersectionObserver) {
        var eye = new IntersectionObserver(function(list) { list.forEach(function(x) { x.target.classList.toggle("is_off", !x.isIntersecting); }); });
        document.querySelectorAll(".sm_now, .sm_day").forEach(function(el) { eye.observe(el); });
    }

    // 숨 일기: 적은 한 줄이 제목이자 본문이 된다
    var form = document.forms.fbreath;
    if (form) form.addEventListener("submit", function(e) {
        form.wr_subject.value = form.wr_subject.value.trim();
        form.wr_content.value = form.wr_subject.value;
        var token = form.wr_subject.value && get_write_token("breath");
        if (!token) { e.preventDefault(); return; }
        if (!form.token) form.insertAdjacentHTML("afterbegin", '<input type="hidden" name="token">');
        form.token.value = token;
        form.querySelector("button").disabled = true;
    });
})();
