// 별 테마 첫 화면의 움직임. 값은 biz/motion.js 가, 3D 밤하늘은 sky.js 가 준다.
(function(m) {
    var html = document.documentElement, mix = m.mix, ease = m.ease, clamp = m.clamp, S = Math.sin, PI = Math.PI;
    var mix3 = function(a, b, t) { return [0, 1, 2].map(function(k) { return mix(a[k], b[k], t); }); };
    var all = function(box, q) { return [].slice.call(box.querySelectorAll(q)); };

    // 1. 해 질 녘에 시작해 밤을 지나 해가 뜬다
    var box = document.querySelector(".st_night"), sky = box && siteSky(box.querySelector("canvas"));
    if (box && !sky) html.classList.add("is_flat");
    if (sky) {
        var get = function(name) { return box.getAttribute("data-" + name); }, find = function(q) { return box.querySelector(q); };
        var stage = find(".stage"), hello = find(".hello"), panels = all(box, ".pick"), total = find(".total"), clock = find(".clock"), cards = all(box, ".log"), tie = find(".tie"), finder = find(".finder");
        var LAT = +get("lat") * PI / 180, SET = +get("set"), RISE = +get("dawn"), STAR = +get("star"), planets = JSON.parse(get("planets")), TURN = 2 * PI / 23.9345;
        var star = function(hour) { return STAR + hour * TURN; }, sunAt = function(hour) { return sky.sunAt(hour > 24 ? hour - 24 : hour, RISE - 24, SET, LAT); };
        var where = function(spot, hour) { return sky.toward(sky.equ(spot[0], spot[1]), star(hour), LAT); }, yawOf = function(d) { return Math.atan2(d[0], -d[2]); };
        sky.planets(planets.map(function(p) { return p.slice(1); }));
        var SATURN = planets.filter(function(p) { return p[0] === "토성"; })[0].slice(1, 3);

        // 멈추는 곳. 시각 차례다: 해 질 녘, 망원경, 글과 접안렌즈와 사진, 해 뜰 녘
        var stops = cards.map(function(el, i) { var spot = el.getAttribute("data-spot").split(",").map(Number); return {el: el, hour: +el.getAttribute("data-hour"), spot: spot.length === 2 ? spot : null, side: i % 2 ? -1 : 1}; });
        var names = panels.map(function(el) { return el.getAttribute("data-part"); });
        panels.forEach(function(el, i) { var h = +el.getAttribute("data-hour"); if (names[i] && h) stops.push({name: names[i], hour: h}); });
        stops.sort(function(a, b) { return a.hour - b.hour; });
        stops = [{name: "hello", hour: SET - 0.42}, {name: "scope", hour: SET + 0.74}].concat(stops, [{name: "end", hour: RISE + 0.22}]);
        var WHEN = {}, END, at = 0; stops.forEach(function(s, i) { s.at = i === stops.length - 1 ? i + 0.75 : i; if (s.name) WHEN[s.name] = s.at; END = s.at; });

        // 고른 장비
        var chosen = {scope: null, eye: null, photo: null}, BASE = {scope: "lens", eye: "40", photo: "trail"};
        Object.keys(BASE).forEach(function(name) { chosen[name] = {now: BASE[name], old: BASE[name], t: 1}; });
        panels.forEach(function(panel, i) {
            var buttons = all(panel, "[data-look]"), one = chosen[names[i]];
            if (!buttons.length || !one) return;
            one.button = buttons[0]; one.now = one.old = buttons[0].getAttribute("data-look");
            buttons.forEach(function(b) {
                b.addEventListener("click", function() {
                    if (one.button === b) return;
                    buttons.forEach(function(x) { x.setAttribute("aria-pressed", x === b); });
                    one.old = one.now; one.now = b.getAttribute("data-look"); one.button = b; one.t = m.calm ? 1 : 0;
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

        // 마을의 불: 켜면 별이 사라진다
        var lit = false, town = 0, lamp = clock.querySelector("button");
        lamp.addEventListener("click", function() { lit = !lit; lamp.setAttribute("aria-pressed", lit); lamp.querySelector("span").textContent = lit ? "마을 불 끄기" : "마을 불 켜기"; if (m.calm) town = lit ? 1 : 0; });

        m.scene(box, function(p) {
            at = clamp(p / 0.98, 0, 1) * (END + 0.25);
            hello.classList.toggle("is_off", at > 0.28);
            var any = false;
            panels.forEach(function(el, i) { var w = names[i] ? WHEN[names[i]] : END, on = at > w - (names[i] ? 0.4 : 0.22) && (!names[i] || at < w + 0.4); el.classList.toggle("is_on", on); any = any || on; });
            total.classList.toggle("is_on", any); box.classList.toggle("is_pick", any); box.classList.toggle("is_in", at > 0.6);
            sum();
        });

        // 카메라: 발 디딘 곳에서 보는 쪽(yaw)과 올려다보는 각도(pitch), 떨어진 거리와 옆으로 비켜 선 만큼
        var SUN_SET = yawOf(sunAt(SET)), SUN_RISE = yawOf(sunAt(RISE)), SCOPE = [0, 0, -3.6];
        var pose = function(s, narrow) {
            if (s.name === "hello") return {foot: [0, 0, 0], yaw: SUN_SET - (narrow ? 0.02 : 0.08), pitch: narrow ? 0.2 : 0.17, dist: narrow ? 15 : 12, right: narrow ? -1.6 : -3.7, lens: narrow ? 1.35 : 1.6, x: 0, y: narrow ? -0.3 : 0};
            if (s.name === "scope") return {foot: SCOPE, yaw: 1.2, pitch: 0.04, dist: narrow ? 3.7 : 3.4, right: narrow ? 0 : -0.35, lens: 1.6, x: 0, y: narrow ? 0.34 : 0.2};
            if (s.name === "photo") return {foot: [0, 0, 0], yaw: PI, pitch: narrow ? 0.4 : 0.4, dist: 12, right: 0, lens: narrow ? 1.1 : 1.15, x: 0, y: narrow ? 0.26 : 0.16};
            if (s.name === "end") return {foot: [0, 0, 0], yaw: SUN_RISE + (narrow ? 0 : 0.06), pitch: 0.05, dist: narrow ? 14 : 12, right: narrow ? -1.4 : -3.2, lens: narrow ? 1.35 : 1.6, x: 0, y: narrow ? 0.3 : 0.16};
            var d = where(s.name === "eye" ? SATURN : s.spot || [0, 0], s.hour), up = Math.asin(d[1]);
            if (s.name === "eye") return {foot: SCOPE, yaw: yawOf(d), pitch: clamp(up, 0.2, 1.2), dist: 1.1, right: 0, lens: 1.9, x: 0, y: 0};
            if (!s.spot || up < 0.1) { s.low = true; d = [0, 0.6, -1]; up = 0.62; }
            return {foot: [0, 0, 0], yaw: yawOf(d), pitch: clamp(up - (narrow ? 0.42 : 0.2), 0.26, 1.08), dist: 13, right: s.side * -2.5, lens: narrow ? 1.35 : 1.3, x: narrow ? 0 : s.side * 0.26, y: 0};
        };
        var near = function(a, b) { return a + Math.atan2(S(b - a), Math.cos(b - a)); }; // 가까운 쪽으로 돈다

        var X = [1, 0, 0], Y = [0, 1, 0], T = sky.times, M = sky.move, R = sky.spin, CLOTH = sky.hex("#f0a24a");
        // 언덕 위의 것들. aim 은 망원경이 보는 쪽이다
        var things = function(aim, one, time) {
            var az = yawOf(aim), el = clamp(Math.asin(clamp(aim[1], -1, 1)), 0.12, 1.3), top = M(0, sky.hill(0, SCOPE[2]), SCOPE[2]), k = one.t < 0.5 ? 1 - ease(one.t, 0, 0.5) : ease(one.t, 0.5, 1), look = one.t < 0.5 ? one.old : one.now;
            if (k < 1) top = T(top, [k, 0, 0, 0, 0, k, 0, 0, 0, 0, k, 0, 0, 0, 0, 1]);
            var turn = R(Y, -az), list = [["house", M(0, 0, 0)], ["dome", turn], ["tent", T(M(5.4, sky.hill(5.4, 2.6), 2.6), R(Y, 0.5)), CLOTH], ["tent", T(M(-5.6, sky.hill(-5.6, 2.4), 2.4), R(Y, -0.5)), CLOTH], ["sitA", T(M(-1.7, 0, -5.2), T(turn, R(Y, 0.2)))], ["sitB", T(M(-2.6, 0, -4.8), T(turn, R(Y, 0.05)))], ["kid", T(M(1.35, 0, -4.7), T(turn, R(Y, S(time * 0.5) * 0.06 - 0.1)))], ["lamp", M(0.7, 0.02, -3.9)]];
            if (look === "dob") list.push(["t_base", T(top, turn)], ["t_dob", T(T(top, M(0, 0.74, 0)), T(turn, R(X, el)))]);
            else list.push(["tripod", top]), look === "bino" ? list.push(["t_bino", T(T(top, M(0, 1.34, 0)), T(turn, R(X, Math.min(0.9, el))))]) : list.push(["mount", T(top, turn)], ["t_lens", T(T(top, M(0, 1.42, 0)), T(turn, R(X, el)))]);
            return list;
        };

        // 별자리 이름과 행성 이름
        var tags = sky.names.map(function(name) { return {name: name, line: true, d: sky.centers[name]}; }).concat(planets.map(function(p) { return {name: p[0], d: sky.equ(p[1], p[2])}; }));
        tags.forEach(function(tag) { tag.el = document.createElement("span"); tag.el.textContent = tag.name; if (!tag.line) tag.el.className = "is_planet"; find(".names").appendChild(tag.el); });

        // 해의 높이에 따라 보이는 별의 밝기(등급)
        var LIM = [[1, -4], [-3, -1.5], [-6, 1.5], [-9, 3.4], [-12, 5], [-17, 6.4]], limit = function(alt) { for (var i = 1; i < LIM.length; i++) if (alt > LIM[i][0]) { var a = LIM[i - 1], b = LIM[i]; return mix(a[1], b[1], clamp((a[0] - alt) / (a[0] - b[0]), 0, 1)); } return 6.4; };
        var SHOT = {trail: {trail: 0.62, milky: 0.7, lim: 6.4}, track: {trail: 0, milky: 3.2, lim: 7.4}, phone: {trail: 0, milky: 0, lim: 3.1}}, TELL = {trail: "노출 2시간 20분", track: "노출 4분, 별을 따라가며", phone: "노출 10초"};
        var over = false, sleepy = 0, count = 0, quality = 1, time = 12, told = {}, fall = {t: 1, wait: 160, a: [0, 1, 0], b: [0, 1, 0]};
        var say = function(key, el, text) { if (told[key] !== text) { told[key] = text; el.textContent = text; } };

        m.tick(function(now, step) {
            var rect = box.getBoundingClientRect(), on_top = rect.top < 60 && rect.bottom > 40;
            if (!on_top && over) { over = false; html.classList.remove("is_deep"); }
            if (rect.bottom < 0 || rect.top > window.innerHeight) return;
            if (!m.calm) time += step * 0.0167;
            Object.keys(chosen).forEach(function(name) { if (chosen[name].t < 1) chosen[name].t = Math.min(1, chosen[name].t + step / (name === "photo" ? 70 : 40)); });
            town += ((lit ? 1 : 0) - town) * (1 - Math.pow(0.94, step));

            var vw = stage.offsetWidth, vh = stage.offsetHeight, ratio = vw / Math.max(1, vh), narrow = window.innerWidth < 769 || ratio < 0.92, dark = html.getAttribute("data-color") === "dark", live = m.calm ? 0 : 1, i, k;
            for (i = 0; i < stops.length - 2 && at >= stops[i + 1].at; i++);
            var A = stops[i], B = stops[i + 1], last = i === stops.length - 2, t = last ? ease(at, A.at + 0.42, B.at - 0.1) : ease((at - A.at) / (B.at - A.at), 0.16, 0.86), a = pose(A, narrow), b = pose(B, narrow), c = {};
            ["pitch", "dist", "right", "lens", "x", "y"].forEach(function(n) { c[n] = mix(a[n], b[n], t); });
            c.yaw = mix(a.yaw, near(a.yaw, b.yaw), t); var foot = mix3(a.foot, b.foot, t);
            // 어두운 화면에서는 해가 막 넘어간 뒤에 시작한다
            var start = dark ? 0.62 : 0, hour = mix(A.hour + (A.name === "hello" ? start : 0), B.hour, t), sun = sunAt(hour), alt = Math.asin(clamp(sun[1], -1, 1)) * 180 / PI, light = sky.mood(alt, hour > 24 ? 1 : 0), st = star(hour);
            var d0 = foot[0] - S(c.yaw) * c.dist + Math.cos(c.yaw) * c.right, d2 = foot[2] + Math.cos(c.yaw) * c.dist + S(c.yaw) * c.right;
            var cam = {eye: [d0, 1.6 + sky.hill(d0, d2) + S(time * 0.6) * 0.012 * live, d2], yaw: c.yaw + (m.mouse.x * 0.05 + S(time * 0.19) * 0.008) * live, pitch: c.pitch - m.mouse.y * 0.03 * live, lens: c.lens, x: c.x, y: c.y};

            // 사진 장비: 고른 것이 하늘을 바꾼다
            var P = ease(at, WHEN.photo - 0.45, WHEN.photo - 0.12) * (1 - ease(at, WHEN.photo + 0.4, WHEN.photo + 0.72)), one = chosen.photo, u = SHOT[one.old] || SHOT.trail, w = SHOT[one.now] || SHOT.trail, pt = ease(one.t, 0, 1);
            var lim = limit(alt), clear = 1 - town, milky = mix(1, mix(u.milky, w.milky, pt), P) * clear * clear;
            lim = mix(lim, Math.min(lim + 1, mix(u.lim, w.lim, pt)), P); lim = Math.min(lim, mix(7.4, 2.9, ease(town, 0, 1)));
            var trail = mix(u.trail, w.trail, pt) * P * ease(at, WHEN.photo - 0.4, WHEN.photo + 0.12);
            if (trail < 0.004) trail = 0;

            // 접안렌즈: 눈을 대면 둥근 구멍으로 토성이 보인다
            var E = WHEN.eye, hole = null, e1 = chosen.eye;
            if (E !== undefined) {
                var open = ease(at, E - 0.42, E - 0.14) * (1 - ease(at, E + 0.42, E + 0.66)), size = function(v) { return 0.062 * Math.pow(clamp(+v || 40, 10, 400) / 40, 1.02); };
                if (open > 0) hole = {at: narrow ? [0, 0.34] : [0, 0.2], wide: mix(0.05, narrow ? 0.94 : 0.74, open), power: mix(size(e1.old), size(e1.now), ease(e1.t, 0, 1)), veil: ease(open, 0.05, 0.6)};
            }

            // 별똥별
            if (fall.t < 1) fall.t += step / 46; else if ((fall.wait -= step) < 0 && live) { var y1 = cam.yaw + (Math.random() - 0.5) * 1.1, p1 = 0.55 + Math.random() * 0.4, y2 = y1 + (Math.random() - 0.5) * 0.7, dir = function(y, p) { return [S(y) * Math.cos(p), S(p), -Math.cos(y) * Math.cos(p)]; }; fall = {t: 0.01, wait: 260 + Math.random() * 420, a: dir(y1, p1), b: dir(y2, p1 - 0.22 - Math.random() * 0.2)}; }

            var stop = at - A.at < B.at - at ? A : B, off = Math.abs(at - stop.at), aim = stop.spot && !stop.low ? where(stop.spot, hour) : where(SATURN, Math.min(hour, 21.5)), a1 = A.spot && !A.low ? where(A.spot, hour) : where(SATURN, Math.min(hour, 21.5)), b1 = B.spot && !B.low ? where(B.spot, hour) : where(SATURN, Math.min(hour, 21.5));
            var state = {time: time, st: st, lat: LAT, cam: cam, sun: sun, lim: lim, trail: trail, milky: milky, town: mix(0.1 * light.night, 1, ease(town, 0, 1)) * light.night, townAt: SUN_SET - 0.12, sea: ease(at, stops[stops.length - 2].at + 0.4, END) * 0.88, shoot: fall.t < 1 && light.dark > 0.8 && !P ? fall.t : 0, shootA: fall.a, shootB: fall.b, air: 0, on: light.night, lampP: [0.7, 0.2, -3.9], lampC: [1.2, 0.1, 0.04], cloth: CLOTH, back: [0, 0, 0], lines: {}, hole: hole, parts: things(sky.norm(mix3(a1, b1, t)), chosen.scope, time)};
            for (k in light) state[k] = light[k];
            var draws = stop.el ? 1 - ease(off, 0.3, 0.5) : 0, look = [S(cam.yaw) * Math.cos(cam.pitch), S(cam.pitch), -Math.cos(cam.yaw) * Math.cos(cam.pitch)];
            tags.forEach(function(tag) { tag.at = sky.toward(tag.d, st, LAT); var far = 1 - (tag.at[0] * look[0] + tag.at[1] * look[1] + tag.at[2] * look[2]); tag.a = tag.at[1] < 0.1 ? 0 : (tag.line ? draws * (1 - ease(far, 0.14, 0.34)) : light.dark * (hole || P ? 0 : 1) * (1 - ease(far, 0.2, 0.4))); if (tag.line) state.lines[tag.name] = tag.a * 0.6; });
            sky.draw(state);
            // 느린 기기에서는 그림을 조금 작게 그린다
            if (step < 4) { sleepy += step; if (++count === 50) { if (sleepy / count > 1.75 && quality > 0.55) { quality *= 0.84; sky.quality(quality); } sleepy = count = 0; } }

            var deep = alt < 0.4 && !(hour > 24 && alt > -4.5);
            if (box.classList.contains("is_deep") !== deep) box.classList.toggle("is_deep", deep);
            if (on_top) { over = true; html.classList.toggle("is_deep", deep || !!(hole && hole.veil > 0.4)); }

            // 시계와 보이는 별의 수
            var minute = Math.floor(hour * 60) % 1440; say("clock", clock.querySelector("b"), Math.floor(minute / 60) + ":" + ("0" + minute % 60).slice(-2));
            say("stars", clock.querySelector("em"), Math.round(lim < -1.4 ? 0 : 0.5 * Math.pow(10, 0.5 * Math.min(6.5, lim) + 0.7)).toLocaleString());
            finder.classList.toggle("is_on", P > 0.9); say("shot", finder.querySelector("span"), TELL[one.now] || "");

            var walls = [clock].concat(stop.el && off < 0.5 ? [stop.el] : []).map(function(el) { var r = el.getBoundingClientRect(); return [r.left - rect.left - 76, r.top - stage.getBoundingClientRect().top - 24, r.right - rect.left + 10, r.bottom - stage.getBoundingClientRect().top + 24]; });
            var ring = stop.el && stop.spot && !stop.low && off < 0.5 ? sky.spot(where(stop.spot, hour), true) : null; if (ring) walls.push([ring[0] - 104, ring[1] - 24, ring[0] + 14, ring[1] + 24]);
            tags.forEach(function(tag) {
                var spot = tag.a > 0.05 && (vw > 768 || !tag.line) ? sky.spot(tag.at, true) : null;
                if (spot && walls.some(function(w) { return spot[0] > w[0] && spot[0] < w[2] && spot[1] > w[1] && spot[1] < w[3]; })) spot = null;
                var show = spot ? Math.min(1, tag.a) : 0;
                if (tag.was !== show.toFixed(2)) { tag.was = show.toFixed(2); tag.el.style.opacity = tag.was; }
                if (spot) tag.el.style.transform = "translate(" + spot[0].toFixed(1) + "px," + spot[1].toFixed(1) + "px)";
            });

            // 글: 보았다고 적은 별 옆에 걸고 가는 선으로 잇는다
            var linked = false;
            stops.forEach(function(s) {
                if (!s.el) return;
                var on = Math.abs(at - s.at) < 0.44; s.el.classList.toggle("is_on", on); s.el.tabIndex = on ? 0 : -1;
                if (!on) return;
                var spot = s.low ? null : sky.spot(where(s.spot, hour), true), w = s.el.offsetWidth, h = s.el.offsetHeight, px = spot ? spot[0] : vw * (0.5 + s.side * 0.16), py = spot ? spot[1] : vh * 0.42;
                var cx = narrow ? vw / 2 : clamp(px - s.side * (w * 0.5 + Math.min(vw * 0.15, 230)), w / 2 + 30, vw - w / 2 - 30), cy = narrow ? vh - h / 2 - 84 : clamp(py + vh * 0.05, h / 2 + 90, vh - h / 2 - 36);
                var c = clock.getBoundingClientRect(); if (!narrow && cy - h / 2 < c.bottom - rect.top + 12 && c.top < cy + h / 2) cx = Math.min(cx, Math.max(w / 2 + 12, c.left - rect.left - w / 2 - 22)); // 시계와 겹치지 않게
                s.el.style.transform = "translate(" + (cx - w / 2).toFixed(1) + "px," + (cy - h / 2).toFixed(1) + "px)";
                if (!spot) return;
                var img = s.el.querySelector("img"), r = img ? img.offsetWidth / 2 : 0, ox = img ? cx - w / 2 + img.offsetLeft + r : cx, oy = img ? cy - h / 2 + img.offsetTop + r : cy - h / 2, dx = px - ox, dy = py - oy, l = Math.sqrt(dx * dx + dy * dy) || 1;
                linked = l > r + 24; if (!linked) return;
                tie.querySelector("path").setAttribute("d", "M" + (ox + dx / l * (r + 7)).toFixed(1) + " " + (oy + dy / l * (r + 7)).toFixed(1) + "L" + (px - dx / l * 19).toFixed(1) + " " + (py - dy / l * 19).toFixed(1)); tie.querySelector("circle").setAttribute("cx", px.toFixed(1)); tie.querySelector("circle").setAttribute("cy", py.toFixed(1));
            });
            tie.classList.toggle("is_on", linked);
        });
    }

    // 2. 찍은 별: 사진의 자리를 재어 별자리처럼 잇는다
    var map = document.querySelector(".st_shot .map"), line = map && map.querySelector("path");
    if (line) {
        var join = function() {
            var R0 = map.getBoundingClientRect(), last = null, d = "";
            // 사진과 그 아래 글씨를 비켜서 긋는다
            var hit = function(p, x, y) { var dx = x - p[0], dy = y - p[1], c = p[3]; return dx * dx + dy * dy < p[2] * p[2] || (x > c[0] && x < c[1] && y > p[1] && y < c[2]); };
            all(map, "li a").forEach(function(a) {
                var r = a.firstElementChild.getBoundingClientRect(), c = a.querySelector("span").getBoundingClientRect(), p = [r.left - R0.left + r.width / 2, r.top - R0.top + r.height / 2, r.width / 2 + 10, [c.left - R0.left - 8, c.right - R0.left + 8, c.bottom - R0.top + 8]];
                if (last) { var from = 0, to = 1, i, at = function(t) { return [last[0] + (p[0] - last[0]) * t, last[1] + (p[1] - last[1]) * t]; }; for (i = 0; i <= 200; i++) { var q = at(i / 200); if (hit(last, q[0], q[1])) from = i / 200; if (to === 1 && i / 200 > from && hit(p, q[0], q[1])) to = i / 200; } if (to > from) d += "M" + at(from).map(Math.round).join(" ") + "L" + at(to).map(Math.round).join(" "); }
                last = p;
            });
            line.setAttribute("d", d);
        };
        join(); window.addEventListener("resize", join); window.addEventListener("load", join);
        if (window.ResizeObserver) new ResizeObserver(join).observe(map);
        map.addEventListener("transitionend", join);
    }

    // 3. 마지막: 보고 있는 동안 별이 하나씩 늘어난다
    var end = document.querySelector(".st_last"), ink = end && end.querySelector("canvas"), pen = ink && ink.getContext("2d");
    if (pen) {
        var dots = [], n, seen = 0, done = 0, number = end.querySelector("em"), MANY = 1800;
        for (n = 0; n < MANY; n++) { var faint = Math.sqrt(n / MANY); dots.push([Math.random(), Math.random(), 0.6 + 2 * Math.pow(1 - faint, 2.2) + Math.random() * 0.35, 0.95 - 0.55 * faint, Math.random() * 6, Math.random()]); }
        m.tick(function(now, step) {
            var r = end.getBoundingClientRect(); if (r.bottom < 0 || r.top > window.innerHeight) { if (seen && !m.calm) seen = done = 0; return; }
            if (m.calm && done) return;
            seen = m.calm ? 1200 : seen + step * clamp((window.innerHeight - r.top) / r.height, 0, 1);
            var q = Math.min(2, window.devicePixelRatio || 1), W = end.offsetWidth, H = end.offsetHeight, many = Math.min(MANY, Math.floor(6 + Math.pow(seen / 24, 1.72))); if (ink.width !== Math.round(W * q)) { ink.width = Math.round(W * q); ink.height = Math.round(H * q); }
            pen.setTransform(q, 0, 0, q, 0, 0); pen.clearRect(0, 0, W, H);
            for (var j = 0; j < many; j++) { var s = dots[j], a = s[3] * Math.min(1, (many - j) / 30 + 0.15) * (j < 200 ? 0.8 + 0.2 * S(now * 0.003 + s[4]) : 1); pen.globalAlpha = a; pen.fillStyle = s[5] < 0.6 ? "#fff" : s[5] < 0.82 ? "#cfe0ff" : "#ffdcae"; pen.beginPath(); pen.arc(s[0] * W, s[1] * H, s[2] * (W < 700 ? 0.8 : 1), 0, 6.284); pen.fill(); }
            pen.globalAlpha = 1; if (many !== done) { done = many; number.textContent = many.toLocaleString(); }
        });
    }
})(siteMotion);
