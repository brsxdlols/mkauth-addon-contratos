(function () {
    'use strict';
    function startLookup() {
        const form = document.getElementById('contractLookupForm');
        if (!form || form.dataset.autoSubmit !== '1') return;
        const input = document.getElementById('cpf_cnpj');
        if (!input || !input.value || !form.checkValidity()) return;
        form.dataset.autoSubmit = '0';
        // The same POST form and CSRF token are used for manual and automatic lookup.
        if (typeof form.requestSubmit === 'function') form.requestSubmit();
        else form.submit();
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', startLookup, {once:true});
    else startLookup();
}());
