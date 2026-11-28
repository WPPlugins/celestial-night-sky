(function () {
    'use strict';
    function sync(select) {
        var form = select.closest('form');
        if (!form) { return; }
        form.querySelectorAll('[data-club-field]').forEach(function (field) {
            field.hidden = select.value !== 'event';
        });
    }
    document.querySelectorAll('.csp-planner select[name="csp[plan_type]"]').forEach(sync);
    document.addEventListener('change', function (event) {
        if (event.target.matches('.csp-planner select[name="csp[plan_type]"]')) { sync(event.target); }
    });
}());
