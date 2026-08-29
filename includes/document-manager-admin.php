<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


/**
 * Registrera Document Manager som dold adminsida.
 *
 * Materialöversikten länkar hit, men sidan behöver inte
 * ytterligare en egen WordPress-menypost.
 */
function jfa_document_manager_admin_menu() {

    add_submenu_page(
        null,
        __(
            'Documents',
            'family-archive'
        ),
        __(
            'Documents',
            'family-archive'
        ),
        'jfa_access_admin',
        'jfa-document-manager',
        'jfa_document_manager_admin_page'
    );
}

add_action(
    'admin_menu',
    'jfa_document_manager_admin_menu'
);


/**
 * Hämta och normalisera dokumentets kanoniska filsekvens.
 */
function jfa_document_manager_files(
    $archive_id
) {

    $files =
        get_post_meta(
            $archive_id,
            '_jfa_archive_files',
            true
        );

    if ( ! is_array( $files ) ) {
        return array();
    }

    return array_values(
        array_filter(
            array_map(
                'absint',
                $files
            )
        )
    );
}


/**
 * Normalisera personkopplingarna.
 */
function jfa_document_manager_people(
    $archive_id
) {

    $people =
        get_post_meta(
            $archive_id,
            '_jfa_archive_people',
            true
        );

    if ( ! is_array( $people ) ) {
        return array();
    }

    return array_values(
        array_unique(
            array_filter(
                array_map(
                    'absint',
                    $people
                )
            )
        )
    );
}


/**
 * Case-insensitive contains med fallback när mbstring saknas.
 */
function jfa_document_manager_contains(
    $haystack,
    $needle
) {

    $haystack =
        (string) $haystack;

    $needle =
        (string) $needle;

    if ( $needle === '' ) {
        return true;
    }

    if (
        function_exists(
            'mb_stripos'
        )
    ) {
        return mb_stripos(
            $haystack,
            $needle
        ) !== false;
    }

    return stripos(
        $haystack,
        $needle
    ) !== false;
}


/**
 * Hämta barn-attachments som faktiskt ägs av dokumentet.
 */
function jfa_document_manager_children(
    $archive_id
) {

    $children =
        get_posts(
            array(
                'post_type'      =>
                    'attachment',

                'post_status'    =>
                    'inherit',

                'post_parent'    =>
                    $archive_id,

                'posts_per_page' =>
                    -1,

                'orderby'        =>
                    'ID',

                'order'          =>
                    'ASC',

                'fields'         =>
                    'ids',
            )
        );

    return array_values(
        array_filter(
            array_map(
                'absint',
                $children
            )
        )
    );
}


/**
 * Kontrollera att dokumentets filmodell är konsekvent.
 *
 * _jfa_archive_files är den kanoniska ordnade sekvensen.
 * post_parent beskriver ägarskap. Olistade children är
 * därför inte automatiskt fel, men markeras för granskning.
 */
function jfa_document_manager_integrity(
    $archive_id
) {

    $files =
        jfa_document_manager_files(
            $archive_id
        );

    $children =
        jfa_document_manager_children(
            $archive_id
        );

    $issues =
        array();

    if (
        count( $files )
        !== count(
            array_unique(
                $files
            )
        )
    ) {
        $issues[] =
            __(
                'Duplicate file references',
                'family-archive'
            );
    }

    $unlisted =
        array_values(
            array_diff(
                $children,
                $files
            )
        );

    if ( $unlisted ) {
        $issues[] =
            sprintf(
                /* translators: %d: number of owned files that are not in the document sequence. */
                _n(
                    '%d owned file is not in the document sequence',
                    '%d owned files are not in the document sequence',
                    count( $unlisted ),
                    'family-archive'
                ),
                count( $unlisted )
            );
    }

    foreach (
        $files
        as $attachment_id
    ) {

        $attachment =
            get_post(
                $attachment_id
            );

        if (
            ! $attachment
            || $attachment->post_type !== 'attachment'
        ) {
            $issues[] =
                sprintf(
                    /* translators: %d: attachment ID. */
                    __(
                        'File #%d is missing',
                        'family-archive'
                    ),
                    $attachment_id
                );

            continue;
        }

        if (
            (int) $attachment->post_parent
            !== (int) $archive_id
        ) {
            $issues[] =
                sprintf(
                    /* translators: %d: attachment ID. */
                    __(
                        'File #%d belongs to another object',
                        'family-archive'
                    ),
                    $attachment_id
                );
        }

        if (
            function_exists(
                'jfa_attachment_is_private'
            )
            && ! jfa_attachment_is_private(
                $attachment_id
            )
        ) {
            $issues[] =
                sprintf(
                    /* translators: %d: attachment ID. */
                    __(
                        'File #%d is not stored privately',
                        'family-archive'
                    ),
                    $attachment_id
                );
        }
    }

    return array(
        'ok' =>
            empty(
                $issues
            ),

        'issues' =>
            array_values(
                array_unique(
                    $issues
                )
            ),

        'files' =>
            $files,

        'children' =>
            $children,

        'unlisted' =>
            $unlisted,
    );
}


