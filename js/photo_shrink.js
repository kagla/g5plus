// 큰 사진 줄여서 올리기
// form 에 data-max-size(파일 하나의 최대 바이트)를 적으면, 그보다 큰 사진을 고를 때 브라우저에서 줄여 바꿔 끼운다.
// 줄일 수 없는 파일은 고르지 않은 것으로 하고 바로 알린다. 서버까지 보냈다가 사진만 빠진 채 등록되는 일을 막는다.
(function($) {
    var FIRST_SIDE = 2560; // 줄인 사진의 긴 변(픽셀)
    var MIN_SIDE = 480;

    if (!document.addEventListener || !window.FileReader || !window.URL) return;

    function get_size_text(bytes) {
        return bytes >= 1048576 ? (Math.round(bytes / 104857.6) / 10) + "MB" : Math.ceil(bytes / 1024) + "KB";
    }

    // 움직이는 사진은 줄이면 멈춘 사진이 되므로 줄이지 않는다.
    function check_animated(file, done) {
        var reader = new FileReader();

        if (file.type == "image/gif") return done(true);

        reader.onload = function() { done(/ANIM|acTL/.test(reader.result)); };
        reader.onerror = function() { done(true); };
        reader.readAsBinaryString(file.slice(0, 4096));
    }

    function shrink(file, max, use_webp, done) {
        var url = URL.createObjectURL(file), img = new Image();
        var type = file.type != "image/jpeg" && use_webp ? "image/webp" : "image/jpeg";

        function finish(result) {
            URL.revokeObjectURL(url);
            done(result);
        }

        function draw(side) {
            var scale = Math.min(1, side / Math.max(img.naturalWidth, img.naturalHeight));
            var canvas = document.createElement("canvas"), context = canvas.getContext("2d");

            canvas.width = Math.max(1, Math.round(img.naturalWidth * scale));
            canvas.height = Math.max(1, Math.round(img.naturalHeight * scale));
            if (type == "image/jpeg") {
                context.fillStyle = "#fff";
                context.fillRect(0, 0, canvas.width, canvas.height);
            }
            context.drawImage(img, 0, 0, canvas.width, canvas.height);

            canvas.toBlob(function(blob) {
                if (!blob) return finish(null);

                // webp 로 만들지 못하는 브라우저는 다른 형식으로 돌려준다.
                if (blob.type != type) {
                    if (type == "image/jpeg") return finish(null);
                    type = "image/jpeg";
                    return draw(side);
                }

                if (blob.size > max) {
                    side = Math.floor(Math.max(canvas.width, canvas.height) * Math.max(0.5, Math.min(0.9, Math.sqrt(max / blob.size))));
                    return side < MIN_SIDE ? finish(null) : draw(side);
                }

                try {
                    finish(new File([blob], file.name.replace(/\.[^.]*$/, "") + (type == "image/webp" ? ".webp" : ".jpg"), { type: type }));
                } catch (e) {
                    finish(null);
                }
            }, type, 0.85);
        }

        img.onload = function() {
            try {
                draw(FIRST_SIDE);
            } catch (e) {
                finish(null);
            }
        };
        img.onerror = function() { finish(null); };
        img.src = url;
    }

    function get_max(input) {
        return input && input.type == "file" && input.form ? parseInt(input.form.getAttribute("data-max-size"), 10) || 0 : 0;
    }

    function show_state(input, text) {
        var $box = $(input).closest("li"), $state = $box.find(".photo_state");

        if (!$state.length) $state = $('<span class="photo_state" role="status"></span>').appendTo($box);
        $state.text(text);
    }

    // 고른 파일을 바꿔 끼운다. 바꿔 끼우지 못하는 옛날 브라우저면 false 를 돌려준다.
    function set_file(input, file) {
        try {
            var transfer = new DataTransfer();

            transfer.items.add(file);
            input.files = transfer.files;

            return input.files.length == 1 && input.files[0].size == file.size;
        } catch (e) {
            return false;
        }
    }

    // 새로 고른 파일을 쓸 수 없을 때 앞에 골라 둔 파일로 되돌리려고 기억한다.
    document.addEventListener("click", function(event) {
        if (get_max(event.target)) $(event.target).data("before", event.target.files);
    }, true);

    // 미리보기 같은 다른 처리보다 먼저 받아서, 줄인 뒤에 change 를 다시 일으킨다.
    document.addEventListener("change", function(event) {
        var input = event.target, max = get_max(input), file = max && input.files ? input.files[0] : null, $submit;

        if (!max) return;
        if (!file || file.size <= max) return;

        event.stopImmediatePropagation();

        function reject(is_animated) {
            var before = $(input).data("before");

            alert("'"+file.name+"' 파일은 "+get_size_text(file.size)+"라서 올릴 수 없습니다.\n파일 하나에 "+get_size_text(max)+"까지 올릴 수 있습니다."
                +(is_animated ? "\n움직이는 사진은 자동으로 줄이지 않습니다." : ""));
            if (before && before.length) input.files = before;
            else input.value = "";
        }

        if (!/^image\/(jpeg|png|webp|bmp|avif|hei[cf]|gif)$/.test(file.type)) return reject();

        $submit = $(input.form).find(":submit").prop("disabled", true);
        show_state(input, "사진을 줄이는 중입니다");

        check_animated(file, function(is_animated) {
            function finish(small) {
                $submit.prop("disabled", false);
                show_state(input, "");

                if (!small || !set_file(input, small)) return reject(is_animated);

                input.dispatchEvent(new Event("change", { bubbles: true }));
                show_state(input, get_size_text(file.size)+" 사진을 "+get_size_text(small.size)+"로 줄였습니다");
            }

            if (is_animated) finish(null);
            else shrink(file, max, /webp/i.test(input.form.getAttribute("data-image-ext") || ""), finish);
        });
    }, true);

    // 다른 파일로 바꾸거나 빼면 앞의 안내를 지운다.
    $(document).on("change", "input[type=file]", function() {
        if (get_max(this)) $(this).closest("li").find(".photo_state").text("");
    });
})(jQuery);
