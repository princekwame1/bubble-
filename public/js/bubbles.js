/* Bubble Blast — a small burst of bubbles from any [data-blast] button. No dependencies. */
(function () {
  var layer = document.querySelector('.bubble-layer');
  if (!layer) { layer = document.createElement('div'); layer.className = 'bubble-layer'; document.body.appendChild(layer); }
  if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

  function spawn(x, bottom, size, dur) {
    var b = document.createElement('span');
    b.className = 'bubble';
    b.style.width = b.style.height = size + 'px';
    b.style.left = x + 'px';
    b.style.bottom = bottom + 'px';
    b.style.animationDuration = dur + 's, ' + (2 + Math.random() * 2) + 's';
    layer.appendChild(b);
    setTimeout(function () { b.remove(); }, dur * 1000);
  }

  window.bubbleBlast = function (el, n) {
    var r = el.getBoundingClientRect();
    for (var i = 0; i < (n || 12); i++) {
      setTimeout(function () {
        spawn(r.left + r.width / 2 - 20 + Math.random() * 40, window.innerHeight - r.top - 10, 14 + Math.random() * 36, 3 + Math.random() * 3);
      }, i * 60);
    }
  };

  document.addEventListener('click', function (e) {
    var t = e.target.closest('[data-blast]');
    if (t) window.bubbleBlast(t, 12);
  });
})();
