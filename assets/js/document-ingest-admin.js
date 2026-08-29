document.addEventListener("DOMContentLoaded", function () {
    "use strict";

    var form =
        document.querySelector(
            "[data-jfa-document-ingest-form]"
        );

    if (!form) {
        return;
    }

    var title =
        form.querySelector(
            "[data-jfa-document-ingest-title]"
        );

    var date =
        form.querySelector(
            "[data-jfa-document-ingest-date]"
        );

    var place =
        form.querySelector(
            "[data-jfa-document-ingest-place]"
        );

    var source =
        form.querySelector(
            "[data-jfa-document-ingest-source]"
        );

    var originalUrl =
        form.querySelector(
            "[data-jfa-document-ingest-original-url]"
        );

    var creator =
        form.querySelector(
            "[data-jfa-document-ingest-creator]"
        );

    var institution =
        form.querySelector(
            "[data-jfa-document-ingest-institution]"
        );

    var rights =
        form.querySelector(
            "[data-jfa-document-ingest-rights]"
        );

    var digitizedBy =
        form.querySelector(
            "[data-jfa-document-ingest-digitized-by]"
        );

    var description =
        form.querySelector(
            "[data-jfa-document-ingest-description]"
        );

    var documentType =
        form.querySelector(
            "[data-jfa-document-ingest-type]"
        );

    var filesInput =
        form.querySelector(
            "[data-jfa-document-ingest-files]"
        );

    var submit =
        form.querySelector(
            "[data-jfa-document-ingest-submit]"
        );

    var progress =
        form.querySelector(
            "[data-jfa-document-ingest-progress]"
        );

    var progressBar =
        form.querySelector(
            "[data-jfa-document-ingest-progress-bar]"
        );

    var status =
        form.querySelector(
            "[data-jfa-document-ingest-status]"
        );

    var results =
        form.querySelector(
            "[data-jfa-document-ingest-results]"
        );

    var finishLink =
        form.querySelector(
            "[data-jfa-document-ingest-finish-link]"
        );


    function naturalFileSort(a, b) {
        return a.name.localeCompare(
            b.name,
            undefined,
            {
                numeric: true,
                sensitivity: "base"
            }
        );
    }


    function setDisabled(disabled) {

        [
            title,
            date,
            place,
            source,
            originalUrl,
            creator,
            institution,
            rights,
            digitizedBy,
            description,
            documentType,
            filesInput
        ].forEach(function (field) {

            if (field) {
                field.disabled =
                    disabled;
            }
        });

        submit.disabled =
            disabled;
    }


    function addResult(
        text,
        failed
    ) {

        var item =
            document.createElement(
                "li"
            );

        item.textContent =
            text;

        if (failed) {
            item.className =
                "is-error";
        }

        results.appendChild(
            item
        );
    }


    async function request(
        data
    ) {

        var response =
            await fetch(
                jfaDocumentIngest.ajaxUrl,
                {
                    method:
                        "POST",

                    credentials:
                        "same-origin",

                    body:
                        data
                }
            );

        var payload =
            await response.json();

        if (
            ! response.ok
            || ! payload
            || payload.success
                !== true
        ) {

            var message =
                payload
                && payload.data
                && payload.data.message
                    ? payload.data.message
                    : jfaDocumentIngest.failed;

            throw new Error(
                message
            );
        }

        return payload.data || {};
    }


    async function startImport() {

        var data =
            new FormData();

        data.append(
            "action",
            "jfa_document_ingest_start"
        );

        data.append(
            "nonce",
            jfaDocumentIngest.nonce
        );

        data.append(
            "title",
            title.value || ""
        );

        data.append(
            "date",
            date.value || ""
        );

        data.append(
            "place",
            place.value || ""
        );

        data.append(
            "source",
            source.value || ""
        );

        data.append(
            "original_url",
            originalUrl.value || ""
        );

        data.append(
            "creator",
            creator.value || ""
        );

        data.append(
            "institution",
            institution.value || ""
        );

        data.append(
            "rights",
            rights.value || ""
        );

        data.append(
            "digitized_by",
            digitizedBy.value || ""
        );

        data.append(
            "description",
            description.value || ""
        );

        data.append(
            "document_type",
            documentType
                ? documentType.value || "0"
                : "0"
        );

        return request(
            data
        );
    }


    async function uploadFile(
        archiveId,
        file
    ) {

        var data =
            new FormData();

        data.append(
            "action",
            "jfa_document_ingest_upload"
        );

        data.append(
            "nonce",
            jfaDocumentIngest.nonce
        );

        data.append(
            "archive_id",
            archiveId
        );

        data.append(
            "file",
            file,
            file.name
        );

        return request(
            data
        );
    }


    async function finishImport(
        archiveId
    ) {

        var data =
            new FormData();

        data.append(
            "action",
            "jfa_document_ingest_finish"
        );

        data.append(
            "nonce",
            jfaDocumentIngest.nonce
        );

        data.append(
            "archive_id",
            archiveId
        );

        return request(
            data
        );
    }


    async function abortImport(
        archiveId
    ) {

        var data =
            new FormData();

        data.append(
            "action",
            "jfa_document_ingest_abort"
        );

        data.append(
            "nonce",
            jfaDocumentIngest.nonce
        );

        data.append(
            "archive_id",
            archiveId
        );

        return request(
            data
        );
    }


    form.addEventListener(
        "submit",
        async function (event) {

            event.preventDefault();

            var files =
                Array.prototype.slice.call(
                    filesInput.files || []
                );

            if (
                ! title.value.trim()
            ) {
                window.alert(
                    jfaDocumentIngest.titleRequired
                );

                title.focus();
                return;
            }

            if (!files.length) {
                window.alert(
                    jfaDocumentIngest.chooseFiles
                );

                return;
            }

            files.sort(
                naturalFileSort
            );

            setDisabled(
                true
            );

            progress.hidden =
                false;

            finishLink.hidden =
                true;

            finishLink.innerHTML =
                "";

            results.innerHTML =
                "";

            progressBar.max =
                files.length;

            progressBar.value =
                0;

            status.textContent =
                jfaDocumentIngest.starting;

            var archiveId =
                0;

            try {

                var start =
                    await startImport();

                archiveId =
                    start.archiveId;

                if (!archiveId) {
                    throw new Error(
                        jfaDocumentIngest.failed
                    );
                }

                for (
                    var index = 0;
                    index < files.length;
                    index += 1
                ) {

                    var file =
                        files[index];

                    status.textContent =
                        jfaDocumentIngest.uploading
                            .replace(
                                "%1$s",
                                index + 1
                            )
                            .replace(
                                "%2$s",
                                files.length
                            );

                    var uploaded =
                        await uploadFile(
                            archiveId,
                            file
                        );

                    addResult(
                        file.name,
                        false
                    );

                    if (
                        uploaded.partNumber
                        !== index + 1
                    ) {
                        throw new Error(
                            jfaDocumentIngest.failed
                        );
                    }

                    progressBar.value =
                        index + 1;
                }

                status.textContent =
                    jfaDocumentIngest.finalizing;

                var finished =
                    await finishImport(
                        archiveId
                    );

                status.textContent =
                    jfaDocumentIngest.complete;

                if (
                    finished.editUrl
                ) {

                    var link =
                        document.createElement(
                            "a"
                        );

                    link.href =
                        finished.editUrl;

                    link.className =
                        "button button-secondary";

                    link.textContent =
                        jfaDocumentIngest.editDocument;

                    finishLink.appendChild(
                        link
                    );

                    finishLink.hidden =
                        false;
                }

            } catch (error) {

                addResult(
                    error.message,
                    true
                );

                status.textContent =
                    jfaDocumentIngest.failed;

                if (archiveId) {

                    try {

                        await abortImport(
                            archiveId
                        );

                        status.textContent +=
                            " "
                            + jfaDocumentIngest.cleaned;

                    } catch (cleanupError) {

                        status.textContent +=
                            " "
                            + jfaDocumentIngest.cleanupFailed;
                    }
                }

                setDisabled(
                    false
                );

                return;
            }

            setDisabled(
                false
            );
        }
    );
});
