/** 공통 UI 모듈 */
window.CommonUI = {
  bindTabs(tabSelector, contentSelector, options = {}) {
    const tabs = document.querySelectorAll(tabSelector);
    const contents = document.querySelectorAll(contentSelector);

    tabs.forEach(tab => {
      tab.addEventListener('click', () => {
        const tabName = tab.dataset.tab;
        const target = document.getElementById(`tab-${tabName}`);

        tabs.forEach(t => t.classList.remove('active'));
        tab.classList.add('active');

        contents.forEach(c => c.classList.add('is-hidden'));

        if (target) target.classList.remove('is-hidden');

        options.onChange?.(tabName, target);
      });
    });
  }
};

function setHtml(el, markup) {
    if (!el) return; 
    if (markup == null || markup === '') { 
        el.textContent = '';
        return;
    }
    const range = document.createRange();
    range.selectNodeContents(el);
    el.replaceChildren(range.createContextualFragment(markup));
}

/** 팝업 관리 모듈 */
window.PopupManager = {
    open(id, options = {}) {
        const el = document.getElementById(id);
        if (el) {
            el.classList.remove('is-hidden');
            this.bindOutsideClickClose(id);

            if (!options.disableOutsideClose) {
                this.bindOutsideClickClose(id);
            } else {
                this.unbindOutsideClickClose(id);
            }
        }
    },

    close(id) {
        const el = document.getElementById(id);
        if (el) el.classList.add('is-hidden');
    },

    toggle(id) {
        const el = document.getElementById(id);
        if (el) el.classList.toggle('is-hidden');
    },

    bindOutsideClickClose(id) {
        const el = document.getElementById(id);
        if (!el) return;
        el.onclick = () => this.close(id);
    },

    unbindOutsideClickClose(id) {
        const el = document.getElementById(id);
        if (!el) return;
        el.onclick = null;
    },

    /**
     * 팝업 콘텐츠 렌더링 (타이틀, 바디, 푸터 구성)
     * @param {string} title - 팝업 제목
     * @param {string} body - 팝업 본문 HTML
     * @param {string} [footer] - 푸터 HTML
     * @param {object} [options] - 팝업 열기 옵션
     */
    render(title, body, footer = '', options = {}) {
        const titleEl = document.getElementById('popupTitle');
        const bodyEl = document.getElementById('popupBody');
        const footerEl = document.getElementById('popupFooter');

        if (titleEl) titleEl.textContent = title;
        if (bodyEl) setHtml(bodyEl, body);
        if (footerEl) setHtml(footerEl, footer);

        this.open('popupOverlay', options);
    }
};

/** 형식 체크 */
function check_all(target) {
    const chkboxes = document.getElementsByName("chk[]");
    let chkall;

    if (target && target.tagName === "FORM") {
        chkall = target.querySelector('input[name="chkall"]');
    } else if (target && target.type === "checkbox") {
        chkall = target;
    }

    if (!chkall) return;

    for (const checkbox of chkboxes) {
        checkbox.checked = chkall.checked;
    }
}


function btn_check(f, act)
{
    if (act == "update") // 선택수정
    {
        f.action = list_update_php;
        str = "수정";
    }
    else if (act == "delete") // 선택삭제
    {
        f.action = list_delete_php;
        str = "삭제";
    }
    else
        return;

    var chk = document.getElementsByName("chk[]");
    var bchk = false;

    for (i=0; i<chk.length; i++)
    {
        if (chk[i].checked)
            bchk = true;
    }

    if (!bchk)
    {
        alert(str + "할 자료를 하나 이상 선택하세요.");
        return;
    }

    if (act == "delete")
    {
        if (!confirm("선택한 자료를 정말 삭제 하시겠습니까?"))
            return;
    }

    f.submit();
}

function is_checked(elements_name)
{
    var checked = false;
    var chk = document.getElementsByName(elements_name);
    for (var i=0; i<chk.length; i++) {
        if (chk[i].checked) {
            checked = true;
        }
    }
    return checked;
}

function delete_confirm(el)
{
    if(confirm("한번 삭제한 자료는 복구할 방법이 없습니다.\n\n정말 삭제하시겠습니까?")) {
        var token = get_ajax_token();
        var href = el.href.replace(/&token=.+$/g, "");
        if(!token) {
            alert("토큰 정보가 올바르지 않습니다.");
            return false;
        }
        el.href = href+"&token="+token;
        return true;
    } else {
        return false;
    }
}

function delete_confirm2(msg)
{
    if(confirm(msg))
        return true;
    else
        return false;
}

