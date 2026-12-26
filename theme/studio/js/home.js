// 사진관 테마 첫 화면의 움직임. 값은 biz/motion.js 가 준다.
(function(m) {
    // 1. 공간에 떠 있는 사진. 앞의 절반은 사진 사이를 지나가고, 뒤의 절반은 사진들이 고리로 모여 돈다.
    var box = document.querySelector(".st_space");
    if (box) {
        var world = box.querySelector(".world"), heads = box.querySelectorAll("h2"), go = box.querySelector(".go");
        var photos = [].slice.call(world.children), n = photos.length, at = 0, places = [], ring = 0, is_small = false;

        var plan = function() {
            var w = window.innerWidth, h = window.innerHeight;
            is_small = w < 769;
            var base = is_small ? 150 : Math.min(330, w * 0.21);
            ring = n * base * (is_small ? 0.92 : 0.86) / (Math.PI * 2);
            places = photos.map(function(photo, i) {
                var img = photo.querySelector("img"), ratio = img.naturalWidth ? img.naturalHeight / img.naturalWidth : 0.67, width = ratio > 1 ? base * 0.86 : base * 1.12;
                var jitter = (i * 0.618) % 1, side = i % 4; // 왼쪽, 오른쪽, 위, 아래를 돌아가며 놓아 가운데 글을 비워 둔다
                photo.style.width = width + "px";
                photo.style.height = width * ratio + "px";
                photo.style.margin = -width * ratio / 2 + "px 0 0 " + -width / 2 + "px";
                return {
                    x: side === 0 ? -w * (0.62 + jitter * 0.3) : side === 1 ? w * (0.62 + jitter * 0.3) : w * (jitter - 0.5) * 0.9,
                    y: side === 2 ? -h * (0.62 + jitter * 0.16) : side === 3 ? h * (0.62 + jitter * 0.16) : is_small ? h * (i % 8 < 4 ? -1 : 1) * (0.42 + jitter * 0.2) : h * (jitter - 0.5) * 0.7,
                    z: -700 - i * 330, turn: (jitter - 0.5) * 34
                };
            });
        };
        var draw = function(p) {
            var fly = m.calm ? 1 : m.clamp(p / 0.56, 0, 1) * (n * 330 + 300);
            photos.forEach(function(photo, i) {
                var place = places[i], order = i / n, to = m.calm ? 1 : m.ease(p, 0.34 + order * 0.1, 0.52 + order * 0.1);
                var angle = order * Math.PI * 2 + (p - 0.5) * Math.PI * 1.7;
                var z = Math.min(place.z + fly, 820), near = 1 - m.ease(z, 380, 760), far = m.ease(z, -3000, -1700);
                var x = m.mix(place.x, Math.sin(angle) * ring, to), y = m.mix(place.y, is_small ? 60 : 90, to), depth = m.mix(z, Math.cos(angle) * ring - ring * (is_small ? 1.15 : 0.72), to);
                var turn = m.mix(place.turn, angle * 180 / Math.PI, to);
                var show = m.mix(near * far, 1, m.ease(to, 0.15, 0.9));
                photo.style.transform = "translate3d(" + x.toFixed(1) + "px," + y.toFixed(1) + "px," + depth.toFixed(1) + "px) rotateY(" + turn.toFixed(2) + "deg)";
                photo.style.opacity = show.toFixed(3);
                photo.style.visibility = show > 0.01 ? "visible" : "hidden";
            });
            var out = m.calm ? 1 : m.ease(p, 0.33, 0.43), into = m.calm ? 1 : m.ease(p, 0.48, 0.6);
            heads[0].style.opacity = 1 - out;
            heads[0].style.transform = "translate(-50%, -50%) scale(" + (1 + out * 0.5) + ")";
            heads[1].style.opacity = into;
            heads[1].style.transform = "translate(-50%, " + (1 - into) * 60 + "px)";
        };
        plan();
        m.scene(box, function(p) { at = p; draw(p); });
        var again = function() { plan(); draw(at); };
        window.addEventListener("resize", again);
        window.addEventListener("load", again);
        m.tick(function(time) {
            if (window.scrollY > box.offsetTop + box.offsetHeight) return;
            var tilt = m.calm ? 1 : m.ease(at, 0.45, 0.7), sway = m.calm ? 0 : Math.sin(time / 2600) * 1.5;
            world.style.transform = "rotateX(" + (-tilt * 9 - m.mouse.y * 3).toFixed(2) + "deg) rotateY(" + (m.mouse.x * 5 + sway).toFixed(2) + "deg)";
        });
    }

    // 2. 아래로 내리면 옆으로 가는 줄
    var row = document.querySelector(".st_row"), track = row && row.querySelector(".track");
    if (row) m.scene(row, function(p) { track.style.transform = "translate3d(" + (-p * Math.max(0, track.scrollWidth - window.innerWidth)).toFixed(1) + "px, 0, 0)"; });

    // 3. 벽에 건 액자. 소파(180cm)와 같은 비율로 커지고, 보고 있는 크기의 상품이 진하게 보인다.
    var wall = document.querySelector(".st_wall");
    if (wall) {
        var frame = wall.querySelector(".frame"), list = [].slice.call(wall.querySelectorAll("li")), pictures = frame.querySelectorAll("img");
        var sizes = list.map(function(li) { var n = li.getAttribute("data-size").split("x").map(Number); return n[0] && n[1] ? n : [60, 40]; });
        m.scene(wall, function(p) {
            var step = m.clamp(p * 1.12 - 0.04, 0, 1) * (list.length - 1), i = Math.min(Math.floor(step), Math.max(0, list.length - 2)), t = m.ease(step - i, 0.25, 0.75), a = sizes[i], b = sizes[Math.min(i + 1, sizes.length - 1)], now = Math.round(i + t);
            frame.style.setProperty("--w", m.mix(a[0], b[0], t).toFixed(2));
            frame.style.setProperty("--h", m.mix(a[1], b[1], t).toFixed(2));
            list.forEach(function(li, no) { li.classList.toggle("is_on", no === now); });
            [].forEach.call(pictures, function(img, no) { img.style.opacity = no === Math.min(now, pictures.length - 1) ? 1 : 0; });
        });
        list.forEach(function(li, no) {
            li.addEventListener("click", function(e) {
                if (e.target.closest("a, button")) return;
                window.scrollTo({top: wall.offsetTop + (wall.offsetHeight - window.innerHeight) * (list.length > 1 ? (no / (list.length - 1) + 0.04) / 1.12 : 0), behavior: "smooth"});
            });
        });
    }

    // 4. 등불. 마우스나 손가락을 따라가고, 건드리지 않으면 혼자 천천히 움직인다.
    var room = document.querySelector(".st_light");
    if (room) {
        var x = 0.5, y = 0.5, to_x = 0.62, to_y = 0.42, touched = 0;
        var move = function(e) {
            var rect = room.getBoundingClientRect(), point = e.touches ? e.touches[0] : e;
            to_x = (point.clientX - rect.left) / rect.width;
            to_y = (point.clientY - rect.top) / rect.height;
            touched = Date.now();
        };
        room.addEventListener("mousemove", move);
        room.addEventListener("touchmove", move, {passive: true});
        room.addEventListener("touchstart", move, {passive: true});
        m.tick(function(time) {
            var rect = room.getBoundingClientRect();
            if (rect.bottom < 0 || rect.top > window.innerHeight) return;
            if (!m.calm && Date.now() - touched > 2500) {
                to_x = 0.5 + Math.cos(time / 1900) * 0.34;
                to_y = 0.48 + Math.sin(time / 1300) * 0.26;
            }
            x += (to_x - x) * 0.09;
            y += (to_y - y) * 0.09;
            room.style.setProperty("--x", (x * 100).toFixed(2) + "%");
            room.style.setProperty("--y", (y * 100).toFixed(2) + "%");
        });
    }
})(siteMotion);
