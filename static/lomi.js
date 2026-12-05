/*
 * Lomi House – the small scripts behind the pop-up order pads.
 * Every form is still checked again by PHP (lib/rules.php); nothing here is trusted by the server.
 */
(function () {
    'use strict';

    var KEEP = ['token', 'do'];   // hidden fields that must never be cleared

    // ------------------------------------------------------------------
    // 1. Open a pop-up and fill it with the values in data-fill
    // ------------------------------------------------------------------
    function fields(form) {
        return Array.prototype.filter.call(form.elements, function (el) {
            return el.name && KEEP.indexOf(el.name) === -1 && el.tagName !== 'BUTTON';
        });
    }

    function onlyForNew(pad, isNew) {
        // The "first address" part of the customer pad is only used when adding a customer.
        pad.querySelectorAll('[data-only-new]').forEach(function (group) {
            group.hidden = !isNew;
            group.querySelectorAll('input, select').forEach(function (el) { el.disabled = !isNew; });
        });
    }

    function openPad(pad, button) {
        var form = pad.querySelector('form');
        var fill = {};
        try { fill = JSON.parse(button.getAttribute('data-fill') || '{}'); } catch (error) { fill = {}; }

        fields(form).forEach(function (el) {
            var value = fill[el.name];
            el.value = value === undefined || value === null ? '' : value;
        });
        form.querySelectorAll('.oops').forEach(function (p) { p.textContent = ''; });
        form.querySelectorAll('.has-oops').forEach(function (div) { div.classList.remove('has-oops'); });
        pad.querySelector('.pad-title').textContent = button.getAttribute('data-title');
        onlyForNew(pad, !fill.id);
        followCustomer(form);
        showMenuPrice(form);
        pad.showModal();
        var first = fields(form).filter(function (el) { return el.type !== 'hidden' && !el.disabled; })[0];
        if (first) { first.focus(); }
    }

    document.addEventListener('click', function (event) {
        var opener = event.target.closest('[data-pad]');
        if (opener) {
            var pad = document.getElementById(opener.getAttribute('data-pad'));
            if (pad) { openPad(pad, opener); }
            return;
        }
        var closer = event.target.closest('[data-close]');
        if (closer) {
            closer.closest('dialog').close();
        }
    });

    // A pop-up that came back with messages from PHP opens again by itself.
    document.querySelectorAll('dialog[data-autoopen]').forEach(function (pad) {
        var form = pad.querySelector('form');
        onlyForNew(pad, !form.elements.id.value);
        followCustomer(form, true);
        showMenuPrice(form);
        pad.showModal();
        var wrong = pad.querySelector('.has-oops input, .has-oops select');
        if (wrong) { wrong.focus(); }
    });

    // ------------------------------------------------------------------
    // 2. "Are you sure?" before every Delete button
    // ------------------------------------------------------------------
    var confirmPad = document.getElementById('pad-confirm');
    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!form.hasAttribute('data-confirm') || !confirmPad) { return; }
        event.preventDefault();
        confirmPad.querySelector('.confirm-text').textContent = form.getAttribute('data-confirm');
        confirmPad.returnValue = '';
        confirmPad.onclose = function () {
            if (confirmPad.returnValue === 'yes') { form.submit(); }
        };
        confirmPad.showModal();
    });

    // ------------------------------------------------------------------
    // 3. The address list only shows the chosen customer's addresses
    // ------------------------------------------------------------------
    function followCustomer(form, keepChoice) {
        var customer = form.elements.customer;
        var address = form.elements.address;
        if (!customer || !address || customer.tagName !== 'SELECT') { return; }
        var mine = [];
        Array.prototype.forEach.call(address.options, function (option) {
            if (!option.value) { return; }
            var show = option.getAttribute('data-customer') === customer.value;
            option.hidden = !show;
            option.disabled = !show;
            if (show) { mine.push(option.value); }
        });
        if (mine.indexOf(address.value) === -1) {
            address.value = keepChoice ? address.value : (mine.length === 1 ? mine[0] : '');
        }
    }

    document.addEventListener('change', function (event) {
        if (event.target.name === 'customer' && event.target.tagName === 'SELECT') {
            followCustomer(event.target.form);
        }
        if (event.target.name === 'dish') {
            showMenuPrice(event.target.form);
        }
    });

    // ------------------------------------------------------------------
    // 4. Show the menu price of the chosen dish in the empty price box
    // ------------------------------------------------------------------
    function showMenuPrice(form) {
        var dish = form.elements.dish;
        var price = form.elements.price;
        if (!dish || !price || dish.tagName !== 'SELECT') { return; }
        var chosen = dish.options[dish.selectedIndex];
        var menuPrice = chosen && chosen.getAttribute('data-price');
        price.placeholder = menuPrice ? 'Menu price ₱' + Number(menuPrice).toFixed(2) : 'Menu price';
    }

    // ------------------------------------------------------------------
    // 5. Search boxes filter tickets, cards and ledger rows as you type
    // ------------------------------------------------------------------
    document.querySelectorAll('[data-search-in]').forEach(function (box) {
        var selector = box.getAttribute('data-search-in');
        var area = document.querySelector(selector);
        var empty = document.querySelector('[data-empty-for="' + selector + '"]');
        if (!area) { return; }
        box.addEventListener('input', function () {
            var words = box.value.toLowerCase().trim().split(/\s+/).filter(Boolean);
            var shown = 0;
            area.querySelectorAll('[data-search]').forEach(function (item) {
                var text = item.getAttribute('data-search');
                var match = words.every(function (word) { return text.indexOf(word) !== -1; });
                item.hidden = !match;
                if (match) { shown++; }
            });
            if (empty) { empty.hidden = shown > 0; }
        });
    });

    // ------------------------------------------------------------------
    // 6. Show password
    // ------------------------------------------------------------------
    document.querySelectorAll('[data-peek]').forEach(function (box) {
        box.addEventListener('change', function () {
            document.querySelectorAll(box.getAttribute('data-peek')).forEach(function (input) {
                input.type = box.checked ? 'text' : 'password';
            });
        });
    });
}());
