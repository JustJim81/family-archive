document.addEventListener("DOMContentLoaded", function () {
    "use strict";

    var form =
        document.querySelector(
            "[data-jfa-photo-ingest-form]"
        );

    if (!form) {
        return;
    }

    var filesInput =
        form.querySelector(
            "[data-jfa-photo-ingest-files]"
        );

    var folder =
        form.querySelector(
            "[data-jfa-photo-ingest-folder]"
        );

    var album =
        form.querySelector(
            "[data-jfa-photo-ingest-album]"
        );

    var source =
        form.querySelector(
            "[data-jfa-photo-ingest-source]"
        );

    var originalUrl =
        form.querySelector(
            "[data-jfa-photo-ingest-original-url]"
        );

    var creator =
        form.querySelector(
            "[data-jfa-photo-ingest-creator]"
        );

    var institution =
        form.querySelector(
            "[data-jfa-photo-ingest-institution]"
        );

    var rights =
        form.querySelector(
            "[data-jfa-photo-ingest-rights]"
        );

    var digitizedBy =
        form.querySelector(
            "[data-jfa-photo-ingest-digitized-by]"
        );

    var submit =
        form.querySelector(
            "[data-jfa-photo-ingest-submit]"
        );

    var progress =
        form.querySelector(
            "[data-jfa-photo-ingest-progress]"
        );

    var progressBar =
        form.querySelector(
            "[data-jfa-photo-ingest-progress-bar]"
        );

    var status =
        form.querySelector(
            "[data-jfa-photo-ingest-status]"
        );

    var results =
        form.querySelector(
            "[data-jfa-photo-ingest-results]"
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

    function addResult(text, failed) {
        var item =
            document.createElement("li");

        item.textContent = text;

        if (failed) {
            item.className = "is-error";
        }

        results.appendChild(item);
    }

    async function uploadFile(file) {
        var data =
            new FormData();

        data.append(
            "action",
            "jfa_photo_ingest_upload"
        );

        data.append(
            "nonce",
            jfaPhotoIngest.nonce
        );

        data.append(
            "file",
            file,
            file.name
        );

        data.append(
            "folder_id",
            folder.value || "0"
        );

        data.append(
            "album_id",
            album.value || "0"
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

        var response =
            await fetch(
                jfaPhotoIngest.ajaxUrl,
                {
                    method: "POST",
                    credentials: "same-origin",
                    body: data
                }
            );

        var payload =
            await response.json();

        if (
            !response.ok
            || !payload
            || payload.success !== true
        ) {
            var message =
                payload
                && payload.data
                && payload.data.message
                    ? payload.data.message
                    : jfaPhotoIngest.uploadFailed;

            throw new Error(message);
        }

        return payload.data;
    }

    form.addEventListener(
        "submit",
        async function (event) {
            event.preventDefault();

            var files =
                Array.prototype.slice.call(
                    filesInput.files || []
                );

            if (!files.length) {
                window.alert(
                    jfaPhotoIngest.chooseFiles
                );
                return;
            }

            files.sort(naturalFileSort);

            submit.disabled = true;
            filesInput.disabled = true;
            folder.disabled = true;
            album.disabled = true;
            source.disabled = true;
            originalUrl.disabled = true;
            creator.disabled = true;
            institution.disabled = true;
            rights.disabled = true;
            digitizedBy.disabled = true;

            progress.hidden = false;
            results.innerHTML = "";

            progressBar.max = files.length;
            progressBar.value = 0;

            var failures = 0;

            for (
                var index = 0;
                index < files.length;
                index += 1
            ) {
                var file = files[index];

                status.textContent =
                    jfaPhotoIngest.uploading
                        .replace(
                            "%1$s",
                            index + 1
                        )
                        .replace(
                            "%2$s",
                            files.length
                        );

                try {
                    var result =
                        await uploadFile(file);

                    addResult(
                        result.title,
                        false
                    );

                } catch (error) {
                    failures += 1;

                    addResult(
                        file.name
                        + ": "
                        + error.message,
                        true
                    );
                }

                progressBar.value =
                    index + 1;
            }

            status.textContent =
                failures
                    ? jfaPhotoIngest.failed
                    : jfaPhotoIngest.complete;

            submit.disabled = false;
            filesInput.disabled = false;
            folder.disabled = false;
            album.disabled = false;
            source.disabled = false;
            originalUrl.disabled = false;
            creator.disabled = false;
            institution.disabled = false;
            rights.disabled = false;
            digitizedBy.disabled = false;
        }
    );
});
