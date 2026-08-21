<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


/**
 * Posttyper som kan modereras.
 */
function jfa_reviewable_post_types() {

    return array(
        'jfa_photo',
        'jfa_archive',
    );
}


/**
 * Hämta granskningsstatus.
 *
 * published = normalt synligt
 * review    = tillfälligt dolt efter begäran
 * hidden    = dolt av administratör
 */
function jfa_get_review_status( $post_id ) {

    $status = get_post_meta(
        $post_id,
        '_jfa_review_status',
        true
    );

    if (
        ! in_array(
            $status,
            array(
                'published',
                'review',
                'hidden',
            ),
            true
        )
    ) {
        return 'published';
    }

    return $status;
}


/**
 * Är objektet under granskning?
 */
function jfa_is_under_review( $post_id ) {

    return (
        jfa_get_review_status( $post_id )
        === 'review'
    );
}


/**
 * Är objektet administrativt dolt?
 */
function jfa_is_review_hidden( $post_id ) {

    return (
        jfa_get_review_status( $post_id )
        === 'hidden'
    );
}


/**
 * Får aktuell användare se objektet?
 *
 * Administratörer får alltid se materialet.
 * Vanliga användare ser endast publicerat material.
 */
function jfa_user_can_view_reviewable_post( $post_id ) {

    if (
        jfa_current_user_can_access_admin()
    ) {
        return true;
    }

    return (
        jfa_get_review_status( $post_id )
        === 'published'
    );
}


/**
 * Begär granskning.
 *
 * Materialet raderas inte. Status ändras endast till review.
 */
function jfa_request_review(
    $post_id,
    $reason,
    $user_id = 0
) {

    $post_id = absint(
        $post_id
    );

    if ( ! $post_id ) {
        return new WP_Error(
            'jfa_invalid_post',
            __(
                'Invalid item.',
                'family-archive'
            )
        );
    }

    if (
        ! in_array(
            get_post_type( $post_id ),
            jfa_reviewable_post_types(),
            true
        )
    ) {
        return new WP_Error(
            'jfa_not_reviewable',
            __(
                'This item cannot be reviewed.',
                'family-archive'
            )
        );
    }

    $user_id = $user_id
        ? absint( $user_id )
        : get_current_user_id();

    if ( ! $user_id ) {
        return new WP_Error(
            'jfa_not_logged_in',
            __(
                'You must be logged in.',
                'family-archive'
            )
        );
    }

    $reason = sanitize_textarea_field(
        $reason
    );

    if ( $reason === '' ) {
        return new WP_Error(
            'jfa_missing_reason',
            __(
                'Enter why the material should be reviewed.',
                'family-archive'
            )
        );
    }

    update_post_meta(
        $post_id,
        '_jfa_review_status',
        'review'
    );

    update_post_meta(
        $post_id,
        '_jfa_review_requested_by',
        $user_id
    );

    update_post_meta(
        $post_id,
        '_jfa_review_requested_at',
        current_time(
            'mysql'
        )
    );

    update_post_meta(
        $post_id,
        '_jfa_review_reason',
        $reason
    );

    return true;
}


/**
 * Återpublicera ett granskat/dolt objekt.
 *
 * Vi behåller uppgifterna om den senaste begäran som historik.
 */
function jfa_publish_reviewable_post( $post_id ) {

    $post_id = absint(
        $post_id
    );

    if (
        ! current_user_can(
            'jfa_moderate'
        )
    ) {
        return new WP_Error(
            'jfa_forbidden',
            __(
                'You do not have permission.',
                'family-archive'
            )
        );
    }

    update_post_meta(
        $post_id,
        '_jfa_review_status',
        'published'
    );

    update_post_meta(
        $post_id,
        '_jfa_review_resolved_at',
        current_time(
            'mysql'
        )
    );

    update_post_meta(
        $post_id,
        '_jfa_review_resolved_by',
        get_current_user_id()
    );

    return true;
}


/**
 * Dölj objekt efter administratörens granskning.
 *
 * Inte heller här raderas några filer.
 */
function jfa_hide_reviewable_post( $post_id ) {

    $post_id = absint(
        $post_id
    );

    if (
        ! current_user_can(
            'jfa_moderate'
        )
    ) {
        return new WP_Error(
            'jfa_forbidden',
            __(
                'You do not have permission.',
                'family-archive'
            )
        );
    }

    update_post_meta(
        $post_id,
        '_jfa_review_status',
        'hidden'
    );

    update_post_meta(
        $post_id,
        '_jfa_review_resolved_at',
        current_time(
            'mysql'
        )
    );

    update_post_meta(
        $post_id,
        '_jfa_review_resolved_by',
        get_current_user_id()
    );

    return true;
}


/**
 * Hantera inskickad begäran om granskning.
 */
