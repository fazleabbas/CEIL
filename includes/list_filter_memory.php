<?php
/**
 * Filter memory for the lists that filter in the browser (purchases, imports,
 * journal vouchers, sales management, sales list). Set $listFilterPage, then
 * include this above the filter card. Lists with a Filter button use
 * rememberListFilters() in functions.php instead.
 *
 * Inlined rather than put in main.js: purchases and sales open offline from the
 * service worker cache, where a newer main.js may not be available.
 *
 * Kept in localStorage under a key holding this login's random token, so it is
 * shared by every tab, and is unreachable after logout, idle logout or a login
 * by somebody else. Leftovers from earlier logins are deleted on load.
 */
?>
<div id="listFilterNote" class="d-print-none" style="display:none;"><?php renderListFilterNote(true); ?></div>
<script>
const listFilter = (() => {
    const PREFIX = 'fisListFilter:';
    const LOGIN = PREFIX + <?php echo json_encode(listFilterToken()); ?> + ':';
    const KEY = LOGIN + <?php echo json_encode($listFilterPage); ?>;
    let temporary = false;
    let state = {};

    try {
        Object.keys(localStorage).forEach(k => {
            if (k.startsWith(PREFIX) && !k.startsWith(LOGIN)) localStorage.removeItem(k);
        });
        const saved = JSON.parse(localStorage.getItem(KEY) || '{}');
        if (saved && typeof saved === 'object' && !Array.isArray(saved)) state = saved;
    } catch (e) { /* storage unavailable: filters work for this page view only */ }

    function changed() {
        const active = Object.keys(state).length > 0;
        document.getElementById('listFilterNote').style.display = active ? '' : 'none';
        if (temporary) return;
        try {
            if (active) localStorage.setItem(KEY, JSON.stringify(state));
            else localStorage.removeItem(KEY);
        } catch (e) {}
    }

    changed();

    return {
        // The page was opened by a link carrying its own filter: start empty and
        // leave the saved filters alone.
        useTemporary() { temporary = true; state = {}; changed(); },
        // The user changed a filter on such a page: what is on screen is now theirs.
        keep() { temporary = false; },
        has(name) { return Object.prototype.hasOwnProperty.call(state, name); },
        get(name, fallback) { return this.has(name) ? state[name] : fallback; },
        // A value equal to its default is not stored, so an untouched date keeps
        // following today. A blank date is a real choice (all time) and is stored.
        set(name, value, fallback = '') {
            if (value === fallback) delete state[name];
            else state[name] = value;
            changed();
        },
        remove(name) { delete state[name]; changed(); },
        clear() { state = {}; changed(); },
        // Put the saved value (or the default) in a box and remember later changes
        // to it. Call it before loading data, so a change made meanwhile counts.
        bind(id, name, fallback = '') {
            const el = document.getElementById(id);
            el.value = this.get(name, fallback);
            ['input', 'change'].forEach(ev =>
                el.addEventListener(ev, () => this.set(name, el.value, fallback)));
        }
    };
})();
</script>
