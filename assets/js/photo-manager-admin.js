document.addEventListener("DOMContentLoaded", function () {
    "use strict";

    var checkboxes = Array.prototype.slice.call(
        document.querySelectorAll(".jfa-photo-manager-checkbox")
    );

    var selectAllButton =
        document.querySelector("[data-jfa-select-all]");

    var countNode =
        document.querySelector("[data-jfa-selected-count]");

    var submitButton =
        document.querySelector("[data-jfa-bulk-submit]");

    var bulkAction =
        document.querySelector("[data-jfa-bulk-action]");

    var bulkTargets =
        Array.prototype.slice.call(
            document.querySelectorAll(
                "[data-jfa-bulk-target]"
            )
        );

    if (!checkboxes.length) {
        return;
    }

    function selectedCheckboxes() {
        return checkboxes.filter(function (checkbox) {
            return checkbox.checked;
        });
    }

    function updateCards() {
        checkboxes.forEach(function (checkbox) {
            var card = checkbox.closest(
                ".jfa-photo-manager-card"
            );

            if (!card) {
                return;
            }

            card.classList.toggle(
                "is-selected",
                checkbox.checked
            );
        });
    }

    function currentTargetSelect() {
        if (!bulkAction || !bulkAction.value) {
            return null;
        }

        var target =
            bulkTargets.filter(
                function (candidate) {
                    return (
                        candidate.dataset.jfaBulkTarget
                        === bulkAction.value
                    );
                }
            )[0];

        return target
            ? target.querySelector("select")
            : null;
    }

    function updateState() {
        var selected = selectedCheckboxes();
        var allSelected =
            selected.length === checkboxes.length;

        if (countNode) {
            var selectedTemplate =
                selected.length === 1
                    ? jfaPhotoManager.selectedSingular
                    : jfaPhotoManager.selectedPlural;

            countNode.textContent =
                selectedTemplate.replace(
                    "%s",
                    selected.length
                );
        }

        if (selectAllButton) {
            selectAllButton.textContent =
                allSelected
                    ? jfaPhotoManager.clearSelection
                    : jfaPhotoManager.selectPage;
        }

        var targetSelect =
            currentTargetSelect();

        if (submitButton) {
            submitButton.disabled =
                selected.length === 0
                || !bulkAction
                || bulkAction.value === ""
                || !targetSelect
                || targetSelect.value === "";
        }

        updateCards();
    }

    function updateBulkTargets() {
        var action =
            bulkAction
                ? bulkAction.value
                : "";

        bulkTargets.forEach(
            function (target) {
                target.hidden =
                    target.dataset.jfaBulkTarget
                    !== action;
            }
        );

        updateState();
    }

    checkboxes.forEach(function (checkbox) {
        checkbox.addEventListener(
            "change",
            updateState
        );
    });

    if (bulkAction) {
        bulkAction.addEventListener(
            "change",
            updateBulkTargets
        );
    }

    bulkTargets.forEach(
        function (target) {
            var select =
                target.querySelector("select");

            if (select) {
                select.addEventListener(
                    "change",
                    updateState
                );
            }
        }
    );

    if (selectAllButton) {
        selectAllButton.addEventListener(
            "click",
            function () {
                var allSelected =
                    selectedCheckboxes().length
                    === checkboxes.length;

                checkboxes.forEach(function (checkbox) {
                    checkbox.checked = !allSelected;
                });

                updateState();
            }
        );
    }

    updateBulkTargets();
});

