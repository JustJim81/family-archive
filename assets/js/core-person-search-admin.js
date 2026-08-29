(function () {
    "use strict";

    function normalize(value) {
        return String(value || "")
            .toLocaleLowerCase()
            .normalize("NFD")
            .replace(/[\u0300-\u036f]/g, "")
            .trim();
    }

    document.addEventListener(
        "DOMContentLoaded",
        function () {

            Array.prototype.forEach.call(
                document.querySelectorAll(
                    "[data-jfa-core-person-search]"
                ),
                function (search) {

                    var list =
                        search.nextElementSibling;

                    if (
                        !list
                        || !list.matches(
                            "[data-jfa-core-person-list]"
                        )
                    ) {
                        return;
                    }

                    var options =
                        Array.prototype.slice.call(
                            list.querySelectorAll(
                                "[data-jfa-core-person-option]"
                            )
                        );

                    function filterPeople() {

                        var query =
                            normalize(
                                search.value
                            );

                        options.forEach(
                            function (option) {

                                var name =
                                    normalize(
                                        option.dataset.personName
                                    );

                                var shouldHide =
                                    query !== ""
                                    && name.indexOf(
                                        query
                                    ) === -1;

                                option.hidden =
                                    shouldHide;

                                option.style.display =
                                    shouldHide
                                        ? "none"
                                        : "block";
                            }
                        );
                    }

                    search.addEventListener(
                        "input",
                        filterPeople
                    );

                    filterPeople();
                }
            );
        }
    );
}());
