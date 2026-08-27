(function () {
    "use strict";

    function initPersonPicker(
        picker
    ) {

        var search =
            picker.querySelector(
                "[data-jfa-contribution-person-search]"
            );

        var options =
            Array.prototype.slice.call(
                picker.querySelectorAll(
                    "[data-jfa-contribution-person-option]"
                )
            );

        var checkboxes =
            Array.prototype.slice.call(
                picker.querySelectorAll(
                    "[data-jfa-contribution-person-checkbox]"
                )
            );

        var selectedPeople =
            picker.querySelector(
                "[data-jfa-contribution-selected-people]"
            );

        var empty =
            picker.querySelector(
                "[data-jfa-contribution-person-empty]"
            );


        function updateSelectedPeople() {

            if (!selectedPeople) {
                return;
            }


            selectedPeople.innerHTML =
                "";


            checkboxes.forEach(
                function (checkbox) {

                    if (!checkbox.checked) {
                        return;
                    }


                    var option =
                        checkbox.closest(
                            "[data-jfa-contribution-person-option]"
                        );


                    if (!option) {
                        return;
                    }


                    var name =
                        option.dataset.personName
                        || "";


                    var chip =
                        document.createElement(
                            "span"
                        );

                    chip.className =
                        "jfa-contribution-person-chip";


                    var label =
                        document.createElement(
                            "span"
                        );

                    label.textContent =
                        name;


                    var remove =
                        document.createElement(
                            "button"
                        );

                    remove.type =
                        "button";

                    remove.className =
                        "jfa-contribution-person-chip-remove";

                    remove.textContent =
                        "×";


                    remove.setAttribute(
                        "aria-label",
                        (
                            picker.dataset.removeLabel
                            || "Remove %s"
                        ).replace(
                            "%s",
                            name
                        )
                    );


                    remove.addEventListener(
                        "click",
                        function () {

                            checkbox.checked =
                                false;

                            updateSelectedPeople();
                        }
                    );


                    chip.appendChild(
                        label
                    );

                    chip.appendChild(
                        remove
                    );

                    selectedPeople.appendChild(
                        chip
                    );
                }
            );
        }


        function filterPeople() {

            var query =
                search
                    ? search.value
                        .trim()
                        .toLocaleLowerCase()
                    : "";


            var visible =
                0;


            options.forEach(
                function (option) {

                    var name =
                        (
                            option.dataset.personName
                            || ""
                        ).toLocaleLowerCase();


                    var matches =
                        query === ""
                        || name.indexOf(
                            query
                        ) !== -1;


                    option.hidden =
                        !matches;


                    if (matches) {
                        visible += 1;
                    }
                }
            );


            if (empty) {
                empty.hidden =
                    visible !== 0;
            }
        }


        checkboxes.forEach(
            function (checkbox) {

                checkbox.addEventListener(
                    "change",
                    updateSelectedPeople
                );
            }
        );


        if (search) {

            search.addEventListener(
                "input",
                filterPeople
            );
        }


        filterPeople();
        updateSelectedPeople();
    }


    document.addEventListener(
        "DOMContentLoaded",
        function () {

            Array.prototype.forEach.call(
                document.querySelectorAll(
                    "[data-jfa-contribution-person-picker]"
                ),
                initPersonPicker
            );
        }
    );
}());
