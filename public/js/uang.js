// Isian uang (data-uang): boleh mengetik koma atau titik sebagai desimal.
// Nilai di kolom dinormalkan ke titik (mis. "1.500,5" -> "1500.5") sebelum dibaca Alpine/form.
document.addEventListener('input', function (e) {
    var el = e.target;
    if (!el.matches || !el.matches('input[data-uang]')) return;

    var awal = el.value;
    var t = awal.replace(/[^\d.,]/g, '');
    if (t.indexOf(',') !== -1) {
        t = t.replace(/\./g, '').replace(',', '.').replace(/,/g, '');
    } else if ((t.match(/\./g) || []).length > 1) {
        t = t.replace(/\./g, '');
    }
    // hanya satu pemisah desimal
    var i = t.indexOf('.');
    if (i !== -1) t = t.slice(0, i + 1) + t.slice(i + 1).replace(/\./g, '');

    if (t !== awal) el.value = t;
}, true);
