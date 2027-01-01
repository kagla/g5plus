// ================================================================
//                       CHEditor 5
// ----------------------------------------------------------------
// Homepage: http://www.chcode.com
// Copyright (c) 1997-2014 CHSOFT
// ================================================================
var oEditor = null;
var button = [ { alt : "", img : 'submit.gif', cmd : doSubmit },
               { alt : "", img : 'cancel.gif', cmd : popupClose } ];
var newImage = null;

function getFilename (file) {
    while (file.indexOf("/") != -1) {
        file = file.slice(file.indexOf("/") + 1);
    }
    return file;
}

function popupClose()
{
    oEditor.popupWinCancel();
}

function chkImgFormat (url)
{
    var imageName = getFilename(url);
    var allowSubmit = false;
    var extArray = [".gif", ".jpg", ".jpeg", ".png", ".webp"];

    extArray.join(" ");
    if (imageName === "") {
        return false;
    }

    var ext = imageName.slice(imageName.lastIndexOf(".")).toLowerCase();
    var i;
    
    for (i = 0; i < extArray.length; i++) {
        if (extArray[i] == ext) {
            allowSubmit = true;
            break;
        }
    }

    if (!allowSubmit) {
        alert("사진은 GIF, JPG, PNG, WEBP 형식만 넣을 수 있습니다.");
        return false;
    }

    return imageName;
}

function doPreview () {
    var imgurl = document.getElementById('fm_imageUrl').value;
    var preview = document.getElementById('imagePreview');
    var img;

    newImage = null;
    preview.innerHTML = '';
    outputImageSize(0, 0);
    if (!chkImgFormat(imgurl)) {
        return;
    }

    img = new Image();
    img.style.maxWidth = '100%';
    img.style.maxHeight = '100%';
    img.onload = function () {
        // 미리보기를 기다리는 동안 다른 주소로 바꿨으면 무시한다
        if (img.parentNode !== preview) {
            return;
        }
        outputImageSize(img.naturalWidth, img.naturalHeight);
        newImage = new Image();
        newImage.style.width = img.naturalWidth + 'px';
        newImage.style.height = img.naturalHeight + 'px';
        newImage.setAttribute('src', img.src);
        newImage.setAttribute('alt', getFilename(img.src));
    };
    img.onerror = function () {
        if (img.parentNode === preview) {
            preview.innerHTML = '';
            alert('사진을 불러올 수 없습니다. 주소를 확인해 주십시오.');
        }
    };
    preview.appendChild(img);
    img.src = imgurl;
}

function doSubmit ()
{
    if (newImage == null) {
         alert("미리 보기 버튼을 클릭하여 이미지를 확인해 주십시오.");
         return;
    }

    var fm_align = document.getElementById('fm_align').alignment;
    var align = 'center';
    var i;

    for (i=0; i<fm_align.length; i++) {
        if (fm_align[i].checked) {
            align = fm_align[i].value;
            break;
        }
    }

    newImage.setAttribute("align", align);
    var p = document.createElement("p");
    p.setAttribute('align', align);
    p.appendChild(newImage);
    oEditor.insertHtmlPopup(p);
    oEditor.popupWinClose();
}

function outputImageSize (w, h) {
    var txt = document.createTextNode(w + ' X ' + h);
    document.getElementById('imageSize').innerHTML = '';
    document.getElementById('imageSize').appendChild(txt);
}

function showPreviewButton() {
    var img = new Image();
    img.src = oEditor.config.iconPath + 'button/preview.gif';
    img.style.verticalAlign = 'middle';
    img.className = 'button';
    img.alt = "";
    img.onclick = doPreview;
    document.getElementById("inputOutline").appendChild(img);
}

function init(dialog) {
    oEditor = this;
    oEditor.dialog = dialog;

    var dlg = new Dialog(oEditor);
    dlg.showButton(button);

    showPreviewButton();
    dlg.setDialogHeight();
}