<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


/**
 * =========================================================
 * ADMINMENY
 * =========================================================
 */

function jfa_photo_identifications_admin_menu() {

    add_submenu_page(
        null,
        __(
            'Photo identification suggestions',
            'family-archive'
        ),
        __(
            'Photo identification suggestions',
            'family-archive'
        ),
        'jfa_moderate',
        'jfa-identifications',
        'jfa_photo_identifications_admin_page'
    );
}

add_action(
    'admin_menu',
    'jfa_photo_identifications_admin_menu',
    20
);


/**
 * =========================================================
 * HÄMTA FÖRSLAG
 * =========================================================
 */

function jfa_get_photo_identifications(
    $status = ''
) {

    $args = array(
        'post_type'      => 'jfa_identification',
        'post_status'    => 'any',
        'posts_per_page' => -1,
        'meta_key'       => '_jfa_identification_created_at',
        'orderby'        => 'meta_value',
        'order'          => 'DESC',
    );


    if ( $status !== '' ) {

        $args['meta_query'] = array(
            array(
                'key'   => '_jfa_identification_status',
                'value' => sanitize_key(
                    $status
                ),
            ),
        );
    }


    return get_posts(
        $args
    );
}


/**
 * Antal väntande identifieringsförslag.
 */
function jfa_pending_identification_count() {

    return count(
        jfa_get_photo_identifications(
            'pending'
        )
    );
}


/**
 * =========================================================
 * STATUSNAMN
 * =========================================================
 */

function jfa_identification_status_label(
    $status
) {

    switch ( $status ) {

        case 'approved':
            return __(
                'Approved',
                'family-archive'
            );

        case 'rejected':
            return __(
                'Rejected',
                'family-archive'
            );

        case 'pending':
        default:
            return __(
                'Pending',
                'family-archive'
            );
    }
}


/**
 * =========================================================
 * ADMINSIDA
 * =========================================================
 */

