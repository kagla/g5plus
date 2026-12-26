// 스크롤 3D 테마가 함께 쓰는 바탕. 바깥 프로그램을 쓰지 않고 WebGL 로 그린다. 위가 +y 다.
// siteSpace(canvas, opt) 는 모양 만들기(shape), 묶음(group), 그리기(draw), 화면의 자리(spot) 를 준다. WebGL 이 없으면 null 이다.
// opt: far 멀리 보이는 거리, extra 셰이더에 더할 함수, paint 20번부터의 재질, gate(vec3 w) 해가 드는 정도와 빛깔, room(vec3 r, float s) 매끈한 것에 비치는 것,
//      sky(vec3 r) 하늘, glow 마지막에 더하는 빛, flat 그림자를 만들지 않는 묶음, glass 비치는 묶음, nums 와 vecs 테마가 쓰는 값의 이름
function siteSpace(canvas, opt) {
    var gl = canvas.getContext("webgl", {alpha: false, antialias: true});
    if (!gl) return null;

    var small = window.innerWidth < 769, groups = {}, later = {}, now = null, mat = null, seed = 7, TAU = 6.283185, FLOATS = 13, ONE = [1, 1, 1]; opt = opt || {};
    var rand = function(a, b) { seed = (seed * 16807) % 2147483647; var r = seed / 2147483647; return a === undefined ? r : a + (b - a) * r; };
    var hex = function(s) { var n = parseInt(s.trim().replace("#", ""), 16); return [n >> 16 & 255, n >> 8 & 255, n & 255].map(function(v) { return Math.pow(v / 255, 2.2); }); };
    var mix = function(a, b, t) { return a.map(function(v, k) { return v + (b[k] - v) * t; }); }, clamp = function(v, a, b) { return Math.min(b, Math.max(a, v)); };
    var dot = function(a, b) { return a[0] * b[0] + a[1] * b[1] + a[2] * b[2]; }, cross = function(a, b) { return [a[1] * b[2] - a[2] * b[1], a[2] * b[0] - a[0] * b[2], a[0] * b[1] - a[1] * b[0]]; };
    var sub = function(a, b) { return [a[0] - b[0], a[1] - b[1], a[2] - b[2]]; }, norm = function(v) { var l = Math.hypot(v[0], v[1], v[2]) || 1; return [v[0] / l, v[1] / l, v[2] / l]; };

    // 옮기고 돌리고 키우는 표(세로로 적은 4x4)
    var times = function(a, b) { var o = [], i, j; for (i = 0; i < 4; i++) for (j = 0; j < 4; j++) o.push(a[j] * b[i * 4] + a[4 + j] * b[i * 4 + 1] + a[8 + j] * b[i * 4 + 2] + a[12 + j] * b[i * 4 + 3]); return o; };
    var move = function(x, y, z) { return [1, 0, 0, 0, 0, 1, 0, 0, 0, 0, 1, 0, x || 0, y || 0, z || 0, 1]; };
    var size = function(x, y, z) { return [x, 0, 0, 0, 0, y === undefined ? x : y, 0, 0, 0, 0, z === undefined ? x : z, 0, 0, 0, 0, 1]; };
    var spin = function(v, a) { v = norm(v); var c = Math.cos(a), s = Math.sin(a), t = 1 - c, x = v[0], y = v[1], z = v[2]; return [t * x * x + c, t * x * y + s * z, t * x * z - s * y, 0, t * x * y - s * z, t * y * y + c, t * y * z + s * x, 0, t * x * z + s * y, t * y * z - s * x, t * z * z + c, 0, 0, 0, 0, 1]; };
    var apply = function(m, p) { return [0, 1, 2].map(function(k) { return m[k] * p[0] + m[4 + k] * p[1] + m[8 + k] * p[2] + m[12 + k]; }); };
    // 자리와 세로축으로 도는 각과 크기를 한 번에
    var at = function(x, y, z, yaw, s) { var m = move(x, y, z); if (yaw) m = times(m, spin([0, 1, 0], yaw)); if (s !== undefined) m = times(m, s.length ? size(s[0], s[1], s[2]) : size(s)); return m; };

    // ------------------------------------------------------------------ 모양 만들기: 꼭짓점마다 자리 3, 방향 3, 색 3, 재질과 덧붙는 값 셋
    // 재질: 0 무광, 1 나무, 2 결이 있는 쇠, 3 칠한 것, 4 유리, 5 벽, 6 바닥, 7 빛나는 것, 8 잎, 9 천, 10 거울 같은 쇠, 11 골판지, 18 글씨와 그림(ink), 20부터는 테마의 것
    var push = function(p, n, c, m, ext) {
        if (mat) { p = apply(mat, p); n = [0, 1, 2].map(function(k) { return mat[k] * n[0] + mat[4 + k] * n[1] + mat[8 + k] * n[2]; }); }
        ext = ext || 0; now.push(p[0], p[1], p[2], n[0], n[1], n[2], c[0], c[1], c[2], m || 0, ext.length ? ext[0] : ext, ext[1] || 0, ext[2] || 0);
    };
    var TWO = [[0, 0], [1, 0], [1, 1], [0, 0], [1, 1], [0, 1]];
    var patch = function(fn, nu, nv, color, m, flip, along) { // fn(u, v) 가 주는 면
        var o = [], e = 0.002, i, j;
        for (i = 0; i <= nu; i++) for (j = 0; j <= nv; j++) {
            var u = i / nu, v = j / nv, p = fn(u, v), a = fn(u + e > 1 ? u - e : u + e, v), b = fn(u, v + e > 1 ? v - e : v + e), su = u + e > 1 ? -1 : 1, sv = v + e > 1 ? -1 : 1, n = cross(sub(b, p), sub(a, p)), k = su * sv * (flip ? -1 : 1);
            o.push([p, Math.hypot(n[0], n[1], n[2]) < 1e-13 ? null : norm([n[0] * k, n[1] * k, n[2] * k]), typeof color === "function" ? color(u, v) : color, typeof m === "function" ? m(u, v) : m, along ? along(u, v) : 0]);
        }
        var g = function(i, j) { return o[i * (nv + 1) + j]; };
        for (i = 0; i < nu; i++) for (j = 0; j < nv; j++) TWO.forEach(function(q) { var t = g(i + q[0], j + q[1]), n = t[1] || g(i + 1 - q[0], j)[1] || g(i, j + 1 - q[1])[1] || [0, 1, 0]; push(t[0], n, t[2], t[3], t[4]); });
    };
    var tube = function(path, r, nu, nv, color, m) { // 길을 따라가는 관. r 은 굵기, [가로, 세로], 또는 r(u)
        patch(function(u, v) {
            var p = path(u), d = norm(sub(path(Math.min(1, u + 0.01)), path(Math.max(0, u - 0.01)))), s = norm(cross(d, Math.abs(d[1]) > 0.95 ? [1, 0, 0] : [0, 1, 0])), t = cross(s, d), w = typeof r === "function" ? r(u) : r, a = v * TAU; w = w.length ? w : [w, w];
            return [0, 1, 2].map(function(k) { return p[k] + s[k] * Math.cos(a) * w[0] + t[k] * Math.sin(a) * w[1]; });
        }, nu, nv, color, m, true);
    };
    var pipe = function(a, b, r1, r2, color, m, seg) { // 곧은 막대
        var d = norm(sub(b, a)), s = norm(cross(d, Math.abs(d[1]) > 0.95 ? [1, 0, 0] : [0, 1, 0])), t = cross(s, d), n = seg || 12, i;
        var on = function(k, i) { var q = i / n * TAU, c = Math.cos(q), z = Math.sin(q), o = k ? b : a, r = k ? r2 : r1; return [[0, 1, 2].map(function(j) { return o[j] + (s[j] * c + t[j] * z) * r; }), [0, 1, 2].map(function(j) { return s[j] * c + t[j] * z; })]; };
        for (i = 0; i < n; i++) {
            TWO.forEach(function(q) { var o = on(q[0], i + q[1]); push(o[0], o[1], color, m); });
            [i, i + 1].forEach(function(j) { push(on(0, j)[0], [-d[0], -d[1], -d[2]], color, m); }); push(a, [-d[0], -d[1], -d[2]], color, m); [i, i + 1].forEach(function(j) { push(on(1, j)[0], d, color, m); }); push(b, d, color, m);
        }
    };
    var orb = function(x, y, z, rx, ry, rz, nu, nv, color, m) { patch(function(u, v) { var a = u * Math.PI, b = v * TAU; return [x + Math.sin(a) * Math.sin(b) * rx, y + Math.cos(a) * ry, z + Math.sin(a) * Math.cos(b) * rz]; }, nu, nv, color, m); };
    var AXES = [[0, 1, 2], [1, 2, 0], [2, 0, 1]];
    var box = function(x, y, z, w, h, d, color, m, ext) { // 가운데가 (x, y, z) 인 네모 상자. ext 가 있으면 면마다 0~1 의 자리를 붙인다
        AXES.forEach(function(ax) { [-1, 1].forEach(function(s) {
            var half = [w / 2, h / 2, d / 2], n = [0, 0, 0]; n[ax[0]] = s;
            [[-1, -1], [1, -1], [1, 1], [-1, -1], [1, 1], [-1, 1]].forEach(function(q) { var p = [x, y, z]; p[ax[0]] += s * half[ax[0]]; p[ax[1]] += q[0] * half[ax[1]]; p[ax[2]] += q[1] * half[ax[2]]; push(p, n, color, m, ext === true ? [q[0] * 0.5 + 0.5, q[1] * 0.5 + 0.5, ax[0]] : ext); });
        }); });
    };
    var slab = function(x, y, z, w, h, d, r, color, m) { // 모서리를 둥글린 상자
        var H = [w / 2, h / 2, d / 2]; r = Math.min(r, w / 2.01, h / 2.01, d / 2.01);
        AXES.forEach(function(ax) { [-1, 1].forEach(function(s) {
            var g = [ax[1], ax[2]].map(function(k) { return [-H[k], -H[k] + r, H[k] - r, H[k]]; });
            var pt = function(i, j) { var p = [0, 0, 0], o = [0, 0, 0], n = []; p[ax[0]] = s * H[ax[0]]; p[ax[1]] = g[0][i]; p[ax[2]] = g[1][j]; for (var k = 0; k < 3; k++) { o[k] = clamp(p[k], -H[k] + r, H[k] - r); n[k] = p[k] - o[k]; } n = norm(n); return [[x + o[0] + n[0] * r, y + o[1] + n[1] * r, z + o[2] + n[2] * r], n]; };
            for (var i = 0; i < 3; i++) for (var j = 0; j < 3; j++) TWO.forEach(function(q) { var t = pt(i + q[0], j + q[1]); push(t[0], t[1], color, m); });
        }); });
    };
    var turn = function(list, seg, color, m) { // 옆모습 [반지름, 높이] 을 돌린 것. 완만하게 꺾인 곳은 매끈하게 잇는다
        var N = [], n = list.length - 1, i, j; for (i = 0; i < n; i++) N.push(norm([list[i + 1][1] - list[i][1], list[i][0] - list[i + 1][0], 0]));
        var side = function(i, k) { var a = N[i], b = N[k ? i + 1 : i - 1]; return b && dot(a, b) > 0.62 ? norm([a[0] + b[0], a[1] + b[1], 0]) : a; };
        for (i = 0; i < n; i++) for (j = 0; j < seg; j++) TWO.forEach(function(q) { var p = list[i + q[0]], o = side(i, q[0]), t = (j + q[1]) / seg * TAU, c = Math.cos(t), s = Math.sin(t); push([p[0] * c, p[1], p[0] * s], [o[0] * c, o[1], o[0] * s], color, m); });
    };
    // 평면에 그린 꼴(시계 반대 방향의 [x, y] 들)을 z 로 두껍게. holes 없이 오목한 꼴도 된다. ext 가 참이면 덧붙는 값에 그 [x, y] 를 넣는다
    var prism = function(list, z0, z1, color, m, side, ext) {
        var area = 0, i, L = list.slice(); for (i = 0; i < L.length; i++) { var a = L[i], b = L[(i + 1) % L.length]; area += a[0] * b[1] - b[0] * a[1]; } if (area < 0) L.reverse();
        for (i = 0; i < L.length; i++) { var p = L[i], q = L[(i + 1) % L.length], n = norm([q[1] - p[1], p[0] - q[0], 0]); [[p, z0], [q, z0], [q, z1], [p, z0], [q, z1], [p, z1]].forEach(function(v) { push([v[0][0], v[0][1], v[1]], n, side || color, m, ext ? v[0] : 0); }); }
        var id = L.map(function(v, k) { return k; }), turnOf = function(a, b, c) { return (b[0] - a[0]) * (c[1] - a[1]) - (b[1] - a[1]) * (c[0] - a[0]); }, guard = 0;
        while (id.length > 2 && guard++ < 999) for (i = 0; i < id.length; i++) {
            var A = L[id[(i + id.length - 1) % id.length]], B = L[id[i]], C = L[id[(i + 1) % id.length]]; if (turnOf(A, B, C) <= 1e-12) { if (id.length > 3 && Math.abs(turnOf(A, B, C)) <= 1e-12) { id.splice(i, 1); break; } continue; }
            if (id.some(function(k) { var P = L[k]; return P !== A && P !== B && P !== C && turnOf(A, B, P) >= 0 && turnOf(B, C, P) >= 0 && turnOf(C, A, P) >= 0; })) continue;
            [[z0, -1], [z1, 1]].forEach(function(e) { [A, B, C].forEach(function(v) { push([v[0], v[1], e[0]], [0, 0, e[1]], color, m, ext ? v : 0); }); }); id.splice(i, 1); break;
        }
    };
    var curve = function(list) { return function(t) { var k = clamp(t, 0, 1) * (list.length - 1), i = Math.min(list.length - 2, Math.floor(k)), f = k - i, p = list[Math.max(0, i - 1)], a = list[i], b = list[i + 1], c = list[Math.min(list.length - 1, i + 2)]; return a.map(function(v, j) { return 0.5 * (2 * v + (b[j] - p[j]) * f + (2 * p[j] - 5 * v + 4 * b[j] - c[j]) * f * f + (3 * v - p[j] - 3 * b[j] + c[j]) * f * f * f); }); }; };
    // 모양은 처음 쓸 때 만든다. 쉬는 틈에는 warm() 이 하나씩 미리 만든다
    var group = function(name, fn) { later[name] = fn; };
    var build = function(name) { var fn = later[name]; delete later[name]; now = []; mat = null; seed = 7 + name.length * 131; fn(); mat = null; var b = gl.createBuffer(); gl.bindBuffer(gl.ARRAY_BUFFER, b); gl.bufferData(gl.ARRAY_BUFFER, new Float32Array(now), gl.STATIC_DRAW); groups[name] = {buffer: b, count: now.length / FLOATS}; now = []; };
    // 장면마다 꼴이 바뀌는 것. list 는 꼭짓점의 값들이다
    var shift = function(name, list) { var g = groups[name]; if (!g) g = groups[name] = {buffer: gl.createBuffer()}; gl.bindBuffer(gl.ARRAY_BUFFER, g.buffer); gl.bufferData(gl.ARRAY_BUFFER, list, gl.DYNAMIC_DRAW); g.count = list.length / FLOATS; };

    // ------------------------------------------------------------------ 셰이더
    var NOISE = "float hash(vec2 p) { p = fract(p * vec2(123.34, 456.21)); p += dot(p, p + 45.32); return fract(p.x * p.y); } float noise(vec2 p) { vec2 i = floor(p), f = fract(p); f = f * f * (3.0 - 2.0 * f); return mix(mix(hash(i), hash(i + vec2(1, 0)), f.x), mix(hash(i + vec2(0, 1)), hash(i + vec2(1, 1)), f.x), f.y); } float fbm(vec2 p) { return noise(p) * 0.52 + noise(p * 2.1 + 3.7) * 0.27 + noise(p * 4.3 + 9.1) * 0.14 + noise(p * 8.9 + 1.3) * 0.07; }";
    var OWN = (opt.nums || []).map(function(n) { return "uniform float " + n + ";"; }).join("") + (opt.vecs || []).map(function(n) { return "uniform vec3 " + n + ";"; }).join("");
    var VALUES = "uniform sampler2D ink; uniform float time; uniform vec3 sun, sunC, amb, low, skyA, skyB, lampC; " + OWN + NOISE;
    var SKY = opt.sky || "vec3 sky(vec3 r) { float h = clamp(r.y, 0.0, 1.0); vec3 c = mix(skyB, skyA, pow(h, 0.55)); float g = max(0.0, dot(r, sun)); c += sunC * (0.1 * pow(g, 12.0) + 0.5 * smoothstep(0.9993, 0.9997, g)); vec2 q = r.xz / max(0.06, r.y + 0.12); float k = smoothstep(0.52, 0.82, fbm(q * 0.55 + time * 0.004)) * smoothstep(0.02, 0.2, r.y); return mix(c, skyB * 0.5 + sunC * 0.42 + 0.1, k * 0.7); }";
    var ROOM = opt.room || "vec3 room(vec3 r, float s) { vec3 c = r.y > 0.0 ? mix(skyB, skyA, pow(r.y, 0.55)) : mix(skyB, low, min(1.0, -r.y * 6.0)); float g = max(0.0, dot(r, sun)); return c + sunC * 0.5 * pow(g, mix(60.0, 6.0, s)) * (1.0 - s); }";
    var VIEW = "precision highp float; attribute vec3 p, n, c; attribute vec4 m; uniform mat4 cam, model, lamp; uniform float nudge; varying vec3 w, wn, cc; varying vec4 mm, sp; void main() { cc = c; mm = m; vec4 a = model * vec4(p, 1.0); w = a.xyz; wn = mat3(model) * n; sp = lamp * vec4(w + normalize(wn) * nudge, 1.0); gl_Position = cam * a; }";
    var CAST = "precision highp float; attribute vec3 p, n, c; attribute vec4 m; uniform mat4 lamp, model; varying float d; varying vec3 w; void main() { vec4 q = model * vec4(p, 1.0), a = lamp * q; w = q.xyz; d = a.z * 0.5 + 0.5; gl_Position = a; }";
    var DEEP = "precision highp float; varying float d; varying vec3 w; uniform vec4 cut; void main() { if (dot(w, cut.xyz) > cut.w) discard; vec4 v = fract(d * vec4(1.0, 255.0, 65025.0, 16581375.0)); gl_FragColor = v - v.yzww * vec4(1.0 / 255.0, 1.0 / 255.0, 1.0 / 255.0, 0.0); }";
    var PAINT = "precision highp float; varying vec3 w, wn, cc; varying vec4 mm, sp; uniform sampler2D map; uniform float fog, soft, haze; uniform vec3 eye, tint; uniform vec4 cut, bulbs[6], feet[8]; " + VALUES + SKY + ROOM + (opt.gate || "vec3 gate(vec3 w) { return vec3(1.0); }") + (opt.extra || "") +
        "float shade() { vec3 q = sp.xyz * 0.5 + 0.5; if (q.x < 0.004 || q.x > 0.996 || q.y < 0.004 || q.y > 0.996 || q.z > 0.996) return 1.0; float a = hash(gl_FragCoord.xy * 0.37) * 6.283, s = 0.0; mat2 r = mat2(cos(a), sin(a), -sin(a), cos(a)); for (int i = 0; i < 9; i++) { float k = float(i), g = k * 2.4; vec2 o = r * vec2(cos(g), sin(g)) * sqrt((k + 0.5) / 9.0) * soft; s += step(q.z - haze, dot(texture2D(map, q.xy + o), vec4(1.0, 1.0 / 255.0, 1.0 / 65025.0, 1.0 / 16581375.0))); } return s / 9.0; }" +
        "void main() { if (dot(w, cut.xyz) > cut.w) discard; vec3 ray = normalize(w - eye), v = -ray, n = normalize(wn); if (dot(n, v) < 0.0) n = -n; vec3 a = cc * tint, add = vec3(0.0); float gloss = 0.0, blur = 0.3, metal = 0.0, wrap = 0.0, shine = 0.0, alpha = 1.0, m = mm.x; vec2 q = abs(n.y) > 0.6 ? w.xz : abs(n.x) > abs(n.z) ? w.zy : w.xy;" +
        " if (m < 0.5) { }" +
        " else if (m < 1.5) { float gr = fbm(vec2(q.x * 0.7, q.y * 8.0) + 2.4 * noise(q * vec2(0.3, 1.1))); a *= 0.8 + 0.36 * gr; a *= 0.96 + 0.04 * sin(gr * 38.0); gloss = 0.16; blur = 0.7; }" +
        " else if (m < 2.5) { metal = 0.6; blur = 0.5; a *= 0.95 + 0.06 * noise(vec2(q.x * 1.5, q.y * 60.0)); }" +
        " else if (m < 3.5) { gloss = 0.7; blur = 0.22; }" +
        " else if (m < 4.5) { gloss = 1.0; blur = 0.05; alpha = 0.3; }" +
        " else if (m < 5.5) { a *= 0.965 + 0.05 * fbm(q * 1.3); }" +
        " else if (m < 6.5) { a *= 0.88 + 0.2 * fbm(q * 0.9) + 0.05 * (noise(q * 17.0) - 0.5); }" +
        " else if (m < 7.5) { shine = 1.0; }" +
        " else if (m < 8.5) { a *= 0.82 + 0.36 * noise(w.xz * 3.1 + w.y * 2.3); wrap = 0.45; }" +
        " else if (m < 9.5) { a *= 0.94 + 0.07 * sin(q.x * 90.0) * sin(q.y * 90.0); wrap = 0.25; }" +
        " else if (m < 10.5) { metal = 0.88; blur = 0.12; }" +
        " else if (m < 11.5) { a *= 0.95 + 0.05 * noise(q * vec2(3.0, 24.0)); wrap = 0.1; }" +
        " else if (m > 17.5 && m < 18.5) { vec4 t = texture2D(ink, mm.yz); a = t.rgb * t.rgb * cc; gloss = 0.2; blur = 0.5; }" + (opt.paint || "") +
        " float nv = max(0.0, dot(n, v)), fr = 0.045 + 0.955 * pow(1.0 - nv, 5.0); vec3 r = reflect(ray, n);" +
        " float ao = 1.0; for (int i = 0; i < 8; i++) { vec4 f = feet[i]; if (f.w < 0.001) continue; float d = length(w.xz - f.xz), h = w.y - f.y; if (n.y > 0.5 && abs(h) < f.w * 0.2) ao *= 1.0 - 0.5 * exp(-max(0.0, d - f.w * 0.9) * 3.2 / f.w); }" +
        " float nl = clamp((dot(n, sun) + wrap) / (1.0 + wrap), 0.0, 1.0); vec3 lit = nl > 0.0 ? gate(w) * mix(shade(), 1.0, 0.12 * wrap) : vec3(0.0);" +
        " vec3 c = a * (mix(low, amb, 0.5 + 0.5 * dot(n, normalize(vec3(0.12, 0.92, 0.3)))) * ao + sunC * nl * lit);" +
        " for (int i = 0; i < 6; i++) { if (bulbs[i].w < 0.001) continue; vec3 L = bulbs[i].xyz - w; float d2 = dot(L, L), s = bulbs[i].w; L /= sqrt(d2); vec3 k = lampC * s * s / (d2 + s * s * 0.12); c += a * k * clamp((dot(n, L) + 0.25 + wrap) / (1.25 + wrap), 0.0, 1.0) * ao; c += k * gloss * 0.4 * pow(max(0.0, dot(r, L)), mix(160.0, 14.0, blur)); }" + (opt.glow || "") +
        " vec3 e = room(r, blur); c = mix(c, a * e * 1.3 + c * 0.25, metal); c += e * gloss * fr * mix(0.6, 1.0, ao); if (nl > 0.0) c += sunC * lit * max(gloss, metal * 0.8) * pow(max(0.0, dot(r, sun)), mix(260.0, 14.0, blur)) * mix(1.2, 0.14, blur); if (m > 3.5 && m < 4.5) alpha = clamp(alpha + fr * 0.7, 0.0, 1.0);" +
        " c = mix(c, a * 1.25, shine) + add; float far = length(w - eye) * fog; c = mix(c, sky(normalize(vec3(ray.x, max(0.015, ray.y), ray.z))), 1.0 - exp(-far * far)); c = c / (1.0 + max(0.0, max(max(c.r, c.g), c.b) - 0.74) * 0.55); gl_FragColor = vec4(pow(min(max(c, 0.0), 1.0), vec3(1.0 / 2.2)) + (hash(gl_FragCoord.xy * 0.13) - 0.5) / 190.0, alpha); }";
    var BACK = "precision highp float; attribute vec3 p; varying vec2 q; void main() { q = p.xy; gl_Position = vec4(p.xy, 0.9999, 1.0); }";
    var AIR = "precision highp float; varying vec2 q; uniform vec3 side, up, to; uniform vec4 lens; " + VALUES + SKY + "void main() { vec3 r = normalize(to + side * (q.x - lens.z) / lens.x + up * (q.y - lens.w) / lens.y), c = sky(r); c = c / (1.0 + max(0.0, max(max(c.r, c.g), c.b) - 0.74) * 0.55); gl_FragColor = vec4(pow(min(c, 1.0), vec3(1.0 / 2.2)) + (hash(gl_FragCoord.xy * 0.13) - 0.5) / 190.0, 1.0); }";
    // 김, 연기, 먼지, 빛: 카메라를 보는 네모에 그린다. kind 0 은 피어오르는 김, 1 은 둥근 빛
    var PUFF = "precision highp float; attribute vec3 p; uniform mat4 cam; uniform vec3 side, at; uniform vec2 size; varying vec2 q; void main() { q = p.xy; vec3 w = at + side * p.x * size.x + vec3(0.0, 1.0, 0.0) * p.y * size.y; gl_Position = cam * vec4(w, 1.0); }";
    var WISP = "precision highp float; varying vec2 q; uniform float time, seed, power, kind; uniform vec3 color; " + NOISE + "void main() { if (kind > 0.5) { float d = length(vec2(q.x, q.y * 2.0 - 1.0)); gl_FragColor = vec4(color, power * pow(max(0.0, 1.0 - d), 2.2)); return; } float y = q.y, n = fbm(vec2(q.x * 1.5 + sin(y * 3.0 + time * 0.6 + seed) * 0.45 + seed, y * 1.7 - time * 0.42)), f = smoothstep(0.36, 0.88, n + 0.22 * (1.0 - y)) * smoothstep(1.0, 0.1, abs(q.x)) * smoothstep(0.0, 0.2, y) * smoothstep(1.0, 0.3, y); gl_FragColor = vec4(color, f * power); }";
    var make = function(vs, fs) {
        var pr = gl.createProgram(), u = {};
        [[gl.VERTEX_SHADER, vs], [gl.FRAGMENT_SHADER, fs]].forEach(function(row) { var s = gl.createShader(row[0]); gl.shaderSource(s, row[1]); gl.compileShader(s); if (!gl.getShaderParameter(s, gl.COMPILE_STATUS)) console.error(gl.getShaderInfoLog(s)); gl.attachShader(pr, s); });
        ["p", "n", "c", "m"].forEach(function(name, i) { gl.bindAttribLocation(pr, i, name); });
        gl.linkProgram(pr);
        for (var i = gl.getProgramParameter(pr, gl.ACTIVE_UNIFORMS) - 1; i >= 0; i--) { var name = gl.getActiveUniform(pr, i).name; u[name.replace("[0]", "")] = gl.getUniformLocation(pr, name); }
        return {pr: pr, u: u};
    };
    var A = make(VIEW, PAINT), B = make(CAST, DEEP), C = make(PUFF, WISP), D = make(BACK, AIR);
    var sheet = function(list) { var b = gl.createBuffer(); gl.bindBuffer(gl.ARRAY_BUFFER, b); gl.bufferData(gl.ARRAY_BUFFER, new Float32Array(list), gl.STATIC_DRAW); return b; };
    var quad = sheet([-1, 0, 0, 1, 0, 0, 1, 1, 0, -1, 0, 0, 1, 1, 0, -1, 1, 0]), full = sheet([-1, -1, 0, 3, -1, 0, -1, 3, 0]);
    var MAP = small ? 1024 : 2048, tex = gl.createTexture(), depth = gl.createRenderbuffer(), frame = gl.createFramebuffer();
    gl.bindTexture(gl.TEXTURE_2D, tex); gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, MAP, MAP, 0, gl.RGBA, gl.UNSIGNED_BYTE, null); [[gl.TEXTURE_MIN_FILTER, gl.NEAREST], [gl.TEXTURE_MAG_FILTER, gl.NEAREST], [gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE], [gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE]].forEach(function(v) { gl.texParameteri(gl.TEXTURE_2D, v[0], v[1]); });
    gl.bindRenderbuffer(gl.RENDERBUFFER, depth); gl.renderbufferStorage(gl.RENDERBUFFER, gl.DEPTH_COMPONENT16, MAP, MAP); gl.bindFramebuffer(gl.FRAMEBUFFER, frame); gl.framebufferTexture2D(gl.FRAMEBUFFER, gl.COLOR_ATTACHMENT0, gl.TEXTURE_2D, tex, 0); gl.framebufferRenderbuffer(gl.FRAMEBUFFER, gl.DEPTH_ATTACHMENT, gl.RENDERBUFFER, depth); gl.bindFramebuffer(gl.FRAMEBUFFER, null);
    // 글씨와 그림: fn(붓, 1024, 1024) 으로 그린 것을 재질 18 이 쓴다. opt.paper 가 2 면 두 배로 곱게 담는다. 면의 자리는 덧붙는 값의 앞 둘이다
    var paper = document.createElement("canvas"), inkTex = gl.createTexture(); PAPER = opt.paper || 1; paper.width = paper.height = 1024 * PAPER;
    var ink = function(fn) {
        paper.getContext("2d").setTransform(PAPER, 0, 0, PAPER, 0, 0); fn(paper.getContext("2d"), 1024, 1024); gl.activeTexture(gl.TEXTURE1); gl.bindTexture(gl.TEXTURE_2D, inkTex); gl.pixelStorei(gl.UNPACK_FLIP_Y_WEBGL, true); gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, gl.RGBA, gl.UNSIGNED_BYTE, paper); gl.pixelStorei(gl.UNPACK_FLIP_Y_WEBGL, false); gl.generateMipmap(gl.TEXTURE_2D); gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR_MIPMAP_LINEAR); gl.activeTexture(gl.TEXTURE0);
    };
    ink(function(g) { g.fillStyle = "#fff"; g.fillRect(0, 0, 1024, 1024); });
    [A, D].forEach(function(p) { gl.useProgram(p.pr); if (p.u.ink) gl.uniform1i(p.u.ink, 1); if (p.u.map) gl.uniform1i(p.u.map, 0); });
    gl.enable(gl.DEPTH_TEST);
    for (var k = 0; k < 4; k++) gl.enableVertexAttribArray(k);
    var bind = function(b, plain) { gl.bindBuffer(gl.ARRAY_BUFFER, b); [[3, 0], [3, 3], [3, 6], [4, 9]].forEach(function(row, i) { gl.vertexAttribPointer(i, plain ? 3 : row[0], gl.FLOAT, false, plain ? 12 : FLOATS * 4, plain ? 0 : row[1] * 4); }); };
    var show = function(name) { if (later[name]) build(name); var g = groups[name]; if (!g) return; bind(g.buffer); gl.drawArrays(gl.TRIANGLES, 0, g.count); };
    var set = function(u, name, v) { if (u[name] === undefined || v === undefined) return; if (typeof v === "number") gl.uniform1f(u[name], v); else if (v.length === 3) gl.uniform3fv(u[name], v); else if (v.length === 2) gl.uniform2fv(u[name], v); else if (v.length === 16) gl.uniformMatrix4fv(u[name], false, v); else gl.uniform4fv(u[name], v); };
    var view = null, quality = 1, FLAT = opt.flat || [], GLASS = opt.glass || [], NOCUT = [0, 0, 0, 1], ID = move(0, 0, 0), has = function(list, name) { return list.indexOf(name) >= 0; };
    var fit = function() { var r = Math.min(small ? 1.7 : 1.5, window.devicePixelRatio || 1) * quality, W = Math.round(canvas.offsetWidth * r), H = Math.round(canvas.offsetHeight * r); if (canvas.width !== W || canvas.height !== H) { canvas.width = W; canvas.height = H; } return [W, H]; };

    // 한 화면을 그린다. s: cam(eye, yaw, pitch, x, y, lens), focus 와 wide(그림자를 뜰 자리와 반지름), sun sunC amb low skyA skyB lampC 빛깔들, fog 안개, bulbs([x, y, z, 세기]), feet([x, y, z, 반지름]) 바닥의 그늘,
    // parts([묶음 이름, 표, {tint, cut [방향 셋, 자리], noshade 그림자가 없다, ghost 그림자만 있다}]), puffs([자리, 크기, 씨, 세기, 빛깔, 종류])
    function draw(s) {
        var WH = fit(), W = WH[0], H = WH[1], i, c = s.cam, cp = Math.cos(c.pitch), F = c.lens, to = [Math.sin(c.yaw) * cp, Math.sin(c.pitch), -Math.cos(c.yaw) * cp], side = [Math.cos(c.yaw), 0, Math.sin(c.yaw)], up = cross(side, to), eye = c.eye;
        var n0 = c.near || 0.3, f0 = opt.far || 260, zz = (f0 + n0) / (f0 - n0), zw = 2 * f0 * n0 / (f0 - n0), fx = F / (W / H), M = [];
        for (i = 0; i < 3; i++) M.push(side[i] * fx + to[i] * c.x, up[i] * F + to[i] * c.y, to[i] * zz, to[i]);
        M.push(-dot(side, eye) * fx - dot(to, eye) * c.x, -dot(up, eye) * F - dot(to, eye) * c.y, -dot(to, eye) * zz - zw, -dot(to, eye));
        view = {m: M, eye: eye};
        var L = norm(s.sun), lx = norm(cross([0, 1, 0], L)), ly = cross(L, lx), wide = s.wide || 6, deep = s.deep || Math.max(30, wide * 3), O = s.focus || [0, 0, 0], lamp = [];
        for (i = 0; i < 3; i++) lamp.push(lx[i] / wide, ly[i] / wide, -L[i] / deep, 0); lamp.push(-dot(lx, O) / wide, -dot(ly, O) / wide, dot(L, O) / deep, 1);
        var many = function(list, n) { var o = []; for (var i = 0; i < n; i++) o = o.concat(list && list[i] || [0, 0, 0, 0]); return o; };
        var all = {eye: eye, side: side, up: up, to: to, lens: [fx, F, c.x, c.y], cam: M, lamp: lamp, sun: L, feet: many(s.feet, 8), bulbs: many(s.bulbs, 6), nudge: wide / MAP * 2.6, haze: wide / MAP * 1.1 / deep + 0.0004, soft: s.soft || Math.min(0.006, 0.05 / wide), fog: s.fog || 0};
        var put = function(p) { gl.useProgram(p.pr); [s, all].forEach(function(o) { for (var name in o) if (p.u[name] !== undefined && (typeof o[name] === "number" || o[name] && o[name].length)) set(p.u, name, o[name]); }); };
        var each = function(p, test) { s.parts.forEach(function(row) { if (!test(row[0], row[2])) return; var o = row[2] || {}; set(p.u, "model", row[1] || ID); set(p.u, "cut", o.cut || NOCUT); if (p === A) { set(A.u, "tint", o.tint || ONE); if (o.vals) for (var n in o.vals) set(A.u, n, o.vals[n]); } show(row[0]); }); };
        gl.disable(gl.BLEND); gl.depthMask(true);
        if (s.sunC[0] + s.sunC[1] > 0.03) { gl.bindFramebuffer(gl.FRAMEBUFFER, frame); gl.viewport(0, 0, MAP, MAP); gl.clearColor(1, 1, 1, 1); gl.clear(gl.COLOR_BUFFER_BIT | gl.DEPTH_BUFFER_BIT); put(B); each(B, function(name, o) { return !has(FLAT, name) && !has(GLASS, name) && !(o && o.noshade); }); gl.bindFramebuffer(gl.FRAMEBUFFER, null); }
        gl.viewport(0, 0, W, H); gl.clear(gl.DEPTH_BUFFER_BIT);
        put(D); gl.disable(gl.DEPTH_TEST); bind(full, true); gl.drawArrays(gl.TRIANGLES, 0, 3); gl.enable(gl.DEPTH_TEST);
        put(A); each(A, function(name, o) { return !has(GLASS, name) && !(o && o.ghost); });
        gl.enable(gl.BLEND); gl.blendFunc(gl.SRC_ALPHA, gl.ONE_MINUS_SRC_ALPHA); gl.depthMask(false); each(A, function(name) { return has(GLASS, name); });
        if (s.puffs && s.puffs.length) { put(C); bind(quad, true); s.puffs.forEach(function(p) { set(C.u, "at", p[0]); set(C.u, "size", p[1]); set(C.u, "seed", p[2]); set(C.u, "power", p[3]); set(C.u, "color", p[4] || s.steam || ONE); set(C.u, "kind", p[5] || 0); gl.blendFunc(gl.SRC_ALPHA, p[5] ? gl.ONE : gl.ONE_MINUS_SRC_ALPHA); gl.drawArrays(gl.TRIANGLES, 0, 6); }); }
        gl.depthMask(true); gl.disable(gl.BLEND);
        return view;
    }

    return {
        draw: draw, group: group, shift: shift, ink: ink, hex: hex, mix: mix, clamp: clamp, move: move, size: size, spin: spin, at: at, times: times, apply: apply, norm: norm, curve: curve, small: small, FLOATS: FLOATS,
        shape: {push: push, patch: patch, tube: tube, pipe: pipe, orb: orb, box: box, slab: slab, turn: turn, prism: prism, rand: rand, set: function(m) { mat = m || null; }},
        has: function(name) { return !!(groups[name] || later[name]); },
        warm: function(list) { var n = (list || []).filter(function(k) { return later[k]; })[0] || Object.keys(later)[0]; if (n) build(n); return !!n; }, quality: function(v) { quality = v; }, count: function() { var o = {}; for (var n in groups) o[n] = Math.round(groups[n].count / 100) / 10; return o; },
        spot: function(p, v) { var m = (v || view).m, q = [0, 1, 3].map(function(k) { return m[k] * p[0] + m[4 + k] * p[1] + m[8 + k] * p[2] + m[12 + k]; }); return q[2] < 0.2 ? null : [(q[0] / q[2] * 0.5 + 0.5) * canvas.offsetWidth, (0.5 - q[1] / q[2] * 0.5) * canvas.offsetHeight]; }
    };
}