/**
 * Dokumenttyper för ett arkivobjekt.
 */
function jfa_document_manager_type_names(
    $archive_id
) {

    $terms =
        wp_get_post_terms(
            $archive_id,
            'jfa_document_type',
            array(
                'fields' =>
                    'names',
            )
        );

    if (
        is_wp_error(
            $terms
        )
        || ! is_array(
            $terms
        )
    ) {
        return array();
    }

    return $terms;
}


/**
 * Läs filter från request.
 */
function jfa_document_manager_filters() {

    return array(
        'search' =>
            isset(
                $_GET['jfa_search']
            )
                ? sanitize_text_field(
                    wp_unslash(
                        $_GET['jfa_search']
                    )
                )
                : '',

        'person' =>
            isset(
                $_GET['jfa_person']
            )
                ? absint(
                    $_GET['jfa_person']
                )
                : 0,

        'place' =>
            isset(
                $_GET['jfa_place']
            )
                ? sanitize_text_field(
                    wp_unslash(
                        $_GET['jfa_place']
                    )
                )
                : '',

        'date' =>
            isset(
                $_GET['jfa_date']
            )
                ? sanitize_text_field(
                    wp_unslash(
                        $_GET['jfa_date']
                    )
                )
                : '',

        'document_type' =>
            isset(
                $_GET['jfa_document_type']
            )
                ? absint(
                    $_GET[
                        'jfa_document_type'
                    ]
                )
                : 0,

        'status' =>
            isset(
                $_GET['jfa_status']
            )
                ? sanitize_key(
                    wp_unslash(
                        $_GET['jfa_status']
                    )
                )
                : 'all',

        'integrity' =>
            isset(
                $_GET['jfa_integrity']
            )
                ? sanitize_key(
                    wp_unslash(
                        $_GET['jfa_integrity']
                    )
                )
                : 'all',
    );
}


/**
 * Avgör om ett arkivobjekt matchar filtren.
 */
function jfa_document_manager_matches(
    $archive,
    $filters
) {

    if (
        $filters['status'] !== 'all'
        && $archive->post_status
            !== $filters['status']
    ) {
        return false;
    }

    $date =
        get_post_meta(
            $archive->ID,
            '_jfa_archive_date',
            true
        );

    $place =
        get_post_meta(
            $archive->ID,
            '_jfa_archive_place',
            true
        );

    $source =
        get_post_meta(
            $archive->ID,
            '_jfa_archive_source',
            true
        );

    $people =
        jfa_document_manager_people(
            $archive->ID
        );

    $types =
        wp_get_post_terms(
            $archive->ID,
            'jfa_document_type',
            array(
                'fields' =>
                    'ids',
            )
        );

    if (
        is_wp_error(
            $types
        )
    ) {
        $types =
            array();
    }

    $types =
        array_map(
            'absint',
            (array) $types
        );

    if (
        $filters['person']
        && ! in_array(
            $filters['person'],
            $people,
            true
        )
    ) {
        return false;
    }

    if (
        $filters['document_type']
        && ! in_array(
            $filters['document_type'],
            $types,
            true
        )
    ) {
        return false;
    }

    if (
        $filters['place'] !== ''
        && ! jfa_document_manager_contains(
            $place,
            $filters['place']
        )
    ) {
        return false;
    }

    if (
        $filters['date'] !== ''
        && ! jfa_document_manager_contains(
            $date,
            $filters['date']
        )
    ) {
        return false;
    }

    if (
        $filters['search'] !== ''
    ) {

        $haystack =
            implode(
                "\n",
                array(
                    $archive->post_title,
                    $archive->post_content,
                    $date,
                    $place,
                    $source,
                )
            );

        if (
            ! jfa_document_manager_contains(
                $haystack,
                $filters['search']
            )
        ) {
            return false;
        }
    }

    if (
        $filters['integrity'] !== 'all'
    ) {

        $integrity =
            jfa_document_manager_integrity(
                $archive->ID
            );

        if (
            $filters['integrity'] === 'ok'
            && ! $integrity['ok']
        ) {
            return false;
        }

        if (
            $filters['integrity'] === 'review'
            && $integrity['ok']
        ) {
            return false;
        }
    }

    return true;
}