(function () {
    "use strict";

    var dialog =
        document.getElementById(
            "jfa-photo-manager-quick-edit-dialog"
        );

    if (!dialog) {
        return;
    }

    var photoId =
        dialog.querySelector(
            "[data-jfa-quick-photo-id]"
        );

    var nonce =
        dialog.querySelector(
            "[data-jfa-quick-nonce]"
        );

    var title =
        dialog.querySelector(
            "[data-jfa-quick-title]"
        );

    var date =
        dialog.querySelector(
            "[data-jfa-quick-date]"
        );

    var place =
        dialog.querySelector(
            "[data-jfa-quick-place]"
        );

    var folder =
        dialog.querySelector(
            "[data-jfa-quick-folder]"
        );

    var personPicker =
        dialog.querySelector(
            "[data-jfa-person-picker]"
        );

    var personSearch =
        dialog.querySelector(
            "[data-jfa-person-search]"
        );

    var personOptions =
        Array.prototype.slice.call(
            dialog.querySelectorAll(
                "[data-jfa-person-option]"
            )
        );

    var personCheckboxes =
        Array.prototype.slice.call(
            dialog.querySelectorAll(
                "[data-jfa-person-checkbox]"
            )
        );

    var selectedPeople =
        dialog.querySelector(
            "[data-jfa-selected-people]"
        );

    var personEmpty =
        dialog.querySelector(
            "[data-jfa-person-empty]"
        );

    var relatedPersonPicker =
        dialog.querySelector(
            "[data-jfa-related-person-picker]"
        );

    var relatedPersonSearch =
        dialog.querySelector(
            "[data-jfa-related-person-search]"
        );

    var relatedPersonOptions =
        Array.prototype.slice.call(
            dialog.querySelectorAll(
                "[data-jfa-related-person-option]"
            )
        );

    var relatedPersonCheckboxes =
        Array.prototype.slice.call(
            dialog.querySelectorAll(
                "[data-jfa-related-person-checkbox]"
            )
        );

    var selectedRelatedPeople =
        dialog.querySelector(
            "[data-jfa-related-selected-people]"
        );

    var relatedPersonEmpty =
        dialog.querySelector(
            "[data-jfa-related-person-empty]"
        );

    var heading =
        dialog.querySelector(
            "[data-jfa-quick-heading]"
        );

    var openButtons =
        document.querySelectorAll(
            "[data-jfa-quick-edit]"
        );

    var closeButtons =
        dialog.querySelectorAll(
            "[data-jfa-quick-close], [data-jfa-quick-cancel]"
        );

    function updateSelectedPeopleFor(
        picker,
        checkboxes,
        selectedContainer
    ) {
        if (!selectedContainer) {
            return;
        }

        selectedContainer.innerHTML = "";

        checkboxes.forEach(
            function (checkbox) {
                if (!checkbox.checked) {
                    return;
                }

                var option =
                    checkbox.closest(
                        ".jfa-photo-manager-person-option"
                    );

                if (!option) {
                    return;
                }

                var name =
                    option.dataset.personName || "";

                var chip =
                    document.createElement("span");

                chip.className =
                    "jfa-photo-manager-person-chip";

                var label =
                    document.createElement("span");

                label.textContent = name;

                var remove =
                    document.createElement("button");

                remove.type = "button";
                remove.className =
                    "jfa-photo-manager-person-chip-remove";

                remove.textContent = "×";

                remove.setAttribute(
                    "aria-label",
                    (
                        picker
                        && picker.dataset.removeLabel
                        || "Remove %s"
                    ).replace(
                        "%s",
                        name
                    )
                );

                remove.addEventListener(
                    "click",
                    function () {
                        checkbox.checked = false;

                        updateSelectedPeopleFor(
                            picker,
                            checkboxes,
                            selectedContainer
                        );
                    }
                );

                chip.appendChild(label);
                chip.appendChild(remove);

                selectedContainer.appendChild(
                    chip
                );
            }
        );
    }

    function updateSelectedPeople() {
        updateSelectedPeopleFor(
            personPicker,
            personCheckboxes,
            selectedPeople
        );
    }

    function updateSelectedRelatedPeople() {
        updateSelectedPeopleFor(
            relatedPersonPicker,
            relatedPersonCheckboxes,
            selectedRelatedPeople
        );
    }

    function filterPeopleFor(
        search,
        options,
        emptyMessage
    ) {
        var query =
            search
                ? search.value
                    .trim()
                    .toLocaleLowerCase()
                : "";

        var visible = 0;

        options.forEach(
            function (option) {
                var name = (
                    option.dataset.personName || ""
                ).toLocaleLowerCase();

                var matches =
                    query === ""
                    || name.indexOf(query) !== -1;

                option.hidden = !matches;

                if (matches) {
                    visible += 1;
                }
            }
        );

        if (emptyMessage) {
            emptyMessage.hidden =
                visible !== 0;
        }
    }

    function filterPeople() {
        filterPeopleFor(
            personSearch,
            personOptions,
            personEmpty
        );
    }

    function filterRelatedPeople() {
        filterPeopleFor(
            relatedPersonSearch,
            relatedPersonOptions,
            relatedPersonEmpty
        );
    }

    function openDialog(button) {
        var peopleIds = (
            button.dataset.photoPeople || ""
        )
            .split(",")
            .filter(Boolean);

        var relatedPeopleIds = (
            button.dataset.photoRelatedPeople || ""
        )
            .split(",")
            .filter(Boolean);

        photoId.value =
            button.dataset.photoId || "";

        nonce.value =
            button.dataset.photoNonce || "";

        title.value =
            button.dataset.photoTitle || "";

        date.value =
            button.dataset.photoDate || "";

        place.value =
            button.dataset.photoPlace || "";

        folder.value =
            button.dataset.photoFolder || "0";

        heading.textContent =
            button.dataset.photoTitle || "";

        personCheckboxes.forEach(
            function (checkbox) {
                checkbox.checked =
                    peopleIds.indexOf(
                        checkbox.value
                    ) !== -1;
            }
        );

        relatedPersonCheckboxes.forEach(
            function (checkbox) {
                checkbox.checked =
                    relatedPeopleIds.indexOf(
                        checkbox.value
                    ) !== -1;
            }
        );

        if (personSearch) {
            personSearch.value = "";
        }

        if (relatedPersonSearch) {
            relatedPersonSearch.value = "";
        }

        filterPeople();
        filterRelatedPeople();

        updateSelectedPeople();
        updateSelectedRelatedPeople();

        if (
            typeof dialog.showModal
            === "function"
        ) {
            dialog.showModal();
        } else {
            dialog.setAttribute(
                "open",
                "open"
            );
        }

        title.focus();
        title.select();
    }

    function closeDialog() {
        if (
            typeof dialog.close
            === "function"
        ) {
            dialog.close();
        } else {
            dialog.removeAttribute(
                "open"
            );
        }
    }

    personCheckboxes.forEach(
        function (checkbox) {
            checkbox.addEventListener(
                "change",
                updateSelectedPeople
            );
        }
    );

    relatedPersonCheckboxes.forEach(
        function (checkbox) {
            checkbox.addEventListener(
                "change",
                updateSelectedRelatedPeople
            );
        }
    );

    if (personSearch) {
        personSearch.addEventListener(
            "input",
            filterPeople
        );
    }

    if (relatedPersonSearch) {
        relatedPersonSearch.addEventListener(
            "input",
            filterRelatedPeople
        );
    }

    Array.prototype.forEach.call(
        openButtons,
        function (button) {
            button.addEventListener(
                "click",
                function () {
                    openDialog(button);
                }
            );
        }
    );

    Array.prototype.forEach.call(
        closeButtons,
        function (button) {
            button.addEventListener(
                "click",
                closeDialog
            );
        }
    );

    dialog.addEventListener(
        "click",
        function (event) {
            if (event.target === dialog) {
                closeDialog();
            }
        }
    );

    dialog.addEventListener(
        "cancel",
        function (event) {
            event.preventDefault();
            closeDialog();
        }
    );
}());
