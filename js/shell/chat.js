/* LMCodes: "new" beside People in the menu, and Chat, when one of the player's rooms has something unread. It listens for the
   answer js/notify.js already fetches, so it adds no requests; the last answer is kept for the tab so the mark is there on the next page. */
(function () {
    'use strict';
    var KEY = 'mcc-chat-new', open = document.querySelector('[data-chat]');
    function mark(rooms) {
        var here = open && open.getAttribute('data-room');
        var any = Object.keys(rooms).some(function (r) { return rooms[r] && r !== here; });
        document.querySelectorAll('.side [href="chat.php"], .side [href$=people], .places [href="chat.php"]').forEach(function (a) {
            var b = a.querySelector('.nav-badge');
            if (any && !b) { b = document.createElement('em'); b.className = 'nav-badge'; b.textContent = 'new'; a.appendChild(b); }
            if (!any && b && b.textContent === 'new') { b.remove(); }
        });
        document.querySelectorAll('.chat-tabs [data-room]').forEach(function (t) {
            var r = t.getAttribute('data-room');
            t.querySelector('.chat-new').hidden = !(rooms[r] && r !== here);
        });
    }
    document.addEventListener('mcc:live', function (e) {
        var rooms = e.detail && e.detail.chat;
        if (!rooms) { return; }
        mark(rooms);
        try { sessionStorage.setItem(KEY, JSON.stringify(rooms)); } catch (x) { /* private window */ }
    });
    try {
        if (open) { sessionStorage.removeItem(KEY); }           // the page itself knows better
        else { mark(JSON.parse(sessionStorage.getItem(KEY))); }
    } catch (x) { /* nothing kept */ }
})();