function jfa_handle_review_request() {

    if ( ! jfa_user_can_view_private_archive() ) {
        wp_die(
            __(
                'You do not have permission to use the family archive.',
                'family-archive'
            ),
            __(
                'Access denied',
                'family-archive'
            ),
            array(
                'response' => 403,
            )
        );
    }

    $post_id = isset( $_POST['jfa_review_post_id'] )
        ? absint( $_POST['jfa_review_post_id'] )
        : 0;

    if (
        ! $post_id
        || ! isset( $_POST['jfa_review_nonce'] )
        || ! wp_verify_nonce(
            sanitize_text_field(
                wp_unslash(
                    $_POST['jfa_review_nonce']
                )
            ),
            'jfa_request_review_' . $post_id
        )
    ) {
        wp_die(
            __(
                'The request could not be verified.',
                'family-archive'
            ),
            __(
                'Invalid request',
                'family-archive'
            ),
            array(
                'response' => 403,
            )
        );
    }

    $reason = isset( $_POST['jfa_review_reason'] )
        ? sanitize_textarea_field(
            wp_unslash(
                $_POST['jfa_review_reason']
            )
        )
        : '';

    $result = jfa_request_review(
        $post_id,
        $reason,
        get_current_user_id()
    );

    if ( is_wp_error( $result ) ) {

        wp_die(
            esc_html(
                $result->get_error_message()
            ),
            __(
                'The request could not be submitted.',
                'family-archive'
            ),
            array(
                'response' => 400,
            )
        );
    }

    wp_safe_redirect(
        add_query_arg(
            'jfa_review_requested',
            '1',
            jfa_get_route_url( 'archive' )
        )
    );

    exit;
}

add_action(
    'admin_post_jfa_request_review',
    'jfa_handle_review_request'
);


/**
 * Dölj material som är under granskning eller administrativt
 * dolt för vanliga användare.
 *
 * Administratörer kan fortfarande öppna objektet.
 */
function jfa_protect_reviewable_frontend() {

    if (
        ! is_singular(
            jfa_reviewable_post_types()
        )
    ) {
        return;
    }

    $post_id =
        get_queried_object_id();

    if ( ! $post_id ) {
        return;
    }

    if (
        jfa_user_can_view_reviewable_post(
            $post_id
        )
    ) {
        return;
    }

    global $wp_query;

    if ( $wp_query ) {
        $wp_query->set_404();
    }

    status_header( 404 );
    nocache_headers();

    $template =
        get_404_template();

    if ( $template ) {
        include $template;
    } else {
        wp_die(
            __(
                'The material is temporarily unavailable.',
                'family-archive'
            ),
            __(
                'Material under review',
                'family-archive'
            ),
            array(
                'response' => 404,
            )
        );
    }

    exit;
}

add_action(
    'template_redirect',
    'jfa_protect_reviewable_frontend',
    3
);


/**
 * Rendera formulär för "Begär granskning".
 */
function jfa_render_review_request_form(
    $post_id
) {

    $post_id = absint(
        $post_id
    );

    if (
        ! $post_id
        || ! jfa_user_can_view_private_archive()
        || jfa_current_user_can_access_admin()
    ) {
        return;
    }

    if (
        jfa_get_review_status(
            $post_id
        ) !== 'published'
    ) {
        return;
    }

    ?>

    <section class="jfa-card jfa-review-request">

        <h2>
            <?php
            esc_html_e(
                'Request review',
                'family-archive'
            );
            ?>
        </h2>

        <p>
            <?php
            esc_html_e(
                'If the material contains something that feels too private, inappropriate, or should be hidden, you can request a review. The material will be temporarily hidden until an administrator has reviewed it.',
                'family-archive'
            );
            ?>
        </p>

        <form
                class="jfa-form"
            method="post"
            action="<?php
                echo esc_url(
                    admin_url(
                        'admin-post.php'
                    )
                );
            ?>"
        >

            <input
                type="hidden"
                name="action"
                value="jfa_request_review"
            >

            <input
                type="hidden"
                name="jfa_review_post_id"
                value="<?php
                    echo esc_attr(
                        $post_id
                    );
                ?>"
            >

            <?php
            wp_nonce_field(
                'jfa_request_review_' . $post_id,
                'jfa_review_nonce'
            );
            ?>

            <p>

                <label
                    for="jfa_review_reason_<?php
                        echo esc_attr(
                            $post_id
                        );
                    ?>"
                >
                    <strong>
                        <?php
                        esc_html_e(
                            'Why should this material be reviewed?',
                            'family-archive'
                        );
                        ?>
                    </strong>
                </label>

                <br>

                <textarea
                    id="jfa_review_reason_<?php
                        echo esc_attr(
                            $post_id
                        );
                    ?>"
                    name="jfa_review_reason"
                    rows="4"
                    required
                    class="widefat"
                    placeholder="<?php
                        echo esc_attr__(
                            'Example: My face is visible in the photo and I do not want it to be published.',
                            'family-archive'
                        );
                    ?>"
                ></textarea>

            </p>

            <p>

                <button
                    type="submit"
                    class="button"
                >
                    <?php
                    esc_html_e(
                        'Request review',
                        'family-archive'
                    );
                    ?>
                </button>

            </p>

        </form>

    </section>

    <?php
}
