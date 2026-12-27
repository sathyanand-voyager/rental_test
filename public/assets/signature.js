(function () {
  var p = document.getElementById('print');
  if (p) p.addEventListener('click', function () { window.print(); });
  Array.prototype.forEach.call(document.querySelectorAll('canvas.sign-pad'), function (c) {
    var id = c.getAttribute('data-target'), x = c.getContext('2d'), down = false, used = false, out = document.getElementById(id);
    x.lineWidth = 2; x.lineCap = 'round'; x.strokeStyle = '#111827';
    function at(e) { var r = c.getBoundingClientRect(); return [(e.clientX - r.left) * c.width / r.width, (e.clientY - r.top) * c.height / r.height]; }
    c.addEventListener('pointerdown', function (e) { down = true; var a = at(e); x.beginPath(); x.moveTo(a[0], a[1]); c.setPointerCapture(e.pointerId); });
    c.addEventListener('pointermove', function (e) { if (!down) return; var a = at(e); x.lineTo(a[0], a[1]); x.stroke(); used = true; });
    c.addEventListener('pointerup', function () { down = false; if (used) out.value = c.toDataURL('image/png'); });
    document.querySelector('[data-clear="' + id + '"]').addEventListener('click', function () { x.clearRect(0, 0, c.width, c.height); used = false; out.value = ''; });
  });
})();
