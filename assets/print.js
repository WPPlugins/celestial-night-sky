(function () {
    'use strict';
    function clearPrintMode() {
        document.body.classList.remove('cns-print-mode');
        document.querySelectorAll('.cns-print-target').forEach(function (item) { item.classList.remove('cns-print-target'); });
    }
    document.addEventListener('click', function (event) {
        var button = event.target.closest('.cns-print-plan');
        if (!button) { return; }
        var result = button.closest('.csp-planner__result');
        if (!result) { return; }
        clearPrintMode();
        result.classList.add('cns-print-target');
        document.body.classList.add('cns-print-mode');
        window.print();
    });
    window.addEventListener('afterprint', clearPrintMode);
}());
