<?php

/**
 * Full GEDCOM import lifecycle regression test.
 *
 * Verifies:
 *
 * - First import creates identities.
 * - Second import with changed XREF updates existing identities.
 * - No duplicate persons are created.
 */

require '/var/www/html/wp-load.php';


function fail_test($message) {

    echo "FAIL: {$message}\n";

    exit(1);
}


function count_jfa_persons() {

    $query =
        new WP_Query(
            array(
                'post_type' =>
                    'jfa_person',

                'post_status' =>
                    'any',

                'posts_per_page' =>
                    -1,

                'fields' =>
                    'ids',
            )
        );


    return count(
        $query->posts
    );
}


function count_source_links() {

    global $wpdb;


    $table =
        jfa_person_source_links_table_name();


    return (int)
        $wpdb->get_var(
            "SELECT COUNT(*) FROM {$table}"
        );
}



function import_file($source_id, $file) {

    $result =
        jfa_gedcom_import_file(
            $source_id,
            $file,
            array(
                'dry_run' =>
                    false,
            )
        );


    if (
        is_wp_error($result)
    ) {

        fail_test(
            $result->get_error_message()
        );
    }


    return $result;
}


echo "=== IMPORT LIFECYCLE TEST ===\n";


$source =
    jfa_create_import_source(
        array(
            'source_type' =>
                'gedcom',

            'label' =>
                'Compatibility lifecycle test',

            'source_system' =>
                'MYHERITAGE',

            'source_system_version' =>
                '5.5.1',

            'dialect' =>
                'myheritage',
        )
    );


if (
    is_wp_error($source)
) {

    fail_test(
        $source->get_error_message()
    );
}


$source_id =
    absint(
        $source['id']
    );


echo "Source ID: {$source_id}\n";


echo "\n=== FIRST IMPORT ===\n";


$before_first =
    count_jfa_persons();


echo "Persons before first import: {$before_first}\n";


import_file(
    $source_id,
    '/tmp/basic-v1.ged'
);


$after_first =
    count_jfa_persons();


$links_after_first =
    count_source_links();


echo "Persons after first import: {$after_first}\n";
echo "Links after first import: {$links_after_first}\n";


if (
    ($after_first - $before_first) !== 2
) {

    fail_test(
        "Expected exactly 2 new persons after first import."
    );
}



echo "\n=== SECOND IMPORT (XREF CHANGED) ===\n";


import_file(
    $source_id,
    '/tmp/basic-xref-renumbered.ged'
);


$after_second =
    count_jfa_persons();


$links_after_second =
    count_source_links();


echo "Persons after second import: {$after_second}\n";
echo "Links after second import: {$links_after_second}\n";


if (
    $after_second !== $after_first
) {

    fail_test(
        "Duplicate persons created during re-import."
    );
}


if (
    $links_after_second !== $links_after_first
) {

    fail_test(
        "Duplicate source links created during re-import."
    );
}


echo "\nIMPORT LIFECYCLE: PASS\n";
