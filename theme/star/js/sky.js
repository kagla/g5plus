// 별 테마의 3D 밤하늘. 바깥 프로그램을 쓰지 않고 WebGL 로 그린다. 길이는 미터, 남쪽이 -z, 서쪽이 +x, 위가 +y 다.
// siteSky(canvas) 는 {draw(상태), spot(자리), toward(별, 항성시, 위도), equ(적경, 적위), hill, hex, move, spin, times, apply} 를 준다.
function siteSky(canvas) {
    var gl = canvas.getContext("webgl", {alpha: false, antialias: true});
    if (!gl) return null;

    var small = window.innerWidth < 769, groups = {}, now = null, mat = null, sway = null, phase = 0, base = 0, seed = 11, TAU = 6.283185;
    var rand = function(a, b) { seed = (seed * 16807) % 2147483647; var r = seed / 2147483647; return a === undefined ? r : a + (b - a) * r; };
    var hex = function(s) { var n = parseInt(s.trim().replace("#", ""), 16); return [n >> 16 & 255, n >> 8 & 255, n & 255].map(function(v) { return Math.pow(v / 255, 2.2); }); };
    var mix = function(a, b, t) { return [0, 1, 2].map(function(k) { return a[k] + (b[k] - a[k]) * t; }); }, clamp = function(v, a, b) { return Math.min(b, Math.max(a, v)); }, smooth = function(a, b, t) { t = clamp((t - a) / (b - a), 0, 1); return t * t * (3 - 2 * t); };
    var dot = function(a, b) { return a[0] * b[0] + a[1] * b[1] + a[2] * b[2]; }, cross = function(a, b) { return [a[1] * b[2] - a[2] * b[1], a[2] * b[0] - a[0] * b[2], a[0] * b[1] - a[1] * b[0]]; };
    var sub = function(a, b) { return [a[0] - b[0], a[1] - b[1], a[2] - b[2]]; }, norm = function(v) { var l = Math.hypot(v[0], v[1], v[2]) || 1; return [v[0] / l, v[1] / l, v[2] / l]; };

    // 옮기고 돌리는 표(세로로 적은 4x4)
    var times = function(a, b) { var o = [], i, j; for (i = 0; i < 4; i++) for (j = 0; j < 4; j++) o.push(a[j] * b[i * 4] + a[4 + j] * b[i * 4 + 1] + a[8 + j] * b[i * 4 + 2] + a[12 + j] * b[i * 4 + 3]); return o; };
    var move = function(x, y, z) { return [1, 0, 0, 0, 0, 1, 0, 0, 0, 0, 1, 0, x, y, z, 1]; };
    var spin = function(v, a) { v = norm(v); var c = Math.cos(a), s = Math.sin(a), t = 1 - c, x = v[0], y = v[1], z = v[2]; return [t * x * x + c, t * x * y + s * z, t * x * z - s * y, 0, t * x * y - s * z, t * y * y + c, t * y * z + s * x, 0, t * x * z + s * y, t * y * z - s * x, t * z * z + c, 0, 0, 0, 0, 1]; };
    var apply = function(m, p) { return [0, 1, 2].map(function(k) { return m[k] * p[0] + m[4 + k] * p[1] + m[8 + k] * p[2] + m[12 + k]; }); };

    // 모양 만들기: 꼭짓점마다 자리 3, 방향 3, 색 3, 재질 1, 흔들리는 정도 1, 때 1, 번호 1
    // 재질: 0 무광, 1 텐트 천(고른 색), 2 쇠, 3 매끈한 것, 4 유리, 5 억새, 6 땅, 7 등, 9 불 켜진 창
    var push = function(p, n, c, m, along) {
        if (mat) { p = apply(mat, p); n = [0, 1, 2].map(function(k) { return mat[k] * n[0] + mat[4 + k] * n[1] + mat[8 + k] * n[2]; }); }
        now.push(p[0], p[1], p[2], n[0], n[1], n[2], c[0], c[1], c[2], m || 0, along !== undefined ? along : sway ? Math.pow(clamp((p[1] - sway[0]) / sway[1], 0, 1), 1.5) * sway[2] : 0, phase, base);
    };
    var patch = function(fn, nu, nv, color, m, flip, along) { // fn(u, v) 가 주는 면
        var at = [], e = 0.002, i, j;
        for (i = 0; i <= nu; i++) for (j = 0; j <= nv; j++) {
            var u = i / nu, v = j / nv, p = fn(u, v), a = fn(u + e > 1 ? u - e : u + e, v), b = fn(u, v + e > 1 ? v - e : v + e), su = u + e > 1 ? -1 : 1, sv = v + e > 1 ? -1 : 1, n = cross(sub(b, p), sub(a, p)), k = su * sv * (flip ? -1 : 1);
            at.push([p, Math.hypot(n[0], n[1], n[2]) < 1e-13 ? null : norm([n[0] * k, n[1] * k, n[2] * k]), typeof color === "function" ? color(u, v) : color, typeof m === "function" ? m(u, v) : m, along ? along(u, v) : undefined]);
        }
        var g = function(i, j) { return at[i * (nv + 1) + j]; };
        for (i = 0; i < nu; i++) for (j = 0; j < nv; j++) [[0, 0], [1, 0], [1, 1], [0, 0], [1, 1], [0, 1]].forEach(function(q) { var o = g(i + q[0], j + q[1]), n = o[1] || g(i + 1 - q[0], j)[1] || g(i, j + 1 - q[1])[1] || [0, 1, 0]; push(o[0], n, o[2], o[3], o[4]); });
    };
    var tube = function(path, r, nu, nv, color, m) { // path(t) 를 따라가는 관. r 은 굵기나 t => [옆, 위]
        patch(function(u, v) {
            var p = path(u), d = norm(sub(path(Math.min(1, u + 0.01)), path(Math.max(0, u - 0.01)))), s = norm(cross(d, Math.abs(d[1]) > 0.95 ? [1, 0, 0] : [0, 1, 0])), t = cross(s, d), w = typeof r === "function" ? r(u) : [r, r], a = v * TAU;
            return [0, 1, 2].map(function(k) { return p[k] + s[k] * Math.cos(a) * w[0] + t[k] * Math.sin(a) * w[1]; });
        }, nu, nv, color, m, true);
    };
    var pipe = function(a, b, r1, r2, color, m, seg) { // 곧은 관
        var d = norm(sub(b, a)), s = norm(cross(d, Math.abs(d[1]) > 0.95 ? [1, 0, 0] : [0, 1, 0])), t = cross(s, d), n = seg || 12;
        var at = function(k, i) { var q = i / n * TAU, c = Math.cos(q), z = Math.sin(q), o = k ? b : a, r = k ? r2 : r1; return [[0, 1, 2].map(function(j) { return o[j] + (s[j] * c + t[j] * z) * r; }), [0, 1, 2].map(function(j) { return s[j] * c + t[j] * z; })]; };
        for (var i = 0; i < n; i++) {
            [[0, 0], [1, 0], [1, 1], [0, 0], [1, 1], [0, 1]].forEach(function(q) { var o = at(q[0], i + q[1]); push(o[0], o[1], color, m); });
            if (n > 6) { [i, i + 1].forEach(function(j) { push(at(0, j)[0], [-d[0], -d[1], -d[2]], color, m); }); push(a, [-d[0], -d[1], -d[2]], color, m); [i, i + 1].forEach(function(j) { push(at(1, j)[0], d, color, m); }); push(b, d, color, m); }
        }
    };
    var orb = function(x, y, z, rx, ry, rz, nu, nv, color, m) { patch(function(u, v) { var a = u * Math.PI, b = v * TAU; return [x + Math.sin(a) * Math.sin(b) * rx, y + Math.cos(a) * ry, z + Math.sin(a) * Math.cos(b) * rz]; }, nu, nv, color, m); };
    var box = function(x, y, z, w, h, d, color, m) {
        [[0, 1, 2], [1, 2, 0], [2, 0, 1]].forEach(function(ax) { [-1, 1].forEach(function(s) {
            var half = [w / 2, h / 2, d / 2], n = [0, 0, 0]; n[ax[0]] = s;
            [[-1, -1], [1, -1], [1, 1], [-1, -1], [1, 1], [-1, 1]].forEach(function(q) { var p = [x, y, z]; p[ax[0]] += s * half[ax[0]]; p[ax[1]] += q[0] * half[ax[1]]; p[ax[2]] += q[1] * half[ax[2]]; push(p, n, color, m); });
        }); });
    };
    var bend = function(list) { return function(t) { var k = t * (list.length - 1), i = Math.min(list.length - 2, Math.floor(k)), f = k - i, p = list[Math.max(0, i - 1)], a = list[i], b = list[i + 1], c = list[Math.min(list.length - 1, i + 2)]; return [0, 1, 2].map(function(j) { return 0.5 * (2 * a[j] + (b[j] - p[j]) * f + (2 * p[j] - 5 * a[j] + 4 * b[j] - c[j]) * f * f + (3 * a[j] - p[j] - 3 * b[j] + c[j]) * f * f * f); }); }; };
    var FLOATS = 13, group = function(name, fn) { now = []; mat = sway = null; phase = base = 0; fn(); var b = gl.createBuffer(); gl.bindBuffer(gl.ARRAY_BUFFER, b); gl.bufferData(gl.ARRAY_BUFFER, new Float32Array(now), gl.STATIC_DRAW); groups[name] = {buffer: b, count: now.length / FLOATS}; now = []; };
    var ONE = [1, 1, 1], STEEL = hex("#cfd4da"), DARK = hex("#1a2029"), BLACK = hex("#12161d"), WHITE = hex("#f5f3ee"), Q = small ? 0.7 : 1, seg = function(n) { return Math.max(4, Math.round(n * Q)); };

    // ------------------------------------------------------------------ 별
    // 별자리마다 별(적경 시, 적위 도, 밝기 등급, 빛깔 -0.3 푸름 ~ 1.8 붉음)과 잇는 순서. 실제 하늘의 자리다
    var MAP = {
        "오리온": ["5.919 7.41 .45 1.6,5.242 -8.2 .13 -.1,5.419 6.35 1.64 -.2,5.533 -.3 2.2 -.2,5.604 -1.2 1.7 -.2,5.679 -1.94 1.8 -.2,5.796 -9.67 2.06 -.2,5.585 9.93 3.4 -.2", "0-5-6-1-3-2-0,3-4-5,0-7-2"],
        "황소": ["4.599 16.51 .85 1.5,5.438 28.61 1.65 -.1,5.627 21.14 3 -.1,4.477 19.18 3.5 1,4.33 15.63 3.65 1,4.011 12.49 3.5 -.1,3.791 24.11 2.87 -.1,3.819 24.05 3.6 -.1,3.748 24.11 3.7 -.1,3.763 24.37 3.9 -.1,3.772 23.95 4.2 -.1,3.754 24.47 4.3 -.1", "2-0-4-3-1,4-5"],
        "쌍둥이": ["7.577 31.89 1.6 0,7.755 28.03 1.15 1,6.629 16.4 1.9 0,6.383 22.51 2.9 1.6,6.732 25.13 3 1.4,7.335 21.98 3.5 .3,7.068 20.57 3.9 .8", "3-4-0-1-5-6-2"],
        "마차부": ["5.278 46 .08 .8,5.992 44.95 1.9 0,5.995 37.21 2.6 0,5.438 28.61 9 0,4.95 33.17 2.7 1.5,5.033 43.82 3 .5", "0-1-2-3-4-5-0"],
        "큰개": ["6.752 -16.72 -1.46 0,6.378 -17.96 1.98 -.2,6.977 -28.97 1.5 -.2,7.14 -26.39 1.84 .7,7.402 -29.3 2.45 -.1,7.05 -23.83 3 -.1", "1-0-5-3-4,3-2"],
        "작은개": ["7.655 5.22 .38 .4,7.453 8.29 2.9 -.1", "0-1"],
        "사자": ["10.139 11.97 1.35 -.1,11.818 14.57 2.1 .1,10.333 19.84 2 1.1,11.235 20.52 2.56 .1,11.237 15.43 3.3 0,10.278 23.42 3.4 .3,9.879 26.01 3.9 1.2,9.764 23.77 3 .8,10.122 16.76 3.5 0", "0-8-2-5-6-7,2-3-1-4-0,3-4"],
        "북두칠성": ["11.062 61.75 1.8 1.1,11.031 56.38 2.37 0,11.897 53.69 2.44 0,12.257 57.03 3.3 .1,12.9 55.96 1.77 0,13.399 54.93 2.2 0,13.792 49.31 1.86 -.2", "0-1-2-3-0,3-4-5-6"],
        "작은곰": ["2.53 89.26 1.98 .6,14.845 74.16 2.08 1.5,15.345 71.83 3 0,17.537 86.59 4.3 0,16.766 82.04 4.2 .9,15.734 77.79 4.3 0,16.292 75.76 4.9 .4", "0-3-4-5-1-2-6-5"],
        "카시오페이아": [".153 59.15 2.27 .3,.675 56.54 2.23 1.2,.945 60.72 2.47 -.2,1.43 60.24 2.68 .1,1.907 63.67 3.35 -.1", "0-1-2-3-4"],
        "페르세우스": ["3.405 49.86 1.8 .5,3.136 40.96 2.1 0,3.08 53.51 2.9 .7,3.715 47.79 3 -.1,3.964 40.01 2.9 -.2,3.902 31.88 2.85 .1", "2-0-3-4-5,0-1"],
        "안드로메다": [".14 29.09 2.06 -.1,.655 30.86 3.27 1.3,1.162 35.62 2.05 1.6,2.065 42.33 2.1 1.4", "0-1-2-3"],
        "페가수스": ["23.063 28.08 2.4 1.7,23.079 15.21 2.5 0,.22 15.18 2.83 -.2,.14 29.09 9 0,21.736 9.88 2.4 1.5,22.691 10.83 3.4 -.1,22.17 6.2 3.5 .1", "0-1-2-3-0,1-5-6-4"],
        "백조": ["20.69 45.28 1.25 .1,20.37 40.26 2.2 .7,20.77 33.97 2.5 1,19.75 45.13 2.9 0,19.512 27.96 3.1 1.1", "0-1-4,2-1-3"],
        "거문고": ["18.616 38.78 .03 0,18.746 37.6 4.3 .2,18.835 33.36 3.5 0,18.982 32.69 3.25 0,18.908 36.9 4.3 1.6", "0-1-2-3-4-1"],
        "독수리": ["19.846 8.87 .77 .2,19.771 10.61 2.7 1.5,19.922 6.41 3.7 .9,19.09 13.86 3 0,19.425 3.11 3.36 .3,19.104 -4.88 3.4 -.1,20.188 -.82 3.2 -.1", "3-1-0-2-6,3-4-5"],
        "목동": ["14.261 19.18 -.05 1.2,14.75 27.07 2.4 1,13.911 18.4 2.7 .6,15.258 33.31 3.5 1,15.032 40.39 3.5 .9,14.535 38.31 3 .2,14.53 30.37 3.6 1.3", "2-0-1-3-4-5-6-0"],
        "처녀": ["13.42 -11.16 .98 -.2,12.694 -1.45 2.75 .4,13.036 10.96 2.8 .9,12.927 3.4 3.4 1.6,13.578 -.6 3.4 .1,12.332 -.67 3.9 0", "2-3-1-0-4-3,1-5"],
        "전갈": ["16.49 -26.43 1 1.8,16.005 -22.62 2.3 -.1,16.091 -19.81 2.6 -.1,15.981 -26.11 2.9 -.2,16.353 -25.59 2.9 .1,16.598 -28.22 2.8 -.2,16.836 -34.29 2.3 1.1,16.864 -38.05 3 -.2,17.622 -43 1.87 .4,17.56 -37.1 1.6 -.2", "2-1-3,1-4-0-5-6-7-8-9"],
        "궁수": ["18.403 -34.38 1.85 0,18.35 -29.83 2.7 1.4,18.466 -25.42 2.8 1,18.921 -26.3 2.05 -.2,19.044 -29.88 2.6 .1,18.761 -26.99 3.2 -.1,18.097 -30.42 3 1,19.116 -27.67 3.3 1.2", "6-1-0-6,1-2-5-4-0,5-3-7-4,1-5"],
        "왕관": ["15.578 26.71 2.2 0,15.464 29.11 3.7 .3,15.549 31.36 4.1 -.1,15.712 26.3 3.8 0,15.827 26.07 4.6 .8,15.96 26.88 4.1 1.2", "2-1-0-3-4-5"],
        "": ["22.961 -29.62 1.16 .1,2.12 23.46 2 1.1,1.911 20.81 2.6 .1,9.46 -8.66 1.98 1.4,.726 -17.99 2 1,3.038 4.09 2.5 1.6,5.545 -17.82 2.6 .2,5.471 -20.76 2.84 .8,5.661 -34.07 2.6 -.1,5.131 -5.09 2.8 .1,17.582 12.56 2.07 .1,17.943 51.49 2.2 1.5,17.507 52.3 2.8 1,21.31 62.59 2.5 .2,16.504 21.49 2.8 .9,14.848 -16.04 2.75 .1,15.283 -9.38 2.6 -.1,15.738 6.43 2.6 1.1,12.934 38.32 2.9 -.1,21.526 -5.57 2.9 .8,12.263 -17.54 2.6 -.1,12.498 -16.52 2.95 0,12.573 -23.4 2.65 .9,12.169 -22.62 3 1.3,8.06 -40 2.2 -.2,8.745 28.76 4 .9,8.275 9.19 3.5 1.5,20.35 -14.78 3 .8,21.784 -16.13 2.8 .3", ""]
    };
    var equ = function(ra, dec) { var a = ra * Math.PI / 12, d = dec * Math.PI / 180; return [Math.cos(d) * Math.cos(a), Math.cos(d) * Math.sin(a), Math.sin(d)]; };
    // 적도 좌표의 방향을 땅에서 보는 방향으로. 남쪽이 -z, 서쪽이 +x, 위가 +y. st 는 항성시(라디안)
    var toward = function(e, st, lat) { var c = Math.cos(st) * e[0] + Math.sin(st) * e[1], s = Math.sin(st) * e[0] - Math.cos(st) * e[1]; return [s, Math.cos(lat) * c + Math.sin(lat) * e[2], -Math.sin(lat) * c + Math.cos(lat) * e[2]]; };
    var tone = function(b) { return b < 0 ? [0.72, 0.83, 1] : b < 0.5 ? mix([0.8, 0.88, 1], [1, 0.97, 0.9], b * 2) : mix([1, 0.95, 0.84], [1, 0.62, 0.36], Math.min(1, (b - 0.5) / 1.2)); };
    var STEPS = small ? 9 : 14, stars = [], star = function(e, mag, color) { stars.push([e, mag, color, rand()]); }, plot = function(row, line) {
        var e = row[0], mag = row[1], color = row[2], h = row[3], put = function(u, side, cap) { now.push(e[0], e[1], e[2], u, side, cap, color[0], color[1], color[2], mag, h, 0, 0); };
        if (!line) { [[-1, -1], [1, -1], [1, 1], [-1, -1], [1, 1], [-1, 1]].forEach(function(q) { put(0, q[0], q[1]); }); return; }
        for (var i = -1; i <= STEPS; i++) { var a = [clamp(i, 0, STEPS) / STEPS, i < 0 ? -1 : 0], b = [clamp(i + 1, 0, STEPS) / STEPS, i >= STEPS ? 1 : 0]; [[a, -1], [b, -1], [b, 1], [a, -1], [b, 1], [a, 1]].forEach(function(q) { put(q[0][0], q[1], q[0][1]); }); }
    };
    var POLE = [-0.8677, -0.1981, 0.456], names = Object.keys(MAP).filter(Boolean), centers = {};
    (function() {
        Object.keys(MAP).forEach(function(name) { MAP[name][0].split(",").forEach(function(t) { var v = t.split(" ").map(Number); if (v[2] < 8) star(equ(v[0], v[1]), v[2], tone(v[3])); }); });
        // 이름 없는 별: 은하수 쪽에 더 많다
        for (var i = 0, n = small ? 1100 : 2100; i < n;) { var z = rand(-1, 1), a = rand(0, TAU), r = Math.sqrt(1 - z * z), e = [r * Math.cos(a), r * Math.sin(a), z], b = Math.abs(dot(e, POLE)); if (rand() > 0.42 + 0.58 * Math.exp(-b * b * 16)) continue; star(e, 3.5 + 2.9 * Math.pow(rand(), 0.5), tone(rand(-0.2, 1.3))); i++; }
    })();
    var sprout = function(name, list) { group(name, function() { list.forEach(function(row) { plot(row); }); }); group(name + "Lines", function() { list.forEach(function(row) { plot(row, true); }); }); };
    sprout("stars", stars);
    names.forEach(function(name) {
        var at = MAP[name][0].split(",").map(function(t) { var v = t.split(" ").map(Number); return equ(v[0], v[1]); }), sum = [0, 0, 0]; at.forEach(function(e) { sum = [0, 1, 2].map(function(k) { return sum[k] + e[k]; }); }); centers[name] = norm(sum);
        group("line:" + name, function() { MAP[name][1].split(",").forEach(function(path) { var l = path.split("-"); for (var i = 0; i < l.length - 1; i++) { var A = at[l[i]], B = at[l[i + 1]]; [[0, -1], [1, -1], [1, 1], [0, -1], [1, 1], [0, 1]].forEach(function(q) { now.push(A[0], A[1], A[2], B[0], B[1], B[2], 0, 0, 0, q[0], q[1], 0, 0); }); } }); });
    });

    // ------------------------------------------------------------------ 언덕 위의 것들
    var hill = function(x, z) { var r = Math.hypot(x, z), f = smooth(9, 34, r); return -9 * f * f + 0.22 * Math.sin(x * 0.31 + 1) * Math.cos(z * 0.27) * smooth(4, 9, r) + 0.03 * Math.sin(x * 1.7) * Math.sin(z * 1.9); };
    group("ground", function() { patch(function(u, v) { var r = Math.pow(u, 1.6) * 36, a = v * TAU, x = Math.cos(a) * r, z = Math.sin(a) * r; return [x, hill(x, z), z]; }, seg(44), seg(80), hex("#5d6a45"), 6); });
    group("reeds", function() { // 억새
        var STEM = hex("#8c8455"), TUFT = hex("#e8d9b8"), n = small ? 420 : 900;
        for (var i = 0; i < n; i++) {
            var a = rand(0, TAU), r = 7.2 + Math.pow(rand(), 0.8) * 11, x = Math.cos(a) * r, z = Math.sin(a) * r, y = hill(x, z) - 0.05, h = rand(0.6, 1.35), lean = rand(-0.2, 0.2), w = 0.008, t = a + 1.57, cx = Math.cos(t), cz = Math.sin(t); phase = rand(0, 9);
            var P = function(k, s, wide) { return [x + lean * k * k + cx * s * wide, y + h * k, z + cz * s * wide]; };
            [[0, 0.62, STEM, w, w], [0.6, 0.82, TUFT, 0.012, 0.042], [0.82, 1.04, TUFT, 0.042, 0.004]].forEach(function(q) { [[q[0], -1, q[3]], [q[1], -1, q[4]], [q[1], 1, q[4]], [q[0], -1, q[3]], [q[1], 1, q[4]], [q[0], 1, q[3]]].forEach(function(c) { push(P(c[0], c[1], c[2]), [0, 1, 0], q[2], 5, c[0] * c[0] * 0.16); }); });
            if (i % 2) { var l = rand(0.5, 1) * h; [[0, -1], [0, 1], [1, 0]].forEach(function(c) { push([x + cx * c[1] * 0.012 + Math.cos(i) * l * 0.55 * c[0], y + c[0] * l * 0.55, z + cz * c[1] * 0.012 + Math.sin(i) * l * 0.55 * c[0]], [0, 1, 0], STEM, 5, c[0] * 0.05); }); }
        }
    });
    var WALL = hex("#f3efe6"), WOOD = hex("#9a6a43"), LAMP = [1, 0.72, 0.36];
    group("house", function() { // 돔 아래 집
        pipe([0, -0.3, 0], [0, 2.05, 0], 2.05, 2.05, WALL, 0, seg(48)); pipe([0, 2.02, 0], [0, 2.18, 0], 2.16, 2.16, hex("#c9c4ba"), 0, seg(48)); pipe([0, -0.02, 0], [0, 0.1, 0], 2.5, 2.5, hex("#a9a498"), 0, seg(48));
        [[-1.9, 1], [-0.75, 0], [0.75, 0], [1.9, 1], [2.9, 1], [3.7, 1]].forEach(function(row) { mat = times(spin([0, 1, 0], row[0]), move(0, 0, -2.04)); box(0, 1.24, 0, 0.62, 0.78, 0.08, hex("#4a3a2c"), 0); box(0, 1.24, -0.02, 0.52, 0.68, 0.08, ONE, 9); box(0, 1.24, -0.03, 0.03, 0.7, 0.08, hex("#4a3a2c"), 0); mat = null; });
        mat = times(spin([0, 1, 0], 0), move(0, 0, -2.04)); box(0, 0.94, 0, 0.92, 1.86, 0.1, WOOD, 0); box(0, 1.35, -0.03, 0.5, 0.5, 0.08, ONE, 9); box(0.33, 0.86, -0.07, 0.03, 0.18, 0.04, STEEL, 2); box(0, 0.08, -0.5, 1.4, 0.12, 0.8, hex("#8b857a"), 0); mat = null;
    });
    group("dome", function() { // 도는 지붕. 틈이 -z 를 본다
        var R = 2.02, gap = 0.3;
        patch(function(u, v) { var a = u * 1.5708, b = v * TAU; return [Math.sin(b) * Math.cos(a) * R, 2.18 + Math.sin(a) * R, Math.cos(b) * Math.cos(a) * R]; }, seg(26), seg(60), function(u, v) { return hex("#dfe3e6"); }, 3, false);
        for (var i = 0; i < 12; i++) { mat = times(move(0, 2.18, 0), spin([0, 1, 0], i / 12 * TAU + 0.26)); tube(function(t) { var a = t * 1.5; return [0, Math.sin(a) * (R + 0.006), -Math.cos(a) * (R + 0.006)]; }, function() { return [0.022, 0.012]; }, 14, 6, hex("#c4cace"), 3); mat = null; }
        patch(function(u, v) { var a = 0.06 + u * 1.62, x = (v - 0.5) * 2 * gap, k = Math.sqrt(Math.max(0, Math.pow(R + 0.02, 2) - x * x)); return [x, 2.18 + Math.sin(a) * k, -Math.cos(a) * k]; }, 22, 4, hex("#171b26"), 9.5, true);
        [-1, 1].forEach(function(s) { tube(function(t) { var a = 0.02 + t * 1.68, k = R + 0.05; return [s * (gap + 0.05), 2.18 + Math.sin(a) * k, -Math.cos(a) * k]; }, function() { return [0.06, 0.05]; }, 24, 8, WALL, 3); });
        pipe([0, 3.0, -0.6], [0, 3.72, -2.0], 0.17, 0.19, WALL, 3, 20); pipe([0, 3.7, -1.96], [0, 3.76, -2.08], 0.21, 0.21, BLACK, 3, 20);
    });
    group("tent", function() { // 앞이 -z
        patch(function(u, v) { var a = v * Math.PI, z = (u - 0.5) * 2, k = Math.sqrt(1 - Math.pow(Math.abs(z), 2.6)); return [Math.cos(a) * 1.25 * (0.35 + 0.65 * k), Math.sin(a) * 1.12 * (0.25 + 0.75 * k), z * 1.35]; }, seg(18), seg(24), ONE, 1, true);
        [-0.95, 0, 0.95].forEach(function(z) { tube(function(t) { var a = t * Math.PI, k = Math.sqrt(1 - Math.pow(Math.abs(z / 1.35), 2.6)); return [Math.cos(a) * 1.27 * (0.35 + 0.65 * k), Math.sin(a) * 1.14 * (0.25 + 0.75 * k), z]; }, 0.017, 22, 6, hex("#5b4636"), 0); });
        patch(function(u, v) { var a = v * Math.PI; return [Math.cos(a) * 0.62 * (0.4 + 0.6 * u), Math.sin(a) * 0.92 * (0.4 + 0.6 * u) * 0.92, -1.37 + 0.0 * u]; }, 4, 16, [1, 0.8, 0.5], 9);
    });
    // 사람. 앞이 -z
    var person = function(coat, pants, hat, pose) {
        var SKIN = hex("#e9b896");
        if (pose === "sit") { // 눕는 의자
            [-0.27, 0.27].forEach(function(x) { tube(bend([[x, 0.02, -0.62], [x, 0.36, -0.3], [x, 0.3, 0.2], [x, 0.86, 0.72]]), 0.016, 20, 7, STEEL, 2); tube(bend([[x, 0.02, 0.5], [x, 0.3, 0.12], [x, 0.44, -0.12]]), 0.014, 10, 7, STEEL, 2); });
            patch(function(u, v) { var p = bend([[0, 0.37, -0.34], [0, 0.29, -0.02], [0, 0.34, 0.26], [0, 0.84, 0.7]])(u); return [(v - 0.5) * 0.54, p[1] - 0.05 * Math.sin(v * 3.14), p[2]]; }, 16, 6, hex("#34506b"), 0);
            tube(bend([[0, 0.42, -0.02], [0, 0.55, 0.26], [0, 0.82, 0.52]]), function(t) { var w = 0.17 - 0.05 * Math.pow(t, 4); return [w, w * 0.72]; }, 14, 14, coat, 0); orb(0, 1.02, 0.62, 0.105, 0.13, 0.115, 12, 14, SKIN, 0); orb(0, 1.07, 0.665, 0.125, 0.125, 0.125, 12, 14, hat, 0); orb(0, 1.19, 0.74, 0.04, 0.04, 0.04, 6, 8, WHITE, 0);
            [-1, 1].forEach(function(s) { tube(bend([[s * 0.08, 0.44, 0], [s * 0.1, 0.52, -0.42], [s * 0.1, 0.1, -0.72]]), 0.066, 12, 10, pants, 0); orb(s * 0.1, 0.06, -0.79, 0.05, 0.05, 0.11, 7, 9, BLACK, 0); tube(bend([[s * 0.17, 0.78, 0.44], [s * 0.26, 0.58, 0.22], [s * 0.1, 0.6, 0.02]]), 0.045, 12, 9, coat, 0); });
            return;
        }
        [-1, 1].forEach(function(s) { tube(bend([[s * 0.08, 0.86, 0], [s * 0.09, 0.45, -0.02], [s * 0.095, 0.08, 0.02]]), function(t) { return [0.082 - 0.022 * t, 0.082 - 0.022 * t]; }, 10, 10, pants, 0); orb(s * 0.095, 0.05, -0.05, 0.05, 0.05, 0.12, 7, 9, BLACK, 0); });
        tube(bend([[0, 0.78, 0], [0, 1.1, 0], [0, 1.42, pose === "look" ? -0.08 : 0.02]]), function(t) { var w = 0.19 - 0.02 * t - 0.09 * Math.pow(t, 6); return [w, w * 0.72]; }, 14, 16, coat, 0);
        var hz = pose === "look" ? -0.17 : 0.05, hy = pose === "look" ? 1.55 : 1.6; orb(0, hy, hz, 0.105, 0.13, 0.115, 12, 14, SKIN, 0); orb(0, hy + 0.045, hz + 0.035, 0.122, 0.12, 0.122, 12, 14, hat, 0); orb(0, hy + 0.18, hz + 0.06, 0.04, 0.04, 0.04, 6, 8, WHITE, 0);
        if (pose === "point") { tube(bend([[0.18, 1.36, 0], [0.3, 1.5, -0.2], [0.34, 1.82, -0.42]]), 0.047, 12, 9, coat, 0); orb(0.345, 1.86, -0.45, 0.04, 0.05, 0.04, 6, 8, SKIN, 0); tube(bend([[-0.18, 1.36, 0], [-0.27, 1.1, 0.02], [-0.16, 0.95, -0.12]]), 0.047, 12, 9, coat, 0); }
        else [-1, 1].forEach(function(s) { tube(bend([[s * 0.18, 1.34, -0.04], [s * 0.26, 1.12, -0.14], [s * 0.1, 1.18, -0.33]]), 0.047, 12, 9, coat, 0); });
    };
    group("sitA", function() { person(hex("#d8573b"), hex("#2d3950"), hex("#f0c04a"), "sit"); });
    group("sitB", function() { person(hex("#3f7f77"), hex("#4a4038"), hex("#f3efe6"), "sit"); });
    group("kid", function() { mat = [0.72, 0, 0, 0, 0, 0.72, 0, 0, 0, 0, 0.72, 0, 0, 0, 0, 1]; person(hex("#e8b23a"), hex("#37506f"), hex("#c2453a"), "point"); });
    group("looker", function() { person(hex("#4a5f9a"), hex("#2c2c34"), hex("#e9e4d8"), "look"); });
    group("lamp", function() { pipe([0, 0.0, 0], [0, 0.05, 0], 0.075, 0.075, BLACK, 3, 16); pipe([0, 0.05, 0], [0, 0.17, 0], 0.06, 0.06, [1, 0.12, 0.06], 7, 16); pipe([0, 0.17, 0], [0, 0.21, 0], 0.07, 0.05, BLACK, 3, 16); tube(function(t) { var a = t * 3.14; return [Math.cos(a) * 0.06, 0.2 + Math.sin(a) * 0.08, 0]; }, 0.005, 14, 6, STEEL, 2); });
    // 망원경. 받침은 바닥에서, 통은 도는 축이 (0,0,0)이고 앞이 -z
    var CREAM = hex("#f7f4ec"), NAVY = hex("#24365c");
    group("tripod", function() { for (var i = 0; i < 3; i++) { mat = spin([0, 1, 0], i / 3 * TAU + 0.5); tube(function(t) { return [0, 1.05 * (1 - t), 0.05 + 0.5 * t]; }, function(t) { return [0.026 - 0.006 * t, 0.018]; }, 4, 8, i ? hex("#3c4048") : hex("#3c4048"), 3); box(0, 0.42, 0.33, 0.05, 0.05, 0.06, hex("#e08a2c"), 3); mat = null; } pipe([0, 0.5, 0], [0, 0.52, 0], 0.15, 0.15, STEEL, 2, 18); pipe([0, 1.0, 0], [0, 1.1, 0], 0.075, 0.075, BLACK, 3, 18); });
    group("mount", function() { pipe([0, 1.08, 0], [0, 1.24, 0], 0.055, 0.055, CREAM, 3, 18); mat = times(move(0, 1.24, 0), spin([1, 0, 0], 0.92)); pipe([0, -0.09, 0], [0, 0.14, 0], 0.055, 0.055, CREAM, 3, 18); pipe([0, 0.14, 0], [0, 0.16, 0], 0.06, 0.06, hex("#e08a2c"), 3, 18); mat = null; pipe([-0.16, 1.33, 0.06], [0.1, 1.33, 0.06], 0.045, 0.045, CREAM, 3, 16); pipe([-0.44, 1.33, 0.06], [-0.16, 1.33, 0.06], 0.012, 0.012, STEEL, 2, 10); pipe([-0.42, 1.33, 0.06], [-0.34, 1.33, 0.06], 0.062, 0.062, STEEL, 2, 18); });
    group("t_lens", function() { // 굴절
        pipe([0, 0, 0.42], [0, 0, -0.62], 0.052, 0.052, CREAM, 3, 28); pipe([0, 0, -0.6], [0, 0, -0.86], 0.07, 0.07, BLACK, 3, 28); pipe([0, 0, -0.861], [0, 0, -0.862], 0.062, 0.062, hex("#5f7fb5"), 4, 28); pipe([0, 0, -0.58], [0, 0, -0.61], 0.074, 0.074, hex("#e08a2c"), 3, 28);
        pipe([0, 0, 0.42], [0, 0, 0.56], 0.036, 0.036, BLACK, 3, 20); pipe([0, 0, 0.56], [0, 0, 0.62], 0.024, 0.024, STEEL, 2, 18); orb(0, 0.01, 0.655, 0.036, 0.042, 0.042, 8, 12, BLACK, 3); pipe([0, 0.02, 0.655], [0, 0.13, 0.655], 0.02, 0.026, BLACK, 3, 16); [-0.05, 0.05].forEach(function(x) { pipe([x * 0.4, -0.03, 0.49], [x * 1.4, -0.03, 0.49], 0.013, 0.016, STEEL, 2, 10); });
        [-0.18, 0.18].forEach(function(z) { pipe([0, 0, z - 0.016], [0, 0, z + 0.016], 0.063, 0.063, BLACK, 3, 28); }); box(0, -0.068, 0, 0.04, 0.02, 0.46, BLACK, 3); pipe([0.045, 0.085, 0.28], [0.045, 0.085, 0.06], 0.015, 0.02, BLACK, 3, 14); box(0.036, 0.06, 0.17, 0.012, 0.03, 0.03, BLACK, 0);
    });
    group("t_dob", function() { // 돕소니언: 통만. 앞이 -z, 도는 축이 가운데
        patch(function(u, v) { var a = v * TAU; return [Math.cos(a) * 0.165, Math.sin(a) * 0.165, 0.5 - u * 1.42]; }, 6, seg(36), NAVY, 3); patch(function(u, v) { var a = v * TAU; return [Math.cos(a) * 0.158, Math.sin(a) * 0.158, 0.5 - u * 1.42]; }, 6, seg(36), BLACK, 0, true); pipe([0, 0, 0.5], [0, 0, 0.53], 0.172, 0.172, BLACK, 3, 32);
        tube(function(t) { var a = t * TAU; return [Math.cos(a) * 0.164, Math.sin(a) * 0.164, -0.92]; }, 0.011, 40, 8, BLACK, 3); pipe([0, 0, -0.68], [0, 0, -0.64], 0.04, 0.04, BLACK, 0, 16); [0, 1.57].forEach(function(a) { mat = spin([0, 0, 1], a); box(0, 0, -0.68, 0.32, 0.004, 0.02, BLACK, 0); mat = null; });
        pipe([0.12, 0.11, -0.68], [0.2, 0.18, -0.68], 0.034, 0.03, BLACK, 3, 18); pipe([0.2, 0.18, -0.68], [0.25, 0.225, -0.68], 0.022, 0.026, STEEL, 2, 16); pipe([0.03, 0.2, -0.42], [0.03, 0.2, -0.7], 0.017, 0.024, BLACK, 3, 14); [-0.168, 0.168].forEach(function(x) { pipe([x, 0, 0], [x * 1.35, 0, 0], 0.075, 0.075, BLACK, 3, 24); });
    });
    group("t_base", function() { pipe([0, 0.02, 0], [0, 0.06, 0], 0.36, 0.36, hex("#e9dcc3"), 0, 36); pipe([0, 0.07, 0], [0, 0.1, 0], 0.34, 0.34, hex("#d8c6a4"), 0, 36); [-0.22, 0.22].forEach(function(x) { box(x, 0.44, 0, 0.03, 0.7, 0.42, hex("#e9dcc3"), 0); }); box(0, 0.28, -0.2, 0.42, 0.36, 0.025, hex("#e9dcc3"), 0); for (var i = 0; i < 3; i++) { var a = i * 2.09; pipe([Math.cos(a) * 0.28, 0, Math.sin(a) * 0.28], [Math.cos(a) * 0.28, 0.025, Math.sin(a) * 0.28], 0.03, 0.03, BLACK, 0, 10); } });
    group("t_bino", function() { // 쌍안경. 삼각대에 올린다
        [-1, 1].forEach(function(s) { pipe([s * 0.078, 0, 0.02], [s * 0.078, 0, -0.26], 0.043, 0.058, hex("#38503f"), 3, 24); pipe([s * 0.078, 0, -0.26], [s * 0.078, 0, -0.3], 0.063, 0.063, BLACK, 3, 24); pipe([s * 0.078, 0, -0.301], [s * 0.078, 0, -0.302], 0.054, 0.054, hex("#7a4b8c"), 4, 24); orb(s * 0.066, 0, 0.05, 0.05, 0.046, 0.06, 10, 14, hex("#38503f"), 3); pipe([s * 0.036, 0, 0.09], [s * 0.036, 0, 0.17], 0.023, 0.026, BLACK, 3, 18); });
        pipe([0, 0.012, 0.09], [0, 0.012, -0.12], 0.016, 0.016, BLACK, 3, 14); pipe([0, 0.012, 0.03], [0, 0.012, 0.0], 0.026, 0.026, STEEL, 2, 18); box(0, 0, -0.08, 0.1, 0.02, 0.05, BLACK, 3); box(0, -0.09, -0.06, 0.03, 0.16, 0.03, STEEL, 2);
    });

    // ------------------------------------------------------------------ 셰이더
    var NOISE = "float hash(vec2 p) { p = fract(p * vec2(123.34, 456.21)); p += dot(p, p + 45.32); return fract(p.x * p.y); } float noise(vec2 p) { vec2 i = floor(p), f = fract(p); f = f * f * (3.0 - 2.0 * f); return mix(mix(hash(i), hash(i + vec2(1, 0)), f.x), mix(hash(i + vec2(0, 1)), hash(i + vec2(1, 1)), f.x), f.y); } float fbm(vec2 p) { return noise(p) * 0.52 + noise(p * 2.1 + 3.7) * 0.27 + noise(p * 4.3 + 9.1) * 0.14 + noise(p * 8.9 + 1.3) * 0.07; }" +
        "float hash3(vec3 p) { p = fract(p * vec3(0.1031, 0.1030, 0.0973)); p += dot(p, p.yxz + 33.33); return fract((p.x + p.y) * p.z); } float noise3(vec3 p) { vec3 i = floor(p), f = fract(p); f = f * f * (3.0 - 2.0 * f); return mix(mix(mix(hash3(i), hash3(i + vec3(1, 0, 0)), f.x), mix(hash3(i + vec3(0, 1, 0)), hash3(i + vec3(1, 1, 0)), f.x), f.y), mix(mix(hash3(i + vec3(0, 0, 1)), hash3(i + vec3(1, 0, 1)), f.x), mix(hash3(i + vec3(0, 1, 1)), hash3(i + vec3(1, 1, 1)), f.x), f.y), f.z); }";
    // 산등성이: 둘레를 도는 네 겹. i 가 클수록 가깝다
    var RIDGE = "float ridge(vec2 h, float i) { return 0.098 - i * 0.026 + (0.052 - i * 0.006) * (fbm(h * (2.6 + i * 1.7) + 11.0 + i * 5.3) - 0.45) * 2.0; } float edge(vec2 h) { return max(max(ridge(h, 0.0), ridge(h, 1.0)), max(ridge(h, 2.0), ridge(h, 3.0))); }";
    var VIEW = "precision highp float; attribute vec3 p, n, c; attribute vec4 m; uniform mat4 cam, model; uniform vec3 eye; uniform vec2 px; uniform float kind, time, st, lat, trail, lim; varying vec3 w, wn, cc; varying float mm, ma; varying vec2 uv; " + NOISE + RIDGE +
        "vec3 toward(vec3 e, float t) { float a = cos(t) * e.x + sin(t) * e.y, b = sin(t) * e.x - cos(t) * e.y; return vec3(b, cos(lat) * a + sin(lat) * e.z, -sin(lat) * a + cos(lat) * e.z); }" +
        "void main() { cc = c; mm = m.x; ma = m.y; uv = vec2(0.0); wn = n; w = p;" +
        " if (kind < 2.5) { if (kind < 0.5) { w = (model * vec4(p, 1.0)).xyz; wn = mat3(model) * n; } else if (kind > 1.5) { float g = sin(time * 1.1 + p.x * 0.35 + m.z * 0.3) + 0.5 * sin(time * 2.7 + m.z + p.z); w += vec3(g, -abs(g) * 0.2, g * 0.4) * m.y; w.y -= 1.6 * smoothstep(3.4, 2.2, length(p.xz - eye.xz)); } gl_Position = cam * vec4(w, 1.0); return; }" +
        " if (kind < 3.5) { float t = st - n.x * trail; vec3 d = toward(p, t), d2 = toward(p, t + 0.003); vec4 a = cam * vec4(eye + d * 60.0, 1.0), b = cam * vec4(eye + d2 * 60.0, 1.0); vec2 s = (b.xy / b.w - a.xy / a.w) / px; s = length(s) < 0.0001 ? vec2(1.0, 0.0) : normalize(s);" +
        "  float show = clamp((lim - m.x) * 0.62, 0.0, 1.0), air = clamp(d.y * 7.0, 0.0, 1.0), tw = 1.0 + (0.32 - 0.2 * air) * sin(time * (3.0 + m.y * 5.0) + m.y * 60.0) * step(trail, 0.001);" +
        "  float r = (1.75 + 1.75 * pow(max(0.0, 3.9 - m.x), 0.95)) * mix(1.0, 0.62, min(1.0, trail * 6.0)); r *= 0.65 + 0.35 * show; ma = show * (0.35 + 0.65 * air) * tw * (m.x > 3.6 ? 0.92 : 1.0) * step(edge(normalize(d.xz)) + 0.004, d.y / length(d)); if (ma < 0.01 || a.w < 0.0) { gl_Position = vec4(2.0, 2.0, 2.0, 1.0); return; }" +
        "  uv = vec2(n.y, n.z); a.xy += (s * n.z + vec2(-s.y, s.x) * n.y) * r * px * a.w; a.z = a.w * 0.9998; gl_Position = a; return; }" +
        " { vec3 A = toward(p, st), B = toward(n, st), d = normalize(mix(A, B, 0.07 + 0.86 * m.x)); vec4 a = cam * vec4(eye + A * 60.0, 1.0), b = cam * vec4(eye + B * 60.0, 1.0), o = cam * vec4(eye + d * 60.0, 1.0); if (a.w < 1.0 || b.w < 1.0) { gl_Position = vec4(2.0, 2.0, 2.0, 1.0); return; } vec2 s = normalize((b.xy / b.w - a.xy / a.w) / px); uv = vec2(m.x, m.y); ma = step(edge(normalize(d.xz)), d.y); o.xy += vec2(-s.y, s.x) * m.y * 1.5 * px * o.w; o.z = o.w * 0.9998; gl_Position = o; } }";
    var PAINT = "precision highp float; varying vec3 w, wn, cc; varying float mm, ma; varying vec2 uv; uniform float kind, air, on, night, alpha, light; uniform vec3 eye, look, back, low, high, glowC, sun, sunC, amb, bounce, lampP, lampC, cloth; " + NOISE +
        "void main() { if (kind > 3.5) { gl_FragColor = vec4(vec3(0.62, 0.76, 1.0) * alpha * ma * smoothstep(1.0, 0.2, abs(uv.y)), 1.0); return; }" +
        " if (kind > 2.5) { float d = length(uv), a = exp(-d * d * 7.0) * 1.25 + exp(-d * 3.6) * 0.42 * smoothstep(3.0, 0.5, mm); gl_FragColor = vec4(cc * a * ma * smoothstep(1.0, 0.75, d), 1.0); return; }" +
        " vec3 ray = w - eye; float d = length(ray); ray /= d; vec3 v = -ray, n = normalize(wn); if (dot(n, v) < 0.0) n = -n; vec3 a = cc; float coat = 0.0, metal = 0.0, shine = 0.0;" +
        " if (mm > 9.2) coat = 0.0; else if (mm > 8.5) { shine = mix(0.1, 1.0, night); a = mix(vec3(0.12, 0.17, 0.24), vec3(1.0, 0.66, 0.3), 0.25 + 0.75 * night); coat = 0.6; } else if (mm > 6.5) shine = on; else if (mm > 5.5) { float g = fbm(w.xz * 1.6) * 0.6 + noise(w.xz * 11.0) * 0.4; a = mix(a * 0.55, mix(a, vec3(0.42, 0.33, 0.16), 0.5), g); }" +
        " else if (mm > 4.5) {} else if (mm > 3.5) coat = 1.0; else if (mm > 2.5) coat = 0.35; else if (mm > 1.5) metal = 0.75; else if (mm > 0.5) { a = cloth; shine = night * 0.55; }" +
        " float f = pow(1.0 - max(0.0, dot(n, v)), 5.0), nl = max(0.0, dot(n, sun)); vec3 r = reflect(ray, n);" +
        " if (air > 0.5) { vec3 c = a * (mix(bounce, amb, 0.5 + 0.5 * n.y) + sunC * nl); vec3 room = mix(vec3(0.16), vec3(0.66), smoothstep(-0.5, 0.4, r.y)); room = mix(room, vec3(0.05), smoothstep(0.22, 0.0, abs(r.y - 0.02)) * 0.8); room += vec3(1.6) * smoothstep(0.42, 0.5, r.y) * smoothstep(0.92, 0.8, r.y) * smoothstep(0.7, 0.45, abs(r.x)); room = mix(room, room * back * 1.6, 0.35); c = mix(c, a * room, metal); c += room * coat * (0.05 + 0.6 * f); c = mix(c, a * 1.3, mm > 6.5 && mm < 7.5 ? on : 0.0); c = c / (1.0 + max(0.0, max(max(c.r, c.g), c.b) - 0.75) * 0.5); gl_FragColor = vec4(pow(min(c, 1.0), vec3(1.0 / 2.2)), 1.0); return; }" +
        " float back2 = mm > 4.5 && mm < 5.5 ? 1.0 : 0.0; vec3 e = r.y > 0.0 ? mix(low, high, sqrt(min(1.0, r.y))) : bounce * 0.5; vec3 c = a * (mix(bounce, amb, 0.5 + 0.5 * n.y) + sunC * mix(nl, 0.55 + 0.9 * pow(max(0.0, dot(ray, sun)), 3.0), back2));" +
        " c += low * f * 0.34 * (0.4 + 0.6 * max(0.0, dot(normalize(vec3(n.x, 0.0, n.z) + 0.0001), normalize(vec3(sun.x, 0.0, sun.z)))));" +
        " c = mix(c, a * e * 1.3, metal); c += e * coat * (0.05 + 0.6 * f) + sunC * (coat + metal) * 0.5 * pow(max(0.0, dot(r, sun)), 60.0);" +
        " vec3 to = lampP - w; float ld = length(to); c += a * lampC * on * (0.25 + 0.75 * max(0.0, dot(n, to / ld))) / (0.35 + ld * ld * 1.6);" +
        " c = mix(c, a * 1.15, shine); c = mix(c, low, 0.9 * (1.0 - exp(-pow(d / 60.0, 2.0)))); c = c / (1.0 + max(0.0, max(max(c.r, c.g), c.b) - 0.75) * 0.5); gl_FragColor = vec4(pow(min(c, 1.0), vec3(1.0 / 2.2)), 1.0); }";
    var FLAT = "attribute vec3 p; varying vec2 q; void main() { q = p.xy; gl_Position = vec4(p.xy, 0.9999, 1.0); }";
    var SKY = "precision highp float; varying vec2 q; uniform vec3 eye, look, side, up, low, high, glowC, sun, sunC, hills, back, mist, shootA, shootB; uniform vec2 lens, shift; uniform float air, time, st, lat, dark, milky, town, townAt, sea, shoot; " + NOISE + RIDGE +
        "void main() { if (air > 0.5) { gl_FragColor = vec4(pow(back, vec3(1.0 / 2.2)), 1.0); return; } vec3 d = normalize(look + side * (q.x - shift.x) * lens.x + up * (q.y - shift.y) * lens.y); vec2 h = normalize(d.xz); float y = max(0.0, d.y), hz = 0.5 + 0.5 * dot(h, normalize(sun.xz));" +
        " vec3 c = mix(low, high, pow(y, 0.52)); c += glowC * (pow(hz, 5.0) * exp(-y * 5.5) * 0.85 + pow(hz, 1.6) * exp(-y * 11.0) * 0.35); float s = max(0.0, dot(d, sun)); c += sunC * (smoothstep(0.99955, 0.9998, s) * 2.4 + pow(s, 420.0) * 0.5 + pow(s, 40.0) * 0.16) * step(-0.05, sun.y);" +
        " { vec2 k = vec2(atan(d.x, -d.z) * 1.5 + time * 0.002, d.y * 13.0); float n = fbm(vec2(k.x * 1.2, k.y) + 2.0); c = mix(c, mix(low, glowC * 1.3 + low * 0.4, pow(hz, 2.0)), smoothstep(0.5, 0.78, n) * smoothstep(0.02, 0.12, d.y) * smoothstep(0.62, 0.2, d.y) * (1.0 - dark) * 0.7); }" +
        // 은하수: 적도 좌표로 되돌린 다음 은하 좌표로
        " if (dark > 0.02) { float A = cos(lat) * d.y - sin(lat) * d.z, B = d.x; vec3 e = vec3(cos(st) * A + sin(st) * B, sin(st) * A - cos(st) * B, sin(lat) * d.y + cos(lat) * d.z), g = vec3(dot(e, vec3(-0.0549, -0.8734, -0.4838)), dot(e, vec3(0.4941, -0.4448, 0.747)), dot(e, vec3(-0.8677, -0.1981, 0.456)));" +
        "  float core = 0.5 + 0.5 * g.x / max(0.001, length(g.xy)), wide = 0.13 + 0.09 * core, n1 = noise3(g * 7.0) * 0.5 + noise3(g * 15.0) * 0.3 + noise3(g * 33.0) * 0.2, band = exp(-pow((g.z + (n1 - 0.5) * 0.07) / wide, 2.0)), rift = smoothstep(0.40, 0.62, noise3(g * vec3(5.0, 5.0, 16.0) + 4.0) * 0.55 + noise3(g * vec3(13.0, 13.0, 30.0)) * 0.3 + noise3(g * 47.0) * 0.15) * exp(-pow((g.z + 0.012 + 0.03 * (noise3(g * 4.0) - 0.5)) / 0.05, 2.0));" +
        "  float m = band * (0.35 + 1.1 * n1) * (0.5 + 0.9 * core * core) * (1.0 - 0.75 * rift); vec3 dg = g * 260.0; float dh = hash3(floor(dg)), dust = step(0.80, dh) * exp(-dot(fract(dg) - 0.5, fract(dg) - 0.5) * 16.0) * (dh - 0.8) * 5.0 * band * (1.0 - 0.7 * rift); vec3 t = mix(vec3(0.5, 0.62, 0.98), vec3(1.0, 0.8, 0.62), clamp(core * 0.8 + n1 * 0.3 - 0.1, 0.0, 1.0)); t = mix(t, vec3(1.0, 0.35, 0.45), smoothstep(0.62, 0.8, noise3(g * 12.0 + 8.0)) * 0.6 * min(1.0, milky - 0.6)); c += t * (m * 0.19 + dust * 0.34) * milky * dark * smoothstep(0.0, 0.25, d.y); c += vec3(0.1, 0.2, 0.14) * exp(-y * 9.0) * dark * 0.16; }" +
        " if (shoot > 0.0 && shoot < 1.0) { vec3 ab = shootB - shootA; float t = clamp(dot(d - shootA, ab) / dot(ab, ab), 0.0, 1.0), l = length(d - normalize(shootA + ab * t)), head = shoot * 1.35; c += vec3(0.85, 0.94, 1.0) * smoothstep(0.0032, 0.0, l) * smoothstep(head - 0.38, head, t) * step(t, head) * (1.0 - smoothstep(0.7, 1.0, shoot)) * 1.3; }" +
        " vec2 th = vec2(sin(townAt), -cos(townAt)); float near = max(0.0, dot(h, th)); c += vec3(1.0, 0.56, 0.24) * town * (pow(near, 3.0) * exp(-y * 4.6) * 0.62 + exp(-y * 2.2) * 0.12);" +
        // 산
        " float r0 = ridge(h, 0.0), r1 = ridge(h, 1.0), r2 = ridge(h, 2.0), r3 = ridge(h, 3.0); vec3 hz0 = low + glowC * pow(hz, 4.0) * 0.5; float fogn = fbm(h * 5.0 + vec2(time * 0.012, d.y * 26.0));" +
        " for (int i = 0; i < 4; i++) { float k = float(i), r = i == 0 ? r0 : i == 1 ? r1 : i == 2 ? r2 : r3, in1 = smoothstep(0.0012, -0.0012, d.y - r); vec3 hc = mix(hz0, hills, 0.42 + k * 0.185); hc += vec3(1.0, 0.5, 0.2) * town * pow(near, 4.0) * 0.05; hc = mix(hc, mist, sea * smoothstep(0.0, 0.05, r - d.y) * (0.35 + 0.75 * fogn)); c = mix(c, hc, in1); }" +
        " c = mix(c, mist * (0.86 + 0.24 * fogn), sea * smoothstep(0.045, 0.0, d.y + 0.012 * (fogn - 0.5) * 4.0));" +
        // 마을의 불
        " if (town > 0.01 && near > 0.55 && d.y < 0.03) { float az = atan(d.x * th.x + d.z * th.y == 0.0 ? 0.0 : (d.x * -th.y + d.z * th.x), dot(d.xz, th)); vec2 g = vec2(az * 95.0, d.y * 190.0), id = floor(g), f = fract(g) - 0.5; float thick = smoothstep(0.34, 0.75, fbm(vec2(az * 7.0, d.y * 26.0) + 4.0)) * smoothstep(0.6, 0.2, abs(az)) * smoothstep(0.02, -0.004, d.y) * smoothstep(-0.13, -0.05, d.y), on1 = step(1.0 - 0.75 * thick, hash(id + 3.0)); vec2 o = vec2(hash(id), hash(id + 7.0)) * 0.5 - 0.25; float l = length((f - o) * vec2(1.0, 0.55)); vec3 lc = mix(vec3(1.0, 0.72, 0.36), vec3(0.8, 0.92, 1.0), step(0.8, hash(id + 1.7))); c += lc * town * on1 * (exp(-l * l * 90.0) * 1.7 + exp(-l * 7.0) * 0.16); }" +
        " c = c / (1.0 + max(0.0, max(max(c.r, c.g), c.b) - 0.75) * 0.5); gl_FragColor = vec4(pow(min(c, 1.0), vec3(1.0 / 2.2)) + (hash(gl_FragCoord.xy * 0.13) - 0.5) / 160.0, 1.0); }";
    // 망원경으로 본 토성. wide 는 둥근 구멍의 크기, power 는 행성의 크기
    var HOLE = "precision highp float; varying vec2 q; uniform vec2 size, hole; uniform float time, wide, power, veil; " + NOISE +
        "void main() { vec2 p = (q * size - hole) / (wide * min(size.x, size.y)); float r = length(p); if (r > 1.0) { float rim = smoothstep(1.03, 1.0, r) * 0.25; gl_FragColor = vec4(vec3(rim * 0.4, rim * 0.5, rim * 0.7), max(veil, rim)); return; }" +
        " vec2 g = p + vec2(0.05 * sin(time * 0.05), 0.02) + (vec2(noise(p * 5.0 + time * 1.6), noise(p * 5.0 + 9.0 - time * 1.4)) - 0.5) * 0.008; vec3 c = vec3(0.008, 0.011, 0.022) * (1.0 - 0.4 * r); vec2 sg = g * 13.0, id = floor(sg), f = fract(sg) - 0.5; float h = hash(id + 5.0); f -= vec2(hash(id + 1.3), hash(id + 9.7)) * 0.8 - 0.4; c += mix(vec3(0.75, 0.85, 1.0), vec3(1.0, 0.86, 0.68), hash(id + 2.9)) * step(0.72, h) * exp(-dot(f, f) * (1500.0 - 1150.0 * pow(hash(id + 4.4), 5.0))) * (0.45 + 0.55 * hash(id + 6.1));" +
        " float a = 0.42; vec2 u = mat2(cos(a), sin(a), -sin(a), cos(a)) * g / power; float T = 0.36, R = length(u * vec2(1.0, 1.07)); float zr = -u.y * cos(T) / sin(T); vec3 P = vec3(u, zr); float rr = length(P);" +
        " float aa = 0.006 / power, ring = smoothstep(1.24 - aa, 1.24 + aa, rr) * smoothstep(2.27 + aa, 2.27 - aa, rr), gap = smoothstep(0.034 + aa, 0.0, abs(rr - 1.99)); float grain = 0.72 + 0.28 * noise(vec2(rr * 46.0, 1.0)), dens = mix(0.35, 0.95, smoothstep(1.45, 1.56, rr)) * mix(1.0, 0.72, smoothstep(2.02, 2.06, rr)); vec3 rc = vec3(0.93, 0.83, 0.66) * grain; float ra = ring * dens * (1.0 - 0.92 * gap);" +
        " vec3 L = normalize(vec3(-0.34, 0.12, 1.0)); float zp = sqrt(max(0.0, 1.0 - R * R)); vec3 N = vec3(u.x, u.y * 1.07, zp); float lat1 = N.y * cos(T) + N.z * sin(T); vec3 pc = mix(vec3(0.95, 0.82, 0.58), vec3(0.78, 0.6, 0.4), smoothstep(0.3, 0.75, noise(vec2(lat1 * 11.0, 2.0)))); pc = mix(pc, vec3(0.62, 0.6, 0.52), smoothstep(0.72, 0.98, abs(lat1))); pc *= 0.12 + 0.98 * max(0.0, dot(N, L)); float body = smoothstep(1.0 + aa, 1.0 - aa, R);" +
        " pc *= 1.0 - 0.55 * smoothstep(0.09, 0.0, abs(lat1 - 0.17)) ; vec3 sh = P - L * dot(P, L); rc *= 1.0 - 0.94 * smoothstep(1.02, 0.96, length(sh)) * step(dot(P, L), 0.0);" +
        " c = mix(c, pc, body); c = mix(c, rc, ra * (zr > 0.0 ? 1.0 : 1.0 - body)); c += vec3(1.0, 0.86, 0.62) * exp(-max(0.0, R - 1.0) * 3.2) * 0.05; [M]" +
        " c *= smoothstep(1.0, 0.94, r); gl_FragColor = vec4(pow(min(c, 1.0), vec3(1.0 / 2.2)), 1.0); }";
    HOLE = HOLE.replace("[M]", [[-3.4, 0.5, 0.9], [2.9, -0.35, 0.6], [5.8, 1.2, 1.3], [-4.6, -0.3, 0.5]].map(function(m) { return "{ vec2 k = (u - vec2(" + m[0].toFixed(2) + ", " + m[1].toFixed(2) + ")) * power; c += vec3(1.0, 0.95, 0.85) * exp(-dot(k, k) * 26000.0) * " + m[2].toFixed(2) + "; }"; }).join(""));
    var make = function(vs, fs) {
        var pr = gl.createProgram(), u = {};
        [[gl.VERTEX_SHADER, vs], [gl.FRAGMENT_SHADER, fs]].forEach(function(row) { var s = gl.createShader(row[0]); gl.shaderSource(s, row[1]); gl.compileShader(s); if (!gl.getShaderParameter(s, gl.COMPILE_STATUS)) console.error(gl.getShaderInfoLog(s)); gl.attachShader(pr, s); });
        ["p", "n", "c", "m"].forEach(function(name, i) { gl.bindAttribLocation(pr, i, name); });
        gl.linkProgram(pr);
        for (var i = gl.getProgramParameter(pr, gl.ACTIVE_UNIFORMS) - 1; i >= 0; i--) { var name = gl.getActiveUniform(pr, i).name; u[name] = gl.getUniformLocation(pr, name); }
        return {pr: pr, u: u};
    };
    var A = make(VIEW, PAINT), B = make(FLAT, SKY), C = make(FLAT, HOLE);
    var quad = gl.createBuffer(); gl.bindBuffer(gl.ARRAY_BUFFER, quad); gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, -1, 0, 3, -1, 0, -1, 3, 0]), gl.STATIC_DRAW);
    gl.enable(gl.DEPTH_TEST);
    for (var k = 0; k < 4; k++) gl.enableVertexAttribArray(k);
    var bind = function(name) { var g = groups[name]; gl.bindBuffer(gl.ARRAY_BUFFER, g.buffer); [[3, 0], [3, 3], [3, 6], [4, 9]].forEach(function(row, i) { gl.vertexAttribPointer(i, row[0], gl.FLOAT, false, FLOATS * 4, row[1] * 4); }); return g.count; };
    var set = function(u, name, v) { if (u[name] === undefined || v === undefined) return; if (typeof v === "number") gl.uniform1f(u[name], v); else if (v.length === 3) gl.uniform3fv(u[name], v); else if (v.length === 2) gl.uniform2fv(u[name], v); else if (v.length === 4) gl.uniform4fv(u[name], v); else if (v.length === 16) gl.uniformMatrix4fv(u[name], false, v); };
    var view = null, quality = 1;

    // 상태: cam(eye, yaw, pitch, x, y, lens), st(항성시), lat(위도), dark(밤의 짙기), lim(보이는 등급), trail(선이 되는 각도), milky, town, sea(구름바다), shoot, lines{별자리: 진하기}, parts([이름, 표, 색]), hole{wide, power, veil, at}
    function draw(s) {
        var r = Math.min(small ? 1.7 : 1.5, window.devicePixelRatio || 1) * quality, W = Math.round(canvas.offsetWidth * r), H = Math.round(canvas.offsetHeight * r), i, k;
        if (canvas.width !== W || canvas.height !== H) { canvas.width = W; canvas.height = H; }
        var c = s.cam, ratio = W / H, cp = Math.cos(c.pitch), F = c.lens, to = [Math.sin(c.yaw) * cp, Math.sin(c.pitch), -Math.cos(c.yaw) * cp], side = [Math.cos(c.yaw), 0, Math.sin(c.yaw)], up = cross(side, to), eye = c.eye;
        var n0 = 0.08, f0 = 160, zz = (f0 + n0) / (f0 - n0), zw = 2 * f0 * n0 / (f0 - n0), fx = F / ratio, M = [];
        for (k = 0; k < 3; k++) M.push(side[k] * fx + to[k] * c.x, up[k] * F + to[k] * c.y, to[k] * zz, to[k]);
        M.push(-dot(side, eye) * fx - dot(to, eye) * c.x, -dot(up, eye) * F - dot(to, eye) * c.y, -dot(to, eye) * zz - zw, -dot(to, eye));
        view = {m: M, eye: eye};
        var all = {eye: eye, look: to, side: side, up: up, lens: [ratio / F, 1 / F], shift: [c.x, c.y], sun: norm(s.sun), cam: M, px: [2 / W * r, 2 / H * r]};
        var fill = function(p) { gl.useProgram(p.pr); [s, all].forEach(function(o) { for (var name in o) if (p.u[name] !== undefined && (typeof o[name] === "number" || o[name].length)) set(p.u, name, o[name]); }); };
        var full = function() { gl.bindBuffer(gl.ARRAY_BUFFER, quad); for (i = 0; i < 4; i++) gl.vertexAttribPointer(i, 3, gl.FLOAT, false, 12, 0); gl.drawArrays(gl.TRIANGLES, 0, 3); };
        gl.viewport(0, 0, W, H); gl.clear(gl.DEPTH_BUFFER_BIT); gl.disable(gl.BLEND); gl.depthMask(true);
        var hidden = s.hole && s.hole.veil > 0.995;
        if (!hidden) {
            gl.disable(gl.DEPTH_TEST); fill(B); full();
            fill(A);
            if (!s.air && s.dark > 0.01) {
                gl.enable(gl.BLEND); gl.blendFunc(gl.ONE, gl.ONE); set(A.u, "kind", 4);
                for (var name in s.lines) if (s.lines[name] > 0.01 && groups["line:" + name]) { set(A.u, "alpha", s.lines[name] * s.dark); gl.drawArrays(gl.TRIANGLES, 0, bind("line:" + name)); }
                set(A.u, "kind", 3); ["stars", "planets"].forEach(function(name) { if (groups[name]) gl.drawArrays(gl.TRIANGLES, 0, bind(name + (s.trail > 0.001 ? "Lines" : ""))); }); gl.disable(gl.BLEND);
            }
            gl.enable(gl.DEPTH_TEST); set(A.u, "kind", 0); s.parts.forEach(function(row) { set(A.u, "model", row[1]); if (row[2]) set(A.u, "cloth", row[2]); gl.drawArrays(gl.TRIANGLES, 0, bind(row[0])); });
            if (!s.air) { set(A.u, "kind", 1); gl.drawArrays(gl.TRIANGLES, 0, bind("ground")); set(A.u, "kind", 2); gl.drawArrays(gl.TRIANGLES, 0, bind("reeds")); }
        }
        if (s.hole && (s.hole.veil > 0.004 || s.hole.wide > 0.01)) { gl.disable(gl.DEPTH_TEST); gl.enable(gl.BLEND); gl.blendFunc(gl.SRC_ALPHA, gl.ONE_MINUS_SRC_ALPHA); fill(C); set(C.u, "size", [ratio, 1]); set(C.u, "hole", s.hole.at); set(C.u, "wide", s.hole.wide); set(C.u, "power", s.hole.power); set(C.u, "veil", s.hole.veil); full(); gl.disable(gl.BLEND); gl.enable(gl.DEPTH_TEST); }
    }

    // 해의 높이(도)에 따른 하늘과 땅의 빛. 해 질 녘과 해 뜰 녘이 조금 다르다
    var MOOD = [ // 높이, 지평선, 머리 위, 해 쪽 노을, 햇빛, 하늘에서 오는 빛, 땅에서 튀는 빛, 산, 밤의 짙기
        [12, "#dff0fb", "#4f9be6", "#e8d4a8", [1.15, 1.05, 0.9], [0.55, 0.62, 0.72], [0.3, 0.32, 0.25], "#5f7f93", 0],
        [3, "#ffe2bd", "#5b93d8", "#ffb45c", [1.55, 0.95, 0.5], [0.46, 0.48, 0.6], [0.28, 0.25, 0.2], "#6a6886", 0],
        [0, "#ffbd8c", "#4470bd", "#ff8236", [1.15, 0.5, 0.2], [0.34, 0.35, 0.5], [0.2, 0.16, 0.16], "#4d4a70", 0],
        [-5, "#d6766e", "#213c86", "#ff6428", [0.28, 0.1, 0.05], [0.15, 0.17, 0.3], [0.08, 0.07, 0.1], "#2c2c52", 0.12],
        [-10, "#4b4580", "#0f1c4e", "#a8482f", [0.05, 0.02, 0.02], [0.065, 0.08, 0.16], [0.03, 0.03, 0.05], "#171a38", 0.62],
        [-16, "#18244c", "#060a20", "#141a38", [0, 0, 0], [0.034, 0.044, 0.09], [0.014, 0.016, 0.03], "#0a0e22", 1]
    ].map(function(r) { return [r[0], hex(r[1]), hex(r[2]), hex(r[3]), r[4], r[5], r[6], hex(r[7]), r[8]]; });
    var DAWN = [hex("#ffb7b0"), hex("#7fa6e0"), hex("#ffd9cf")];
    var mood = function(alt, dawn) {
        var i = 0; while (i < MOOD.length - 2 && alt < MOOD[i + 1][0]) i++; var a = MOOD[i], b = MOOD[i + 1], t = clamp((a[0] - alt) / (a[0] - b[0]), 0, 1), v = a.map(function(x, k) { return typeof x === "number" ? x + (b[k] - x) * t : mix(x, b[k], t); });
        var pink = dawn * smooth(-13, -5, alt) * smooth(9, 2, alt) * 0.42, o = {low: mix(v[1], DAWN[0], pink), high: mix(v[2], DAWN[1], pink * 0.8), glowC: v[3], sunC: v[4], amb: v[5], bounce: v[6], hills: v[7], dark: v[8]};
        o.night = smooth(2, -8, alt); o.mist = mix(o.low, DAWN[2], pink * 1.2 + 0.1 * (1 - v[8])); return o;
    };
    // 뜨고 지는 시각에서 해의 자리를 셈한다. hour 는 24 를 넘을 수 있다(이튿날 새벽)
    var sunAt = function(hour, rise, set, lat) { var noon = (rise + set) / 2, H0 = (set - rise) * Math.PI / 24, dec = Math.atan(-Math.cos(H0) / Math.tan(lat)), d = toward(equ(0, dec * 180 / Math.PI), (hour - noon) * Math.PI / 12, lat); return d; };

    return {
        mood: mood, sunAt: sunAt,
        draw: draw, group: group, hex: hex, hill: hill, move: move, spin: spin, times: times, apply: apply, norm: norm, equ: equ, toward: toward, names: names, centers: centers, shape: {patch: patch, tube: tube, pipe: pipe, orb: orb, box: box, bend: bend, set: function(m) { mat = m; }},
        quality: function(v) { quality = v; },
        planets: function(list) { sprout("planets", list.map(function(v) { return [equ(v[0], v[1]), v[2], tone(v[3]), 0.5]; })); }, // [[적경, 적위, 등급, 빛깔]]
        // 하늘의 방향(far)이나 땅의 자리가 화면 어디에 있는지
        spot: function(p, far) { if (!view) return null; if (far) p = [0, 1, 2].map(function(k) { return view.eye[k] + p[k] * 60; }); var m = view.m, q = [0, 1, 3].map(function(k) { return m[k] * p[0] + m[4 + k] * p[1] + m[8 + k] * p[2] + m[12 + k]; }); return q[2] < 0.2 ? null : [(q[0] / q[2] * 0.5 + 0.5) * canvas.offsetWidth, (0.5 - q[1] / q[2] * 0.5) * canvas.offsetHeight]; }
    };
}
