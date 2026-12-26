// 볕드는교회 첫 화면: 일요일 하루. 모양은 model.js, 색유리 그림은 glass.js, 고르는 판과 카메라는 biz/tour.js, 3D 바탕은 biz/space.js
// 자리(at): 0 새벽의 마당, 1 창 고르기, 2 꽃 고르기, 3 예배, 4 초 고르기, 5부터 기도 글마다 초 하나, 끝은 밤의 마당
(function() {
    var box = document.querySelector(".s_tour"), hang = null;
    if (box) (function() {
        var m = siteMotion, mix = m.mix, ease = m.ease, clamp = m.clamp, along = siteTour.along, K = siteModel(box.querySelector("canvas")), n = box.querySelectorAll(".log").length, P0 = 5, END = P0 + Math.max(n, 0.4) + 0.3, face = getComputedStyle(box.querySelector("h2")).fontFamily;
        var words = {sign: box.getAttribute("data-sign") || "", next: box.getAttribute("data-next") || "", hymn: (box.getAttribute("data-hymn") || "1,2,3").split(",")}, drawn = "", own = {}, put = function(name, force) { if (!K || !siteGlass.kinds[name] || drawn === name && !force) return; drawn = name; K.write(face, name, own[name], words); };
        if (K) { put("dove"); if (document.fonts) document.fonts.ready.then(function() { put(drawn, true); }); }
        var at = K && K.at, times = K && K.times, move = K && K.move, spin = K && K.spin, h = K && K.hex, GLOW = K && [["감사", "#ffd05a"], ["회복", "#7fd694"], ["가족", "#ff93a8"], ["길", "#6cb8f5"], ["그리움", "#b394f5"]].reduce(function(o, q) { o[q[0]] = h(q[1]); return o; }, {});
        var STAND = [-4.3, 0, 4.3], spot = function(i) { return [STAND[0] - 0.62, 1.37, 2.0 + 1.32 * i]; }, ROWS = [-7.6, -6.05, -4.5, -2.95, -1.4], PICK = [STAND[0], 1.02, 4.3];
        var seed = 9, rand = function() { seed = (seed * 16807) % 2147483647; return seed / 2147483647; }, PEOPLE = [], used = {};
        for (var i = 0; i < 60 && PEOPLE.length < 19; i++) { var r = Math.floor(rand() * 5), k = rand() < 0.5 ? -1 : 1, x = Math.floor(rand() * 4), key = r + "/" + k + "/" + x; if (used[key]) continue; used[key] = 1; PEOPLE.push({x: k * (1.85 + x * 0.88 + (rand() - 0.5) * 0.12), z: ROWS[r] - 0.06, k: k, who: Math.floor(rand() * 7), size: rand() < 0.2 ? 1.05 : 1.42 + rand() * 0.12, turn: (rand() - 0.5) * 0.3, go: 2.24 + PEOPLE.length * 0.03}); }
        var TREES = [[-15, -6, 1.5, "#8fb48a"], [-18, 3, 1.8, "#7fa886"], [-13, -16, 1.7, "#a3bf8e"], [15, -8, 1.9, "#86ad88"], [19, 4, 1.7, "#9aba8c"], [14.5, -18, 1.6, "#7da383"], [-24, -14, 2.1, "#8bb08a"], [25, -14, 2.2, "#94b58c"], [-27, 8, 1.9, "#86ad88"], [22, 14, 1.6, "#a3bf8e"]], FIRS = [[-20, -20, 2.4], [-16.5, -24, 2.8], [10, -25, 2.6], [20, -22, 3], [29, -4, 2.5], [-31, -6, 2.7], [3, -28, 2.3], [-6, -27, 2.6]];
        // 해의 자리: az 는 동쪽(제단)에서 남쪽으로 돈 각. [자리, 값]
        var AZ = [[0, 0.2], [0.7, 0.06], [1, 0.1], [1.6, 0.22], [2, 0.34], [3, 1.36], [4, 2.2], [4.8, 2.5]], ALT = [[0, 0.07], [0.7, 0.33], [1, 0.4], [2, 0.5], [3, 0.6], [4, 0.21], [4.9, 0.06]], DAY = [[0, 0.62], [0.7, 0.92], [1, 1], [3.4, 1], [4, 0.86], [4.6, 0.52], [5.5, 0.06], [6, 0.02]];
        var tone = function(list, a) { return [0, 1, 2].map(function(k) { return along(list.map(function(q) { return [q[0], q[1][k]]; }), a); }); }, night = P0 + 0.6;
        var SUN = [[0, [1.5, 0.82, 0.55]], [1, [2.5, 2.1, 1.6]], [2, [2.6, 2.3, 1.85]], [3, [2.6, 2.35, 2.0]], [4, [2.7, 1.55, 0.8]], [4.8, [1.0, 0.36, 0.2]], [5.3, [0.05, 0.05, 0.06]], [6, [0.12, 0.15, 0.26]]], SKYA = K && [[0, h("#8fa8dc")], [1, h("#8fc0ee")], [3.4, h("#8fc0ee")], [4.4, h("#8a86c9")], [5.4, h("#1a2048")]], SKYB = K && [[0, h("#ffd9c4")], [1, h("#e6f0f7")], [3.4, h("#e6f0f7")], [4.4, h("#ffbf94")], [5.4, h("#343a6e")]];
        var AMB = [[0, [0.5, 0.48, 0.6]], [0.75, [0.6, 0.585, 0.63]], [3.2, [0.66, 0.64, 0.66]], [4.2, [0.56, 0.48, 0.52]], [5.2, [0.13, 0.12, 0.21]], [END - 0.5, [0.1, 0.1, 0.18]], [END, [0.13, 0.15, 0.26]]], clock = [[0, 6.6], [1, 9.0], [2, 10.2], [3, 11.4], [4, 17.2], [5, 18.6], [END - 0.4, 20], [END, 20.6]];
        var say = function(v) { var q = Math.round(v * 6) / 6, H = Math.floor(q + 0.001), M = Math.round((q - H) * 60); return (H < 12 ? "오전 " : "오후 ") + (H > 12 ? H - 12 : H) + ":" + ("0" + M).slice(-2); };

        var tour = siteTour(box, K, {
            when: function() { return {glass: 1, bloom: 2, candle: 4}; }, stay: 0.34,
            card: function(el, i) { var p = spot(i); return {at: P0 + i, color: GLOW ? GLOW[el.getAttribute("data-kind")] || GLOW["감사"] : 0, lights: Math.min(9, +el.getAttribute("data-count") || 0), spot: [p[0] + 0.2, p[1] + 0.34, p[2]]}; },
            shots: function() {
                var list = [[0, 0.16, [1.2, 6.9, 0], 0.66, -0.06, [15, 10.6]], [0.63, 0, [0, 2.4, 4], 0.02, 0.0, [2.7, 2.3]], [1, 0.26, [0, 3.7, -9.4], 0.1, -0.03, [5.4, 4.5]], [2, 0.26, [0.2, 1.9, -10.9], 0.26, -0.14, [3.6, 2.4]], [3, 0.2, [1.9, 2.3, -5.0], 0.92, -0.3, [5.7, 3.8]], [4, 0.3, [PICK[0], 1.36, PICK[2]], -1.16, -0.15, [1.3, 0.9]]];
                for (var i = 0; i < n; i++) { var p = spot(i); list.push([P0 + i, 0.24, [p[0], p[1] + (i === n - 1 ? 0.2 : 0.32), p[2]], [-1.05, -1.38, -1.0, -1.3][i % 4], -0.13, [1.35, 1.05]]); }
                return list.concat([[END - 0.56, 0, [0, 2.5, -1.6], 0, 0, [2.7, 2.3]], [END - 0.3, 0, [0, 2.2, 8.4], 0.02, 0, [3.4, 3]], [END, 0, [0.4, 5.2, 1.6], 0.6, -0.08, [13.4, 9.2]]]);
            },
            phone: function(q) { if (q[0] === 0 || q[0] === END) return [q[0], q[1], [0.6, q[2][1], 2], 0.42, q[4], [8, 8.4]]; if (q[0] === 1) return [1, q[1], q[2], 0.05, q[4], [3.7, 4.2]]; if (q[0] === 2) return [2, q[1], q[2], 0.16, q[4], [3.05, 3.1]]; if (q[0] === 3) return [3, q[1], [1.0, 2.2, -6.2], 0.5, -0.16, [2.6, 3.4]]; return [q[0], q[1], q[2], q[3], q[4], [q[5][0] * 0.7, q[5][1]]]; },
            first: ["wall_west", "wall_north", "wall_east", "wall_south", "win_front", "win_north", "win_south", "win_rose", "frames", "frames_west", "frames_north", "frames_south", "floor", "bench", "beams", "altar"],
            meter: function(t) { var a = t.at; if (a < 0.5) return null; var i = Math.round(a - P0), c = t.cards[i]; return [say(along(clock, a)), a < 1.45 ? "해가 제단 창으로 듭니다" : a < 2.36 ? "꽃을 놓습니다" : a < 3.45 ? "주일 예배" : a < 3.76 ? "모두 돌아갔습니다" : a < 4.5 ? "해가 집니다" : a > END - 0.8 ? "문은 열려 있습니다" : c && c.lights ? "함께 기도한 사람 " + c.lights + "명" : "초를 켭니다"]; },
            deep: function(t) { return t.dark || t.at > 4.6; },
            frame: function(t) {
                var a = t.at, dim = t.dark ? 0.62 : 1, day = along(DAY, a) * (t.dark ? 0.7 : 1), parts = [], puffs = [], bulbs = [], add = function(k, x, o) { parts.push([k, x, o]); }, live = t.live, time = t.time, glass = t.look("glass"), bloom = t.look("bloom"), wick = t.look("candle"), out = a < 0.66 || a > END - 0.62, inside = a > 0.08, lamp = Math.max(1 - ease(a, 0.2, 0.8), ease(a, 4.4, 5.2)), i;
                put(glass.was); var az = along(AZ, a), alt = along(ALT, a), sun = [Math.sin(az) * Math.cos(alt), Math.sin(alt), -Math.cos(az) * Math.cos(alt)], sunC = tone(SUN, a).map(function(v) { return v * dim; }); if (a > 5.3) sun = [-0.5, 0.62, 0.6]; if (!out) sunC = sunC.map(function(v) { return v * mix(1, glass.pop, 1 - ease(a, 2.4, 3)); });
                var flat = {noshade: 1}, hideN = t.eye[0] < -5.8 && !out, hideW = t.eye[2] > 8.8 && !out;

                // 예배당
                add("win_front", null, flat); if (!hideW) { add("wall_west", null, flat); add("win_rose", null, flat); add("frames_west", null, flat); } add("wall_east", null, flat); add("wall_south", null, flat); add("win_south", null, flat); add("frames_south", null, flat); add("frames", null, flat); if (!hideN) { add("wall_north", null, flat); add("win_north", null, flat); add("frames_north", null, flat); }
                add("roof", null, flat); if (inside) { add("floor", null, flat); add("beams", null, flat); add("altar"); (t.eye[0] < -1.4 && !out ? ["r"] : ["l", "r"]).forEach(function(k) { add("lamps_" + k, null, flat); add((lamp > 0.3 ? "lights_" : "globes_") + k, null, flat); }); add("piano", at(4.4, 0.0, -8.75, 2.5)); ROWS.forEach(function(z) { [-3.35, 3.35].forEach(function(x) { add("bench", move(x, 0, z)); }); }); }

                // 마당
                var swing = out ? 0.34 * Math.sin(time * 2.1) * live * (a < 1 ? 1 : 0.3) : 0;
                if (out) {
                    add("shell", null, {ghost: 1}); var green = h("#cbd6b0"), pale = K.mix(h("#6d7690"), green, clamp(day * 1.2, 0, 1)); add("ground", null, {tint: pale}); add("path"); add("porch"); add("tower"); add("bell", times(times(move(8.2, 12.1, 6.2), spin([1, 0, 0.3], swing)), K.size(1.35)));
                    TREES.forEach(function(p) { add("tree", at(p[0], -0.1, p[1], p[2] * 7, p[2]), {tint: h(p[3])}); }); FIRS.forEach(function(p) { add("fir", at(p[0], -0.1, p[1], 0, p[2]), {tint: h("#6f9a86")}); }); [[-60, -90, 46, 17, 30, "#a9c0b4"], [20, -110, 64, 22, 30, "#b7c6cf"], [84, -80, 44, 16, 30, "#a4bcb0"], [-120, -60, 50, 19, 30, "#b7c6cf"]].forEach(function(p) { add("hill", at(p[0], -2, p[1], 0, [p[2], p[3], p[4]]), {tint: K.mix(h("#5b6484"), h(p[5]), clamp(day * 1.2, 0, 1)), noshade: 1}); });
                }
                var open = out || a < 1 ? ease(a, 0.12, 0.5) * (1 - ease(a, 0.72, 0.95)) + ease(a, END - 1, END - 0.7) * 0.92 : 0; open = clamp(open, 0, 1); if (!hideW) [-1, 1].forEach(function(k) { add("door", times(at(k * -1.2, 0, 9.0, k * open * 1.75), K.size(k, 1, 1)), flat); });

                if (inside) {
                    // 강단 꽃
                    [-2.35, 2.35].forEach(function(x, i) { add("plinth", move(x, 0.34, -11.2)); var v = ease(a, 1.42, 1.72) * bloom.pop; if (v > 0.02 && a < END - 0.2) add("bloom_" + bloom.was, at(x, 1.42, -11.2, i * 2.2 + 0.4, 0.98 * v)); });
                    // 사람들: 가운데 길로 들어와 앉는다. 예배가 끝나면 돌아간다
                    var gone = ease(a, 3.5, 3.78); if (a > 2.15 && gone < 1) PEOPLE.forEach(function(p, i) { var v = clamp((a - p.go) / 0.42, 0, 1), w; if (v <= 0) return; if (v < 1) { var lane = p.k * 0.5, z = mix(8.6, p.z + 0.1, clamp(v / 0.75, 0, 1)), x = v < 0.75 ? lane : mix(lane, p.x, (v - 0.75) / 0.25), bob = Math.abs(Math.sin((v * 34 + i) * 1.5)) * 0.05; w = v < 0.75 ? Math.PI / 2 : p.k > 0 ? 0 : Math.PI; add("walk_" + p.who, at(x, bob, z, w, p.size)); } else if (gone < 0.5 || i % 2) add("sit_" + p.who, at(p.x, p.size < 1.2 ? 0.16 : 0, p.z, Math.PI / 2 + p.turn + 0.04 * Math.sin(time * 0.5 + i) * live, p.size * (1 - ease(gone, 0.6 + (i % 5) * 0.06, 0.76 + (i % 5) * 0.06)) || 0.001)); });
                    if (a > 1.7 && a < 4.2) { add("speaker", at(-3.7, 0.34, -11.7, -Math.PI / 2 + 0.25 + 0.1 * Math.sin(time * 0.7) * live, 1.5)); add("sit_1", at(3.65, 0.02, -7.75, 0.95, 1.45)); }

                    // 초 놓는 상
                    add("stand", move(STAND[0], 0, STAND[2])); var flick = function(i) { return 0.9 + 0.1 * Math.sin(time * 9 + i * 7) * live + 0.05 * Math.sin(time * 23 + i) * live; }, fire = function(p, v, i, s) { if (v < 0.03) return; s = s || 1; add("flame", times(at(p[0], p[1], p[2], 0, [s, s * v * flick(i), s]), spin([0, 0, 1], 0.06 * Math.sin(time * 3 + i * 2) * live)), flat); puffs.push([[p[0] + 0.05, p[1] + 0.1 * s - 0.62 * s, p[2]], [0.62 * s, 1.24 * s], i, v * 0.36 * mix(1, 0.5, day), [1, 0.6, 0.26], 1]); };
                    for (i = 0; i < 14; i++) if (Math.abs(i - 6.5) > 1.4) add("tea", move(STAND[0] + 0.02, 1.02, 1.1 + i * 0.5), {vals: {wick: 0}});
                    var stood = ease(a, 3.45, 3.7) * wick.pop, on = ease(a, 3.8, 4.0) * (wick.t < 1 ? ease(wick.t, 0.6, 1) : 1); if (stood > 0.02) { add("candle_" + wick.was, at(PICK[0], PICK[1], PICK[2], 0.4, stood), {vals: {wick: on}, tint: null}); if (wick.was === "cup") add("cupglass", at(PICK[0], PICK[1], PICK[2], 0, stood)); fire([PICK[0], PICK[1] + K.wicks[wick.was] - 0.01, PICK[2]], on, 1); bulbs.push([PICK[0] + 0.3, PICK[1] + 0.8, PICK[2], 0.75 * on * flick(1)]); }
                    t.cards.forEach(function(c, i) {
                        var p = spot(i), v = ease(a, c.at - 0.62, c.at - 0.3); add("candle_cup", at(p[0], p[1], p[2], 0, 1.12), {tint: c.color, vals: {wick: v}}); add("cupglass", at(p[0], p[1], p[2], 0, 1.12), {tint: K.mix([1, 1, 1], c.color, 0.5)}); fire([p[0], p[1] + K.wicks.cup * 1.12 - 0.04, p[2]], v, i + 3, 1.1); if (v > 0.03 && bulbs.length < 5) bulbs.push([p[0] + 0.35, p[1] + 0.85, p[2], 0.85 * v * flick(i + 3)]);
                        for (var j = 0; j < c.lights; j++) { var q = [STAND[0] - (j % 2 ? 1.32 : 1.14), 1.72, p[2] + (j - (c.lights - 1) / 2) * 0.17], w = ease(a, c.at - 0.42 + j * 0.03, c.at - 0.3 + j * 0.03); add("tea", at(q[0], q[1], q[2], 0, 1), {vals: {wick: w}}); fire([q[0], q[1] + 0.09, q[2]], w, i * 9 + j, 0.62); }
                    });
                    if (n && a > P0 - 0.4) add("next", at(STAND[0] + 0.2, 1.02, spot(n - 1)[2] + 0.12, 0));
                    if (lamp > 0.05 && bulbs.length < 6) bulbs.push([0, 4.6, out ? 3 : -4, (out ? 5.2 : 3.4) * lamp]);
                }
                var s = {parts: parts, puffs: puffs, bulbs: bulbs, sun: sun, sunC: sunC, amb: tone(AMB, a).map(function(v) { return v * (t.dark ? 0.72 : 1); }), skyA: K.mix(h("#1a2048"), tone(SKYA, a), t.dark && a < 4.6 ? 0.55 : 1), skyB: K.mix(h("#343a6e"), tone(SKYB, a), t.dark && a < 4.6 ? 0.55 : 1), lampC: [1, 0.66, 0.34], fog: out ? 0.006 : 0, day: day, lit: lamp * (out ? 1 : 0.6), beam: out && t.eye[2] > 9 ? 0 : along([[0.6, 0.026], [1.2, 0.026], [1.8, 0.013], [2.3, 0.013], [3, 0.026], [4, 0.04]], a), openb: out ? open : 0, wick: 0};
                s.low = s.amb.map(function(v, k) { return v * [0.78, 0.7, 0.62][k]; }); if (!out) { s.focus = [clamp(t.cam.look[0], -3, 3), 1.5, t.cam.look[2]]; s.wide = a > 3.7 && a < END - 0.7 ? 5 : 10; } else { s.focus = [0, 4, 0]; s.wide = 34; }
                return s;
            }
        });
        // 칠한 창을 예배당에 단다
        hang = function(name, colors) { own[name] = colors; var b = box.querySelector("[data-look=\"" + name + "\"]"), stage = box.querySelector(".stage"); if (b) b.click(); put(name, true); window.scrollTo(0, box.getBoundingClientRect().top + window.pageYOffset + (box.offsetHeight - stage.offsetHeight) * 0.98 * 1 / (END + 0.25)); };
    })();

    // 처음 오시는 날: 누구와 어느 예배에 오는지 고르면 그날의 차례가 시각으로 나온다. 차례는 site.php 의 first
    var first = document.querySelector(".ch_first");
    if (first) (function() {
        var data = JSON.parse(first.getAttribute("data-first")), list = first.querySelector("ol"), form = first.querySelector("form"), go = first.querySelector(".b"), clock = function(v) { var H = Math.floor(v / 60), M = v % 60; return (H < 12 ? "오전 " : "오후 ") + (H > 12 ? H - 12 : H) + ":" + ("0" + M).slice(-2); };
        var tell = function() { var who = form.elements.who.value, time = form.elements.when.value.split(":"), start = +time[0] * 60 + +time[1]; list.innerHTML = ""; data[who].forEach(function(q) { var li = document.createElement("li"); [["b", clock(start + q[0])], ["strong", q[1]], ["span", q[2]]].forEach(function(e) { var x = document.createElement(e[0]); x.textContent = e[1]; li.appendChild(x); }); if (!q[0]) li.className = "is_now"; list.appendChild(li); }); go.href = go.getAttribute("data-href") + "&fill[0]=" + encodeURIComponent(who) + "&fill[1]=" + go.getAttribute("data-date"); };
        form.addEventListener("change", tell); form.addEventListener("submit", function(e) { e.preventDefault(); }); tell();
    })();

    // 창 칠하기: 물감을 고르고 유리를 누른다
    var paint = document.querySelector(".ch_paint");
    if (paint) (function() {
        var NS = "http://www.w3.org/2000/svg", svg = paint.querySelector("svg"), now = "dove", done = {}, color = paint.querySelector(".colors [aria-pressed=true]").getAttribute("data-color"), before = [], el = function(tag, o, to) { var e = document.createElementNS(NS, tag); for (var k in o) e.setAttribute(k, o[k]); if (to) to.appendChild(e); return e; };
        try { done = JSON.parse(localStorage.getItem("site_glass") || "{}") || {}; } catch (e) { done = {}; }
        var keep = function() { try { localStorage.setItem("site_glass", JSON.stringify(done)); } catch (e) {} }, CLEAR = "#f3efe6";
        var fill = function() { return done[now] || (done[now] = siteGlass.kinds[now].map(function(p) { return p.rim ? p.c : ""; })); };
        var show = function() { var c = fill(); svg.innerHTML = ""; var defs = el("defs", {}, svg); [["arch", siteGlass.ARCH], ["inner", siteGlass.INNER]].forEach(function(q) { el("path", {d: q[1]}, el("clipPath", {id: "g_" + q[0]}, defs)); }); var all = el("g", {"clip-path": "url(#g_arch)"}, svg), mid = el("g", {"clip-path": "url(#g_inner)"}, all); siteGlass.kinds[now].forEach(function(p, i) { el("path", {d: p.d, fill: c[i] || CLEAR, "data-i": i, "class": p.top ? "top" : ""}, p.rim ? all : mid); }); el("path", {d: siteGlass.INNER, "class": "lead"}, all); el("path", {d: siteGlass.ARCH, "class": "lead is_out"}, all); count(); };
        var count = function() { var c = fill(), left = c.filter(function(v) { return !v; }).length; paint.querySelector(".left").textContent = left ? "남은 유리 " + left + "장" : "다 끼웠습니다"; paint.querySelector(".undo").disabled = !before.length; };
        var set = function(i, v) { var c = fill(); c[i] = v; svg.querySelector("[data-i=\"" + i + "\"]").setAttribute("fill", v || CLEAR); count(); keep(); }, press = false, last = -1;
        var touch = function(e) { var hit = document.elementFromPoint(e.clientX, e.clientY), i = hit && hit.getAttribute && svg.contains(hit) ? hit.getAttribute("data-i") : null; if (i === null || i === last) return; last = i; if (fill()[i] === color) return; before.push([now, +i, fill()[i]]); set(+i, color); };
        svg.addEventListener("pointerdown", function(e) { press = true; last = -1; touch(e); }); svg.addEventListener("pointermove", function(e) { if (press && e.pointerType === "mouse") touch(e); }); window.addEventListener("pointerup", function() { press = false; });
        var choose = function(list, fn) { [].forEach.call(list, function(b) { b.addEventListener("click", function() { [].forEach.call(list, function(x) { x.setAttribute("aria-pressed", x === b); }); fn(b); }); }); };
        choose(paint.querySelectorAll(".colors button"), function(b) { color = b.getAttribute("data-color"); }); choose(paint.querySelectorAll(".kinds button"), function(b) { now = b.getAttribute("data-kind"); before = []; show(); });
        paint.querySelector(".undo").addEventListener("click", function() { var q = before.pop(); if (q) set(q[1], q[2]); count(); });
        paint.querySelector(".clear").addEventListener("click", function() { delete done[now]; before = []; show(); keep(); });
        paint.querySelector(".rest").addEventListener("click", function() { var c = fill(); siteGlass.kinds[now].forEach(function(p, i) { if (!c[i]) c[i] = p.c; }); before = []; show(); keep(); });
        paint.querySelector(".save").addEventListener("click", function() { var c = document.createElement("canvas"), g = c.getContext("2d"), a = document.createElement("a"), full = fill().map(function(v) { return v || CLEAR; }); c.width = 960; c.height = 1220; g.fillStyle = "#fff"; g.fillRect(0, 0, 960, 1220); siteGlass.draw(g, now, 40, 58, 880, full, true); c.toBlob(function(b) { a.href = URL.createObjectURL(b); a.download = "glass_" + now + ".png"; document.body.appendChild(a); a.click(); a.remove(); setTimeout(function() { URL.revokeObjectURL(a.href); }, 4000); }, "image/png"); });
        var up = paint.querySelector(".hang"); if (hang) up.addEventListener("click", function() { hang(now, fill().map(function(v) { return v || CLEAR; })); }); else up.hidden = true; show();
    })();
})();
