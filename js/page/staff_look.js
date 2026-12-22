/* Staff, the look of the game: typing in "your own" chooses it. The preview itself is drawn by the server, which also does the checking. */
document.addEventListener('input', function (e) {
    var pick = { own: 'input[name="accent"][value="own"]', letters: 'input[name="mark"][value="letters"]' }[e.target.name];
    var radio = pick && e.target.form && e.target.form.querySelector(pick);
    if (radio) { radio.checked = true; }
});
