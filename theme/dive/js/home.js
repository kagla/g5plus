// 다이빙 테마 첫 화면의 움직임. 값은 biz/motion.js 가, 3D 바다는 sea.js 가 준다.
(function(m) {
    var html = document.documentElement, mix = m.mix, ease = m.ease, clamp = m.clamp;
    var mix3 = function(a, b, t) { return [0, 1, 2].map(function(k) { return mix(a[k], b[k], t); }); };
    var all = function(box, q) { return [].slice.call(box.querySelectorAll(q)); };

    // 1. 물 위에서 시작해 줄을 따라 내려갔다가, 저녁 바다로 올라온다
    var box = document.querySelector(".dv_sea"), sea = box && siteSea(box.querySelector("canvas"), box.getAttribute("data-name"));
    if (box && !sea) html.classList.add("is_flat");
    if (sea) {
        var stage = box.querySelector(".stage"), hello = box.querySelector(".hello"), panels = all(box, ".pick"), total = box.querySelector(".total"), meter = box.querySelector(".meter"), cards = all(box, ".log");
        // 멈추는 곳: 물 위, 물안경(수면), 수심 차례로 글과 오리발, 라이트(바닥), 다시 물 위
        var stops = cards.map(function(el, i) { return {el: el, y: -parseFloat(el.getAttribute("data-depth")), side: i % 2 ? -1 : 1}; });
        stops.push({name: "fin", y: -parseFloat(box.getAttribute("data-fin"))}); stops.sort(function(a, b) { return b.y - a.y; });
        stops = [{name: "hello", y: 1.25}, {name: "mask", y: 0.02}].concat(stops, [{name: "lamp", y: -17.2}, {name: "end", y: 1.1}]);
        stops.forEach(function(s, i) { s.at = i === stops.length - 1 ? i + 0.75 : i; });
        var WHEN = {}, LAMP = stops[stops.length - 2].at, END = stops[stops.length - 1].at, at = 0; stops.forEach(function(s) { if (s.name) WHEN[s.name] = s.at; });

        // 고른 장비
        var names = panels.map(function(el) { return el.getAttribute("data-part"); }), chosen = {}, BASE = {mask: "one,#10151c", fin: "fin,#f0401f", lamp: "wide,#fff0d8"};
        var read = function(text) { var p = text.split(","); return {look: p[0].trim(), tint: sea.hex(p[1] || "#cccccc")}; };
        Object.keys(BASE).forEach(function(name) { var one = read(BASE[name]); chosen[name] = {now: one, old: one, t: 1}; });
        panels.forEach(function(panel, i) {
            var buttons = all(panel, "[data-look]"), one = chosen[names[i]];
            if (!buttons.length) return;
            one.button = buttons[0]; one.now = one.old = read(buttons[0].getAttribute("data-look"));
            buttons.forEach(function(b) {
                b.addEventListener("click", function() {
                    if (one.button === b) return;
                    buttons.forEach(function(x) { x.setAttribute("aria-pressed", x === b); });
                    one.old = one.now; one.now = read(b.getAttribute("data-look")); one.button = b; one.t = m.calm ? 1 : 0;
                    sum(true);
                });
            });
        });
        var shown = -1, sum = function(force) {
            var list = names.filter(function(name) { return name && chosen[name].button && at > WHEN[name] - 0.5; });
            if (!force && list.length === shown) return;
            shown = list.length;
            var buttons = list.map(function(name) { return chosen[name].button; }), cash = 0, sell = buttons.filter(function(b) { return b.getAttribute("data-id"); }), cart = total.querySelector("button");
            buttons.forEach(function(b) { cash += +b.getAttribute("data-price"); });
            total.querySelector("b").textContent = cash.toLocaleString() + "원";
            total.querySelector("span").textContent = buttons.map(function(b) { return b.getAttribute("data-name"); }).join(", ");
            cart.setAttribute("data-cart", sell.map(function(b) { return b.getAttribute("data-id"); }).join(","));
            cart.setAttribute("data-names", sell.map(function(b) { return b.getAttribute("data-name"); }).join("|"));
        };

        // 공기통 두드리기: 쇳소리를 만들고 물고기가 흩어진다
        var sound = null, burst = 0;
        meter.querySelector("button").addEventListener("click", function() {
            burst = 1;
            var Audio = window.AudioContext || window.webkitAudioContext;
            if (!Audio) return;
            sound = sound || new Audio(); if (sound.state === "suspended") sound.resume();
            [0, 0.17, 0.34].forEach(function(late) { [[1240, 0.12, 0.5], [2875, 0.13, 0.34], [4410, 0.07, 0.2], [6900, 0.03, 0.09]].forEach(function(row) {
                var o = sound.createOscillator(), g = sound.createGain(), t = sound.currentTime + late;
                o.frequency.value = row[0]; g.gain.setValueAtTime(0.0001, t); g.gain.exponentialRampToValueAtTime(row[1], t + 0.003); g.gain.exponentialRampToValueAtTime(0.0001, t + row[2]);
                o.connect(g); g.connect(sound.destination); o.start(t); o.stop(t + row[2] + 0.05);
            }); });
        });

        m.scene(box, function(p) {
            at = clamp(p / 0.98, 0, 1) * (END + 0.25);
            hello.classList.toggle("is_off", at > 0.28);
            var any = false;
            panels.forEach(function(el, i) { var w = names[i] ? WHEN[names[i]] : END, on = at > w - (names[i] ? 0.4 : 0.22) && (!names[i] || at < w + 0.4); el.classList.toggle("is_on", on); any = any || on; });
            total.classList.toggle("is_on", any); box.classList.toggle("is_pick", any); box.classList.toggle("is_in", at > 0.75);
            sum();
        });

        // 하늘과 물빛: 낮, 저녁. 어두운 화면에서는 해가 진 뒤에 시작한다
        var C = sea.hex;
        var DAY = {low: C("#dff1fb"), high: C("#4fa9ea"), hills: C("#4d7f8c"), sun: [-0.35, 0.8, -0.45], sunC: [1.15, 1.05, 0.88], amb: [0.55, 0.62, 0.72], bounce: [0.2, 0.3, 0.36], water: [0.03, 0.45, 0.7], light: 1, evening: 0};
        var DUSK = {low: C("#ffc58f"), high: C("#6d7fc4"), hills: C("#5f4c74"), sun: [-0.3, 0.13, -1], sunC: [1.5, 0.7, 0.3], amb: [0.5, 0.44, 0.52], bounce: [0.32, 0.22, 0.22], water: [0.05, 0.34, 0.55], light: 0.62, evening: 1};
        var BLUE = {low: C("#7f9fd6"), high: C("#1d3a80"), hills: C("#22395f"), sun: [-0.35, 0.8, -0.45], sunC: [0.36, 0.42, 0.56], amb: [0.26, 0.32, 0.46], bounce: [0.1, 0.14, 0.2], water: [0.03, 0.36, 0.66], light: 0.5, evening: 0.8};
        // 어두운 화면의 끝: 해가 거의 넘어간 바다
        var NIGHT = {low: C("#d9825f"), high: C("#27306b"), hills: C("#2c2947"), sun: [-0.3, 0.05, -1], sunC: [1.1, 0.42, 0.2], amb: [0.3, 0.28, 0.4], bounce: [0.18, 0.13, 0.16], water: [0.04, 0.3, 0.55], light: 0.46, evening: 1};
        var blend = function(a, b, t) { var o = {}; for (var k in a) o[k] = typeof a[k] === "number" ? mix(a[k], b[k], t) : mix3(a[k], b[k], t); return o; };

        // 카메라: 눈의 자리, 옆으로 돌린 각도, 내려다보는 각도, 화면에서 밀어 둘 곳, 렌즈. 짝: 자리, 보는 쪽, 숙인 각도
        var CAM = {hello: [[-0.3, 1.25, 6.5], 0.12, 0.12, 0.16, 1.75], mask: [[-0.3, 0.02, 5], 0.12, -0.05, 0.06, 1.6], log: [[0, 0, 4.7], 0.05, 0, 0, 1.75], fin: [[0.1, 0.1, 4.5], 0.12, -0.04, 0.2, 1.75], lamp: [[0.35, 0, 2.9], 0.36, -0.2, 0.22, 1.75], end: [[-0.3, 1.1, 6.5], 0.2, -0.02, 0.16, 1.75]};
        var PAL = {hello: [[1.2, -2.2, -2], 0.4, -0.2], mask: [[1.5, -1.5, -0.2], 2.7, -0.25], fin: [[1.05, -0.6, 1.8], 1.12, -0.62], lamp: [[3.7, 0.75, -2.5], 2.9, -0.2], end: [[1.9, -0.12, -1.6], 0.15, 0.05]};
        var pose = function(s, narrow) { var c = CAM[s.name || "log"]; return {eye: [c[0][0], c[0][1] + (s.name === "hello" || s.name === "mask" || s.name === "end" ? 0 : s.y), c[0][2]], yaw: c[1], pitch: c[2] + (narrow && s.name === "hello" ? 0.08 : 0), x: narrow ? 0 : c[3], y: narrow && s.name && s.name !== "hello" ? 0.36 : 0, lens: narrow && s.name === "hello" ? 1.5 : c[4]}; };
        var mate = function(s, narrow) { if (s.name) { var p = PAL[s.name], wet = s.name === "fin" || s.name === "lamp"; var near = narrow && s.name === "fin"; return {at: [near ? 0.42 : p[0][0], p[0][1] + (wet ? s.y : 0) - (near ? 0.3 : 0), near ? 0.7 : p[0][2]], yaw: p[1], pitch: p[2]}; } return {at: [-s.side * (narrow ? 0.7 : 1.9), s.y - (narrow ? 1.25 : 0.95), -0.7], yaw: s.side > 0 ? -0.25 : 3.4, pitch: -0.16}; };

        var S = Math.sin, X = [1, 0, 0], Y = [0, 1, 0], Z = [0, 0, 1], T = sea.times, M = sea.move, R = sea.spin;
        var diver = function(o, t) {
            var B = T(M(o.at[0], o.at[1] + S(t * 0.8) * 0.04, o.at[2]), T(R(Y, o.yaw), R(Z, o.pitch + S(t * 0.6) * 0.03))), list = [["body", B]];
            [-1, 1].forEach(function(s) {
                var f = t * 3.6 + (s > 0 ? Math.PI : 0), hip = T(B, T(M(-0.05, -0.01, s * 0.088), T(R(Y, s * 0.05), R(Z, -S(f) * 0.22)))), knee = T(hip, T(M(-0.43, 0, 0), R(Z, -0.13 - 0.16 * S(f - 1.1)))), foot = T(knee, T(M(-0.42, 0, 0), R(Z, 0.12)));
                list.push(["thigh", hip], ["shin", knee], ["fin", foot, Math.cos(f - 1.3) * 0.9]);
            });
            return list;
        };
        var turtle = function(t) {
            var a = t * 0.09 + 0.6, B = T(M(-1.2 + Math.cos(a) * 3.6, -10.4 + S(a * 2) * 1.2, -4 - S(a) * 2.4), T(R(Y, a + Math.PI / 2 + 0.12), R(Z, Math.cos(a * 2) * 0.22))), flap = S(t * 1.5) * 0.5, list = [["shell", B]];
            [-1, 1].forEach(function(s) { var turn = R(X, s > 0 ? 0 : Math.PI); list.push(["flipper", T(B, T(M(0.27, -0.01, s * 0.2), T(R(X, -s * flap), turn)))], ["paddle", T(B, T(M(-0.36, -0.02, s * 0.16), T(R(X, s * flap * 0.4), turn)))]); });
            return list;
        };

        // 물안경의 테: 화면을 덮은 판에 창을 뚫는다
        var skin = box.querySelector(".mask .skin"), rim = box.querySelector(".mask .rim"), masked = "";
        var frame = function(vw, vh, narrow) {
            var one = chosen.mask, look = one.t < 0.5 ? one.old.look : one.now.look, hop = m.calm ? 0 : one.t < 0.5 ? ease(one.t, 0, 0.5) : 1 - ease(one.t, 0.5, 1), k = 1 + 1.5 * (1 - ease(at, 0.42, 0.88)) + 1.5 * ease(at, 1.3, 1.8), key = [vw, vh, look, hop.toFixed(3), k.toFixed(3)].join();
            if (key === masked) return;
            masked = key; box.classList.toggle("is_mask", k < 2.45);
            if (k >= 2.45) return;
            var a = Math.min(vw * (narrow ? 0.465 : 0.455), vh * 1.05) * k, b = Math.min(vh * (narrow ? 0.3 : 0.435), a * (narrow ? 1.1 : 0.62)) * k, cx = vw / 2, cy = vh * (narrow ? 0.34 : 0.475) + hop * vh * 0.5, r = b * 0.62, P = function() { return [].map.call(arguments, function(v) { return typeof v === "number" ? v.toFixed(1) : v; }).join(" "); }, d = "";
            if (look === "two") [-1, 1].forEach(function(s) { var x = function(v) { return cx + s * v; }, g = a * 0.045, q = a * 0.36; d += P("M", x(g + r * 0.5), cy - b, "L", x(a - r), cy - b, "Q", x(a), cy - b, x(a), cy - b + r, "L", x(a), cy + b - r, "Q", x(a), cy + b, x(a - r), cy + b, "L", x(g + q), cy + b, "C", x(g + q * 0.45), cy + b, x(g), cy + b * 0.45, x(g), cy, "L", x(g), cy - b + r * 0.5, "Q", x(g), cy - b, x(g + r * 0.5), cy - b, "Z"); });
            else { var n = a * 0.16, h = b * 0.44; d = P("M", cx - a + r, cy - b, "L", cx + a - r, cy - b, "Q", cx + a, cy - b, cx + a, cy - b + r, "L", cx + a, cy + b - r, "Q", cx + a, cy + b, cx + a - r, cy + b, "L", cx + n * 2.2, cy + b, "C", cx + n * 1.1, cy + b, cx + n, cy + b - h, cx, cy + b - h, "C", cx - n, cy + b - h, cx - n * 1.1, cy + b, cx - n * 2.2, cy + b, "L", cx - a + r, cy + b, "Q", cx - a, cy + b, cx - a, cy + b - r, "L", cx - a, cy - b + r, "Q", cx - a, cy - b, cx - a + r, cy - b, "Z"); }
            stage.querySelector(".mask").style.opacity = 1 - ease(at, 1.28, 1.56); skin.setAttribute("d", P("M", 0, 0, "H", vw, "V", vh, "H", 0, "Z") + d); rim.setAttribute("d", d); box.setAttribute("data-mask", look);
        };

        var over = false, sleepy = 0, count = 0, quality = 1, number = meter.querySelector("b"), word = meter.querySelector("span"), told = "", clock = 12;
        var GIL = ["수면", "한 길", "두 길", "세 길", "네 길", "다섯 길", "여섯 길", "일곱 길", "여덟 길", "아홉 길", "열 길"], CW = 2, CH = 1.56, WIDE = window.innerWidth < 769 ? 300 : 440;
        var AIM = {wide: [0.79, 0.96], spot: [0.958, 0.985]};

        m.tick(function(time, step) {
            var rect = box.getBoundingClientRect(), on_top = rect.top < 60 && rect.bottom > 40;
            if (!on_top && over) { over = false; html.classList.remove("is_deep"); }
            if (rect.bottom < 0 || rect.top > window.innerHeight) return;
            if (!m.calm) clock += step * 0.0167;
            burst *= Math.pow(0.975, step); if (burst < 0.002) burst = 0;
            Object.keys(chosen).forEach(function(name) { if (chosen[name].t < 1) chosen[name].t = Math.min(1, chosen[name].t + step / 40); });

            var vw = stage.offsetWidth, vh = stage.offsetHeight, ratio = vw / Math.max(1, vh), narrow = window.innerWidth < 769 || ratio < 0.92, dark = html.getAttribute("data-color") === "dark", live = m.calm ? 0 : 1, i, k;
            for (i = 0; i < stops.length - 2 && at >= stops[i + 1].at; i++);
            var A = stops[i], B = stops[i + 1], last = i === stops.length - 2, t = last ? ease(at, A.at + 0.42, B.at - 0.1) : ease((at - A.at) / (B.at - A.at), 0.16, 0.86), a = pose(A, narrow), b = pose(B, narrow), cam = {eye: mix3(a.eye, b.eye, t), yaw: mix(a.yaw, b.yaw, t), pitch: mix(a.pitch, b.pitch, t), x: mix(a.x, b.x, t), y: mix(a.y, b.y, t), lens: mix(a.lens, b.lens, t)};
            cam.eye[1] = mix(A.y, B.y, t); if (ratio > 0.92 && ratio < 1.5) cam.eye[2] *= 1 + (1.5 - ratio) * 0.5;
            if (last) cam.pitch += S(t * 3.14) * 0.62; // 올라갈 때는 위를 본다
            var sink = ease(-cam.eye[1], 0.3, 2); cam.yaw += (m.mouse.x * 0.07 + S(clock * 0.21) * 0.025 * sink) * live; cam.pitch += (-m.mouse.y * 0.035 + S(clock * 0.34) * 0.012 * sink) * live; cam.eye[1] += S(clock * 0.7) * 0.03 * live * (cam.eye[1] > 0.5 ? 1.6 : 0.5); cam.eye[0] += S(clock * 0.28) * 0.07 * sink * live;

            var float = 1 - ease(Math.abs(at - 1), 0.25, 0.6); cam.eye[1] += float * (sea.wave(cam.eye[0], cam.eye[2] - 0.3, clock) + 0.045); // 수면에서는 물결을 따라 오르내려 배가 늘 보인다
            var sky = blend(dark ? BLUE : DAY, dark ? NIGHT : DUSK, last ? ease(at, A.at + 0.35, B.at - 0.25) : 0), o1 = mate(A, narrow), o2 = mate(B, narrow), turn = o2.yaw - o1.yaw, pal = {at: mix3(o1.at, o2.at, t), yaw: o1.yaw + turn * t, pitch: mix(o1.pitch, o2.pitch, t) - S(t * 3.14) * (last ? -0.7 : 0.25)};
            if (last) pal.at[0] += S(t * 3.14) * 1.2;
            var on = ease(at, LAMP - 0.3, LAMP - 0.05) * (1 - ease(at, LAMP + 0.42, LAMP + 0.7)), l = chosen.lamp, shade = ease(at, LAMP - 0.9, LAMP - 0.2) * (1 - ease(at, LAMP + 0.4, LAMP + 0.8)); sky.light *= 1 - 0.34 * shade;
            var touch = window.matchMedia("(hover: none)").matches, mx = touch ? S(clock * 0.55) * 0.55 : m.mouse.x, my = touch ? S(clock * 0.83) * 0.4 : m.mouse.y, yaw = cam.yaw + (narrow ? 0 : -cam.x / cam.lens * ratio * 0.8) + mx * 0.34 * live, pitch = cam.pitch - (narrow ? cam.y / cam.lens * 0.8 : 0) - my * 0.24 * live;
            var bob = function(x, z) { return sea.wave(x, z, clock); }, tilt = bob(4.9, -5) - bob(3.4, -5);
            var state = {
                time: clock, cam: cam, tint: mix3(chosen.fin.old.tint, chosen.fin.now.tint, ease(chosen.fin.t, 0, 1)), burst: burst, air: 0, on: on, back: [0, 0, 0],
                lampP: [cam.eye[0] + 0.3, cam.eye[1] - 0.22, cam.eye[2]], lampD: [S(yaw) * Math.cos(pitch), S(pitch), -Math.cos(yaw) * Math.cos(pitch)], lampC: mix3(l.old.tint, l.now.tint, l.t), lampA: [0, 1].map(function(n) { return mix((AIM[l.old.look] || AIM.wide)[n], (AIM[l.now.look] || AIM.wide)[n], ease(l.t, 0, 1)); }),
                parts: [["boat", T(M(narrow ? 1.7 : 4.4, bob(4.4, -5) * 0.7, -5.2), T(R(Y, Math.PI - 0.5), T(R(X, tilt * 0.25), R(Z, tilt * 0.2))))], ["buoy", T(M(0, bob(0, 0), 0), R(Z, S(clock * 1.1) * 0.08))]].concat(diver(pal, clock)),
                herds: [["silver", [-1.6, -9.4, -4.8], [4.4, 4.4, 0.22, 0.5]], ["rosy", [sea.GARDEN[0] + 0.2, sea.GARDEN[1] + 1.25, sea.GARDEN[2] + 0.2], [1.9, 1.1, 0.3, 0]], ["yellow", [4.6, -7.6, -4.4], [2.4, 1.8, -0.25, 0]], ["clown", [sea.GARDEN[0] - 0.55, sea.GARDEN[1] + 0.36, sea.GARDEN[2] + 1.62], [0.24, 0.16, 0.7, 0]]],
                foam: []
            };
            for (k in sky) state[k] = sky[k];
            if (cam.eye[1] < 0.6) {
                if (sink > 0 && !last) state.parts = state.parts.concat(turtle(clock)); else if (last && t < 0.4) state.parts = state.parts.concat(turtle(clock));
                var head = [Math.cos(pal.yaw) * Math.cos(pal.pitch), S(pal.pitch), -S(pal.yaw) * Math.cos(pal.pitch)]; state.foam.push([[0, 1, 2].map(function(n) { return pal.at[n] + head[n] * 0.86; }), [0.2, 6, 0.17, 1]]);
                if (last) state.foam.push([[cam.eye[0], cam.eye[1] - 3, cam.eye[2] - 2.6], [3.4, 7, 0.4, 1.5 * S(clamp(t, 0, 1) * 3.14)]]);
            }
            sea.draw(state);
            frame(vw, vh, narrow);
            // 느린 기기에서는 그림을 조금 작게 그린다
            if (step < 4) { sleepy += step; if (++count === 50) { if (sleepy / count > 1.75 && quality > 0.55) { quality *= 0.84; sea.quality(quality); } sleepy = count = 0; } }

            // 글씨 색: 물이 밝은 동안은 검게, 깊어지면 희게
            var D = Math.max(0, -cam.eye[1]), glare = cam.eye[1] > 0 ? 0.6 * (dark ? 0.2 : 1) : (0.715 * sky.water[1] * Math.exp(-0.055 * D) + 0.072 * sky.water[2] * Math.exp(-0.026 * D)) * sky.light, deep = glare < 0.185;
            if (box.classList.contains("is_deep") !== deep) box.classList.toggle("is_deep", deep);
            if (on_top) { over = true; html.classList.toggle("is_deep", deep); }
            var text = D.toFixed(1); if (text !== told) { told = text; number.textContent = text; word.textContent = GIL[Math.min(10, Math.floor(D / 1.8 + 0.12))]; }

            stops.forEach(function(s) {
                if (!s.el) return;
                var spot = at > 1.2 && at < LAMP - 0.35 && Math.abs(s.y - cam.eye[1]) < 5 ? sea.spot([s.side * (narrow ? 0.12 : 1.13), s.y, 0.05], cam.lens) : null;
                s.el.classList.toggle("is_on", !!spot);
                if (!spot) return;
                var w = Math.min(spot[2] * CW, vw * 0.84);
                s.el.style.width = WIDE + "px"; s.el.style.height = WIDE * CH / CW + "px"; s.el.style.setProperty("--side", s.side);
                s.el.style.transform = "translate(" + spot[0].toFixed(1) + "px," + spot[1].toFixed(1) + "px) rotate(" + (S(clock * 0.7 + s.y) * 0.9 * live).toFixed(2) + "deg) scale(" + (w / WIDE).toFixed(4) + ") translate(-50%,-50%)"; s.el.tabIndex = Math.abs(s.y - cam.eye[1]) < 1.6 ? 0 : -1;
            });
        });
    }

    // 2. 달마다의 물 온도
    var year = document.querySelector(".dv_year");
    if (year) {
        var months = all(year, "button"), out = function(name) { return year.querySelector('[data-out="' + name + '"]'); };
        var pick = function(b) { months.forEach(function(x) { x.setAttribute("aria-pressed", x === b); }); out("month").textContent = months.indexOf(b) + 1; ["temp", "wear", "note"].forEach(function(name) { out(name).textContent = b.getAttribute("data-" + name); }); year.style.setProperty("--t", b.getAttribute("data-temp")); };
        months.forEach(function(b) { b.addEventListener("click", function() { pick(b); }); b.addEventListener("mouseenter", function() { pick(b); }); });
        pick(year.querySelector('[aria-pressed="true"]') || months[0]);
    }

    // 3. 마지막: 숨 방울이 올라간다
    var end = document.querySelector(".dv_last"), ink = end && end.querySelector("canvas"), pen = ink && ink.getContext("2d");
    if (pen) {
        var S2 = Math.sin, drops = [], n; for (n = 0; n < 46; n++) drops.push([Math.random(), Math.random(), 0.16 + Math.pow(Math.random(), 3), Math.random() * 6]);
        var still = false;
        m.tick(function(time) {
            var r = end.getBoundingClientRect(); if (r.bottom < 0 || r.top > window.innerHeight || still) return;
            var q = Math.min(2, window.devicePixelRatio || 1), W = end.offsetWidth, H = end.offsetHeight; if (ink.width !== Math.round(W * q)) { ink.width = Math.round(W * q); ink.height = Math.round(H * q); }
            pen.setTransform(q, 0, 0, q, 0, 0); pen.clearRect(0, 0, W, H); still = m.calm;
            var puff = Math.max(0, S2(time * 0.0009)); // 내쉬는 동안 더 굵다
            drops.forEach(function(d, i) { var y = 1 - (d[1] + time * 0.00005 * (0.5 + d[2])) % 1, size = d[2] * Math.min(W, 1300) * 0.028 * (0.7 + 0.5 * (1 - y)) * (0.86 + 0.24 * puff), x = W * (0.62 + (d[0] - 0.5) * (0.2 + 0.5 * (1 - y))) + S2(time * 0.001 + d[3]) * 12; pen.beginPath(); pen.ellipse(x, y * (H + 80) - 40, size, size * 0.88, 0, 0, 6.284); pen.strokeStyle = "rgba(190,232,248," + (0.24 + d[2] * 0.4) + ")"; pen.lineWidth = 1 + size * 0.05; pen.stroke(); pen.beginPath(); pen.ellipse(x - size * 0.34, y * (H + 80) - 40 - size * 0.36, size * 0.2, size * 0.1, -0.7, 0, 6.284); pen.fillStyle = "rgba(255,255,255,0.7)"; pen.fill(); });
        });
    }
})(siteMotion);