// 상태를 바꾸는 링크를 관리자 토큰과 함께 POST로 보낸다(js/common.js의 g5_post_href 사용).
function admin_post_href(href)
{
    var token = get_ajax_token();

    if(!token) {
        alert("토큰 정보가 올바르지 않습니다.");
        return false;
    }

    href = String(href).replace(/&token=[^&]*/g, "");
    return g5_post_href(href + (href.indexOf("?") >= 0 ? "&" : "?") + "token=" + encodeURIComponent(token));
}

function get_ajax_token()
{
    var token = "",
        admin_csrf_token_key = (typeof g5_admin_csrf_token_key !== "undefined") ? g5_admin_csrf_token_key : "";

    $.ajax({
        type: "POST",
        url: g5_admin_url+"/ajax.token.php",
        data : {admin_csrf_token_key:admin_csrf_token_key},
        cache: false,
        async: false,
        dataType: "json",
        success: function(data) {
            if(data.error) {
                alert(data.error);
                if(data.url)
                    document.location.href = data.url;

                return false;
            }

            token = data.token;
        }
    });

    return token;
}

$(function() {
    $(document).on("click", "form input:submit, form button:submit", function() {
        var f = this.form;
        var token = get_ajax_token();

        if(!token) {
            alert("토큰 정보가 올바르지 않습니다.");
            return false;
        }

        var $f = $(f);

        if(typeof f.token === "undefined")
            $f.prepend('<input type="hidden" name="token" value="">');

        $f.find("input[name=token]").val(token);

        return true;
    });
});

