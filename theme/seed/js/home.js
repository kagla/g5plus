// 씨앗 가게 첫 화면: 날짜를 옮기면 하늘빛, 밭, 오늘의 말, 표의 줄, 밭 일기가 함께 바뀐다. 셈은 calendar.php 와 같다.
(function() {
    var box = document.querySelector(".sd_now"), raw = document.getElementById("sd_data");
    if (!box || !raw) return;

    var D = JSON.parse(raw.textContent), calm = matchMedia("(prefers-reduced-motion: reduce)").matches, today = +box.getAttribute("data-today"), day = today, STARTS = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334, 365];
    var tints = box.getAttribute("data-tints").split(",").map(function(s) { var n = parseInt(s.slice(1), 16); return [n >> 16 & 255, n >> 8 & 255, n & 255]; });
    var range = box.querySelector("input"), field = box.querySelector(".field"), strip = field.querySelector("ul"), plots = [].slice.call(field.querySelectorAll("li")), rows = [].slice.call(document.querySelectorAll("[data-row]")), table = document.querySelector(".sd_table .rows"), posts = [].slice.call(document.querySelectorAll(".sd_diary [data-day]")), names = box.querySelector(".names"), when = box.querySelector(".when"), back = box.querySelector(".back"), light = box.querySelector(".light"), note = box.querySelector(".note a"), keys = {}, place = "", slide = 0, slide_to = 0;
    plots.forEach(function(li) { li.plant = li.querySelector(".plant"); });

    var mod = function(n) { return ((n % 365) + 365) % 365; };
    var within = function(list, d) { return list.some(function(r) { return mod(d - r[0]) <= mod(r[1] - r[0]); }); };
    var growth = function(c, d) {
        var best = [0, 0];
        c.sow.forEach(function(s, i) {
            if (!c.pick[i]) return;
            var grow = mod(c.pick[i][0] - s[0]), keep = mod(c.pick[i][1] - c.pick[i][0]), t = mod(d - s[0]), k, now;
            if (t < grow) { k = t / grow; now = [k * k * (3 - 2 * k), Math.max(0, (k - 0.78) / 0.22)]; } else if (t <= grow + keep) now = [1, 1]; else { k = Math.max(0, 1 - (t - grow - keep) / 12); now = [k, k]; }
            if (now[0] > best[0]) best = now;
        });
        return best;
    };
    var monthOf = function(d) { var m = 0; while (STARTS[m + 1] <= d) m++; return m; };
    var clock = function(s) { return +s.slice(0, 2) + ":" + s.slice(2); }, minutes = function(s) { return +s.slice(0, 2) * 60 + +s.slice(2); };
    // 화면에 쓰는 것은 바뀔 때만 쓴다
    var write = function(el, name, html) { if (keys[name] === html) return; keys[name] = html; el.innerHTML = html; };
    var link = function(c) { var a = document.createElement("a"); a.href = c.href; a.textContent = c.name; return a.outerHTML; };
    var words = function(list) { return list.slice(0, 5).map(link).join(", ") + (list.length > 5 ? " <small>그리고 " + (list.length - 5) + "가지</small>" : ""); };

    // 매끄럽게 바뀌는 것(하늘, 해, 자란 정도)은 소수 날짜로, 글은 하루가 바뀔 때만
    var paint = function(d) {
        var whole = Math.round(d) % 365, m = monthOf(whole), into = (d - STARTS[m]) / (STARTS[m + 1] - STARTS[m]) - 0.5, other = mod12(m + (into < 0 ? -1 : 1)), t = Math.abs(into), rgb = tints[m].map(function(v, k) { return Math.round(v + (tints[other][k] - v) * t); });
        box.style.setProperty("--tint", "rgb(" + rgb.join(",") + ")");
        box.style.setProperty("--at", (d / 364).toFixed(4));
        box.style.setProperty("--high", (0.5 - 0.5 * Math.cos((d - 355 + 365) / 365 * 6.28319)).toFixed(4)); // 해의 높이: 동지 0, 하지 1
        var cold = Math.min(Math.abs(d - 20), Math.abs(d - 385));
        box.style.setProperty("--snow", Math.max(0, 1 - cold / 38).toFixed(3));
        var active = 0, sum = 0;
        D.crops.forEach(function(c, i) {
            var g = growth(c, d), sow = within(c.sow, whole), pick = !c.always && within(c.pick, whole), li = plots[i];
            li.plant.style.setProperty("--g", g[0].toFixed(3)); li.plant.style.setProperty("--f", g[1].toFixed(3));
            li.classList.toggle("is_sow", sow); li.classList.toggle("is_pick", pick);
            if (sow && !c.always || pick) { active++; sum += i; }
            if (rows[i]) rows[i].classList.toggle("is_sow", sow);
        });
        if (active) slide_to = sum / active / (plots.length - 1);
        table.style.setProperty("--day", d.toFixed(2));
        if (keys.day === whole) return;
        keys.day = whole;

        var now = [[], [], []], always = [];
        D.crops.forEach(function(c) { if (c.always) always.push(c); else if (within(c.sow, whole)) now[0].push(c); else if (within(c.pick, whole)) now[1].push(c); else if (growth(c, whole)[0] > 0) now[2].push(c); });
        if (now[0].length < 2) now[0] = now[0].concat(always);
        write(names, "names", now[0].length ? words(now[0]) : "밭은");
        names.parentNode.classList.toggle("is_long", now[0].map(function(c) { return c.name; }).join(", ").length > 14);
        write(when, "when", D.when[now[0].length ? 0 : 3]);
        [1, 2].forEach(function(k) { var el = box.querySelector("[data-now='" + k + "']"); el.hidden = !now[k].length; if (now[k].length) write(el.querySelector("dd"), "now" + k, words(now[k])); });
        var date = (m + 1) + "월 " + (whole - STARTS[m] + 1) + "일", term = ["동지", -10];
        D.terms.forEach(function(row) { if (row[1] <= whole) term = row; });
        write(box.querySelector(".date b"), "date", date);
        write(box.querySelector(".term"), "term", term[0] + (whole > term[1] ? " 지나고 " + (whole - term[1]) + "일" : ""));
        var sun = D.suns[whole].split("-"), long = minutes(sun[1]) - minutes(sun[0]);
        write(light, "light", "해 " + clock(sun[0]) + "–" + clock(sun[1]) + ", 낮 " + Math.floor(long / 60) + "시간 " + (long % 60 ? long % 60 + "분" : ""));
        range.setAttribute("aria-valuetext", date + ", 심을 것 " + now[0].map(function(c) { return c.name; }).join(", "));
        write(document.querySelector(".sd_table .key span"), "key", whole === today ? "오늘" : date);
        back.hidden = whole === today;
        if (keys.sweep) return;
        near(whole);
    };
    var mod12 = function(n) { return (n + 12) % 12; };
    // 이맘때의 글 셋
    var near = function(d) {
        posts.map(function(el) { var a = mod(+el.getAttribute("data-day") - d); return [Math.min(a, 365 - a), el]; }).sort(function(a, b) { return a[0] - b[0]; }).forEach(function(row, i) { 
            row[1].hidden = i > 2;
            if (i < 3) row[1].parentNode.appendChild(row[1]);
            if (i || !note) return;
            note.href = row[1].href; note.textContent = row[1].querySelector("b span").textContent;
        });
    };

    // 날짜로 가기: 손으로 끌 때는 바로, 멀리 갈 때는 흐르듯
    var going = 0;
    var go = function(to, ms, done) {
        cancelAnimationFrame(going);
        if (!ms || calm) { day = to; range.value = Math.round(to); paint(to); if (done) done(); return; }
        var from = day, start = performance.now();
        going = requestAnimationFrame(function step(now) { var t = Math.min(1, (now - start) / ms), e = t < 0.5 ? 2 * t * t : 1 - Math.pow(-2 * t + 2, 2) / 2; day = from + (to - from) * e; range.value = Math.round(day); paint(day); if (t < 1) going = requestAnimationFrame(step); else if (done) done(); });
    };
    range.addEventListener("input", function() { go(+range.value); });
    back.addEventListener("click", function() { go(today, 700); range.focus({preventScroll: true}); });

    // 밭을 옆으로 밀어도 날짜가 간다
    var hold = null;
    field.addEventListener("pointerdown", function(e) { if (e.button) return; hold = {x: e.clientX, day: day, moved: false}; });
    window.addEventListener("pointermove", function(e) {
        if (!hold) return;
        var gap = e.clientX - hold.x;
        if (!hold.moved && Math.abs(gap) < 8) return;
        hold.moved = true; field.classList.add("is_held");
        go(Math.max(0, Math.min(364, hold.day - gap / field.offsetWidth * (window.innerWidth < 769 ? 200 : 365))));
    });
    ["pointerup", "pointercancel"].forEach(function(name) { window.addEventListener(name, function() { if (hold && hold.moved) setTimeout(function() { field.classList.remove("is_held"); }, 0); hold = null; }); });
    field.addEventListener("click", function(e) { if (field.classList.contains("is_held")) e.preventDefault(); }, true);
    field.addEventListener("dragstart", function(e) { e.preventDefault(); });

    // 폰에서는 밭이 넓어서, 지금 일이 있는 작물 쪽으로 저절로 옮긴다
    (function follow() {
        var room = strip.scrollWidth - field.clientWidth;
        if (room > 4) { slide += (slide_to - slide) * (calm ? 1 : 0.09); strip.style.transform = "translateX(" + (-Math.max(0, Math.min(1, slide * 1.3 - 0.15)) * room).toFixed(1) + "px)"; } else if (strip.style.transform) strip.style.transform = "";
        requestAnimationFrame(follow);
    })();

    // 심는 곳을 고르면 그곳에서 자라는 것만 남긴다
    document.querySelectorAll("[data-place]").forEach(function(button, i, all) {
        button.addEventListener("click", function() {
            place = button.getAttribute("data-place");
            all.forEach(function(b) { b.setAttribute("aria-pressed", b === button); });
            rows.forEach(function(li, k) { var off = place && (" " + li.getAttribute("data-places") + " ").indexOf(" " + place + " ") < 0; li.hidden = !!off; plots[k].classList.toggle("is_off", !!off); });
        });
    });

    // 처음 열면 새해 첫날부터 오늘까지 한 번 자란다
    paint(today);
    if (!calm && window.scrollY < 200 && document.visibilityState === "visible") { keys.sweep = true; day = 0; slide = 0; paint(0); setTimeout(function() { go(today, 700 + today * 6, function() { keys.sweep = false; }); }, 350); }
    box.classList.add("is_ready");
})();