function jfa_photo_identifications_admin_page() {

    if (
        ! current_user_can(
            'jfa_moderate'
        )
    ) {
        return;
    }


    $items =
        jfa_get_photo_identifications();

    $published_people =
        function_exists(
            'jfa_identification_published_people'
        )
            ? jfa_identification_published_people()
            : array();

    ?>

    <div class="wrap">

        <h1>
            <?php
            esc_html_e(
                'Photo identification suggestions',
                'family-archive'
            );
            ?>
        </h1>


        <p>
            <?php
            esc_html_e(
                'Suggestions from family members who recognize people in photos are shown here.',
                'family-archive'
            );
            ?>
        </p>

        <p>
            <?php
            esc_html_e(
                'A suggestion never changes information in the archive automatically.',
                'family-archive'
            );
            ?>
        </p>


        <?php if ( ! $items ) : ?>

            <div
                class="notice notice-info inline"
            >
                <p>
                    <?php
                    esc_html_e(
                        'There are no photo identification suggestions.',
                        'family-archive'
                    );
                    ?>
                </p>
            </div>

        <?php else : ?>

            <table
                class="widefat striped"
            >

                <thead>

                    <tr>
                        <th><?php esc_html_e( 'Photo', 'family-archive' ); ?></th>
                        <th><?php esc_html_e( 'Suggested name', 'family-archive' ); ?></th>
                        <th><?php esc_html_e( 'Comment', 'family-archive' ); ?></th>
                        <th><?php esc_html_e( 'Submitted by', 'family-archive' ); ?></th>
                        <th><?php esc_html_e( 'Time', 'family-archive' ); ?></th>
                        <th><?php esc_html_e( 'Status', 'family-archive' ); ?></th>
                        <th><?php esc_html_e( 'Action', 'family-archive' ); ?></th>
                    </tr>

                </thead>


                <tbody>

                    <?php foreach (
                        $items
                        as $item
                    ) : ?>

                        <?php

                        $photo_id =
                            absint(
                                get_post_meta(
                                    $item->ID,
                                    '_jfa_identification_photo_id',
                                    true
                                )
                            );


                        $suggested_name =
                            get_post_meta(
                                $item->ID,
                                '_jfa_identification_name',
                                true
                            );


                        $comment =
                            get_post_meta(
                                $item->ID,
                                '_jfa_identification_comment',
                                true
                            );


                        $user_id =
                            absint(
                                get_post_meta(
                                    $item->ID,
                                    '_jfa_identification_user_id',
                                    true
                                )
                            );


                        $stored_user_name =
                            get_post_meta(
                                $item->ID,
                                '_jfa_identification_user_name',
                                true
                            );


                        $created_at =
                            get_post_meta(
                                $item->ID,
                                '_jfa_identification_created_at',
                                true
                            );


                        $status =
                            get_post_meta(
                                $item->ID,
                                '_jfa_identification_status',
                                true
                            );


                        /*
                         * Hämta aktuellt användarnamn om kontot
                         * fortfarande finns. Annars använder vi
                         * namnet som sparades när förslaget skickades.
                         */
                        $user =
                            $user_id
                                ? get_userdata(
                                    $user_id
                                )
                                : false;


                        $user_name =
                            $user
                                ? $user->display_name
                                : $stored_user_name;


                        /*
                         * Fotot kan i teorin ha raderats senare.
                         * Identifieringsförslaget ska ändå finnas kvar.
                         */
                        $photo =
                            $photo_id
                                ? get_post(
                                    $photo_id
                                )
                                : null;

                        ?>


                        <tr>

                            <td>

                                <?php if (
                                    $photo
                                    && $photo->post_type
                                        === 'jfa_photo'
                                ) : ?>

                                    <strong>
                                        <?php
                                        echo esc_html(
                                            get_the_title(
                                                $photo_id
                                            )
                                        );
                                        ?>
                                    </strong>

                                    <br>

                                    <a
                                        href="<?php
                                            echo esc_url(
                                                get_permalink(
                                                    $photo_id
                                                )
                                            );
                                        ?>"
                                        target="_blank"
                                        rel="noopener"
                                    >
                                        <?php
                                        esc_html_e(
                                            'View photo',
                                            'family-archive'
                                        );
                                        ?>
                                    </a>

                                <?php else : ?>

                                    <em>
                                        <?php
                                        esc_html_e(
                                            'The photo no longer exists.',
                                            'family-archive'
                                        );
                                        ?>
                                    </em>

                                <?php endif; ?>

                            </td>


                            <td>

                                <strong>
                                    <?php
                                    echo esc_html(
                                        $suggested_name
                                    );
                                    ?>
                                </strong>

                            </td>


                            <td>

                                <?php if (
                                    trim(
                                        (string) $comment
                                    ) !== ''
                                ) : ?>

                                    <?php
                                    echo nl2br(
                                        esc_html(
                                            $comment
                                        )
                                    );
                                    ?>

                                <?php else : ?>

                                    <em>
                                        <?php
                                        esc_html_e(
                                            'No comment',
                                            'family-archive'
                                        );
                                        ?>
                                    </em>

                                <?php endif; ?>

                            </td>


                            <td>

                                <?php
                                echo esc_html(
                                    $user_name
                                        ?: __(
                                            'Unknown user',
                                            'family-archive'
                                        )
                                );
                                ?>

                            </td>


                            <td>

                                <?php
                                echo esc_html(
                                    $created_at
                                );
                                ?>

                            </td>


                            <td>

                                <?php
                                echo esc_html(
                                    jfa_identification_status_label(
                                        $status
                                    )
                                );
                                ?>

                            </td>


                            <td>

                                <?php if (
                                    $status === 'pending'
                                ) : ?>

                                    <form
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
                                            value="jfa_identification_decision"
                                        >

                                        <input
                                            type="hidden"
                                            name="identification_id"
                                            value="<?php
                                                echo esc_attr(
                                                    $item->ID
                                                );
                                            ?>"
                                        >

                                        <?php
                                        wp_nonce_field(
                                            'jfa_identification_decision_'
                                            . $item->ID
                                        );
                                        ?>


                                        <p>
                                            <label>
                                                <strong>
                                                    <?php
                                                    esc_html_e(
                                                        'Link to person',
                                                        'family-archive'
                                                    );
                                                    ?>
                                                </strong>
                                            </label>
                                        </p>


                                        <select
                                            name="person_id"
                                            style="min-width:220px;"
                                        >

                                            <option value="">
                                                <?php
                                                esc_html_e(
                                                    '— Select person —',
                                                    'family-archive'
                                                );
                                                ?>
                                            </option>

                                            <?php foreach (
                                                $published_people
                                                as $person
                                            ) : ?>

                                                <option
                                                    value="<?php
                                                        echo esc_attr(
                                                            $person->ID
                                                        );
                                                    ?>"
                                                >
                                                    <?php
                                                    echo esc_html(
                                                        $person->post_title
                                                    );
                                                    ?>
                                                </option>

                                            <?php endforeach; ?>

                                        </select>


                                        <p>

                                            <button
                                                type="submit"
                                                name="decision"
                                                value="approve"
                                                class="button button-primary"
                                            >
                                                <?php
                                                esc_html_e(
                                                    'Approve and link',
                                                    'family-archive'
                                                );
                                                ?>
                                            </button>

                                        </p>


                                        <p>

                                            <button
                                                type="submit"
                                                name="decision"
                                                value="reject"
                                                class="button"
                                                onclick="return confirm(
                                                    '<?php
                                                    echo esc_js(
                                                        __(
                                                            'Do you want to reject this identification suggestion?',
                                                            'family-archive'
                                                        )
                                                    );
                                                    ?>'
                                                );"
                                            >
                                                <?php
                                                esc_html_e(
                                                    'Reject',
                                                    'family-archive'
                                                );
                                                ?>
                                            </button>

                                        </p>


                                        <p>

                                            <button
                                                type="submit"
                                                name="decision"
                                                value="delete"
                                                class="button"
                                                style="
                                                    color:#b32d2e;
                                                    border-color:#b32d2e;
                                                "
                                                onclick="return confirm(
                                                    '<?php
                                                    echo esc_js(
                                                        __(
                                                            'Are you sure you want to delete this identification suggestion?',
                                                            'family-archive'
                                                        )
                                                    );
                                                    ?>'
                                                );"
                                            >
                                                <?php
                                                esc_html_e(
                                                    'Delete',
                                                    'family-archive'
                                                );
                                                ?>
                                            </button>

                                        </p>

                                    </form>

                                <?php else : ?>

                                    <?php

                                    $linked_person_id =
                                        absint(
                                            get_post_meta(
                                                $item->ID,
                                                '_jfa_identification_person_id',
                                                true
                                            )
                                        );

                                    ?>

                                    <?php if (
                                        $status === 'approved'
                                        && $linked_person_id
                                    ) : ?>

                                        <strong>
                                            <?php
                                            esc_html_e(
                                                'Linked to:',
                                                'family-archive'
                                            );
                                            ?>
                                        </strong>

                                        <br>

                                        <a
                                            href="<?php
                                                echo esc_url(
                                                    get_permalink(
                                                        $linked_person_id
                                                    )
                                                );
                                            ?>"
                                            target="_blank"
                                            rel="noopener"
                                        >
                                            <?php
                                            echo esc_html(
                                                get_the_title(
                                                    $linked_person_id
                                                )
                                            );
                                            ?>
                                        </a>

                                    <?php else : ?>

                                        —

                                    <?php endif; ?>


                                    <form
                                        method="post"
                                        action="<?php
                                            echo esc_url(
                                                admin_url(
                                                    'admin-post.php'
                                                )
                                            );
                                        ?>"
                                        style="margin-top:10px;"
                                    >

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="jfa_identification_decision"
                                        >

                                        <input
                                            type="hidden"
                                            name="identification_id"
                                            value="<?php
                                                echo esc_attr(
                                                    $item->ID
                                                );
                                            ?>"
                                        >

                                        <?php
                                        wp_nonce_field(
                                            'jfa_identification_decision_'
                                            . $item->ID
                                        );
                                        ?>


                                        <button
                                            type="submit"
                                            name="decision"
                                            value="delete"
                                            class="button"
                                            style="
                                                color:#b32d2e;
                                                border-color:#b32d2e;
                                            "
                                            onclick="return confirm(
                                                '<?php
                                                echo esc_js(
                                                    __(
                                                        'Are you sure you want to delete this identification suggestion? Any existing photo-to-person link will be preserved.',
                                                        'family-archive'
                                                    )
                                                );
                                                ?>'
                                            );"
                                        >
                                            <?php
                                            esc_html_e(
                                                'Delete',
                                                'family-archive'
                                            );
                                            ?>
                                        </button>

                                    </form>

                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        <?php endif; ?>

    </div>

    <?php
}


