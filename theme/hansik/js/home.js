// 한식당 테마 첫 화면의 움직임. 값은 biz/motion.js 가, 3D 상차림은 table.js 가 준다.
(function(m) {
    var html = document.documentElement, box = document.querySelector(".hs_table"), stage = box && box.querySelector(".stage");
    var table = box && siteTable(box.querySelector("canvas"), box.getAttribute("data-cloth").split(","));
    if (box && !table) box.classList.add("is_flat");
    if (table) {
        var hello = box.querySelector(".hello"), slips = [].slice.call(box.querySelectorAll(".slip")), tags = [].slice.call(box.querySelectorAll(".dish")), words = [].slice.call(box.querySelectorAll(".word"));
        var at = 0, key = "", gone = {}, LAST = slips.length, ALL = LAST - 1, N = table.names; // 0 보자기, 1.. 가까이 보기, ALL 한 상, LAST 빈 그릇
        // 그릇 자리 [x, z]: 넓은 화면, 폰
        var WIDE = {rice: [-1.9, 1.95], pot: [0.5, 1.9], kimchi: [-0.95, -0.45], kkakdugi: [3.1, -2.2], namul: [-3, -0.2], lotus: [-2.6, -2.3], bean: [-0.72, -2.45], anchovy: [1.16, -2.4], egg: [1.75, -0.35], spoon: [2.7, 1.9]};
        var SLIM = {rice: [-1.45, 2.05], pot: [0.95, 2.05], kimchi: [0.55, -1.95], kkakdugi: [-1.5, -2.05], namul: [-1.75, -0.1], lotus: [-1.4, -4.0], bean: [1.95, -3.35], anchovy: [0.5, -4.1], egg: [0.75, -0.1], spoon: [7, 2]};
        var TURN = {rice: 0, pot: 0.5, kimchi: 0.3, kkakdugi: 1, namul: 2, lotus: 0.4, bean: 0, anchovy: 1, egg: 0, spoon: 0};
        // 빈 그릇 네 개: 글이 담긴다 [그릇, 넓은 화면의 자리, 폰의 자리]
        var EMPTY = [["kimchi", [-2.1, -1.9], [-0.62, -1.75]], ["lotus", [1.35, -2.15], [0.6, 1.4]], ["kkakdugi", [-0.35, 1.75], null], ["namul", [2.75, 1.45], null]];
        var narrow = function() { return window.innerWidth < 769; };

        // 치운 그릇과 남은 값
        var sum = function() {
            var left = tags.filter(function(t) { return t.getAttribute("aria-pressed") === "true"; }), sell = left.filter(function(t) { return t.getAttribute("data-id"); }), cash = 0, button = box.querySelector(".all [data-cart]"), name = function(t) { return t.querySelector("b").textContent; };
            left.forEach(function(t) { cash += +t.getAttribute("data-price"); });
            box.querySelector(".all strong").textContent = left.length + "가지 " + cash.toLocaleString() + "원";
            button.setAttribute("data-cart", sell.map(function(t) { return t.getAttribute("data-id"); }).join(","));
            button.setAttribute("data-names", sell.map(name).join("|"));
            button.disabled = !sell.length;
        };
        tags.forEach(function(tag) {
            var name = tag.getAttribute("data-dish"); gone[name] = {to: 0, now: 0};
            tag.addEventListener("click", function() { var on = tag.getAttribute("aria-pressed") !== "true"; tag.setAttribute("aria-pressed", on); gone[name].to = on ? 0 : 1; sum(); });
        });
        sum();

        // 카메라: 옆으로 돈 각도, 내려다보는 각도, 거리, 폰에서 담을 너비. 보는 곳은 그 차례의 그릇들 가운데
        var CAM = [[0.42, 0.66, 22.5, 5.4], [0.16, 0.7, 11.6, 2.5], [-0.14, 0.8, 11.4, 2.5], [0.08, 0.96, 14.5, 3], [0, 1.44, 18.2, 2.95], [0, 1.5, 16.2, 2.3]];
        var place = function(i) {
            if (i === 0) return [0, 0.4, 0];
            var seats = narrow() ? SLIM : WIDE;
            if (i === ALL) return narrow() ? [0, 0, -0.35] : [0, 0, -0.1];
            if (i === LAST) return [0, 0, 0];
            var list = slips[i - 1].getAttribute("data-look").split(",").filter(function(n) { return seats[n]; }), x = [], z = [];
            list.forEach(function(n) { x.push(seats[n][0]); z.push(seats[n][1]); });
            return [(Math.min.apply(null, x) + Math.max.apply(null, x)) / 2, 0.2, (Math.min.apply(null, z) + Math.max.apply(null, z)) / 2];
        };
        m.scene(box, function(p) {
            at = m.clamp(p / 0.97, 0, 1) * (LAST + 0.3);
            var now = at < 0.86 ? -1 : Math.min(LAST - 1, Math.floor(at - 0.62));
            hello.classList.toggle("is_off", at > 0.22);
            slips.forEach(function(el, i) { el.classList.toggle("is_on", i === now); });
            box.classList.toggle("is_pick", at > ALL - 0.12 && at < ALL + 0.36);
            box.classList.toggle("is_read", at > LAST - 0.1);
        });

        m.tick(function(time, step) {
            var rect = box.getBoundingClientRect();
            if (rect.bottom < 0 || rect.top > window.innerHeight) return;
            var slim = narrow(), seats = slim ? SLIM : WIDE, ratio = stage.offsetWidth / stage.offsetHeight, dark = html.getAttribute("data-color") === "dark", i = Math.min(LAST - 1, Math.floor(at)), t = m.ease(at - i, i ? 0.3 : 0.5, i ? 0.86 : 1), sway = m.calm ? 0 : 1 - m.ease(at, ALL - 0.7, ALL - 0.25);
            var open = m.ease(at, 0.46, 0.96), eaten = at - ALL, clear = m.ease(eaten, 0.62, 0.98), size = m.mix(0.6, 1, open), pack = m.mix(slim ? 0.42 : 0.56, 1, open);
            for (var name in gone) gone[name].now += (gone[name].to - gone[name].now) * (m.calm ? 1 : Math.min(1, 0.14 * step));
            var dishes = N.map(function(name, no) {
                var s = seats[name], x = s[0] * pack, z = s[1] * pack * (slim ? m.mix(0.8, 1, open) : 1), turn = TURN[name] + (1 - open) * 0.7, big = size, away = gone[name] ? gone[name].now * (1 - clear) : 0, way = s[0] < 0 ? -1 : 1, eat = m.ease(eaten, 0.3 + (no % 5) * 0.05, 0.56 + (no % 5) * 0.05), note = null;
                EMPTY.forEach(function(e) { if (e[0] === name && e[slim ? 2 : 1]) note = e[slim ? 2 : 1]; });
                if (note) { x = m.mix(x, note[0], clear); z = m.mix(z, note[1], clear); big = m.mix(1, (slim ? 1.5 : 1.68) / table.size[name], clear) * size; }
                else { x += way * clear * 9; z += clear * 1.5; }
                return [x + way * away * 12, z, turn + away * way * 2, big, eat, 0];
            });
            var a = CAM[Math.min(i, 5)], b = CAM[Math.min(i + 1, 5)], pa = place(i), pb = place(i + 1);
            if (i + 1 === ALL) b = CAM[4]; if (i === ALL) { a = CAM[4]; b = CAM[5]; } if (i > 0 && i < ALL) a = CAM[Math.min(i, 3)];
            var far = function(c) { return slim ? c[3] * 4 / ratio : c[2] * Math.max(1, 1.5 / ratio); }, look = [0, 1, 2].map(function(k) { return m.mix(pa[k], pb[k], t); });
            var state = {
                fold: [0, 1, 2, 3].map(function(k) { return 1 - m.ease(at, 0.14 + k * 0.12, 0.5 + k * 0.12); }), knot: 1 - m.ease(at, 0.04, 0.2), dishes: dishes.map(function(d) { return d.map(function(v) { return Math.round(v * 1000) / 1000; }); }),
                ground: table.hex(dark ? "#1d2925" : "#cfe0d6"), dim: dark ? 0.8 : 1, steam: m.calm ? 0 : 1, half: at < 1 ? 8.8 : 6.4, time: 0,
                cam: {yaw: m.mix(a[0], b[0], t) + m.mouse.x * 0.1 * sway, pitch: m.mix(a[1], b[1], t) + m.mouse.y * 0.04 * sway, dist: m.mix(far(a), far(b), t) + (i === 0 ? Math.sin(m.clamp((at - 0.1) / 0.9, 0, 1) * Math.PI) * (slim ? 9 : 6) : 0), at: look, x: slim ? 0 : m.mix(0.37, 0.27, open), y: slim ? (i === LAST - 1 ? m.mix(0.27, 0.2, t) : 0.27) : 0}
            };
            var still = JSON.stringify(state) + stage.offsetWidth + "x" + stage.offsetHeight, live = !m.calm && at < ALL + 0.7;
            if (still === key && !live) return;
            key = still;
            state.time = m.calm ? 1 : time / 1000;
            table.draw(state);
            box.classList.add("is_ready");
            if (box.classList.contains("is_pick") || at > ALL - 0.5) tags.forEach(function(tag) {
                var name = tag.getAttribute("data-dish"), s = seats[name], r = table.size[name], w = name === "egg" ? 1.2 : r, a = table.spot([s[0] - w, 0.1, s[1] - r]), b = table.spot([s[0] + w, 0.1, s[1] + r]);
                tag.style.cssText = "left:" + a[0].toFixed(1) + "px;top:" + a[1].toFixed(1) + "px;width:" + (b[0] - a[0]).toFixed(1) + "px;height:" + (b[1] - a[1]).toFixed(1) + "px";
            });
            if (at > LAST - 0.4) words.forEach(function(el, no) {
                var e = EMPTY[no], spot = e && e[slim ? 2 : 1];
                if (!spot) { el.style.display = "none"; return; }
                var k = slim ? 1.08 : 1.16, a = table.spot([spot[0] - k, 0.1, spot[1] - k]), b = table.spot([spot[0] + k, 0.1, spot[1] + k]);
                el.style.cssText = "left:" + a[0].toFixed(1) + "px;top:" + a[1].toFixed(1) + "px;width:" + (b[0] - a[0]).toFixed(1) + "px;height:" + (b[1] - a[1]).toFixed(1) + "px";
            });
        });
    }

    // 차림표: 이름에 마우스를 올리거나 누르면 사진이 바뀐다
    var menu = document.querySelector(".hs_menu");
    if (menu) {
        var pics = menu.querySelectorAll(".pics img"), rows = menu.querySelectorAll("li");
        rows.forEach(function(row, i) {
            var turn = function() { pics.forEach(function(p, k) { p.classList.toggle("is_on", k === i); }); rows.forEach(function(r) { r.classList.toggle("is_on", r === row); }); };
            row.addEventListener("mouseenter", turn); row.addEventListener("click", turn);
        });
        rows[0].classList.add("is_on");
    }
})(siteMotion);
