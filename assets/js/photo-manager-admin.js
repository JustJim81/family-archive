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

    var folderSelect =
        document.querySelector(
            "#jfa-photo-manager-bulk-form select[name='jfa_target_folder']"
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

        if (submitButton) {
            submitButton.disabled =
                selected.length === 0
                || !folderSelect
                || folderSelect.value === "";
        }

        updateCards();
    }

    checkboxes.forEach(function (checkbox) {
        checkbox.addEventListener(
            "change",
            updateState
        );
    });

    if (folderSelect) {
        folderSelect.addEventListener(
            "change",
            updateState
        );
    }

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

    updateState();
});