/**
 * Hämta dokument som matchar filtren.
 */
function jfa_document_manager_documents(
    $filters
) {

    $archives =
        get_posts(
            array(
                'post_type' =>
                    'jfa_archive',

                'post_status' =>
                    array(
                        'publish',
                        'draft',
                        'pending',
                        'private',
                        'trash',
                    ),

                'posts_per_page' =>
                    -1,

                'orderby' =>
                    'modified',

                'order' =>
                    'DESC',
            )
        );

    return array_values(
        array_filter(
            $archives,
            function ( $archive ) use ( $filters ) {
                return jfa_document_manager_matches(
                    $archive,
                    $filters
                );
            }
        )
    );
}


/**
 * Admin-CSS.
 */
function jfa_document_manager_admin_assets() {

    if (
        ! isset(
            $_GET['page']
        )
        || sanitize_key(
            wp_unslash(
                $_GET['page']
            )
        ) !== 'jfa-document-manager'
    ) {
        return;
    }

    $path =
        plugin_dir_path(
            __FILE__
        )
        . '../assets/css/document-manager-admin.css';

    wp_enqueue_style(
        'jfa-document-manager-admin',
        plugins_url(
            '../assets/css/document-manager-admin.css',
            __FILE__
        ),
        array(),
        file_exists(
            $path
        )
            ? (string) filemtime(
                $path
            )
            : JFA_VERSION
    );
}

add_action(
    'admin_enqueue_scripts',
    'jfa_document_manager_admin_assets'
);


/**
 * Document Manager.
 */
