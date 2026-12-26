// 자전거 테마 첫 화면의 움직임. 값은 biz/motion.js 가, 3D 자전거와 길은 ride.js 가 준다.
(function(m) {
    var html = document.documentElement, mix = m.mix, ease = m.ease, clamp = m.clamp;
    var mix3 = function(a, b, t) { return [0, 1, 2].map(function(k) { return mix(a[k], b[k], t); }); };
    var all = function(box, q) { return [].slice.call(box.querySelectorAll(q)); };

    // 1. 흩어진 부품이 자전거가 되고, 강변을 달려 가게에 닿는다
    var box = document.querySelector(".bk_ride"), signs = box ? all(box, ".sign") : [], N = signs.length;
    var W = 2.4, H = 1.72, posts = signs.map(function(el, i) { return {at: 22 + i * 24, z: 3.15, y: 1.85, w: W, h: H}; }), LAMP = 5 + N, END = 6 + N, SHOP = 22 + N * 24 + 42;
    var ride = box && siteRide(box.querySelector("canvas"), posts, SHOP, box.getAttribute("data-name"));
    if (box && !ride) html.classList.add("is_flat");
    if (ride) {
        var hello = box.querySelector(".hello"), panels = all(box, ".pick"), total = box.querySelector(".total"), meter = box.querySelector(".meter"), stage = box.querySelector(".stage");
        var names = panels.map(function(el) { return el.getAttribute("data-part"); }), WHEN = {frame: 1, wheel: 2, bar: 3, lamp: LAMP}, chosen = {}, at = 0, key = "", ring = 0;
        var read = function(b) { var p = b.getAttribute("data-look").split(","), q = (b.getAttribute("data-back") || "").split(","); return {look: p[0].trim(), tint: ride.hex(p[1] || "#cccccc"), back: ride.hex(q[0] || "#d8d0ff"), dark: ride.hex(q[1] || "#2a2440")}; };
        panels.forEach(function(panel, i) {
            var buttons = all(panel, "[data-look]");
            if (!buttons.length) return;
            chosen[names[i]] = {button: buttons[0], now: read(buttons[0]), old: read(buttons[0]), t: 1};
            buttons.forEach(function(b) {
                b.addEventListener("click", function() {
                    var one = chosen[names[i]];
                    if (one.button === b) return;
                    buttons.forEach(function(x) { x.setAttribute("aria-pressed", x === b); });
                    one.old = one.now; one.now = read(b); one.button = b; one.t = m.calm ? 1 : 0;
                    sum(true);
                });
            });
        });
        ["frame", "wheel", "bar", "lamp"].forEach(function(name) { if (!chosen[name]) { var c = {look: {frame: "frame", wheel: "wall", bar: "flat", lamp: "lamp"}[name], tint: ride.hex({frame: "#ef4a27", wheel: "#1d1d1f", bar: "#24272e", lamp: "#ffcf87"}[name]), back: ride.hex("#d8d0ff"), dark: ride.hex("#2a2440")}; chosen[name] = {now: c, old: c, t: 1}; } });

        // 지금까지 붙인 것의 합계
        var shown = -1, sum = function(force) {
            var list = names.filter(function(name) { return name && chosen[name].button && at > WHEN[name] - 0.55; });
            if (!force && list.length === shown) return;
            shown = list.length;
            var buttons = list.map(function(name) { return chosen[name].button; }), cash = 0, sell = buttons.filter(function(b) { return b.getAttribute("data-id"); }), cart = total.querySelector("button");
            buttons.forEach(function(b) { cash += +b.getAttribute("data-price"); });
            total.querySelector("b").textContent = cash.toLocaleString() + "원";
            total.querySelector("span").textContent = buttons.map(function(b) { return b.getAttribute("data-name"); }).join(", ");
            cart.setAttribute("data-cart", sell.map(function(b) { return b.getAttribute("data-id"); }).join(","));
            cart.setAttribute("data-names", sell.map(function(b) { return b.getAttribute("data-name"); }).join("|"));
            total.classList.toggle("is_on", list.length > 0);
        };

        // 종소리: 놋쇠 종을 두 번 치는 소리를 만든다
        var sound = null;
        meter.querySelector("button").addEventListener("click", function() {
            ring = performance.now(); key = "";
            var Audio = window.AudioContext || window.webkitAudioContext;
            if (!Audio) return;
            sound = sound || new Audio(); if (sound.state === "suspended") sound.resume();
            [0, 0.13].forEach(function(late) { [[2093, 0.2, 1.5], [2101, 0.14, 1.3], [5274, 0.09, 0.7], [8372, 0.035, 0.3]].forEach(function(row) {
                var o = sound.createOscillator(), g = sound.createGain(), t = sound.currentTime + late;
                o.frequency.value = row[0]; g.gain.setValueAtTime(0.0001, t); g.gain.exponentialRampToValueAtTime(row[1], t + 0.004); g.gain.exponentialRampToValueAtTime(0.0001, t + row[2]);
                o.connect(g); g.connect(sound.destination); o.start(t); o.stop(t + row[2] + 0.05);
            }); });
        });

        m.scene(box, function(p) {
            at = clamp(p / 0.975, 0, 1) * (END + 0.3);
            hello.classList.toggle("is_off", at > 0.3);
            panels.forEach(function(el, i) { var w = names[i] ? WHEN[names[i]] : END; el.classList.toggle("is_on", at > w - 0.55 && (w === END ? at > w - 0.25 : at < w + (w === LAMP ? 0.4 : 0.45))); });
            box.classList.toggle("is_ride", at > 4 && at < END - 0.25);
            box.classList.toggle("is_road", at > 3.9);
            sum();
        });

        // 붙기 전의 자리(제자리에서 얼마나 떨어져 있는지)와 돌아간 각도, 붙는 때
        var AWAY = {
            frame: [[0.02, 0.05, 0], [0.12, 0.35, 0.2], 0.35, 0.9], fork: [[0.62, -0.02, 0.3], [0.2, 0.5, -0.5], 0.45, 0.98],
            wheelF: [[0.62, 0.72, -0.3], [0.1, 0.75, 0], 1.38, 1.9], wheelR: [[-0.72, 0.02, 0.5], [-0.1, -0.7, 0], 1.45, 2],
            bar: [[-0.02, 0.5, 0.25], [0.2, 0.5, 0.25], 2.4, 2.88], seat: [[-0.42, 0.4, 0.1], [0.3, 0.7, 0.35], 2.48, 2.96], bell: [[0.42, 0.42, 0.2], [0.5, 0, 0.6], 2.72, 3.1],
            crank: [[0.12, -0.12, 0.85], [0.1, 0.6, 0.3], 2.9, 3.3], chain: [[-0.35, -0.1, 0.75], [0.25, 0.5, 0.15], 3.08, 3.42], lamp: [[0.78, 0.12, 0.45], [0, -0.7, 0.25], 3.25, 3.6]
        };
        var HOME = {frame: [0.02, 0.55, 0], fork: [0.47, 0.62, 0], bar: ride.BAR, seat: ride.SEAT, bell: [ride.BAR[0], ride.BAR[1] + 0.02, -0.075], chain: [-0.2, 0.31, 0.047], lamp: [0.49, 0.89, 0]};
        var back = function(t) { t = clamp(t, 0, 1); var s = 1.3, q = t - 1; return 1 + (s + 1) * q * q * q + s * q * q; }; // 살짝 지나쳤다가 돌아온다
        var S = Math.sin, STEER = [ride.HEAD[1][0] - ride.HEAD[0][0], ride.HEAD[1][1] - ride.HEAD[0][1], 0], Z = [0, 0, 1];

        // 달린 거리: 표지판 앞에서는 천천히 간다
        var EYE = 5, runs = [[3.7, 0], [4.35, 5]].concat(posts.map(function(p, i) { return [5 + i, p.at - EYE + 0.55]; })), last = runs[runs.length - 1][1];
        runs.push([LAMP, last + 24], [END, SHOP - 0.55]);
        var far = function(a) { if (a <= runs[0][0]) return 0; for (var i = 1; i < runs.length; i++) if (a <= runs[i][0]) { var t = (a - runs[i - 1][0]) / (runs[i][0] - runs[i - 1][0]), s = t * t * (3 - 2 * t); return mix(runs[i - 1][1], runs[i][1], i === 1 ? t * t : i === runs.length - 1 ? 1 - (1 - t) * (1 - t) : mix(t, s, 0.72)); } return runs[runs.length - 1][1]; };

        // 하루: 낮, 해 질 녘, 밤. 어두운 화면에서는 저녁에서 시작한다
        var C = function(s) { return ride.hex(s); };
        var DAY = {low: C("#d9eefc"), high: C("#5fb0f2"), hills: C("#5d8fa0"), sun: [-0.35, 0.72, 0.5], sunC: [1.12, 1.02, 0.86], amb: [0.5, 0.55, 0.66], bounce: [0.3, 0.27, 0.26], night: 0};
        var DUSK = {low: C("#ffd0a2"), high: C("#8792d4"), hills: C("#7a5f86"), sun: [0.86, 0.17, -0.42], sunC: [1.45, 0.74, 0.36], amb: [0.44, 0.4, 0.52], bounce: [0.24, 0.2, 0.22], night: 0};
        var BLUE = {low: C("#7f9fd6"), high: C("#22418f"), hills: C("#2a4470"), sun: [-0.35, 0.72, 0.5], sunC: [0.34, 0.38, 0.54], amb: [0.24, 0.29, 0.44], bounce: [0.12, 0.13, 0.18], night: 0.35};
        var NIGHT = {low: C("#3d4b80"), high: C("#0f1838"), hills: C("#1b2547"), sun: [0.25, 0.75, -0.5], sunC: [0.09, 0.115, 0.21], amb: [0.075, 0.095, 0.17], bounce: [0.03, 0.035, 0.05], night: 1};
        var blend = function(a, b, t) { var o = {}; for (var k in a) o[k] = typeof a[k] === "number" ? mix(a[k], b[k], t) : mix3(a[k], b[k], t); return o; };

        // 카메라: 옆으로 돈 각도, 내려다보는 각도, 거리, 보는 곳, 화면에서 밀어 둘 곳, 렌즈
        var FACE = -Math.PI / 2, CAM = [[0.34, 0.13, 6.1, [0.1, 1, 0], 0.32, 3.4], [0.3, 0.12, 5.3, [0.05, 0.98, 0], 0.36, 3.4], [-0.42, 0.13, 4.7, [0.07, 0.56, 0], 0.32, 3.4], [0.82, 0.24, 3.3, [0.16, 0.7, 0], 0.32, 3.4], [-0.8, 0.17, 4.6, [0.2, 0.75, 0], 0.04, 2.5], [FACE, 0.155, 3.75, [3.05, 0.97, 0], 0, 1.75]];
        var LASTCAM = [-2.9, 0.05, 6.8, [0.2, 1.75, 1.6], 0.3, 1.75];
        var over = false, sleepy = 0, count = 0, quality = 1, number = meter.querySelector("b"), told = -1;

        m.tick(function(time, step) {
            var rect = box.getBoundingClientRect(), on_top = rect.top < 60 && rect.bottom > 40;
            if (!on_top && over) { over = false; html.classList.remove("is_deep"); }
            if (rect.bottom < 0 || rect.top > window.innerHeight) return;
            Object.keys(chosen).forEach(function(name) { if (chosen[name].t < 1) chosen[name].t = Math.min(1, chosen[name].t + step / (name === "bar" ? 62 : 46)); });

            var vw = canvasWidth(), vh = stage.offsetHeight, ratio = vw / Math.max(1, vh), narrow = window.innerWidth < 769 || ratio < 0.92, dark = html.getAttribute("data-color") === "dark", live = m.calm ? 0 : 1;
            var f = chosen.frame, w = chosen.wheel, b = chosen.bar, l = chosen.lamp, run = far(at), open = ease(at, 3.55, 4.3), riding = ease(at, 4.3, 5) * (1 - ease(at, END - 0.75, END - 0.1)), still = 1 - ease(at, 0.2, 0.9);

            // 부품이 놓일 곳
            var lift = 0.46 * (1 - back((at - 1.92) / 0.2)), roll = -run / 0.335, parts = [], pose = {}, drift = time * 0.001 * live;
            var bump = ring && time - ring < 700 ? S((time - ring) * 0.06) * (1 - (time - ring) / 700) * 0.09 : 0, turn = clamp(-ride.road(7, run)[0] * 0.05, -0.3, 0.3) * riding - m.mouse.x * 0.13 * riding * live + bump * 0.4, lean = -turn * 0.3;
            var place = function(name, p, extra) {
                var a = AWAY[name], t = m.calm ? (at > (a[2] + a[3]) / 2 ? 1 : 0) : back((at - a[2]) / (a[3] - a[2])), q = 1 - t, k = a[2] * 3, near = ease(at, 0.4, 1.4) * (narrow || ratio < 1.5 ? 0 : 0.12);
                var go = ride.move(p[0] + a[0][0] * q * (1 + near) + S(drift * 0.7 + k) * 0.022 * q, p[1] + a[0][1] * q + lift + S(drift * 0.9 + k * 2) * 0.028 * q, p[2] + a[0][2] * q);
                var o = ride.times(ride.times(go, ride.spin([0, 1, 0], a[1][1] * q + S(drift * 0.5 + k) * 0.14 * q)), ride.times(ride.spin(Z, a[1][2] * q), ride.spin([1, 0, 0], a[1][0] * q)));
                if (extra) o = ride.times(o, extra);
                return o;
            };
            var fixed = function(name) { var h = HOME[name]; return ride.times(place(name, h), ride.move(-h[0], -h[1], -h[2])); };
            var whole = lean ? ride.spin([1, 0, 0], lean) : null, steer = turn ? ride.about(ride.HEAD[0], ride.spin(STEER, turn)) : null;
            var add = function(name, mat, front) { if (front && steer) mat = ride.times(steer, mat); if (whole) mat = ride.times(whole, mat); parts.push([name, mat]); };
            add("frame", fixed("frame")); add("fork", fixed("fork"), true);
            var wq = function(name) { var a = AWAY[name]; return (1 - clamp((at - a[2]) / (a[3] - a[2]), 0, 1)) * 5 + S(drift * 0.3) * 0.3 * (at < a[2] ? 1 : 0); };
            add("wheelR", place("wheelR", ride.REAR, ride.spin(Z, roll + wq("wheelR")))); add("wheelF", place("wheelF", ride.FRONT, ride.spin(Z, roll - wq("wheelF"))), true);
            // 손잡이와 안장을 바꾸면 있던 것은 올라가고 새것이 내려온다
            var swap = b.t < 0.42 ? b.old : b.now, hop = b.t < 0.42 ? ease(b.t, 0, 0.42) : 1 - back((b.t - 0.42) / 0.58), up = hop ? ride.move(0, hop * 0.55, 0) : null, ghost = Math.abs(hop) > 0.97;
            if (!ghost) { add(swap.look, up ? ride.times(up, fixed("bar")) : fixed("bar"), true); add("seat", up ? ride.times(ride.move(0, hop * 0.4, 0), fixed("seat")) : fixed("seat")); }
            add("bell", up ? ride.times(up, bellSpin(fixed("bell"))) : bellSpin(fixed("bell")), true); add("lamp", fixed("lamp"), true);
            var crank = 0.5 + roll * 0.42 + (at < 3.4 ? S(drift * 0.4) * 0.4 : ease(at, 3.3, 3.75) * -6.28), arm = place("crank", ride.FOOT, ride.spin(Z, crank)); add("crank", arm);
            [1, -1].forEach(function(s) { var o = ride.times(ride.times(arm, ride.move(s * 0.168, 0, s * 0.071)), ride.spin(Z, -crank)); add("pedal", s < 0 ? ride.times(o, ride.spin([0, 1, 0], Math.PI)) : o); });
            add("chain", fixed("chain"));

            // 때와 색
            var t1 = ease(at, 4.6, LAMP - 0.8), t2 = ease(at, LAMP - 1.05, LAMP - 0.35), sky = blend(blend(dark ? BLUE : DAY, dark ? BLUE : DUSK, t1), NIGHT, t2);
            var paper = mix3(dark ? f.old.dark : f.old.back, dark ? f.now.dark : f.now.back, ease(f.t, 0, 1)), STUDIO = {sun: [-0.42, 0.86, 0.46], sunC: dark ? [0.92, 0.86, 0.8] : [1.1, 1.02, 0.92], amb: dark ? [0.34, 0.36, 0.46] : [0.5, 0.52, 0.6], bounce: dark ? [0.14, 0.13, 0.18] : [0.32, 0.29, 0.3]};
            ["sun", "sunC", "amb", "bounce"].forEach(function(name) { sky[name] = mix3(STUDIO[name], sky[name], open); });

            // 카메라. 표지판 앞에서는 고개를 그쪽으로 돌린다
            var i = Math.min(5, Math.floor(at)), t = ease(at - i, 0.12, 0.8), a = CAM[i], c = CAM[Math.min(5, i + 1)], cam = {};
            var fit = function(c, k) { return k > 4 ? c[2] : narrow ? Math.max(c[2], [1.62, 1.62, 1.18, 1.05, 1.2][k] * c[5] / ratio) : c[2] * Math.max(1, 1.62 / ratio); };
            cam.yaw = mix(a[0], c[0], t); cam.pitch = mix(a[1], c[1], t); cam.dist = mix(fit(a, i), fit(c, Math.min(5, i + 1)), t); cam.at = mix3(a[3], c[3], t); cam.lens = mix(a[5], c[5], t); cam.x = narrow ? 0 : mix(a[4], c[4], t); cam.y = narrow ? mix([0.3, 0.36, 0.36, 0.36, 0.1, 0][i], [0.3, 0.36, 0.36, 0.36, 0.1, 0][Math.min(5, i + 1)], t) : 0;
            var glance = 0;
            posts.forEach(function(p, n) { var d = p.at - run + 0.55, near = clamp(1 - Math.abs(at - 5 - n) / 0.62, 0, 1), z = p.z + ride.road(p.at - run, run)[0], q = cam.lens / ratio; near = near * near * (3 - 2 * near); glance += near * (Math.atan(z / Math.max(1.6, d)) - Math.atan((narrow ? 0 : 0.42) / q)); });
            glance *= ease(at, 4.5, 5);
            if (glance) { // 눈은 제자리에 두고 고개만 돌린다
                var look = function(yaw) { var cp = Math.cos(cam.pitch); return [Math.sin(yaw) * cp, Math.sin(cam.pitch), Math.cos(yaw) * cp]; }, o0 = look(cam.yaw), o1 = look(cam.yaw - glance);
                cam.at = [0, 1, 2].map(function(k) { return cam.at[k] + (o0[k] - o1[k]) * cam.dist; }); cam.yaw -= glance;
            }
            if (narrow) cam.y += 0.5 * ease(at, LAMP - 0.7, LAMP - 0.3); else cam.x += 0.2 * ease(at, LAMP - 0.7, LAMP - 0.3);
            var e = ease(at, END - 0.85, END - 0.12); // 가게 앞에 선다
            if (e > 0) { var z = LASTCAM; cam.yaw = mix(cam.yaw, z[0], e); cam.pitch = mix(cam.pitch, z[1], e); cam.dist = mix(cam.dist, z[2], e); cam.at = mix3(cam.at, narrow ? [-0.1, 1.6, 1.6] : z[3], e); cam.x = mix(cam.x, narrow ? 0 : z[4], e); cam.y = mix(cam.y, narrow ? 0.42 : 0.02, e); cam.lens = mix(cam.lens, narrow ? 1.6 : z[5], e); }
            if (e > 0) { sky.amb = mix3(sky.amb, [0.21, 0.19, 0.22], e); sky.bounce = mix3(sky.bounce, [0.16, 0.12, 0.09], e); } // 가게 불빛이 자전거에 닿는다
            var loose = (1 - riding) * live; cam.yaw += m.mouse.x * (0.16 * loose * (1 - e * 0.7) + 0.03 * riding * live); cam.pitch = Math.max(0.03, cam.pitch + m.mouse.y * 0.05 * loose); cam.roll = -lean * 0.8 * riding;
            if (riding > 0 && live) cam.at[1] += S(run * 1.9) * 0.006 * riding;

            var deep = at < 3.9 ? paper[0] * 0.3 + paper[1] * 0.6 + paper[2] * 0.1 < 0.2 : dark || t2 > 0.45;
            box.classList.toggle("is_deep", deep); box.style.setProperty("--back", "rgb(" + paper.map(function(v) { return Math.round(Math.pow(v, 1 / 2.2) * 255); }).join(",") + ")");
            if (on_top) { over = true; html.classList.toggle("is_deep", deep); }
            var meters = Math.round(run); if (meters !== told) { told = meters; number.textContent = meters; }

            var on = ease(at, LAMP - 0.75, LAMP - 0.5), glass = ride.GLASS, aim = [0.978, -0.2, 0], head = steer ? ride.apply(steer, glass) : glass;
            if (turn) { var sw = ride.spin([0, 1, 0], turn); aim = ride.apply(sw, aim); }
            var state = {
                cam: cam, run: run, wide: open, open: open, size: open < 1 ? 0.6 + Math.pow(ease(at, 3.55, 4.75), 2.2) * 150 : 400, time: 0, night: sky.night, on: on, star: l.now.look === "star" ? 1 : 0, chain: -(roll * 0.42 * 40 / 6.2832 + ease(at, 3.3, 3.75) * -40) % 1, sweep: ease(f.t, 0, 1), sweep2: w.t, far: mix(88, 74, t2), blur: mix(0.05, 0.085, open), shade: mix(1.55, 13, open), mid: mix3([0.1, 0.7, 0], [8.5, 0.5, 0.6], open),
                frame: f.now.tint, frame0: f.old.tint, wall: w.now.tint, wall0: w.old.tint, grip: swap.tint, back: paper, low: sky.low, high: sky.high, hills: sky.hills, sun: sky.sun, sunC: sky.sunC, amb: sky.amb, bounce: sky.bounce, lampP: head, lampD: aim, lampC: mix3(l.old.tint, l.now.tint, l.t), parts: parts
            };
            var next = JSON.stringify(state) + vw + "x" + vh;
            if (next !== key) {
                key = next; ride.draw(state);
                // 느린 기기에서는 그림을 조금 작게 그린다
                if (step < 4) { sleepy += step; if (++count === 50) { if (sleepy / count > 1.75 && quality > 0.6) { quality *= 0.84; ride.quality(quality); } sleepy = count = 0; } }
            }

            signs.forEach(function(el, n) {
                var p = posts[n], x = p.at - run, spot = null;
                if (at > 4.2 && x > -0.4 && x < 58) { var r = ride.road(x, run); spot = ride.spot([x, r[1] + ride.land(x, p.z, run) + p.y, p.z + r[0]], cam.lens); }
                if (spot && spot[3] < 0.9) spot = null;
                el.classList.toggle("is_on", !!spot);
                if (!spot) return;
                var wide = spot[2] * W; el.style.width = SIGN + "px"; el.style.height = SIGN * H / W + "px";
                el.style.transform = "translate(" + spot[0].toFixed(1) + "px," + spot[1].toFixed(1) + "px) scale(" + (wide / SIGN).toFixed(4) + ") translate(-50%,-50%)";
                el.style.zIndex = Math.round(60 - spot[3]); el.style.setProperty("--haze", clamp((spot[3] - 14) / 46, 0, 0.9).toFixed(2)); el.tabIndex = spot[3] < 12 ? 0 : -1;
            });
        });
        var SIGN = window.innerWidth < 769 ? 300 : 440, canvasWidth = function() { return stage.offsetWidth; };
        var bellSpin = function(mat) { if (!ring || performance.now() - ring > 700) return mat; var h = HOME.bell; return ride.times(mat, ride.about(h, ride.spin([0, 0, 1], S((performance.now() - ring) * 0.07) * 0.22 * (1 - (performance.now() - ring) / 700)))); };
    }

    // 2. 내 키에 맞는 크기. 안장 높이는 발판 축에서 안장 위까지이고, 다리 길이의 0.883 배로 잡는다
    var fit = document.querySelector(".bk_fit");
    if (fit) {
        var range = fit.querySelector("input"), svg = fit.querySelector("svg"), out = function(name) { return fit.querySelector('[data-out="' + name + '"]'); }, goal = 0, tall = 0;
        var D = function(list) { return list.map(function(row) { return "M" + row.map(function(p) { return p[0].toFixed(1) + " " + p[1].toFixed(1); }).join("L"); }).join(""); };
        var paint = function() {
            var leg = tall * 0.46, seat = leg * 0.883, size = leg * 0.67, K = 3.37, foot = [318, 307], lean = 0.292, side = 0.956; // 1cm 가 3.37
            var on = function(cm) { return [foot[0] - cm * K * lean, foot[1] - cm * K * side]; }, top = on(size * 0.9), clampAt = on(seat - 3), grow = (tall - 172) * 0.4, headB = [448 + grow * 0.5, 307 - 128 - grow * 0.6], headT = [434 + grow * 0.5, Math.min(headB[1] - 26, top[1] - 12)], rear = [178, 284], front = [478, 284];
            svg.querySelector(".tube").setAttribute("d", D([[foot, top, [headT[0], headT[1] + 8]], [foot, [headB[0], headB[1] - 4]], [headB, headT], [foot, rear, [top[0] + 2, top[1] + 10]], [headB, [464, headB[1] + 62], front]]));
            svg.querySelector(".metal").setAttribute("d", D([[top, clampAt], [headT, [headT[0] - 5, headT[1] - 20], [headT[0] + 26, headT[1] - 24]], [foot, [foot[0] + 40, foot[1] + 32]], [[foot[0] + 26, foot[1] + 33], [foot[0] + 54, foot[1] + 33]]]));
            svg.querySelector(".seat").setAttribute("d", D([[[clampAt[0] - 40, clampAt[1] - 8], [clampAt[0] + 34, clampAt[1] - 4]], [[headT[0] + 14, headT[1] - 26], [headT[0] + 42, headT[1] - 26]]]));
            var x = 72, y1 = on(seat)[1], tick = 7; svg.querySelector(".size path").setAttribute("d", D([[[x, y1], [x, foot[1]]], [[x - tick, y1], [x + tick, y1]], [[x - tick, foot[1]], [x + tick, foot[1]]]]) + "M" + (x + 14) + " " + y1.toFixed(1) + "H" + (clampAt[0] - 52).toFixed(1) + "M" + (x + 14) + " " + foot[1] + "H" + (foot[0] - 14));
            var text = svg.querySelector("text"); text.setAttribute("x", x - 14); text.setAttribute("y", (y1 + foot[1]) / 2 + 7); text.textContent = Math.round(seat);
            out("seat").textContent = Math.round(seat); out("size").textContent = Math.round(size / 2) * 2;
        };
        var read2 = function() { goal = +range.value; fit.querySelector("output").textContent = range.value; range.style.setProperty("--x", (range.value - range.min) / (range.max - range.min)); };
        range.addEventListener("input", read2); read2(); tall = goal; paint();
        m.tick(function(time, step) { if (tall === goal) return; tall += (goal - tall) * (m.calm ? 1 : Math.min(1, 0.2 * step)); if (Math.abs(goal - tall) < 0.05) tall = goal; paint(); });
    }

    // 3. 고친 자전거: 큰 바퀴가 돌고, 맨 위에 온 사진의 이야기가 아래에 나온다
    var fixbox = document.querySelector(".bk_fix");
    if (fixbox) {
        var pics = all(fixbox, ".wheel > a"), texts = all(fixbox, ".now > a"), shownFix = 0;
        m.scene(fixbox, function(p) {
            var k = clamp((p - 0.04) / 0.92, 0, 1) * (pics.length - 1), near = Math.round(k), f = k - near, held = near + (Math.abs(f) < 0.5 ? Math.sign(f) * Math.pow(Math.abs(f) * 2, 1.8) / 2 : f); // 사진마다 잠깐 머문다
            fixbox.style.setProperty("--k", held.toFixed(4));
            if (near === shownFix) return;
            shownFix = near;
            [pics, texts].forEach(function(list) { list.forEach(function(el, i) { el.classList.toggle("is_on", i === near); }); });
            texts.forEach(function(el, i) { el.tabIndex = i === near ? 0 : -1; });
        });
    }
})(siteMotion);