/**
 * =========================================================
 * BEHANDLA IDENTIFIERINGSFÖRSLAG
 * =========================================================
 */


/**
 * Hämta alla publicerade JFA-personer för adminval.
 */
function jfa_identification_published_people() {

    $people = get_posts(
        array(
            'post_type'      => 'jfa_person',
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'orderby'        => 'title',
            'order'          => 'ASC',
        )
    );

    return array_values(
        array_filter(
            $people,
            function ( $person ) {

                return
                    function_exists(
                        'jfa_is_person_profile_published'
                    )
                    && jfa_is_person_profile_published(
                        $person->ID
                    );
            }
        )
    );
}


/**
 * Spara information om hur ett förslag behandlades.
 */
function jfa_record_identification_decision(
    $identification_id,
    $status,
    $person_id = 0
) {

    update_post_meta(
        $identification_id,
        '_jfa_identification_status',
        $status
    );

    update_post_meta(
        $identification_id,
        '_jfa_identification_reviewed_by',
        get_current_user_id()
    );

    update_post_meta(
        $identification_id,
        '_jfa_identification_reviewed_at',
        current_time( 'mysql' )
    );


    if ( $person_id ) {

        update_post_meta(
            $identification_id,
            '_jfa_identification_person_id',
            absint( $person_id )
        );

    } else {

        delete_post_meta(
            $identification_id,
            '_jfa_identification_person_id'
        );
    }
}


