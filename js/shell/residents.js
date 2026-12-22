/* LMCodes: the "(resident)" after a name is part of the name, so it is there without this script. With it, the mark is
   set smaller and quieter, beside the name. Names in boxes for typing, titles and scripts are left alone. */
(function () {
    'use strict';
    var MARK = /\((residents?)\)/;
    function set(root) {
        if (!root || !root.ownerDocument) { return; }
        var walk = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, null), found = [], n;
        while ((n = walk.nextNode())) {
            if (MARK.test(n.nodeValue) && !n.parentNode.closest('script,style,textarea,option,title,svg,res-mark')) { found.push(n); }
        }
        found.forEach(function (t) {
            var m;
            while ((m = MARK.exec(t.nodeValue))) {
                var rest = t.splitText(m.index), b = document.createElement('res-mark');
                t = rest.splitText(m[0].length);
                b.title = 'Played by the computer';
                b.textContent = m[1];
                rest.parentNode.replaceChild(b, rest);
            }
        });
    }
    set(document.body);
    document.addEventListener('mcc:swap', function (e) { set(e.detail && e.detail.root || document.body); });
    // lines that arrive by themselves: the Wire, chat, a clock on the market
    new MutationObserver(function (list) {
        list.forEach(function (m) { m.addedNodes.forEach(function (a) { if (a.nodeType === 1 && a.localName !== 'res-mark' && MARK.test(a.textContent)) { set(a); } }); });
    }).observe(document.body, { childList: true, subtree: true });
})();