/** 왼쪽 메뉴: 펼치기, 전체메뉴 닫기, 메뉴명 숨기기, 메뉴 찾기 */
$(function() {
    var $hd = $("#hd"),
        $gnb = $("#gnb"),
        $li = $gnb.find(".gnb_li"),
        year = 24 * 365;

    if (!$gnb.length) return;

    function is_phone() {
        return $("#btn_gnb").is(":visible");
    }

    function is_small() {
        return $gnb.hasClass("gnb_small") && !is_phone();
    }

    function set_title($btn, text) {
        $btn.attr({"title": text, "aria-label": text});
    }

    // 상태에 맞추어 버튼의 그림과 이름을 바꾼다.
    function refresh() {
        var small = is_small(),
            any_open = !small && $li.filter(".is_open").length > 0;

        $("#btn_gnb_all").toggleClass("is_open", any_open);
        set_title($("#btn_gnb_all"), any_open ? "전체메뉴 닫기" : "전체메뉴 열기");
        set_title($("#btn_gnb_name"), small ? "메뉴명 보이기" : "메뉴명 숨기기");
        $li.each(function() {
            $(this).children(".btn_op").attr("aria-expanded", $(this).hasClass(small ? "is_fly" : "is_open"));
        });
    }

    // 다음 화면에서도 같은 모양으로 보이도록 쿠키에 담는다. (admin.head.php 에서 읽는다)
    function save_open() {
        var keys = $li.filter(".is_open").map(function() {
            return $(this).data("key");
        }).get();

        set_cookie("g5_admin_gnb_open", keys.length ? keys.join(".") : "none", year);
    }

    function set_small(small) {
        $gnb.toggleClass("gnb_small", small);
        $("#container").toggleClass("container-small", small);
        $li.removeClass("is_fly");

        if (small)
            set_cookie("g5_admin_btn_gnb", 1, year);
        else
            delete_cookie("g5_admin_btn_gnb");
    }

    function open_phone(open) {
        $hd.toggleClass("is_menu", open);
        $("#btn_gnb").attr("aria-expanded", open);
    }

    // 옆으로 펼친 메뉴가 화면 아래로 넘치면 위로 올린다.
    function fit_fly(li) {
        var $box = $(li).children(".gnb_oparea").css("top", 0);
        var over = $box[0].getBoundingClientRect().bottom - (window.innerHeight - 8);

        if (over > 0)
            $box.css("top", -over);
    }

    $li.children(".btn_op").on("click", function() {
        var $this = $(this).parent();

        if (is_small()) {
            $this.toggleClass("is_fly").siblings().removeClass("is_fly");
            if ($this.hasClass("is_fly")) fit_fly(this.parentNode);
        } else {
            $this.toggleClass("is_open").children(".gnb_oparea").css("top", "");
            save_open();
        }
        refresh();
    });

    // 눌러서 펼쳐 둔 메뉴가 있어도 다른 그림에 올리면 그 메뉴만 보인다.
    $li.on("mouseenter", function() {
        if (!is_small()) return;
        if ($(this).siblings(".is_fly").removeClass("is_fly").length) refresh();
        fit_fly(this);
    });

    $("#btn_gnb_all").on("click", function() {
        var open = !$(this).hasClass("is_open");

        if (open && is_small())
            set_small(false);

        $li.toggleClass("is_open", open);
        save_open();
        refresh();
    });

    $("#btn_gnb_name").on("click", function() {
        set_small(!$gnb.hasClass("gnb_small"));
        refresh();
    });

    $("#btn_gnb").on("click", function() {
        open_phone(!$hd.hasClass("is_menu"));
    });

    $("#gnb_back").on("click", function() {
        open_phone(false);
    });

    $(document).on("click", function(e) {
        if (!$(e.target).closest("#gnb").length && $li.filter(".is_fly").length) {
            $li.removeClass("is_fly");
            refresh();
        }
    }).on("keydown", function(e) {
        if (e.key !== "Escape") return;
        if ($hd.hasClass("is_menu")) {
            open_phone(false);
            $("#btn_gnb").focus();
        }
        $li.removeClass("is_fly");
        refresh();
    });

    $(window).on("resize", refresh);
    refresh();

    // 지금 화면의 메뉴가 아래쪽에 있으면 보이는 자리까지 내린다.
    var on = $gnb.find(".is_open .gnb_2da.on")[0];
    if (on && on.offsetTop > $gnb.height() - 60)
        $gnb.scrollTop(on.offsetTop - $gnb.height() / 2);

    // 메뉴 찾기
    var $find = $("#gnb_find"),
        $list = $("#gnb_find_list"),
        items = $gnb.find(".gnb_2da").map(function() {
            return {
                name: $(this).text(),
                group: $(this).closest(".gnb_li").find(".gnb_name").text(),
                href: this.href
            };
        }).get();

    function squeeze(text) {
        return text.toLowerCase().replace(/[\s,.:\/\-]/g, "");
    }

    function find_close() {
        $list.prop("hidden", true).empty();
        $find.attr("aria-expanded", "false").removeAttr("aria-activedescendant");
    }

    function find_select(i) {
        var $rows = $list.children("[role=option]");
        if (!$rows.length) return;
        i = (i + $rows.length) % $rows.length;
        $rows.removeClass("on").attr("aria-selected", "false").eq(i).addClass("on").attr("aria-selected", "true");
        $rows[i].scrollIntoView({block: "nearest"});
        $find.attr("aria-activedescendant", $rows[i].id);
    }

    $find.on("input focus", function() {
        var word = squeeze(this.value);

        if (!word) {
            find_close();
            return;
        }

        var found = items.filter(function(row) {
            return squeeze(row.name).indexOf(word) > -1 || squeeze(row.group).indexOf(word) > -1;
        });
        // 이름이 맞는 메뉴를 묶음 이름만 맞는 메뉴보다 먼저 보인다.
        found.sort(function(a, b) {
            return (squeeze(a.name).indexOf(word) < 0) - (squeeze(b.name).indexOf(word) < 0);
        });

        $list.empty();
        $.each(found, function(i, row) {
            $("<li>", {role: "option", id: "gnb_find_" + i}).append(
                $("<a>", {href: row.href, tabindex: -1, text: row.name}).append($("<span>", {text: row.group}))
            ).appendTo($list);
        });
        if (!found.length)
            $("<li>", {"class": "empty", text: "찾는 메뉴가 없습니다."}).appendTo($list);

        $list.prop("hidden", false);
        $find.attr("aria-expanded", "true");
        find_select(0);
    }).on("keydown", function(e) {
        var i = $list.children(".on").index();

        if (e.key === "ArrowDown" || e.key === "ArrowUp") {
            e.preventDefault();
            find_select(i + (e.key === "ArrowDown" ? 1 : -1));
        } else if (e.key === "Enter" && !e.originalEvent.isComposing) {
            e.preventDefault();
            if (i > -1 && $list.find(".on a").length)
                location.href = $list.find(".on a")[0].href;
        } else if (e.key === "Escape") {
            find_close();
        }
    });

    $(document).on("click focusin", function(e) {
        if (!$(e.target).closest("#hd_find").length) find_close();
    });
});

