/* Copy a podcast feed address from its card.
 *
 * The button names its address with data-copy-feed="#id". When the Clipboard
 * API is unavailable or denied, the address is selected instead so the visitor
 * can press Ctrl/Cmd+C.
 */
(function () {
  function selectAddress(el) {
    var range = document.createRange();
    range.selectNodeContents(el);
    var selection = window.getSelection();
    selection.removeAllRanges();
    selection.addRange(range);
  }

  document.querySelectorAll('[data-copy-feed]').forEach(function (btn) {
    var url = document.querySelector(btn.getAttribute('data-copy-feed'));
    if (!url) return;
    var label = btn.innerHTML;
    btn.addEventListener('click', function () {
      var copied = false;
      var done = function () {
        btn.textContent = copied ? 'Copied' : 'Press Ctrl+C';
        setTimeout(function () { btn.innerHTML = label; }, 2200);
      };
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(url.textContent.trim()).then(function () {
          copied = true;
          done();
        }, function () {
          selectAddress(url);
          done();
        });
      } else {
        selectAddress(url);
        done();
      }
    });
  });
})();
