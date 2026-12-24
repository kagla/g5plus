$.fn.listType = function(type)
{
    if(this.find("li.sct_li").length < 1)
        return;

    // class 있다면 저장
    var cl = this.attr("class");
    if(cl && !this.data("class")) {
        this.data("class", cl);
    }

    // 버튼의 class on class 제거
    $("button.sct_lst_view").removeClass("sct_lst_on").find("span").removeClass("sct_lst_on").find("b").remove();

    if(type == "gallery") {
        this.removeClass("sct sct_40");
        if(this.data("class")) {
            this.attr("class", this.data("class"));
        }

        $("button.sct_lst_gallery").addClass("sct_lst_on").find("span").addClass("sct_lst_on").html("<b class=\"sound_only\"> 선택됨</b>");
    } else {
        if(this.data("class")) {
            this.removeAttr("class");
        }
        this.addClass("sct sct_40");

		$("button.sct_lst_list").addClass("sct_lst_on").find("span").addClass("sct_lst_on").html("<b class=\"sound_only\"> 선택됨</b>");
    }

    set_cookie("ck_itemlist"+itemlist_ca_id+"_type", type, 1, g5_cookie_domain);
}

$(function() {
    // 리스트 타입 쿠키가 있을 경우 바로 적용
    if(itemlist_type = get_cookie("ck_itemlist"+itemlist_ca_id+"_type")) {
        $("ul.sct").listType(itemlist_type);
    }

    $("button.sct_lst_view").on("click", function() {
        if($(this).hasClass("sct_lst_gallery")) {
            $("ul.sct").listType("gallery");
        } else {
            $("ul.sct").listType("list");
        }
    });
});