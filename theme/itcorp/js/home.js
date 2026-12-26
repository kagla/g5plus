// IT회사 테마 첫 화면의 움직임. 값은 biz/motion.js 가 준다.
(function(m) {
    var BLUE = "#2746f0", LIME = "#c9f24d", ORANGE = "#ff6b35", SKY = "#a8d8ff";

    // 1. 도형 칸. 처음에는 무늬, 다음에는 글자, 마지막에는 화면을 채운 파란색이 된다.
    var box = document.querySelector(".it_tiles");
    if (box) {
        // 영어 대문자. 한 줄이 다섯 칸인 이진수 일곱 개
        var FONT = {A: [14, 17, 17, 31, 17, 17, 17], B: [30, 17, 17, 30, 17, 17, 30], C: [14, 17, 16, 16, 16, 17, 14], D: [30, 17, 17, 17, 17, 17, 30], E: [31, 16, 16, 30, 16, 16, 31], F: [31, 16, 16, 30, 16, 16, 16], G: [14, 17, 16, 23, 17, 17, 14], H: [17, 17, 17, 31, 17, 17, 17], I: [14, 4, 4, 4, 4, 4, 14], J: [7, 2, 2, 2, 2, 18, 12], K: [17, 18, 20, 24, 20, 18, 17], L: [16, 16, 16, 16, 16, 16, 31], M: [17, 27, 21, 21, 17, 17, 17], N: [17, 25, 21, 19, 17, 17, 17], O: [14, 17, 17, 17, 17, 17, 14], P: [30, 17, 17, 30, 16, 16, 16], Q: [14, 17, 17, 17, 21, 18, 13], R: [30, 17, 17, 30, 20, 18, 17], S: [15, 16, 16, 14, 1, 1, 30], T: [31, 4, 4, 4, 4, 4, 4], U: [17, 17, 17, 17, 17, 17, 14], V: [17, 17, 17, 17, 17, 10, 4], W: [17, 17, 17, 21, 21, 21, 10], X: [17, 17, 10, 4, 10, 17, 17], Y: [17, 17, 10, 4, 4, 4, 4], Z: [31, 1, 2, 4, 8, 16, 31]};
        var canvas = box.querySelector("canvas"), ctx = canvas.getContext("2d"), title = box.querySelector("h2"), under = box.querySelector(".under"), go = box.querySelector(".go");
        var words = box.getAttribute("data-word").toUpperCase().split("|"), tiles = [], cols = 0, rows = 0, cell = 0, at = 0, colors = [], last = 0;

        var paint = function() { colors = [BLUE, LIME, ORANGE, SKY, getComputedStyle(document.documentElement).getPropertyValue("--text").trim()]; };
        var plan = function() {
            var w = canvas.offsetWidth, h = canvas.offsetHeight, ratio = Math.min(2, window.devicePixelRatio || 1), small = w < 769, seed = 11;
            var rand = function() { seed = (seed * 16807) % 2147483647; return seed / 2147483647; };
            canvas.width = w * ratio; canvas.height = h * ratio;
            ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
            cols = small ? 13 : 25; cell = w / cols; rows = Math.ceil(h / cell);

            // 글자: 넓으면 한 줄로 잇고, 좁으면 줄을 나눈다
            var lines = words.join("").length * 6 - 1 <= cols - 2 ? [words.join("")] : words, high = lines.length * 8 - 1, top = Math.max(2, Math.floor((rows - high) / 2) - (small ? 2 : 1)), on = {}, no = 0;
            lines.forEach(function(line, l) {
                var left = Math.floor((cols - (line.length * 6 - 1)) / 2);
                line.split("").forEach(function(ch, i) {
                    (FONT[ch] || []).forEach(function(bits, y) { for (var x = 0; x < 5; x++) if (bits >> (4 - x) & 1) on[(left + i * 6 + x) + "," + (top + l * 8 + y)] = [0, 4, 2, 0][no % 4]; });
                    no++;
                });
            });
            under.style.top = (top + high + (small ? 0.9 : 0.8)) * cell + "px";

            tiles = [];
            for (var y = 0; y < rows; y++) for (var x = 0; x < cols; x++) {
                // 무늬: 글이 있는 왼쪽(폰은 위쪽)은 비워 둔다
                var room = small ? y > rows * 0.56 && y < rows - 1 : x > cols * 0.56 || y >= rows - 2, a = null, b = null, key = x + "," + y;
                if (room && rand() < (small ? 0.86 : x > cols * 0.62 || y >= rows - 2 ? 0.88 : 0.45)) a = {k: [1, 1, 5, 5, 2, 3, 4, 6, 0, 1, 7][Math.floor(rand() * 11)], r: Math.floor(rand() * 4), c: Math.floor(rand() * 5)};
                if (key in on) {
                    var up = (x + "," + (y - 1)) in on, down = (x + "," + (y + 1)) in on, lt = ((x - 1) + "," + y) in on, rt = ((x + 1) + "," + y) in on;
                    // 바깥 모서리는 둥글게 깎는다
                    b = {k: 0, r: 0, c: on[key]};
                    if (!up && !lt && (down || rt)) b = {k: 1, r: 2, c: on[key]};
                    else if (!up && !rt && (down || lt)) b = {k: 1, r: 3, c: on[key]};
                    else if (!down && !rt && (up || lt)) b = {k: 1, r: 0, c: on[key]};
                    else if (!down && !lt && (up || rt)) b = {k: 1, r: 1, c: on[key]};
                }
                tiles.push({x: x, y: y, set: [a, b, {k: 0, r: 0, c: 0, full: true}], late: [Math.min(1, Math.hypot(x - cols / 2, y - rows / 2) / (cols * 0.62) * 0.8 + rand() * 0.2), (rows - 1 - y) / rows * 0.8 + rand() * 0.2], turn: 0, to: 0});
            }
        };
        // 한 칸(100 x 100)에 그리는 도형
        var shape = function(k) {
            ctx.beginPath();
            if (k === 0) ctx.rect(0, 0, 100, 100);
            else if (k === 1) { ctx.moveTo(0, 0); ctx.arc(0, 0, 100, 0, Math.PI / 2); }
            else if (k === 2) ctx.arc(50, 50, 50, 0, 7);
            else if (k === 3) ctx.arc(50, 50, 50, Math.PI, 0);
            else if (k === 4) { ctx.moveTo(0, 100); ctx.lineTo(100, 0); ctx.lineTo(100, 100); }
            else if (k === 5) { ctx.moveTo(0, 0); ctx.arc(0, 100, 100, -Math.PI / 2, 0); ctx.arc(100, 0, 100, Math.PI / 2, Math.PI); }
            else if (k === 6) { ctx.arc(50, 50, 50, 0, 7); ctx.moveTo(74, 50); ctx.arc(50, 50, 24, 7, 0, true); }
            else ctx.arc(50, 50, 18, 0, 7);
            ctx.fill("evenodd");
        };
        var draw = function() {
            ctx.clearRect(0, 0, canvas.offsetWidth, canvas.offsetHeight);
            var one = m.clamp((at - 0.13) / 0.3, 0, 1), two = m.clamp((at - 0.7) / 0.27, 0, 1);
            tiles.forEach(function(tile) {
                var from = two > 0 ? 1 : 0, w = two > 0 ? two : one, t = m.clamp((w * 1.55 - tile.late[from]) / 0.55, 0, 1);
                var now = t < 0.5 ? tile.set[from] : tile.set[from + 1], size = t < 0.5 ? 1 - t * 2 : t * 2 - 1;
                if (!now || size <= 0.001) return;
                var s = cell * size / 100 * (now.full || from + (t < 0.5 ? 0 : 1) === 1 ? 1.015 : 1);
                ctx.save();
                ctx.translate((tile.x + 0.5) * cell, (tile.y + 0.5) * cell);
                ctx.rotate((now.r + tile.turn + (t < 0.5 ? t : t - 1)) * Math.PI / 2);
                ctx.scale(s, s);
                ctx.translate(-50, -50);
                ctx.fillStyle = colors[now.c];
                shape(now.k);
                ctx.restore();
            });
        };
        paint(); plan();
        window.addEventListener("resize", function() { plan(); draw(); });
        new MutationObserver(function() { paint(); draw(); }).observe(document.documentElement, {attributes: true, attributeFilter: ["data-color"]});
        window.addEventListener("load", function() { paint(); draw(); });

        // 마우스가 지나가면 도형이 돌고 색이 바뀐다. 글자일 때는 한 바퀴 돌아 제자리로 온다.
        var spin = function(tile) {
            if (at > 0.7) return;
            tile.to += at > 0.3 ? 4 : 1;
            if (at <= 0.13 && tile.set[0]) tile.set[0].c = (tile.set[0].c + 1) % 5;
        };
        var over = "";
        box.addEventListener("mousemove", function(e) {
            var rect = canvas.getBoundingClientRect(), x = Math.floor((e.clientX - rect.left) / cell), y = Math.floor((e.clientY - rect.top) / cell);
            if (over === x + "," + y) return;
            over = x + "," + y;
            tiles.forEach(function(tile) { if (Math.abs(tile.x - x) + Math.abs(tile.y - y) < 2) spin(tile); });
        });

        m.scene(box, function(p) {
            at = p;
            var out = m.ease(p, 0.09, 0.2), show = m.calm ? 1 : m.ease(p, 0.42, 0.5) * (1 - m.ease(p, 0.68, 0.74));
            title.style.opacity = go.style.opacity = 1 - out;
            title.style.transform = "translateY(" + -out * 50 + "px)";
            title.style.visibility = go.style.visibility = out > 0.99 ? "hidden" : "visible";
            under.style.opacity = show;
        });
        m.tick(function(time) {
            if (box.getBoundingClientRect().bottom < 0) return;
            if (!m.calm && time - last > 130 && at < 0.13) { last = time; spin(tiles[Math.floor(Math.random() * tiles.length)]); }
            tiles.forEach(function(tile) { tile.turn += (tile.to - tile.turn) * 0.11; });
            draw();
        });
    }

    // 2. 하는 일. 사진을 담은 모양이 꽃, 네모, 클로버, 해로 바뀐다.
    var works = document.querySelector(".it_works");
    if (works) {
        var clip = works.querySelector("clipPath path"), back = works.querySelector(".back"), photos = [].slice.call(works.querySelectorAll("image")), list = [].slice.call(works.querySelectorAll("li")), tone = [LIME, ORANGE, SKY, "#ffc2dd"], N = 120, spot = 0;
        var kinds = [
            function(a) { return 98 + 12 * Math.cos(a * 8); },
            function(a) { return 92 / Math.pow(Math.pow(Math.abs(Math.cos(a)), 5) + Math.pow(Math.abs(Math.sin(a)), 5), 0.2); },
            function(a) { return 66 + 44 * Math.pow(Math.abs(Math.sin(a * 2)), 0.7); },
            function(a) { return 101 + 8 * Math.cos(a * 16); }
        ];
        var path = function(step, turn) {
            var i = Math.floor(step), t = m.ease(step - i, 0.62, 1), a = kinds[i % 4], b = kinds[(i + 1) % 4], d = "";
            for (var n = 0; n < N; n++) {
                var angle = n / N * Math.PI * 2, r = m.mix(a(angle), b(angle), t);
                d += (n ? "L" : "M") + (Math.cos(angle + turn) * r).toFixed(1) + " " + (Math.sin(angle + turn) * r).toFixed(1);
            }
            return d + "z";
        };
        var shapeUp = function(time) {
            var turn = m.calm ? 0 : Math.sin(time / 5000) * 0.12;
            clip.setAttribute("d", path(spot, turn));
            back.setAttribute("d", path(spot, turn + 0.2 + (m.calm ? 0 : m.mouse.x * 0.16)));
        };
        m.scene(works, function(p) {
            var n = list.length;
            spot = Math.min(n - 1, p * n * 1.02);
            var i = Math.floor(spot), t = m.ease(spot - i, 0.62, 1), on = Math.min(n - 1, t > 0.5 ? i + 1 : i);
            list.forEach(function(li, no) { li.classList.toggle("is_on", no === on); });
            photos.forEach(function(img, no) { img.style.opacity = no <= i ? 1 : no === i + 1 ? t : 0; });
            back.style.fill = tone[on % 4];
            shapeUp(0);
        });
        m.tick(function(time) { var r = works.getBoundingClientRect(); if (r.bottom > 0 && r.top < window.innerHeight) shapeUp(time); });
        list.forEach(function(li, no) { li.addEventListener("click", function() { window.scrollTo({top: works.offsetTop + (works.offsetHeight - window.innerHeight) * (no + 0.2) / list.length / 1.02, behavior: "smooth"}); }); });
    }

    // 3. 글 수가 0 부터 올라간다
    document.querySelectorAll("[data-count]").forEach(function(el) {
        var to = parseInt(el.getAttribute("data-count"), 10);
        if (m.calm || !to) return;
        el.textContent = "0";
        new IntersectionObserver(function(list, watch) {
            if (!list[0].isIntersecting) return;
            watch.disconnect();
            var start = performance.now();
            (function step(now) { var t = m.ease(now - start, 0, 1100); el.textContent = Math.round(to * t).toLocaleString(); if (t < 1) requestAnimationFrame(step); })(start);
        }).observe(el);
    });
})(siteMotion);