/** 목록: 고른 줄을 표시하고 몇 건인지 보인다. */
$(function() {
    var $chk = $("input[type=checkbox][name='chk[]']").filter(function() {
        return $(this).closest(".tbl_head01").length > 0;
    });

    if (!$chk.length) return;

    window.admin_checked_refresh = function() {
        var cnt = 0;

        $chk.each(function() {
            var $tr = $(this).closest("tr"),
                rows = parseInt($(this).closest("td").attr("rowspan") || 1, 10);

            if (this.checked) cnt++;
            // 한 건이 여러 줄이면 그 줄을 모두 표시한다.
            $tr.nextAll().slice(0, rows - 1).add($tr).toggleClass("is_checked", this.checked);
        });

        $(".btn_sel").toggleClass("is_on", cnt > 0).find(".btn_sel_num").text(cnt + "건 선택");
        $("input[name=chkall]").prop("checked", cnt > 0 && cnt === $chk.length);
    };

    $(document).on("change click", "input[type=checkbox]", function() {
        setTimeout(admin_checked_refresh, 0);
    });
    admin_checked_refresh();
});

/** 회원 이름을 누르면 나오는 메뉴를 누른 자리에 띄운다. 옆으로 미는 표 안에서도 잘리지 않는다. */
$(function() {
    $(document).on("click focusin", ".sv_member, .sv_guest", function() {
        var box = $(this).closest(".sv_wrap").find(".sv")[0],
            at = this.getBoundingClientRect();

        if (!box) return;
        box.style.left = Math.max(8, Math.min(at.left, window.innerWidth - box.offsetWidth - 8)) + "px";
        box.style.top = (at.bottom + box.offsetHeight + 8 > window.innerHeight ? at.top - box.offsetHeight - 4 : at.bottom + 4) + "px";
    });

    window.addEventListener("scroll", function() {
        $(".sv_on").removeClass("sv_on");
    }, true);
});

/** 항목 탭: 보고 있는 항목을 표시한다. */
$(function() {
    var $links = $(".anchor").first().find("a[href^='#']").filter(function() {
        return $(this.hash).length > 0;
    });

    if (!$links.length) return;

    var bar = $links.closest(".anchor")[0], now = null, wait = false, picked = null, stop;

    // 지금 위치에 있는 항목의 탭. 아래쪽의 짧은 항목은 화면 맨 위까지 올라올 수 없어서, 남은 거리를 나누어 차례로 고른다.
    function here() {
        var y = window.pageYOffset,
            max = document.documentElement.scrollHeight - window.innerHeight,
            line = bar.getBoundingClientRect().bottom + 40,
            tops = [], from = 0, rest = 0, on = $links[0], i;

        $links.each(function() {
            var el = $(this.hash)[0], top;

            if (el.offsetParent === null) return;
            top = el.getBoundingClientRect().top - line + y;
            if (top > max) rest++;
            else from = Math.max(top, 0);
            tops.push({link: this, top: top});
        });
        if (y <= 0) return on;

        for (i = tops.length - 1; i >= 0; i--) {
            if (i >= tops.length - rest) tops[i].top = from + (max - from) * (i - tops.length + rest + 1) / rest - 2;
            if (tops[i + 1]) tops[i].top = Math.min(tops[i].top, tops[i + 1].top - 80); // 휠 한 칸에 건너뛰지 않게
        }
        $.each(tops, function() {
            if (this.top <= y) on = this.link;
        });

        return on;
    }

    function mark() {
        var on = picked || here();

        wait = false;
        if (on === now) return;
        now = on;
        $links.removeAttr("aria-current").parent().removeClass("on");
        $(on).attr("aria-current", "true").parent().addClass("on");
        bar.scrollLeft = on.parentNode.offsetLeft - (bar.clientWidth - on.offsetWidth) / 2;
    }

    window.addEventListener("scroll", function() {
        if (!wait) {
            wait = true;
            requestAnimationFrame(mark);
        }
        if (picked) {
            clearTimeout(stop);
            stop = setTimeout(check, 150);
        }
    }, {passive: true});

    // 누른 탭은 직접 화면을 움직이기 전까지 그대로 둔다. 화면이 멈췄을 때 그 항목이 보이지 않으면 지금 위치의 탭으로 바꾼다.
    function check() {
        var box = picked && $(picked.hash)[0].getBoundingClientRect();

        if (box && (box.top >= window.innerHeight || box.bottom <= bar.getBoundingClientRect().bottom)) picked = null;
        mark();
    }

    function pick() {
        picked = $links.filter(function() {
            return this.hash === window.location.hash;
        })[0] || null;
        mark();
    }

    $links.on("click", function() {
        picked = this;
        mark();
    });
    $(window).on("hashchange", pick);
    $.each(["wheel", "touchmove", "mousedown", "keydown"], function() {
        window.addEventListener(this, function() {
            picked = null;
        }, {passive: true});
    });
    pick();
});

