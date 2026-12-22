/* The formatting buttons over the forum's text box: each wraps what is selected in its tag. Without this file the box still works. */
(function () {
    'use strict';
    function show() { document.querySelectorAll('.fm-tools').forEach(function (t) { t.hidden = false; }); }
    document.addEventListener('mcc:swap', show);
    show();
    document.addEventListener('click', function (e) {
        var b = e.target.closest && e.target.closest('.fm-tools [data-tag]');
        if (!b) { return; }
        var box = b.closest('form').querySelector('textarea'), tag = b.getAttribute('data-tag');
        var from = box.selectionStart, to = box.selectionEnd, words = box.value.slice(from, to), open = '[' + tag + ']';
        if (tag === 'url') {                      // [url=address]words[/url]: whichever of the two is selected, leave the other to type
            var isAddress = /^https?:\/\//.test(words);
            open = '[url=' + (isAddress ? words : 'https://') + ']';
            words = isAddress ? '' : words;
        }
        box.setRangeText(open + words + '[/' + tag + ']', from, to, 'end');
        var at = tag === 'url' && open === '[url=https://]' ? from + open.length - 1 : from + open.length + words.length;
        box.focus();
        box.setSelectionRange(at, at);
    });
    // coming from a Quote link: put the cursor after the quote
    var reply = document.getElementById('fp_text');
    if (reply && /act=quote/.test(location.search)) { reply.focus(); reply.setSelectionRange(reply.value.length, reply.value.length); }
})();
