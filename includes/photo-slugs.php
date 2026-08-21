<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Se till att attachments som hör till ett JFA-fotografi
 * aldrig använder exakt samma slug som fotografiposten.
 */
function jfa_fix_photo_attachment_slug( $attachment_id ) {

    $attachment = get_post( $attachment_id );

    if (
        ! $attachment
        || $attachment->post_type !== 'attachment'
        || ! $attachment->post_parent
    ) {
        return;
    }

    $parent = get_post(
        $attachment->post_parent
    );

    if (
        ! $parent
        || $parent->post_type !== 'jfa_photo'
    ) {
        return;
    }

    if (
        $attachment->post_name !==
        $parent->post_name
    ) {
        return;
    }

    wp_update_post(
        array(
            'ID' => $attachment_id,
            'post_name' =>
                $attachment->post_name .
                '-bildfil',
        )
    );
}

add_action(
    'add_attachment',
    'jfa_fix_photo_attachment_slug'
);

add_action(
    'edit_attachment',
    'jfa_fix_photo_attachment_slug'
);


/**
 * När Utvald bild sparas kontrollerar vi också
 * den attachmenten. Det täcker bilder som redan
 * fanns i mediabiblioteket innan fotografiposten skapades.
 */
function jfa_fix_featured_photo_slug(
    $meta_id,
    $post_id,
    $meta_key,
    $meta_value
) {

    if (
        $meta_key !== '_thumbnail_id'
        || get_post_type( $post_id ) !== 'jfa_photo'
    ) {
        return;
    }

    $attachment_id = absint(
        $meta_value
    );

    if ( ! $attachment_id ) {
        return;
    }

    $attachment = get_post(
        $attachment_id
    );

    $photo = get_post(
        $post_id
    );

    if (
        ! $attachment
        || ! $photo
        || $attachment->post_type !== 'attachment'
    ) {
        return;
    }

    if (
        $attachment->post_name ===
        $photo->post_name
    ) {

        wp_update_post(
            array(
                'ID' => $attachment_id,
                'post_name' =>
                    $attachment->post_name .
                    '-bildfil',
            )
        );
    }
}

add_action(
    'added_post_meta',
    'jfa_fix_featured_photo_slug',
    10,
    4
);

add_action(
    'updated_post_meta',
    'jfa_fix_featured_photo_slug',
    10,
    4
);