/** 비밀번호와 비밀 키 칸의 눈 단추: 누르면 적은 글자가 보이고, 다시 누르거나 저장하면 가려진다. */
$(function() {
    function show(btn, on) {
        var label = btn.getAttribute("aria-label").replace(/(보기|가리기)$/, on ? "가리기" : "보기");
        $(btn).attr({"aria-pressed": on, "aria-label": label}).siblings("input").attr("type", on ? "text" : "password");
    }

    $(document).on("click", ".btn_eye", function() {
        show(this, this.getAttribute("aria-pressed") !== "true");
    }).on("submit", "form", function() {
        $(this).find(".btn_eye").each(function() {
            show(this, false);
        });
    });
});

/** data-when="칸 다른칸=값,값": 모두 체크했거나 그 값을 골랐으면 null, 아니면 맞지 않는 첫 칸을 돌려준다. */
function when_unmet(el) {
    var rules = el.getAttribute("data-when").split(" ");

    for (var i = 0; i < rules.length; i++) {
        var rule = rules[i].split("="), field = document.getElementById(rule[0]);
        if (!(rule[1] ? $.inArray(field.value, rule[1].split(",")) > -1 : field.checked)) return field;
    }
    return null;
}

/** data-when 에 적은 칸을 고르거나 체크했을 때만 보인다. 감춘 칸의 값도 함께 저장되므로 지워지지 않는다. */
$(function() {
    var $when = $("[data-when]");

    function show_when() {
        $when.each(function() {
            this.hidden = !!when_unmet(this);
        });
    }

    if ($when.length) {
        $(document).on("change", "select, input", show_when);
        show_when();
    }
});

/** 환경설정: 설정 이름 찾기, 바뀐 항목 보이기 */
$(function() {
    var $find = $(".cf_find"),
        $msg = $(".btn_save_msg");

    // 이름을 입력하면 그 설정으로 옮긴다. Enter 를 누르면 다음 것으로 간다.
    if ($find.length) {
        var at = -1, word = "";

        var find = function(next) {
            var text = $.trim($find.val()).toLowerCase().replace(/\s/g, "");

            $("th.is_found").removeClass("is_found");
            if (!text) {
                word = "";
                return;
            }

            var match = function() {
                return $(this).text().toLowerCase().replace(/\s/g, "").indexOf(text) > -1;
            };
            var $th = $(".tbl_frm01 th:visible").filter(match);

            // 감춰 둔 칸이면 그 칸을 보이게 하는 설정으로 옮긴다.
            if (!$th.length) {
                var row = $("tr[data-when] th").filter(match).closest("tr")[0], field = row && when_unmet(row);
                if (field) $th = $(field).closest("tr").children("th").first();
            }
            if (!$th.length) return;

            at = (next && text === word) ? (at + 1) % $th.length : 0;
            word = text;
            $th.addClass("is_found");
            window.scrollTo(0, $th.eq(at).offset().top - $("#hd_top").outerHeight() - $(".anchor").outerHeight() - 16);
        };

        $find.on("input", function() {
            find(false);
        }).on("keydown", function(e) {
            if (e.key !== "Enter" || e.originalEvent.isComposing) return;
            e.preventDefault();
            find(true);
        });
    }

    if ($msg.length) {
        var form = $msg.closest("form")[0],
            $undo = $(".btn_save_undo");

        var changed = function() {
            var names = [];

            $(form).find("input[name], select[name], textarea[name]").not("[type=hidden], [type=submit], [type=button]").each(function() {
                var diff = false;

                if (this.type === "checkbox" || this.type === "radio") {
                    diff = this.checked !== this.defaultChecked;
                } else if (this.tagName === "SELECT") {
                    var first = $(this).find("option").filter(function() {
                        return this.defaultSelected;
                    }).last()[0];
                    diff = this.selectedIndex !== (first ? first.index : 0);
                } else {
                    diff = this.value !== this.defaultValue;
                }
                if (!diff) return;

                var $th = $(this).closest("td").prevAll("th").first().clone();
                $th.find(".sound_only").remove();
                var name = $.trim($th.text()) || this.name;
                if ($.inArray(name, names) < 0) names.push(name);
            });

            $undo.prop("hidden", !names.length);
            $msg.text(names.length ? "바뀐 항목 " + names.length + "개: " + names.slice(0, 3).join(", ") + (names.length > 3 ? " 외" : "") : "");
        };

        $(form).on("input change", changed);
        $undo.on("click", function() {
            form.reset();
            $(form).find("select, input[type=radio]:checked, input[type=checkbox]").trigger("change");
            changed();
        });
        changed();
    }
});
