(function () {
    'use strict';
    document.addEventListener('click', function (event) {
        var button = event.target.closest('.cns-club-print');
        if (!button) { return; }
        var root = button.closest('.cns-club-result');
        if (!root || !root.dataset.printCss) { return; }
        var frame = document.createElement('iframe');
        frame.title = 'Club observing plan print preview';
        frame.style.cssText = 'position:fixed;width:0;height:0;border:0;left:-10000px;';
        document.body.appendChild(frame);
        var doc = frame.contentDocument;
        doc.open(); doc.write('<!doctype html><html lang="en"><head><meta charset="utf-8"><title>Club Observing Plan</title></head><body></body></html>'); doc.close();
        var mode = button.dataset.mode === 'checklist' ? 'checklist' : 'full';
        doc.body.className = 'print-' + mode + '-mode';
        var pageStyle = doc.createElement('style'); pageStyle.textContent = '@page { size: landscape; margin: 0.45in; }'; doc.head.appendChild(pageStyle);
        var copy = root.cloneNode(true);
        copy.querySelectorAll('.results-actions').forEach(function (item) { item.remove(); });
        doc.body.appendChild(copy);
        var sheet = doc.createElement('link'); sheet.rel = 'stylesheet'; sheet.href = root.dataset.printCss;
        sheet.onload = function () {
            frame.contentWindow.addEventListener('afterprint', function () { frame.remove(); }, { once: true });
            frame.contentWindow.focus(); frame.contentWindow.print();
        };
        sheet.onerror = function () { frame.remove(); window.alert('The print stylesheet could not load. Please reload this page and try again.'); };
        doc.head.appendChild(sheet);
    });
}());