/**
 * Adminhantering av Godkänn / Avvisa.
 */
function jfa_handle_identification_decision() {

    if (
        ! current_user_can(
            'jfa_moderate'
        )
    ) {

        wp_die(
            esc_html__(
                'You do not have permission to perform this action.',
                'family-archive'
            ),
            esc_html__(
                'Access denied',
                'family-archive'
            ),
            array(
                'response' => 403,
            )
        );
    }


    $identification_id =
        isset(
            $_POST['identification_id']
        )
            ? absint(
                $_POST['identification_id']
            )
            : 0;


    if (
        ! $identification_id
        || get_post_type(
            $identification_id
        ) !== 'jfa_identification'
    ) {

        wp_die(
            esc_html__(
                'The identification suggestion could not be found.',
                'family-archive'
            ),
            esc_html__(
                'Invalid request',
                'family-archive'
            ),
            array(
                'response' => 400,
            )
        );
    }


    check_admin_referer(
        'jfa_identification_decision_'
        . $identification_id
    );


    $decision =
        isset(
            $_POST['decision']
        )
            ? sanitize_key(
                wp_unslash(
                    $_POST['decision']
                )
            )
            : '';


    /*
     * Ett granskningsärende får raderas oavsett status.
     * Detta påverkar INTE fotografiets redan sparade
     * personkopplingar.
     */
    if ( $decision === 'delete' ) {

        $deleted =
            wp_delete_post(
                $identification_id,
                true
            );


        if ( ! $deleted ) {

            wp_die(
                esc_html__(
                    'The identification suggestion could not be deleted.',
                    'family-archive'
                ),
                esc_html__(
                    'Error',
                    'family-archive'
                ),
                array(
                    'response' => 500,
                )
            );
        }


        wp_safe_redirect(
            add_query_arg(
                'jfa_identification_message',
                'deleted',
                admin_url(
                    'admin.php?page=jfa-identifications'
                )
            )
        );

        exit;
    }


    /*
     * Ett behandlat förslag får inte godkännas eller
     * avvisas igen av misstag.
     */
    $current_status =
        get_post_meta(
            $identification_id,
            '_jfa_identification_status',
            true
        );


    if ( $current_status !== 'pending' ) {

        wp_safe_redirect(
            add_query_arg(
                'jfa_identification_message',
                'already_processed',
                admin_url(
                    'admin.php?page=jfa-identifications'
                )
            )
        );

        exit;
    }


    /**
     * -----------------------------------------------------
     * AVVISA
     * -----------------------------------------------------
     */
    if ( $decision === 'reject' ) {

        jfa_record_identification_decision(
            $identification_id,
            'rejected'
        );


        wp_safe_redirect(
            add_query_arg(
                'jfa_identification_message',
                'rejected',
                admin_url(
                    'admin.php?page=jfa-identifications'
                )
            )
        );

        exit;
    }


    /**
     * -----------------------------------------------------
     * GODKÄNN
     * -----------------------------------------------------
     */
    if ( $decision !== 'approve' ) {

        wp_die(
            esc_html__(
                'Invalid action.',
                'family-archive'
            ),
            esc_html__(
                'Error',
                'family-archive'
            ),
            array(
                'response' => 400,
            )
        );
    }


    $person_id =
        isset(
            $_POST['person_id']
        )
            ? absint(
                $_POST['person_id']
            )
            : 0;


    if (
        ! $person_id
        || get_post_type(
            $person_id
        ) !== 'jfa_person'
        || ! function_exists(
            'jfa_is_person_profile_published'
        )
        || ! jfa_is_person_profile_published(
            $person_id
        )
    ) {

        wp_safe_redirect(
            add_query_arg(
                'jfa_identification_message',
                'invalid_person',
                admin_url(
                    'admin.php?page=jfa-identifications'
                )
            )
        );

        exit;
    }


    $photo_id =
        absint(
            get_post_meta(
                $identification_id,
                '_jfa_identification_photo_id',
                true
            )
        );


    if (
        ! $photo_id
        || get_post_type(
            $photo_id
        ) !== 'jfa_photo'
    ) {

        wp_safe_redirect(
            add_query_arg(
                'jfa_identification_message',
                'invalid_photo',
                admin_url(
                    'admin.php?page=jfa-identifications'
                )
            )
        );

        exit;
    }


    /*
     * Ett godkänt identifieringsförslag betyder att personen
     * faktiskt är avbildad. Om personen tidigare bara var
     * relaterad flyttas relationen därför automatiskt till
     * pictured.
     */
    $relations =
        jfa_get_photo_person_relations(
            $photo_id
        );

    $pictured =
        $relations[
            'pictured'
        ];

    if (
        ! in_array(
            $person_id,
            $pictured,
            true
        )
    ) {
        $pictured[] =
            $person_id;
    }


    $relation_result =
        jfa_update_photo_person_relations(
            $photo_id,
            array(
                'pictured' =>
                    $pictured,
            )
        );

    if (
        is_wp_error(
            $relation_result
        )
    ) {
        wp_safe_redirect(
            add_query_arg(
                'jfa_identification_message',
                'invalid_photo',
                admin_url(
                    'admin.php?page=jfa-identifications'
                )
            )
        );

        exit;
    }


    jfa_record_identification_decision(
        $identification_id,
        'approved',
        $person_id
    );


    wp_safe_redirect(
        add_query_arg(
            'jfa_identification_message',
            'approved',
            admin_url(
                'admin.php?page=jfa-identifications'
            )
        )
    );

    exit;
}


add_action(
    'admin_post_jfa_identification_decision',
    'jfa_handle_identification_decision'
);
