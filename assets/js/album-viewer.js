document.addEventListener(
    'DOMContentLoaded',
    function () {

        const viewer =
            document.querySelector(
                '.jfa-album-viewer'
            );

        if (!viewer) {
            return;
        }

        const mainImage =
            document.getElementById(
                'jfa-album-main-image'
            );

        const originalLink =
            document.getElementById(
                'jfa-album-original'
            );

        const counter =
            document.getElementById(
                'jfa-album-counter'
            );

        const peopleBox =
            document.getElementById(
                'jfa-album-people'
            );

        const prevButton =
            document.getElementById(
                'jfa-album-prev'
            );

        const nextButton =
            document.getElementById(
                'jfa-album-next'
            );

        const thumbnails =
            Array.from(
                document.querySelectorAll(
                    '.jfa-album-thumbnail'
                )
            );

        if (
            !mainImage
            || !counter
            || !thumbnails.length
        ) {
            return;
        }

        const settings =
            window.jfaAlbumViewer || {};

        const strings =
            settings.strings || {};

        function getString(
            key,
            fallback
        ) {

            return (
                typeof strings[key] === 'string'
                && strings[key] !== ''
            )
                ? strings[key]
                : fallback;
        }

        function formatCounter(
            current,
            total
        ) {

            return getString(
                'counterFormat',
                '%1$d of %2$d'
            )
                .replace(
                    '%1$d',
                    String(current)
                )
                .replace(
                    '%2$d',
                    String(total)
                );
        }

        let currentIndex = 0;

        function showImage(
            index,
            scrollThumbnail = true
        ) {

            const count =
                thumbnails.length;

            if (!count) {
                return;
            }

            if (index < 0) {
                index = count - 1;
            }

            if (index >= count) {
                index = 0;
            }

            const thumbnail =
                thumbnails[index];

            const largeUrl =
                thumbnail.dataset.large;

            const originalUrl =
                thumbnail.dataset.original;

            const imageAlt =
                thumbnail.dataset.alt || '';

            let people = [];

            if (thumbnail.dataset.people) {
                try {
                    people =
                        JSON.parse(
                            thumbnail.dataset.people
                        );
                } catch (error) {
                    people = [];
                }
            }

            if (largeUrl) {
                mainImage.src = largeUrl;
            }

            mainImage.alt = imageAlt;

            if (
                originalLink
                && originalUrl
            ) {
                originalLink.href =
                    originalUrl;
            }

            currentIndex = index;

            counter.textContent =
                formatCounter(
                    index + 1,
                    count
                );

            if (peopleBox) {
                peopleBox.innerHTML = '';

                if (
                    Array.isArray(people)
                    && people.length
                ) {
                    const label =
                        document.createElement(
                            'strong'
                        );

                    label.textContent =
                        getString(
                            'peopleLabel',
                            'People:'
                        ) + ' ';

                    peopleBox.appendChild(
                        label
                    );

                    people.forEach(
                        function (
                            person,
                            personIndex
                        ) {
                            if (personIndex > 0) {
                                peopleBox.appendChild(
                                    document.createTextNode(
                                        ' · '
                                    )
                                );
                            }

                            const link =
                                document.createElement(
                                    'a'
                                );

                            link.href =
                                person.url;

                            link.textContent =
                                person.name;

                            peopleBox.appendChild(
                                link
                            );
                        }
                    );

                    peopleBox.hidden =
                        false;
                } else {
                    peopleBox.hidden =
                        true;
                }
            }

            thumbnails.forEach(
                function (item, itemIndex) {
                    const isActive =
                        itemIndex === index;

                    item.classList.toggle(
                        'is-active',
                        isActive
                    );

                    if (isActive) {
                        item.setAttribute(
                            'aria-current',
                            'true'
                        );
                    } else {
                        item.removeAttribute(
                            'aria-current'
                        );
                    }
                }
            );

            if (scrollThumbnail) {
                thumbnail.scrollIntoView({
                    behavior: 'smooth',
                    block: 'nearest',
                    inline: 'center'
                });
            }
        }

        /*
         * Första bilden visas utan scrollIntoView.
         * Annars kan sidan hoppa direkt ned till
         * miniatyrremsan vid sidladdning.
         */
        showImage(
            0,
            false
        );

        thumbnails.forEach(
            function (thumbnail, index) {
                thumbnail.addEventListener(
                    'click',
                    function () {
                        showImage(index);
                    }
                );
            }
        );

        if (prevButton) {
            prevButton.addEventListener(
                'click',
                function () {
                    showImage(
                        currentIndex - 1
                    );
                }
            );
        }

        if (nextButton) {
            nextButton.addEventListener(
                'click',
                function () {
                    showImage(
                        currentIndex + 1
                    );
                }
            );
        }

        document.addEventListener(
            'keydown',
            function (event) {
                if (event.key === 'ArrowLeft') {
                    showImage(
                        currentIndex - 1
                    );
                }

                if (event.key === 'ArrowRight') {
                    showImage(
                        currentIndex + 1
                    );
                }
            }
        );

        /*
         * Enkel horisontell svepning på touchskärm.
         * Vertikal scroll ska inte feltolkas som swipe.
         */
        let touchStartX = null;
        let touchStartY = null;

        viewer.addEventListener(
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

        viewer.addEventListener(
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

                const endX =
                    event.changedTouches[0].clientX;

                const endY =
                    event.changedTouches[0].clientY;

                const deltaX =
                    endX - touchStartX;

                const deltaY =
                    endY - touchStartY;

                touchStartX = null;
                touchStartY = null;

                if (
                    Math.abs(deltaX) < 55
                    || Math.abs(deltaX)
                        <= Math.abs(deltaY)
                ) {
                    return;
                }

                if (deltaX < 0) {
                    showImage(
                        currentIndex + 1
                    );
                } else {
                    showImage(
                        currentIndex - 1
                    );
                }
            },
            {
                passive: true
            }
        );
    }
);
