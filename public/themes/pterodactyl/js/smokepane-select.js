/* Replaces every native dropdown popup with a themed list. The <select> stays in place, so forms and React keep working. */
(function () {
    if (window.__spSelect) return;
    window.__spSelect = true;

    var pop = null, owner = null, active = -1, typed = '', typedAt = 0, startY = 0;
    var css =
        '.sp-dd{position:fixed;right:auto;bottom:auto;z-index:2147483000;overflow-y:auto;overscroll-behavior:contain;padding:4px;margin:0;box-sizing:border-box;' +
        'background:rgb(var(--sp-surface,17 17 19));color:rgb(var(--sp-text,250 250 250));border:1px solid rgb(255 255 255/.14);' +
        'border-radius:calc(10px * var(--sp-radius,1));box-shadow:0 12px 32px -8px rgb(0 0 0/.7);font-size:14px;line-height:1.4;scrollbar-width:thin}' +
        '.sp-dd-group{padding:8px 10px 4px;font-size:12px;color:rgb(var(--sp-mute,161 161 170))}' +
        '.sp-dd-item{display:flex;justify-content:space-between;gap:12px;align-items:center;min-height:36px;padding:6px 10px;border-radius:calc(7px * var(--sp-radius,1));cursor:pointer}' +
        '.sp-dd-item[data-active]{background:rgb(255 255 255/.09)}' +
        '.sp-dd-item[aria-selected=true]{font-weight:600}' +
        '.sp-dd-item[aria-selected=true]::after{content:"";flex:none;width:5px;height:9px;margin-right:4px;border:solid currentColor;border-width:0 2px 2px 0;transform:rotate(45deg)}' +
        '.sp-dd-item[aria-disabled=true]{opacity:.45;cursor:default}';
    var style = document.createElement('style');
    style.textContent = css;
    document.head.appendChild(style);

    function usable(el) {
        return el && el.tagName === 'SELECT' && !el.disabled && !el.classList.contains('select2-hidden-accessible');
    }

    function close() {
        if (!pop) return;
        pop.remove();
        owner.removeAttribute('aria-expanded');
        pop = owner = null;
    }

    function items() {
        return pop.querySelectorAll('.sp-dd-item');
    }

    function highlight(i) {
        var list = items();
        if (!list[i]) return;
        if (list[active]) list[active].removeAttribute('data-active');
        active = i;
        list[i].setAttribute('data-active', '');
        list[i].scrollIntoView({ block: 'nearest' });
    }

    function move(step, from) {
        for (var i = from + step; i >= 0 && i < owner.options.length; i += step) {
            if (!items()[i].hasAttribute('aria-disabled')) return highlight(i);
        }
    }

    function choose(i) {
        var el = owner, option = el.options[i];
        if (!option || items()[i].hasAttribute('aria-disabled')) return;
        if (el.multiple) {
            option.selected = !option.selected;
            items()[i].setAttribute('aria-selected', option.selected);
        } else {
            var changed = el.selectedIndex !== i;
            close();
            el.focus();
            if (!changed) return;
            // The native setter keeps React's value tracking in step.
            Object.getOwnPropertyDescriptor(HTMLSelectElement.prototype, 'value').set.call(el, option.value);
            el.selectedIndex = i;
        }
        el.dispatchEvent(new Event('input', { bubbles: true }));
        el.dispatchEvent(new Event('change', { bubbles: true }));
    }

    function place() {
        var r = owner.getBoundingClientRect();
        pop.style.left = pop.style.top = '0px';
        pop.style.maxHeight = '';
        pop.style.minWidth = r.width + 'px';
        pop.style.maxWidth = window.innerWidth - 16 + 'px';
        // A transformed modal moves the origin of fixed elements.
        var origin = pop.getBoundingClientRect();
        var below = window.innerHeight - r.bottom - 12, above = r.top - 12;
        var up = below < Math.min(pop.scrollHeight, 220) && above > below;
        var max = Math.min(320, up ? above : below);
        pop.style.maxHeight = max + 'px';
        var height = Math.min(max, pop.offsetHeight);
        var left = Math.max(8, Math.min(r.left, window.innerWidth - pop.offsetWidth - 8));
        pop.style.left = left - origin.left + 'px';
        pop.style.top = (up ? r.top - height - 4 : r.bottom + 4) - origin.top + 'px';
    }

    function open(el) {
        close();
        owner = el;
        active = -1;
        pop = document.createElement('div');
        pop.className = 'sp-dd';
        pop.setAttribute('role', 'listbox');
        var group = null;
        Array.prototype.forEach.call(el.options, function (option, i) {
            var parent = option.parentNode.tagName === 'OPTGROUP' ? option.parentNode : null;
            if (parent && parent !== group) {
                var head = document.createElement('div');
                head.className = 'sp-dd-group';
                head.textContent = parent.label;
                pop.appendChild(head);
            }
            group = parent;
            var item = document.createElement('div');
            item.className = 'sp-dd-item';
            item.setAttribute('role', 'option');
            item.setAttribute('aria-selected', option.selected);
            if (option.disabled || (parent && parent.disabled)) item.setAttribute('aria-disabled', 'true');
            item.hidden = option.hidden;
            if (option.hidden) item.style.display = 'none';
            item.textContent = option.textContent;
            item.addEventListener('mousemove', function () { if (active !== i) highlight(i); });
            item.addEventListener('click', function (e) { e.preventDefault(); e.stopPropagation(); choose(i); });
            pop.appendChild(item);
        });
        // Keep focus on the select, and keep modals from treating the list as an outside click.
        ['mousedown', 'pointerdown', 'touchstart', 'click'].forEach(function (type) {
            pop.addEventListener(type, function (e) { e.stopPropagation(); if (type === 'mousedown') e.preventDefault(); });
        });
        (el.closest('dialog,[role=dialog]') || document.body).appendChild(pop);
        // The top layer keeps the list from being clipped by the modal it sits in.
        if (pop.showPopover) {
            pop.setAttribute('popover', 'manual');
            pop.showPopover();
        }
        el.setAttribute('aria-expanded', 'true');
        el.focus();
        place();
        highlight(Math.max(0, el.selectedIndex));
    }

    function toggle(el) {
        if (owner === el) close();
        else open(el);
    }

    document.addEventListener('mousedown', function (e) {
        if (usable(e.target)) {
            if (e.button !== 0) return;
            e.preventDefault();
            toggle(e.target);
        } else if (pop && !pop.contains(e.target)) close();
    }, true);
    document.addEventListener('touchstart', function (e) {
        startY = e.touches[0].clientY;
        if (pop && !pop.contains(e.target) && e.target !== owner) close();
    }, { capture: true, passive: true });
    document.addEventListener('touchend', function (e) {
        if (!usable(e.target) || Math.abs(e.changedTouches[0].clientY - startY) > 8) return;
        e.preventDefault();
        toggle(e.target);
    }, { capture: true, passive: false });
    document.addEventListener('keydown', function (e) {
        var el = e.target;
        if (!pop) {
            if (usable(el) && ['Enter', ' ', 'ArrowDown', 'ArrowUp'].indexOf(e.key) > -1) {
                e.preventDefault();
                open(el);
            }
            return;
        }
        if (e.key === 'Tab') return close();
        if (e.key === 'Escape') close();
        else if (e.key === 'ArrowDown') move(1, active);
        else if (e.key === 'ArrowUp') move(-1, active);
        else if (e.key === 'Home') move(1, -1);
        else if (e.key === 'End') move(-1, owner.options.length);
        else if (e.key === 'Enter' || e.key === ' ') choose(active);
        else if (e.key.length === 1) {
            typed = (Date.now() - typedAt > 700 ? '' : typed) + e.key.toLowerCase();
            typedAt = Date.now();
            for (var i = 0; i < owner.options.length; i++) {
                if (owner.options[i].textContent.trim().toLowerCase().indexOf(typed) === 0) {
                    highlight(i);
                    break;
                }
            }
        } else return;
        e.preventDefault();
        e.stopPropagation();
    }, true);
    window.addEventListener('resize', close);
    window.addEventListener('scroll', function (e) { if (pop && !pop.contains(e.target)) close(); }, true);
    // A page change can remove the select while its list is open.
    new MutationObserver(function () { if (owner && !owner.isConnected) close(); }).observe(document.documentElement, { childList: true, subtree: true });
})();