function jfa_document_manager_admin_page() {

    if (
        ! current_user_can(
            'jfa_access_admin'
        )
    ) {
        wp_die(
            esc_html__(
                'You do not have permission to access this page.',
                'family-archive'
            )
        );
    }

    $filters =
        jfa_document_manager_filters();

    $documents =
        jfa_document_manager_documents(
            $filters
        );

    $people =
        get_posts(
            array(
                'post_type' =>
                    'jfa_person',

                'post_status' =>
                    'publish',

                'posts_per_page' =>
                    -1,

                'orderby' =>
                    'title',

                'order' =>
                    'ASC',
            )
        );

    $document_types =
        get_terms(
            array(
                'taxonomy' =>
                    'jfa_document_type',

                'hide_empty' =>
                    false,

                'orderby' =>
                    'name',

                'order' =>
                    'ASC',
            )
        );

    if (
        is_wp_error(
            $document_types
        )
    ) {
        $document_types =
            array();
    }

    $per_page =
        30;

    $page =
        isset(
            $_GET['paged']
        )
            ? max(
                1,
                absint(
                    $_GET['paged']
                )
            )
            : 1;

    $total =
        count(
            $documents
        );

    $pages =
        max(
            1,
            (int) ceil(
                $total / $per_page
            )
        );

    if (
        $page > $pages
    ) {
        $page =
            $pages;
    }

    $visible_documents =
        array_slice(
            $documents,
            ( $page - 1 )
                * $per_page,
            $per_page
        );

    ?>

    <div class="wrap jfa-document-manager">

        <div class="jfa-document-manager-header">

            <div>

                <h1>
                    <?php
                    esc_html_e(
                        'Documents',
                        'family-archive'
                    );
                    ?>
                </h1>

                <p>
                    <?php
                    esc_html_e(
                        'Manage documents and other archive material, their metadata, document parts, and archive integrity.',
                        'family-archive'
                    );
                    ?>
                </p>

            </div>

            <div class="jfa-document-manager-header-actions">

                <a
                    class="button"
                    href="<?php
                        echo esc_url(
                            admin_url(
                                'admin.php?page=jfa-document-ingest'
                            )
                        );
                    ?>"
                >
                    <?php
                    esc_html_e(
                        'Import document',
                        'family-archive'
                    );
                    ?>
                </a>

                <a
                    class="button button-primary"
                    href="<?php
                        echo esc_url(
                            admin_url(
                                'post-new.php?post_type=jfa_archive'
                            )
                        );
                    ?>"
                >
                    <?php
                    esc_html_e(
                        'Add document',
                        'family-archive'
                    );
                    ?>
                </a>

            </div>

        </div>


        <form
            method="get"
            class="jfa-document-manager-filters"
        >

            <input
                type="hidden"
                name="page"
                value="jfa-document-manager"
            >

            <label>

                <span>
                    <?php
                    esc_html_e(
                        'Search',
                        'family-archive'
                    );
                    ?>
                </span>

                <input
                    type="search"
                    name="jfa_search"
                    value="<?php
                        echo esc_attr(
                            $filters['search']
                        );
                    ?>"
                    placeholder="<?php
                        echo esc_attr__(
                            'Title, description, source…',
                            'family-archive'
                        );
                    ?>"
                >

            </label>


            <label>

                <span>
                    <?php
                    esc_html_e(
                        'Person',
                        'family-archive'
                    );
                    ?>
                </span>

                <select name="jfa_person">

                    <option value="0">
                        <?php
                        esc_html_e(
                            'All people',
                            'family-archive'
                        );
                        ?>
                    </option>

                    <?php foreach (
                        $people
                        as $person
                    ) : ?>

                        <option
                            value="<?php
                                echo esc_attr(
                                    $person->ID
                                );
                            ?>"
                            <?php
                            selected(
                                $filters['person'],
                                (int) $person->ID
                            );
                            ?>
                        >
                            <?php
                            echo esc_html(
                                $person->post_title
                            );
                            ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            </label>


            <label>

                <span>
                    <?php
                    esc_html_e(
                        'Place',
                        'family-archive'
                    );
                    ?>
                </span>

                <input
                    type="text"
                    name="jfa_place"
                    value="<?php
                        echo esc_attr(
                            $filters['place']
                        );
                    ?>"
                >

            </label>


            <label>

                <span>
                    <?php
                    esc_html_e(
                        'Date / period',
                        'family-archive'
                    );
                    ?>
                </span>

                <input
                    type="text"
                    name="jfa_date"
                    value="<?php
                        echo esc_attr(
                            $filters['date']
                        );
                    ?>"
                >

            </label>


            <?php if (
                $document_types
            ) : ?>

                <label>

                    <span>
                        <?php
                        esc_html_e(
                            'Document type',
                            'family-archive'
                        );
                        ?>
                    </span>

                    <select
                        name="jfa_document_type"
                    >

                        <option value="0">
                            <?php
                            esc_html_e(
                                'All document types',
                                'family-archive'
                            );
                            ?>
                        </option>

                        <?php foreach (
                            $document_types
                            as $term
                        ) : ?>

                            <option
                                value="<?php
                                    echo esc_attr(
                                        $term->term_id
                                    );
                                ?>"
                                <?php
                                selected(
                                    $filters[
                                        'document_type'
                                    ],
                                    (int) $term->term_id
                                );
                                ?>
                            >
                                <?php
                                echo esc_html(
                                    $term->name
                                );
                                ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </label>

            <?php endif; ?>


            <label>

                <span>
                    <?php
                    esc_html_e(
                        'Status',
                        'family-archive'
                    );
                    ?>
                </span>

                <select name="jfa_status">

                    <option
                        value="all"
                        <?php
                        selected(
                            $filters['status'],
                            'all'
                        );
                        ?>
                    >
                        <?php
                        esc_html_e(
                            'All statuses',
                            'family-archive'
                        );
                        ?>
                    </option>

                    <?php

                    $statuses = array(
                        'publish' =>
                            __(
                                'Published',
                                'family-archive'
                            ),

                        'draft' =>
                            __(
                                'Draft',
                                'family-archive'
                            ),

                        'pending' =>
                            __(
                                'Pending review',
                                'family-archive'
                            ),

                        'private' =>
                            __(
                                'Private',
                                'family-archive'
                            ),

                        'trash' =>
                            __(
                                'Trash',
                                'family-archive'
                            ),
                    );

                    foreach (
                        $statuses
                        as $status_key =>
                            $status_label
                    ) :

                        ?>

                        <option
                            value="<?php
                                echo esc_attr(
                                    $status_key
                                );
                            ?>"
                            <?php
                            selected(
                                $filters['status'],
                                $status_key
                            );
                            ?>
                        >
                            <?php
                            echo esc_html(
                                $status_label
                            );
                            ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            </label>


            <label>

                <span>
                    <?php
                    esc_html_e(
                        'Integrity',
                        'family-archive'
                    );
                    ?>
                </span>

                <select
                    name="jfa_integrity"
                >

                    <option
                        value="all"
                        <?php
                        selected(
                            $filters['integrity'],
                            'all'
                        );
                        ?>
                    >
                        <?php
                        esc_html_e(
                            'All',
                            'family-archive'
                        );
                        ?>
                    </option>

                    <option
                        value="ok"
                        <?php
                        selected(
                            $filters['integrity'],
                            'ok'
                        );
                        ?>
                    >
                        <?php
                        esc_html_e(
                            'OK',
                            'family-archive'
                        );
                        ?>
                    </option>

                    <option
                        value="review"
                        <?php
                        selected(
                            $filters['integrity'],
                            'review'
                        );
                        ?>
                    >
                        <?php
                        esc_html_e(
                            'Needs review',
                            'family-archive'
                        );
                        ?>
                    </option>

                </select>

            </label>


            <div class="jfa-document-manager-filter-actions">

                <button
                    type="submit"
                    class="button button-primary"
                >
                    <?php
                    esc_html_e(
                        'Filter',
                        'family-archive'
                    );
                    ?>
                </button>

                <a
                    class="button"
                    href="<?php
                        echo esc_url(
                            admin_url(
                                'admin.php?page=jfa-document-manager'
                            )
                        );
                    ?>"
                >
                    <?php
                    esc_html_e(
                        'Reset',
                        'family-archive'
                    );
                    ?>
                </a>

            </div>

        </form>


        <div class="jfa-document-manager-summary">

            <?php
            printf(
                esc_html(
                    /* translators: %d: number of documents matching the current filters. */
                    _n(
                        '%d document',
                        '%d documents',
                        $total,
                        'family-archive'
                    )
                ),
                (int) $total
            );
            ?>

        </div>


        <?php if (
            ! $visible_documents
        ) : ?>

            <div class="notice notice-info inline">

                <p>
                    <?php
                    esc_html_e(
                        'No documents match the current filters.',
                        'family-archive'
                    );
                    ?>
                </p>

            </div>

        <?php else : ?>

            <div class="jfa-document-manager-table-wrap">

                <table
                    class="
                        widefat
                        striped
                        jfa-document-manager-table
                    "
                >

                    <thead>

                        <tr>

                            <th>
                                <?php
                                esc_html_e(
                                    'Document',
                                    'family-archive'
                                );
                                ?>
                            </th>

                            <th>
                                <?php
                                esc_html_e(
                                    'Document files / parts',
                                    'family-archive'
                                );
                                ?>
                            </th>

                            <th>
                                <?php
                                esc_html_e(
                                    'Date / period',
                                    'family-archive'
                                );
                                ?>
                            </th>

                            <th>
                                <?php
                                esc_html_e(
                                    'Place',
                                    'family-archive'
                                );
                                ?>
                            </th>

                            <th>
                                <?php
                                esc_html_e(
                                    'People',
                                    'family-archive'
                                );
                                ?>
                            </th>

                            <th>
                                <?php
                                esc_html_e(
                                    'Type',
                                    'family-archive'
                                );
                                ?>
                            </th>

                            <th>
                                <?php
                                esc_html_e(
                                    'Integrity',
                                    'family-archive'
                                );
                                ?>
                            </th>

                            <th>
                                <?php
                                esc_html_e(
                                    'Status',
                                    'family-archive'
                                );
                                ?>
                            </th>

                        </tr>

                    </thead>


                    <tbody>

                        <?php foreach (
                            $visible_documents
                            as $archive
                        ) : ?>

                            <?php

                            $integrity =
                                jfa_document_manager_integrity(
                                    $archive->ID
                                );

                            $single_pdf_attachment_id =
                                jfa_get_archive_single_pdf_attachment_id(
                                    $archive->ID
                                );

                            $date =
                                get_post_meta(
                                    $archive->ID,
                                    '_jfa_archive_date',
                                    true
                                );

                            $place =
                                get_post_meta(
                                    $archive->ID,
                                    '_jfa_archive_place',
                                    true
                                );

                            $source =
                                get_post_meta(
                                    $archive->ID,
                                    '_jfa_archive_source',
                                    true
                                );

                            $person_ids =
                                jfa_document_manager_people(
                                    $archive->ID
                                );

                            $person_names =
                                array();

                            foreach (
                                $person_ids
                                as $person_id
                            ) {

                                $name =
                                    get_the_title(
                                        $person_id
                                    );

                                if (
                                    $name !== ''
                                ) {
                                    $person_names[] =
                                        $name;
                                }
                            }

                            $type_names =
                                jfa_document_manager_type_names(
                                    $archive->ID
                                );

                            $status_object =
                                get_post_status_object(
                                    $archive->post_status
                                );

                            $status_label =
                                $status_object
                                    ? $status_object->label
                                    : $archive->post_status;

                            ?>

                            <tr>

                                <td
                                    class="jfa-document-manager-title"
                                >

                                    <strong>

                                        <a
                                            href="<?php
                                                echo esc_url(
                                                    get_edit_post_link(
                                                        $archive->ID,
                                                        ''
                                                    )
                                                );
                                            ?>"
                                        >
                                            <?php
                                            echo esc_html(
                                                $archive->post_title
                                                    !== ''
                                                    ? $archive->post_title
                                                    : sprintf(
                                                        /* translators: %d: archive item ID. */
                                                        __(
                                                            'Archive item #%d',
                                                            'family-archive'
                                                        ),
                                                        $archive->ID
                                                    )
                                            );
                                            ?>
                                        </a>

                                    </strong>

                                    <div class="row-actions">

                                        <span>

                                            <a
                                                href="<?php
                                                    echo esc_url(
                                                        get_edit_post_link(
                                                            $archive->ID,
                                                            ''
                                                        )
                                                    );
                                                ?>"
                                            >
                                                <?php
                                                esc_html_e(
                                                    'Edit',
                                                    'family-archive'
                                                );
                                                ?>
                                            </a>

                                        </span>

                                        <?php if (
                                            $archive->post_status
                                                === 'publish'
                                        ) : ?>

                                            <span>
                                                |
                                                <a
                                                    href="<?php
                                                        echo esc_url(
                                                            get_permalink(
                                                                $archive->ID
                                                            )
                                                        );
                                                    ?>"
                                                >
                                                    <?php
                                                    esc_html_e(
                                                        'View',
                                                        'family-archive'
                                                    );
                                                    ?>
                                                </a>
                                            </span>

                                        <?php endif; ?>

                                    </div>

                                    <?php if (
                                        $source !== ''
                                    ) : ?>

                                        <div
                                            class="
                                                jfa-document-manager-source
                                            "
                                        >
                                            <?php
                                            printf(
                                                /* translators: %s: document source or provenance. */
                                                esc_html__(
                                                    'Source: %s',
                                                    'family-archive'
                                                ),
                                                esc_html(
                                                    $source
                                                )
                                            );
                                            ?>
                                        </div>

                                    <?php endif; ?>

                                </td>


                                <td>

                                    <?php if (
                                        $single_pdf_attachment_id
                                    ) : ?>

                                        PDF

                                    <?php else : ?>

                                        <?php
                                        echo esc_html(
                                            count(
                                                $integrity[
                                                    'files'
                                                ]
                                            )
                                        );
                                        ?>

                                    <?php endif; ?>

                                </td>


                                <td>
                                    <?php
                                    echo $date !== ''
                                        ? esc_html(
                                            $date
                                        )
                                        : '—';
                                    ?>
                                </td>


                                <td>
                                    <?php
                                    echo $place !== ''
                                        ? esc_html(
                                            $place
                                        )
                                        : '—';
                                    ?>
                                </td>


                                <td>

                                    <?php if (
                                        $person_names
                                    ) : ?>

                                        <?php
                                        echo esc_html(
                                            implode(
                                                ', ',
                                                $person_names
                                            )
                                        );
                                        ?>

                                    <?php else : ?>

                                        —

                                    <?php endif; ?>

                                </td>


                                <td>

                                    <?php if (
                                        $type_names
                                    ) : ?>

                                        <?php
                                        echo esc_html(
                                            implode(
                                                ', ',
                                                $type_names
                                            )
                                        );
                                        ?>

                                    <?php else : ?>

                                        —

                                    <?php endif; ?>

                                </td>


                                <td>

                                    <?php if (
                                        $integrity['ok']
                                    ) : ?>

                                        <span
                                            class="
                                                jfa-document-integrity
                                                jfa-document-integrity-ok
                                            "
                                        >
                                            <?php
                                            esc_html_e(
                                                'OK',
                                                'family-archive'
                                            );
                                            ?>
                                        </span>

                                    <?php else : ?>

                                        <span
                                            class="
                                                jfa-document-integrity
                                                jfa-document-integrity-review
                                            "
                                        >
                                            <?php
                                            esc_html_e(
                                                'Needs review',
                                                'family-archive'
                                            );
                                            ?>
                                        </span>

                                        <ul
                                            class="
                                                jfa-document-integrity-issues
                                            "
                                        >

                                            <?php foreach (
                                                $integrity[
                                                    'issues'
                                                ]
                                                as $issue
                                            ) : ?>

                                                <li>
                                                    <?php
                                                    echo esc_html(
                                                        $issue
                                                    );
                                                    ?>
                                                </li>

                                            <?php endforeach; ?>

                                        </ul>

                                    <?php endif; ?>

                                </td>


                                <td>
                                    <?php
                                    echo esc_html(
                                        $status_label
                                    );
                                    ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>


        <?php if (
            $pages > 1
        ) : ?>

            <?php

            $pagination_args =
                array(
                    'page' =>
                        'jfa-document-manager',

                    'jfa_search' =>
                        $filters['search'],

                    'jfa_person' =>
                        $filters['person'],

                    'jfa_place' =>
                        $filters['place'],

                    'jfa_date' =>
                        $filters['date'],

                    'jfa_document_type' =>
                        $filters[
                            'document_type'
                        ],

                    'jfa_status' =>
                        $filters['status'],

                    'jfa_integrity' =>
                        $filters['integrity'],
                );

            $pagination_base =
                add_query_arg(
                    $pagination_args,
                    admin_url(
                        'admin.php'
                    )
                );

            ?>

            <div class="tablenav">

                <div
                    class="
                        tablenav-pages
                        jfa-document-manager-pagination
                    "
                >

                    <?php
                    echo wp_kses_post(
                        paginate_links(
                            array(
                                'base' =>
                                    add_query_arg(
                                        'paged',
                                        '%#%',
                                        $pagination_base
                                    ),

                                'format' =>
                                    '',

                                'current' =>
                                    $page,

                                'total' =>
                                    $pages,

                                'prev_text' =>
                                    '‹',

                                'next_text' =>
                                    '›',
                            )
                        )
                    );
                    ?>

                </div>

            </div>

        <?php endif; ?>

    </div>

    <?php
}
