// 인테리어 테마 첫 화면의 움직임. 값은 biz/motion.js 가, 3D 방은 room.js 가 준다.
(function(m) {
    var html = document.documentElement;

    // 1. 도면이 방이 된다
    var box = document.querySelector(".in_room"), room = box && siteRoom(box.querySelector("canvas"));
    if (box && !room) box.classList.add("is_flat");
    if (room) {
        var hello = box.querySelector(".hello"), panels = [].slice.call(box.querySelectorAll(".pick")), hooks = [].slice.call(box.querySelectorAll(".hook")), total = box.querySelector(".total"), names = panels.map(function(el) { return el.getAttribute("data-room"); });
        var chosen = {}, at = 0, key = "", ORDER = [1, 0, 2]; // 새 글부터 가운데, 왼쪽, 오른쪽 액자
        var read = function(button) { var part = button.getAttribute("data-look").split(","); return {look: part[0].trim(), tint: room.hex((part[1] || "#cccccc").trim())}; };
        panels.forEach(function(panel, i) {
            var buttons = [].slice.call(panel.querySelectorAll("[data-look]"));
            if (!buttons.length) return;
            chosen[names[i]] = {button: buttons[0], now: read(buttons[0]), old: null, t: 1};
            buttons.forEach(function(button) {
                button.addEventListener("click", function() {
                    var one = chosen[names[i]];
                    if (one.button === button) return;
                    buttons.forEach(function(b) { b.setAttribute("aria-pressed", b === button); });
                    one.old = one.now; one.now = read(button); one.button = button; one.t = m.calm ? 1 : 0;
                    sum(true);
                });
            });
        });
        hooks.forEach(function(el) { var src = el.getAttribute("data-src"), no = ORDER[el.getAttribute("data-pic")]; if (!src) return; var img = new Image(); img.onload = function() { room.photo(no, img); key = ""; }; img.src = src; });

        // 지금까지 고른 것의 합계
        var shown = -1, sum = function(force) {
            var list = names.filter(function(name, i) { return name && chosen[name] && at > i + 0.75; });
            if (!force && list.length === shown) return;
            shown = list.length;
            var buttons = list.map(function(name) { return chosen[name].button; }), cash = 0, sell = buttons.filter(function(b) { return b.getAttribute("data-id"); });
            buttons.forEach(function(b) { cash += +b.getAttribute("data-price"); });
            total.querySelector("b").textContent = cash.toLocaleString() + "원";
            total.querySelector("span").textContent = buttons.map(function(b) { return b.getAttribute("data-name"); }).join(", ");
            total.querySelector("button").setAttribute("data-cart", sell.map(function(b) { return b.getAttribute("data-id"); }).join(","));
            total.querySelector("button").setAttribute("data-names", sell.map(function(b) { return b.getAttribute("data-name"); }).join("|"));
            total.classList.toggle("is_on", list.length > 0);
        };

        var LAST = panels.length; // 0 도면, 1 바닥, 2 벽, 3 가구, 4 조명, 5 액자
        // 카메라: 옆으로 돈 각도, 내려다보는 각도, 거리, 보는 곳, 화면에서 밀어 둘 곳
        var CAM = [[0, 1.553, 16.6, [0, 0, 0.1], 0.38], [0.78, 0.66, 16.6, [0, 0.75, 0], 0.33], [0.5, 0.44, 16, [0, 1.1, 0], 0.34], [0.92, 0.5, 15.6, [0, 1, 0], 0.34], [0.6, 0.34, 14.6, [0, 1.2, 0], 0.35], [-0.12, 0.06, 7.7, [-0.25, 1.45, -2.4], 0.36]];
        m.scene(box, function(p) {
            at = m.clamp(p / 0.965, 0, 1) * (LAST + 0.35);
            var now = at < 0.5 ? -1 : Math.min(LAST - 1, Math.floor(at - 0.42));
            hello.classList.toggle("is_off", at > 0.3);
            panels.forEach(function(el, i) { el.classList.toggle("is_on", i === now); });
            box.classList.toggle("is_wall", at > LAST - 0.32);
            sum();
        });

        var mix3 = function(a, b, t) { return [0, 1, 2].map(function(k) { return m.mix(a[k], b[k], t); }); }, BLUE = [35, 64, 201], over = false;
        m.tick(function(time, step) {
            var rect = box.getBoundingClientRect(), on_top = rect.top < 60 && rect.bottom > 40;
            if (!on_top && over) { over = false; html.classList.remove("is_deep"); }
            if (rect.bottom < 0 || rect.top > window.innerHeight) return;
            names.forEach(function(name) { if (chosen[name] && chosen[name].t < 1) chosen[name].t = Math.min(1, chosen[name].t + step / (name === "wall" ? 95 : 70)); });
            var i = Math.min(LAST - 1, Math.floor(at)), t = m.ease(at - i, 0.12, 0.78), a = CAM[i], b = CAM[i + 1], narrow = window.innerWidth < 769, ratio = window.innerWidth / Math.max(1, box.querySelector(".stage").offsetHeight);
            var dark = html.getAttribute("data-color") === "dark", rise = m.ease(at, 0.42, 0.98), night = m.ease(at, 3.35, 3.9), go = function(n, from, to) { return m.clamp((at - n + from) / (from + to), 0, 1); };
            var fit = function(c, k) { return narrow ? Math.max(c[2], (k === 0 ? 3.95 : k === LAST ? 2.15 : 3.8) * 4 / ratio) : c[2] * Math.max(1, 1.45 / ratio); };
            var one = function(name, n) { var c = chosen[name]; return c ? {look: c.now.look, tint: c.now.tint, old: c.old, go: Math.min(go(n, 0.42, 0.22), c.t)} : {look: "board", tint: [1, 1, 1], go: 0}; };
            var day = dark ? [24, 28, 40] : [231, 236, 245], back = mix3(mix3(BLUE, day, m.ease(at, 0.4, 0.9)), dark ? [10, 12, 22] : [25, 30, 56], night), deep = dark || at < 0.7 || night > 0.45;
            var wall = one("wall", 2), lamp = one("lamp", 4), sway = m.calm ? 0 : 1, flat = m.ease(at, 0, 0.6);
            var state = {
                rise: Math.max(0.004, rise), blue: 1 - m.ease(at, 0.45, 0.95), night: night, furn: go(3, 0.42, 0.3), pics: go(LAST, 0.5, 0.2), can: Math.min(m.ease(at, 1.5, 1.75), 1 - m.ease(at, 2.4, 2.6)),
                floor: one("floor", 1), wall: wall, sofa: one("sofa", 3), lamp: {look: lamp.look, tint: lamp.tint, go: lamp.go, on: m.ease(lamp.go, 0.72, 0.95) * m.ease(at, 3.6, 4)},
                grid: m.mix(1, 0.4, m.ease(at, 0.5, 1)) * (1 - night * 0.6), plan: m.mix(m.calm ? 1 : m.ease(time, 200, 1400), 0.75, m.ease(at, 0.6, 1)) * (1 - m.ease(at, 1.2, 1.8) * 0.45),
                line: mix3([1, 1, 1], dark ? [0.6, 0.68, 1] : [0.16, 0.27, 0.8], m.ease(at, 0.45, 0.9)), back: back.map(function(v) { return v / 255; }),
                cam: {yaw: m.mix(a[0], b[0], t) + m.mouse.x * 0.14 * flat * sway, pitch: m.mix(a[1], b[1], t) + m.mouse.y * 0.05 * flat * sway, dist: m.mix(fit(a, i), fit(b, i + 1), t), at: mix3(a[3], b[3], t), x: narrow ? 0 : m.mix(a[4], b[4], t), y: narrow ? (at < 1 ? m.mix(0.27, 0.36, at) : 0.36) : m.mix(0, -0.02, t)}
            };
            if (night > 0) state.line = mix3(state.line, [0.6, 0.68, 1], night);
            if (wall.old && chosen.wall.t >= 1) state.wall.old = null;
            var next = JSON.stringify(state) + canvasSize();
            if (next === key) return;
            key = next;
            box.style.setProperty("--back", "rgb(" + back.map(Math.round).join(",") + ")");
            box.classList.toggle("is_deep", deep);
            if (on_top) { over = true; html.classList.toggle("is_deep", deep); }
            room.draw(state);
            if (at > LAST - 1.3) hooks.forEach(function(el) {
                var p = room.pics[ORDER[el.getAttribute("data-pic")]], a = room.spot([p[0] - p[2] / 2, p[1] + p[3] / 2, -2.45]), b = room.spot([p[0] + p[2] / 2, p[1] - p[3] / 2, -2.45]);
                el.style.cssText = "left:" + a[0].toFixed(1) + "px;top:" + a[1].toFixed(1) + "px;width:" + (b[0] - a[0]).toFixed(1) + "px;height:" + (b[1] - a[1]).toFixed(1) + "px";
            });
        });
        var canvasSize = function() { return window.innerWidth + "x" + window.innerHeight; };
    }

    // 2. 비용 어림
    var cost = document.querySelector(".in_cost");
    if (cost) {
        var range = cost.querySelector("input"), size = cost.querySelector("output"), sumEl = cost.querySelector("strong"), shownCost = parseInt(sumEl.textContent.replace(/\D/g, ""), 10), goal = shownCost;
        var count = function() {
            goal = 0; size.textContent = range.value; range.style.setProperty("--x", (range.value - range.min) / (range.max - range.min));
            cost.querySelectorAll("[data-cost]").forEach(function(b) { if (b.getAttribute("aria-pressed") === "true") goal += b.getAttribute("data-cost") * (b.getAttribute("data-by") === "평" ? range.value : 1); });
        };
        range.addEventListener("input", count);
        cost.querySelectorAll("[data-cost]").forEach(function(b) { b.addEventListener("click", function() { b.setAttribute("aria-pressed", b.getAttribute("aria-pressed") !== "true"); count(); }); });
        count();
        m.tick(function(time, step) { if (shownCost === goal) return; shownCost += (goal - shownCost) * (m.calm ? 1 : 0.18 * step); if (Math.abs(goal - shownCost) < 1) shownCost = goal; sumEl.textContent = Math.round(shownCost).toLocaleString(); });
    }
})(siteMotion);
