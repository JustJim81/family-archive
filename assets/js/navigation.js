(function () {
    'use strict';

    var nav = document.querySelector('.jfa-private-nav');

    if (!nav) {
        return;
    }

    var toggle = nav.querySelector('.jfa-private-nav-toggle');
    var panel = nav.querySelector('.jfa-private-nav-panel');

    if (!toggle || !panel) {
        return;
    }

    nav.classList.add('jfa-nav-enhanced');

    function setOpen(open) {
        nav.classList.toggle('is-open', open);
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    }

    toggle.addEventListener('click', function () {
        setOpen(!nav.classList.contains('is-open'));
    });

    panel.addEventListener('click', function (event) {
        if (
            event.target.closest('a') &&
            window.matchMedia('(max-width: 860px)').matches
        ) {
            setOpen(false);
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            setOpen(false);
        }
    });

    window.matchMedia('(min-width: 861px)').addEventListener(
        'change',
        function (event) {
            if (event.matches) {
                setOpen(false);
            }
        }
    );
}());
