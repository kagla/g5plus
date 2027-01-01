// ================================================================
//                              Movie
// ================================================================
var button = [
    { alt : '', img : 'play.gif', cmd : doPlay },
    { alt : '', img : 'submit.gif', cmd : doSubmit },
    { alt : '', img : 'cancel.gif', cmd : popupClose }
],
    oEditor = null,
    iframeSource = null,
    defaultMovieWidth = 640,
    defaultMovieHeight = 360;

function init(dialog) {
    var dlg = new Dialog(this);
    oEditor = this;
    oEditor.dialog = dialog;
    dlg.showButton(button);
    dlg.setDialogHeight();
}

function getSource() {
    return oEditor.trimSpace(document.getElementById("fm_source").value);
}

// 입력한 주소나 IFRAME 소스로 미리보기를 만든다. 넣을 수 없는 값이면 false
function doPlay() {
    var source = getSource(),
        showWrapper = document.getElementById('fm_player');

    iframeSource = null;
    showWrapper.innerHTML = '';
    if (source === '') {
        return false;
    }

    if (source.toLowerCase().indexOf('<iframe') !== -1) {
        showWrapper.innerHTML = source;
        iframeSource = source;
    } else if (/^https?:\/\//i.test(source)) {
        iframeSource = createIframeElement(defaultMovieWidth, defaultMovieHeight, source);
        if (iframeSource) {
            showWrapper.appendChild(iframeSource);
        }
    }

    if (!iframeSource) {
        alert('넣을 수 없는 동영상입니다. 유튜브, 비메오, 네이버TV, 카카오TV 등의 동영상 주소나 IFRAME 소스 코드를 입력해 주십시오.');
        return false;
    }
    return true;
}

function createIframeElement(width, height, src) {
    var iframe = document.createElement('iframe'), uri, query, id, movie = null;

    uri = new oEditor.URI(src);
    if (uri.path && uri.path.charAt(0) !== '/') {
        uri.path = '/' + uri.path;
    }

    switch (uri.authority) {
        case 'youtu.be' :
        case 'youtube.com':
        case 'www.youtube.com':
            if (uri.path === '/watch' && uri.query) {
                query = uri.query.split('=');
                if (query[0] === 'v') {
                    movie = '/' + query[1];
                }
            }
            if (!movie && uri.path) {
                movie = uri.path;
                if (uri.query) {
                    movie += '?' + uri.query;
                }
            }
            if (movie) {
                movie = 'https://www.youtube.com/embed' + movie;
            }
            break;
        case 'vimeo.com' :
            if (uri.path) {
                movie = 'https://player.vimeo.com/video' + uri.path;
            }
            break;
        case 'afree.ca' :
            if (uri.path) {
                movie = 'http://play.afreecatv.com' + uri.path + '/embed';
            }
            break;
        case 'tv.naver.com' :
            if (uri.path) {
                id = uri.path.substring(uri.path.lastIndexOf('/'));
                movie = 'https://tv.naver.com/embed' + id + '?autoPlay=true';
            }
            break;
        case 'tv.kakao.com' :
            if (uri.path) {
                id = uri.path.substring(uri.path.lastIndexOf('/'));
                movie = 'https://tv.kakao.com/embed/player/cliplink' + id;
            }
            break;
        default :
            movie = null;
    }
    if (!movie) {
        return null;
    }

    iframe.setAttribute('width', width);
    iframe.setAttribute('height', height);
    iframe.setAttribute('frameborder', "0");
    iframe.setAttribute('allowfullscreen', "true");
    iframe.setAttribute('src', movie);
    return iframe;
}

function popupClose() {
    document.getElementById('fm_player').innerHTML = '';
    oEditor.popupWinCancel();
}

function doSubmit()
{
    var source = getSource();
    if (source === '') {
        popupClose();
        return;
    }
    if (!doPlay()) {
        return;
    }

    oEditor.insertHtmlPopup(iframeSource);

    document.getElementById('fm_player').innerHTML = '';
    oEditor.popupWinClose();
}

