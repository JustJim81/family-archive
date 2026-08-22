<?php

/**
 * Manual regression test:
 *
 * Verifies that GEDCOM XREF changes do not
 * change persistent identity.
 */

require '/var/www/html/wp-load.php';

require_once '/var/www/html/wp-content/plugins/family-archive/includes/gedcom-reader.php';
require_once '/var/www/html/wp-content/plugins/family-archive/includes/gedcom-normalizer.php';


function fail_test($message) {
    echo "FAIL: {$message}\n";
    exit(1);
}


function load_and_normalize($file) {

    $parsed =
        jfa_gedcom_read_file($file);


    if (is_wp_error($parsed)) {
        fail_test(
            $parsed->get_error_message()
        );
    }


    $normalized =
        jfa_gedcom_normalize_document(
            $parsed
        );


    if (is_wp_error($normalized)) {
        fail_test(
            $normalized->get_error_message()
        );
    }


    return $normalized;
}


echo "=== GEDCOM IDENTITY TEST ===\n";


$v1 =
    load_and_normalize(
        '/tmp/basic-v1.ged'
    );


$v2 =
    load_and_normalize(
        '/tmp/basic-xref-renumbered.ged'
    );


echo "V1 people: ";
echo count($v1['people']);
echo "\n";


echo "V2 people: ";
echo count($v2['people']);
echo "\n";


if (
    count($v1['people'])
    !==
    count($v2['people'])
) {
    fail_test(
        "Person count changed."
    );
}


$v1_uids = array();

foreach ($v1['people'] as $person) {

    $v1_uids[] =
        $person['persistent_id']
        ?? '';
}


$v2_uids = array();

foreach ($v2['people'] as $person) {

    $v2_uids[] =
        $person['persistent_id']
        ?? '';
}


sort($v1_uids);
sort($v2_uids);


if ($v1_uids !== $v2_uids) {

    fail_test(
        "Persistent identities changed."
    );
}


echo "Persistent identities preserved\n";
echo "PASS\n";
