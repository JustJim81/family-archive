document.addEventListener('DOMContentLoaded', function () {

    document
        .querySelectorAll('.jfa-document-viewer')
        .forEach(function (viewer) {

            const slides =
                Array.from(
                    viewer.querySelectorAll(
                        '.jfa-document-slide'
                    )
                );

            const thumbs =
                Array.from(
                    viewer.querySelectorAll(
                        '.jfa-page-thumb'
                    )
                );

            const prev =
                viewer.querySelector(
                    '.jfa-page-prev'
                );

            const next =
                viewer.querySelector(
                    '.jfa-page-next'
                );

            const status =
                viewer.querySelector(
                    '.jfa-current-page'
                );

            if (!slides.length) {
                return;
            }

            let current = 0;

            function showPage(
                index,
                options
            ) {

                options = options || {};

                if (
                    index < 0
                    || index >= slides.length
                ) {
                    return;
                }

                current = index;

                slides.forEach(
                    function (slide, i) {
                        slide.classList.toggle(
                            'is-active',
                            i === current
                        );
                    }
                );

                thumbs.forEach(
                    function (thumb, i) {

                        const active =
                            i === current;

                        thumb.classList.toggle(
                            'is-active',
                            active
                        );

                        thumb.setAttribute(
                            'aria-current',
                            active
                                ? 'true'
                                : 'false'
                        );
                    }
                );

                if (status) {
                    status.textContent =
                        current + 1;
                }

                if (prev) {
                    prev.disabled =
                        current === 0;
                }

                if (next) {
                    next.disabled =
                        current ===
                        slides.length - 1;
                }

                if (
                    options.scrollThumb
                    && thumbs[current]
                ) {

                    thumbs[current]
                        .scrollIntoView({
                            behavior: 'smooth',
                            block: 'nearest',
                            inline: 'nearest'
                        });
                }
            }

            function previousPage() {
                showPage(
                    current - 1,
                    {
                        scrollThumb: true
                    }
                );
            }

            function nextPage() {
                showPage(
                    current + 1,
                    {
                        scrollThumb: true
                    }
                );
            }

            if (prev) {
                prev.addEventListener(
                    'click',
                    previousPage
                );
            }

            if (next) {
                next.addEventListener(
                    'click',
                    nextPage
                );
            }

            thumbs.forEach(
                function (thumb) {

                    thumb.addEventListener(
                        'click',
                        function () {

                            showPage(
                                parseInt(
                                    thumb.dataset.index,
                                    10
                                ),
                                {
                                    scrollThumb: true
                                }
                            );
                        }
                    );
                }
            );


            /*
             * Piltangenter.
             */
            document.addEventListener(
                'keydown',
                function (event) {

                    const target =
                        event.target;

                    if (
                        target
                        && (
                            target.matches(
                                'input, textarea, select'
                            )
                            || target.isContentEditable
                        )
                    ) {
                        return;
                    }

                    if (event.key === 'ArrowLeft') {
                        previousPage();
                    }

                    if (event.key === 'ArrowRight') {
                        nextPage();
                    }
                }
            );


            /*
             * Enkel swipe på dokumentytan.
             */
            const stage =
                viewer.querySelector(
                    '.jfa-document-stage'
                );

            if (stage) {

                let touchStartX = null;
                let touchStartY = null;

                stage.addEventListener(
                    'touchstart',
                    function (event) {

                        if (
                            !event.touches
                            || event.touches.length !== 1
                        ) {
                            return;
                        }

                        touchStartX =
                            event.touches[0].clientX;

                        touchStartY =
                            event.touches[0].clientY;
                    },
                    {
                        passive: true
                    }
                );

                stage.addEventListener(
                    'touchend',
                    function (event) {

                        if (
                            touchStartX === null
                            || touchStartY === null
                            || !event.changedTouches
                            || !event.changedTouches.length
                        ) {
                            return;
                        }

                        const deltaX =
                            event.changedTouches[0].clientX
                            - touchStartX;

                        const deltaY =
                            event.changedTouches[0].clientY
                            - touchStartY;

                        touchStartX = null;
                        touchStartY = null;

                        if (
                            Math.abs(deltaX) < 55
                            || Math.abs(deltaX)
                                <= Math.abs(deltaY)
                        ) {
                            return;
                        }

                        if (deltaX > 0) {
                            previousPage();
                        } else {
                            nextPage();
                        }
                    },
                    {
                        passive: true
                    }
                );
            }


            /*
             * Viktigt: ingen scrollIntoView vid
             * första sidladdningen.
             */
            showPage(
                0,
                {
                    scrollThumb: false
                }
            );
        });
});
