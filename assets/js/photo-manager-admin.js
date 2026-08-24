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

    var people =
        dialog.querySelector(
            "[data-jfa-quick-people]"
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

    function openDialog(button) {
        var peopleIds = (
            button.dataset.photoPeople || ""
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

        Array.prototype.forEach.call(
            people.options,
            function (option) {
                option.selected =
                    peopleIds.indexOf(
                        option.value
                    ) !== -1;
            }
        );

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
