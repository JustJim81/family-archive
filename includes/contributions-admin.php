<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


/**
 * =========================================================
 * ADMINMENY
 * =========================================================
 */

function jfa_contributions_admin_menu() {

    add_submenu_page(
        null,
        __(
            'Submitted material',
            'family-archive'
        ),
        __(
            'Submitted material',
            'family-archive'
        ),
        'jfa_moderate',
        'jfa-contributions',
        'jfa_contributions_admin_page'
    );
}

add_action(
    'admin_menu',
    'jfa_contributions_admin_menu',
    20
);


/**
 * =========================================================
 * HÄMTA INSKICKAT MATERIAL
 * =========================================================
 */

function jfa_get_contributions(
    $status = ''
) {

    $args = array(
        'post_type'      => 'jfa_contribution',
        'post_status'    => 'any',
        'posts_per_page' => -1,
        'meta_key'       => '_jfa_contribution_created_at',
        'orderby'        => 'meta_value',
        'order'          => 'DESC',
    );


    if ( $status !== '' ) {

        $args['meta_query'] = array(
            array(
                'key'   => '_jfa_contribution_status',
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
 * =========================================================
 * ADMINSIDA
 * =========================================================
 */

function jfa_contributions_admin_page() {

    if (
        ! current_user_can(
            'jfa_moderate'
        )
    ) {
        return;
    }


    if (
        isset( $_GET['action'] )
        && sanitize_key(
            wp_unslash(
                $_GET['action']
            )
        ) === 'review'
        && isset(
            $_GET['contribution_id']
        )
    ) {

        jfa_contribution_review_page(
            absint(
                $_GET['contribution_id']
            )
        );

        return;
    }


    $items =
        jfa_get_contributions();

    ?>

    <div class="wrap">

        <h1>
            <?php
            esc_html_e(
                'Submitted material',
                'family-archive'
            );
            ?>
        </h1>

        <p>
            <?php
            esc_html_e(
                'Material submitted by family members is shown here.',
                'family-archive'
            );
            ?>
        </p>

        <p>
            <?php
            esc_html_e(
                'No submitted material is published automatically.',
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
                        'There is no submitted material.',
                        'family-archive'
                    );
                    ?>
                </p>
            </div>

        <?php else : ?>


            <?php foreach (
                $items
                as $item
            ) : ?>


                <?php

                $type =
                    get_post_meta(
                        $item->ID,
                        '_jfa_contribution_type',
                        true
                    );

                $description =
                    get_post_meta(
                        $item->ID,
                        '_jfa_contribution_description',
                        true
                    );

                $date =
                    get_post_meta(
                        $item->ID,
                        '_jfa_contribution_date',
                        true
                    );

                $place =
                    get_post_meta(
                        $item->ID,
                        '_jfa_contribution_place',
                        true
                    );

                $source =
                    get_post_meta(
                        $item->ID,
                        '_jfa_contribution_source',
                        true
                    );

                $user_id =
                    absint(
                        get_post_meta(
                            $item->ID,
                            '_jfa_contribution_user_id',
                            true
                        )
                    );

                $stored_user_name =
                    get_post_meta(
                        $item->ID,
                        '_jfa_contribution_user_name',
                        true
                    );

                $created_at =
                    get_post_meta(
                        $item->ID,
                        '_jfa_contribution_created_at',
                        true
                    );

                $status =
                    get_post_meta(
                        $item->ID,
                        '_jfa_contribution_status',
                        true
                    );

                $files =
                    get_post_meta(
                        $item->ID,
                        '_jfa_contribution_files',
                        true
                    );

                if ( ! is_array( $files ) ) {
                    $files = array();
                }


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

                ?>


                <div
                    class="postbox"
                    style="
                        padding:16px;
                        margin-top:16px;
                    "
                >

                    <h2
                        style="
                            margin-top:0;
                        "
                    >
                        <?php
                        echo esc_html(
                            $item->post_title
                        );
                        ?>
                    </h2>


                    <table class="widefat striped">

                        <tbody>

                            <tr>
                                <th style="width:180px;">
                                    <?php esc_html_e( 'Type', 'family-archive' ); ?>
                                </th>

                                <td>
                                    <?php
                                    echo esc_html(
                                        jfa_contribution_type_label(
                                            $type
                                        )
                                    );
                                    ?>
                                </td>
                            </tr>


                            <tr>
                                <th><?php esc_html_e( 'Description', 'family-archive' ); ?></th>

                                <td>
                                    <?php
                                    echo $description !== ''
                                        ? nl2br(
                                            esc_html(
                                                $description
                                            )
                                        )
                                        : '—';
                                    ?>
                                </td>
                            </tr>


                            <tr>
                                <th><?php esc_html_e( 'Approximate date', 'family-archive' ); ?></th>

                                <td>
                                    <?php
                                    echo esc_html(
                                        $date !== ''
                                            ? $date
                                            : '—'
                                    );
                                    ?>
                                </td>
                            </tr>


                            <tr>
                                <th><?php esc_html_e( 'Place', 'family-archive' ); ?></th>

                                <td>
                                    <?php
                                    echo esc_html(
                                        $place !== ''
                                            ? $place
                                            : '—'
                                    );
                                    ?>
                                </td>
                            </tr>


                            <tr>
                                <th><?php esc_html_e( 'Source', 'family-archive' ); ?></th>

                                <td>
                                    <?php
                                    echo esc_html(
                                        $source !== ''
                                            ? $source
                                            : '—'
                                    );
                                    ?>
                                </td>
                            </tr>


                            <tr>
                                <th><?php esc_html_e( 'Submitted by', 'family-archive' ); ?></th>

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
                            </tr>


                            <tr>
                                <th><?php esc_html_e( 'Time', 'family-archive' ); ?></th>

                                <td>
                                    <?php
                                    echo esc_html(
                                        $created_at
                                    );
                                    ?>
                                </td>
                            </tr>


                            <tr>
                                <th><?php esc_html_e( 'Status', 'family-archive' ); ?></th>

                                <td>
                                    <strong>
                                        <?php
                                        echo esc_html(
                                            jfa_contribution_status_label(
                                                $status
                                                    ?: 'pending'
                                            )
                                        );
                                        ?>
                                    </strong>
                                </td>
                            </tr>

                        </tbody>

                    </table>


                    <p style="margin-top:16px;">

                        <a
                            href="<?php
                                echo esc_url(
                                    add_query_arg(
                                        array(
                                            'page' => 'jfa-contributions',
                                            'action' => 'review',
                                            'contribution_id' => $item->ID,
                                        ),
                                        admin_url(
                                            'admin.php'
                                        )
                                    )
                                );
                            ?>"
                            class="button button-primary"
                        >
                            <?php
                            esc_html_e(
                                'Review',
                                'family-archive'
                            );
                            ?>
                        </a>

                    </p>


                    <h3>
                        <?php
                        esc_html_e(
                            'Files',
                            'family-archive'
                        );
                        ?>
                    </h3>


                    <?php if ( $files ) : ?>

                        <ul>

                            <?php foreach (
                                $files
                                as $attachment_id
                            ) : ?>

                                <?php

                                $attachment_id =
                                    absint(
                                        $attachment_id
                                    );

                                if ( ! $attachment_id ) {
                                    continue;
                                }

                                ?>

                                <li>

                                    <?php
                                    echo esc_html(
                                        get_the_title(
                                            $attachment_id
                                        )
                                    );
                                    ?>

                                    <br>

                                    <small>
                                        <?php
                                        echo esc_html(
                                            get_post_mime_type(
                                                $attachment_id
                                            )
                                        );
                                        ?>
                                    </small>

                                </li>

                            <?php endforeach; ?>

                        </ul>

                    <?php else : ?>

                        <p>
                            <em>
                                <?php
                                esc_html_e(
                                    'No files found.',
                                    'family-archive'
                                );
                                ?>
                            </em>
                        </p>

                    <?php endif; ?>

                </div>


            <?php endforeach; ?>


        <?php endif; ?>

    </div>

    <?php
}


/**
 * =========================================================
 * BEHANDLA INSKICKAT MATERIAL
 * =========================================================
 */

function jfa_contribution_review_page(
    $contribution_id
) {

    if (
        ! current_user_can(
            'jfa_moderate'
        )
    ) {
        return;
    }


    $contribution_id =
        absint(
            $contribution_id
        );


    $item =
        get_post(
            $contribution_id
        );


    if (
        ! $item
        || $item->post_type
            !== 'jfa_contribution'
    ) {

        echo '<div class="wrap">';
        echo '<h1>';
        echo esc_html__(
            'The submission could not be found.',
            'family-archive'
        );
        echo '</h1>';
        echo '</div>';

        return;
    }


    $type =
        get_post_meta(
            $contribution_id,
            '_jfa_contribution_type',
            true
        );

    $description =
        get_post_meta(
            $contribution_id,
            '_jfa_contribution_description',
            true
        );

    $date =
        get_post_meta(
            $contribution_id,
            '_jfa_contribution_date',
            true
        );

    $place =
        get_post_meta(
            $contribution_id,
            '_jfa_contribution_place',
            true
        );

    $source =
        get_post_meta(
            $contribution_id,
            '_jfa_contribution_source',
            true
        );

    $user_id =
        absint(
            get_post_meta(
                $contribution_id,
                '_jfa_contribution_user_id',
                true
            )
        );

    $stored_user_name =
        get_post_meta(
            $contribution_id,
            '_jfa_contribution_user_name',
            true
        );

    $created_at =
        get_post_meta(
            $contribution_id,
            '_jfa_contribution_created_at',
            true
        );

    $status =
        get_post_meta(
            $contribution_id,
            '_jfa_contribution_status',
            true
        );

    $files =
        get_post_meta(
            $contribution_id,
            '_jfa_contribution_files',
            true
        );


    if ( ! is_array( $files ) ) {
        $files = array();
    }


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


    $people =
        get_posts(
            array(
                'post_type'      => 'jfa_person',
                'post_status'    => 'publish',
                'posts_per_page' => -1,
                'orderby'        => 'title',
                'order'          => 'ASC',
            )
        );


    ?>

    <div class="wrap">

        <p>
            <a
                href="<?php
                    echo esc_url(
                        admin_url(
                            'admin.php?page=jfa-contributions'
                        )
                    );
                ?>"
            >
                <?php
                esc_html_e(
                    '← Back to submitted material',
                    'family-archive'
                );
                ?>
            </a>
        </p>


        <h1>
            <?php
            esc_html_e(
                'Review submitted material',
                'family-archive'
            );
            ?>
        </h1>


        <p>
            <?php
            esc_html_e(
                'Review the details before publishing the material in the archive.',
                'family-archive'
            );
            ?>
        </p>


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
                value="jfa_contribution_admin_action"
            >

            <input
                type="hidden"
                name="jfa_contribution_id"
                value="<?php
                    echo esc_attr(
                        $contribution_id
                    );
                ?>"
            >

            <?php
            wp_nonce_field(
                'jfa_contribution_admin_'
                . $contribution_id,
                'jfa_contribution_admin_nonce'
            );
            ?>


        <table
            class="form-table"
            role="presentation"
        >

            <tbody>


                <tr>

                    <th scope="row">
                        <?php esc_html_e( 'Title', 'family-archive' ); ?>
                    </th>

                    <td>

                        <input
                            type="text"
                            name="jfa_publish_title"
                            class="regular-text"
                            value="<?php
                                echo esc_attr(
                                    $item->post_title
                                );
                            ?>"
                        >

                    </td>

                </tr>


                <tr>

                    <th scope="row">
                        <?php esc_html_e( 'Publish as', 'family-archive' ); ?>
                    </th>

                    <td>

                        <select
                            name="jfa_publish_as"
                        >

                            <option
                                value="photo"
                                <?php
                                selected(
                                    $type,
                                    'photo'
                                );
                                ?>
                            >
                                <?php
                                esc_html_e(
                                    'Photo',
                                    'family-archive'
                                );
                                ?>
                            </option>

                            <option
                                value="archive"
                                <?php
                                selected(
                                    $type,
                                    'document'
                                );
                                ?>
                            >
                                <?php
                                esc_html_e(
                                    'Archive material',
                                    'family-archive'
                                );
                                ?>
                            </option>

                        </select>

                    </td>

                </tr>


                <tr>

                    <th scope="row">
                        <?php esc_html_e( 'Description', 'family-archive' ); ?>
                    </th>

                    <td>

                        <textarea
                            name="jfa_publish_description"
                            rows="6"
                            class="large-text"
                        ><?php
                            echo esc_textarea(
                                $description
                            );
                        ?></textarea>

                    </td>

                </tr>


                <tr>

                    <th scope="row">
                        <?php esc_html_e( 'Date / period', 'family-archive' ); ?>
                    </th>

                    <td>

                        <input
                            type="text"
                            name="jfa_publish_date"
                            class="regular-text"
                            value="<?php
                                echo esc_attr(
                                    $date
                                );
                            ?>"
                        >

                    </td>

                </tr>


                <tr>

                    <th scope="row">
                        <?php esc_html_e( 'Place', 'family-archive' ); ?>
                    </th>

                    <td>

                        <input
                            type="text"
                            name="jfa_publish_place"
                            class="regular-text"
                            value="<?php
                                echo esc_attr(
                                    $place
                                );
                            ?>"
                        >

                    </td>

                </tr>


                <tr>

                    <th scope="row">
                        <?php esc_html_e( 'Source / provenance', 'family-archive' ); ?>
                    </th>

                    <td>

                        <input
                            type="text"
                            name="jfa_publish_source"
                            class="regular-text"
                            value="<?php
                                echo esc_attr(
                                    $source
                                );
                            ?>"
                        >

                    </td>

                </tr>


                <tr>

                    <th scope="row">
                        <?php esc_html_e( 'Submitted by', 'family-archive' ); ?>
                    </th>

                    <td>

                        <strong>
                            <?php
                            echo esc_html(
                                $user_name
                                    ?: __(
                                        'Unknown user',
                                        'family-archive'
                                    )
                            );
                            ?>
                        </strong>

                        <?php if ( $created_at ) : ?>

                            <br>

                            <span class="description">
                                <?php
                                esc_html_e(
                                    'Submitted',
                                    'family-archive'
                                );
                                ?>
                                <?php
                                echo esc_html(
                                    $created_at
                                );
                                ?>
                            </span>

                        <?php endif; ?>

                    </td>

                </tr>


                <tr>

                    <th scope="row">
                        <?php esc_html_e( 'Status', 'family-archive' ); ?>
                    </th>

                    <td>

                        <strong>
                            <?php
                            echo esc_html(
                                jfa_contribution_status_label(
                                    $status
                                        ?: 'pending'
                                )
                            );
                            ?>
                        </strong>

                    </td>

                </tr>


                <tr>

                    <th scope="row">
                        <?php esc_html_e( 'People', 'family-archive' ); ?>
                    </th>

                    <td>

                        <?php if ( $people ) : ?>

                            <div
                                style="
                                    max-height:260px;
                                    overflow:auto;
                                    border:1px solid #ccd0d4;
                                    background:#fff;
                                    padding:10px;
                                    max-width:500px;
                                "
                            >

                                <?php foreach (
                                    $people
                                    as $person
                                ) : ?>

                                    <?php

                                    if (
                                        function_exists(
                                            'jfa_is_person_profile_published'
                                        )
                                        && ! jfa_is_person_profile_published(
                                            $person->ID
                                        )
                                    ) {
                                        continue;
                                    }

                                    ?>

                                    <label
                                        style="
                                            display:block;
                                            padding:3px 0;
                                        "
                                    >

                                        <input
                                            type="checkbox"
                                            name="jfa_publish_people[]"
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

                                    </label>

                                <?php endforeach; ?>

                            </div>

                            <p class="description">
                                <?php
                                esc_html_e(
                                    'Select the people this material should be linked to.',
                                    'family-archive'
                                );
                                ?>
                            </p>

                        <?php else : ?>

                            <p>
                                <?php
                                esc_html_e(
                                    'No people found.',
                                    'family-archive'
                                );
                                ?>
                            </p>

                        <?php endif; ?>

                    </td>

                </tr>


            </tbody>

        </table>


        <h2>
            <?php
            esc_html_e(
                'Submitted files',
                'family-archive'
            );
            ?>
        </h2>


        <?php if ( $files ) : ?>

            <?php foreach (
                $files
                as $attachment_id
            ) : ?>

                <?php

                $attachment_id =
                    absint(
                        $attachment_id
                    );

                if ( ! $attachment_id ) {
                    continue;
                }


                $mime =
                    get_post_mime_type(
                        $attachment_id
                    );


                $filename =
                    basename(
                        get_attached_file(
                            $attachment_id
                        )
                    );

                ?>


                <div
                    style="
                        background:#fff;
                        border:1px solid #ccd0d4;
                        padding:16px;
                        margin:12px 0;
                        max-width:700px;
                    "
                >

                    <strong>
                        <?php
                        echo esc_html(
                            $filename
                        );
                        ?>
                    </strong>

                    <br>

                    <span class="description">
                        <?php
                        echo esc_html(
                            $mime
                        );
                        ?>
                    </span>


                    <?php if (
                        strpos(
                            (string) $mime,
                            'image/'
                        ) === 0
                    ) : ?>

                        <?php

                        $image_url =
                            function_exists(
                                'jfa_private_media_url'
                            )
                                ? jfa_private_media_url(
                                    $attachment_id
                                )
                                : '';

                        ?>

                        <?php if ( $image_url ) : ?>

                            <p>

                                <img
                                    src="<?php
                                        echo esc_url(
                                            $image_url
                                        );
                                    ?>"
                                    alt=""
                                    style="
                                        max-width:500px;
                                        max-height:500px;
                                        width:auto;
                                        height:auto;
                                    "
                                >

                            </p>

                        <?php endif; ?>

                    <?php endif; ?>


                </div>


            <?php endforeach; ?>

        <?php else : ?>

            <p>
                <?php
                esc_html_e(
                    'No files found.',
                    'family-archive'
                );
                ?>
            </p>

        <?php endif; ?>


        <hr>


        <p>

            <button
                type="submit"
                name="jfa_contribution_decision"
                value="publish"
                class="button button-primary"
            >
                <?php
                esc_html_e(
                    'Publish in archive',
                    'family-archive'
                );
                ?>
            </button>

            &nbsp;

            <button
                type="submit"
                name="jfa_contribution_decision"
                value="reject"
                class="button"
                onclick="return confirm(
                    '<?php
                    echo esc_js(
                        __(
                            'Are you sure you want to reject this material?',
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


        </form>

    </div>

    <?php
}


/**
 * =========================================================
 * PUBLICERA / AVVISA INSKICKAT MATERIAL
 * =========================================================
 */


/**
 * Spara gemensam proveniens från bidraget på
 * det färdiga arkivobjektet/fotografiet.
 */
function jfa_copy_contribution_provenance(
    $contribution_id,
    $target_id
) {

    $user_id =
        absint(
            get_post_meta(
                $contribution_id,
                '_jfa_contribution_user_id',
                true
            )
        );

    $user_name =
        get_post_meta(
            $contribution_id,
            '_jfa_contribution_user_name',
            true
        );

    $created_at =
        get_post_meta(
            $contribution_id,
            '_jfa_contribution_created_at',
            true
        );


    update_post_meta(
        $target_id,
        '_jfa_contributed_by_user_id',
        $user_id
    );

    update_post_meta(
        $target_id,
        '_jfa_contributed_by_name',
        $user_name
    );

    update_post_meta(
        $target_id,
        '_jfa_contribution_id',
        $contribution_id
    );

    update_post_meta(
        $target_id,
        '_jfa_contributed_at',
        $created_at
    );
}


/**
 * Markera bidraget som färdigbehandlat.
 */
function jfa_finish_contribution(
    $contribution_id,
    $status,
    $target_id = 0
) {

    update_post_meta(
        $contribution_id,
        '_jfa_contribution_status',
        $status
    );

    update_post_meta(
        $contribution_id,
        '_jfa_contribution_reviewed_by',
        get_current_user_id()
    );

    update_post_meta(
        $contribution_id,
        '_jfa_contribution_reviewed_at',
        current_time( 'mysql' )
    );


    if ( $target_id ) {

        update_post_meta(
            $contribution_id,
            '_jfa_contribution_target_id',
            absint( $target_id )
        );
    }
}


/**
 * Hantera adminbeslut.
 */
function jfa_handle_contribution_admin_action() {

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


    $contribution_id =
        isset(
            $_POST['jfa_contribution_id']
        )
            ? absint(
                $_POST['jfa_contribution_id']
            )
            : 0;


    if (
        ! $contribution_id
        || get_post_type(
            $contribution_id
        ) !== 'jfa_contribution'
    ) {
        wp_die(
            esc_html__(
            'The submission could not be found.',
            'family-archive'
        )
        );
    }


    check_admin_referer(
        'jfa_contribution_admin_'
        . $contribution_id,
        'jfa_contribution_admin_nonce'
    );


    $current_status =
        get_post_meta(
            $contribution_id,
            '_jfa_contribution_status',
            true
        );


    if ( $current_status !== 'pending' ) {

        wp_safe_redirect(
            admin_url(
                'admin.php?page=jfa-contributions'
            )
        );

        exit;
    }


    $decision =
        isset(
            $_POST['jfa_contribution_decision']
        )
            ? sanitize_key(
                wp_unslash(
                    $_POST['jfa_contribution_decision']
                )
            )
            : '';


    /**
     * -----------------------------------------------------
     * AVVISA
     * -----------------------------------------------------
     */
    if ( $decision === 'reject' ) {

        jfa_finish_contribution(
            $contribution_id,
            'rejected'
        );


        wp_safe_redirect(
            add_query_arg(
                'jfa_result',
                'rejected',
                admin_url(
                    'admin.php?page=jfa-contributions'
                )
            )
        );

        exit;
    }


    if ( $decision !== 'publish' ) {
        wp_die(
            esc_html__(
            'Invalid action.',
            'family-archive'
        )
        );
    }


    /**
     * -----------------------------------------------------
     * LÄS OCH SANERA ADMINENS JUSTERADE UPPGIFTER
     * -----------------------------------------------------
     */

    $title =
        isset(
            $_POST['jfa_publish_title']
        )
            ? sanitize_text_field(
                wp_unslash(
                    $_POST['jfa_publish_title']
                )
            )
            : '';


    $publish_as =
        isset(
            $_POST['jfa_publish_as']
        )
            ? sanitize_key(
                wp_unslash(
                    $_POST['jfa_publish_as']
                )
            )
            : '';


    $description =
        isset(
            $_POST['jfa_publish_description']
        )
            ? wp_kses_post(
                wp_unslash(
                    $_POST['jfa_publish_description']
                )
            )
            : '';


    $date =
        isset(
            $_POST['jfa_publish_date']
        )
            ? sanitize_text_field(
                wp_unslash(
                    $_POST['jfa_publish_date']
                )
            )
            : '';


    $place =
        isset(
            $_POST['jfa_publish_place']
        )
            ? sanitize_text_field(
                wp_unslash(
                    $_POST['jfa_publish_place']
                )
            )
            : '';


    $source =
        isset(
            $_POST['jfa_publish_source']
        )
            ? sanitize_text_field(
                wp_unslash(
                    $_POST['jfa_publish_source']
                )
            )
            : '';


    $people =
        isset(
            $_POST['jfa_publish_people']
        )
            ? array_values(
                array_unique(
                    array_filter(
                        array_map(
                            'absint',
                            (array) $_POST[
                                'jfa_publish_people'
                            ]
                        )
                    )
                )
            )
            : array();


    if ( $title === '' ) {
        wp_die(
            esc_html__(
            'Title is missing.',
            'family-archive'
        )
        );
    }


    $files =
        get_post_meta(
            $contribution_id,
            '_jfa_contribution_files',
            true
        );

    if ( ! is_array( $files ) ) {
        $files = array();
    }

    $files =
        array_values(
            array_filter(
                array_map(
                    'absint',
                    $files
                )
            )
        );


    if ( ! $files ) {
        wp_die(
            esc_html__(
            'The submission has no files.',
            'family-archive'
        )
        );
    }


    /**
     * -----------------------------------------------------
     * PUBLICERA SOM FOTOGRAFI
     * -----------------------------------------------------
     */
    if ( $publish_as === 'photo' ) {

        if ( count( $files ) !== 1 ) {
            wp_die(
                esc_html__(
            'A photo submission must contain exactly one image file in this version.',
            'family-archive'
        )
            );
        }


        $attachment_id =
            $files[0];

        $mime =
            get_post_mime_type(
                $attachment_id
            );


        if (
            strpos(
                (string) $mime,
                'image/'
            ) !== 0
        ) {
            wp_die(
                esc_html__(
            'The file is not an image and cannot be published as a photo.',
            'family-archive'
        )
            );
        }


        $target_id =
            wp_insert_post(
                array(
                    'post_type'    => 'jfa_photo',
                    'post_status'  => 'publish',
                    'post_title'   => $title,
                    'post_content' => $description,
                ),
                true
            );


        if (
            is_wp_error(
                $target_id
            )
            || ! $target_id
        ) {
            wp_die(
                esc_html__(
            'The photo could not be created.',
            'family-archive'
        )
            );
        }


        update_post_meta(
            $target_id,
            '_jfa_photo_date',
            $date
        );

        update_post_meta(
            $target_id,
            '_jfa_photo_place',
            $place
        );

        update_post_meta(
            $target_id,
            '_jfa_photo_source',
            $source
        );

        update_post_meta(
            $target_id,
            '_jfa_photo_people',
            $people
        );


        /*
         * Attachmentet hör nu logiskt till
         * fotografiet.
         */
        wp_update_post(
            array(
                'ID'          => $attachment_id,
                'post_parent' => $target_id,
            )
        );


        set_post_thumbnail(
            $target_id,
            $attachment_id
        );


        jfa_copy_contribution_provenance(
            $contribution_id,
            $target_id
        );


        jfa_finish_contribution(
            $contribution_id,
            'published',
            $target_id
        );


        wp_safe_redirect(
            add_query_arg(
                array(
                    'jfa_result' => 'published',
                    'target_id'  => $target_id,
                ),
                admin_url(
                    'admin.php?page=jfa-contributions'
                )
            )
        );

        exit;
    }


    /**
     * -----------------------------------------------------
     * PUBLICERA SOM ARKIVMATERIAL
     * -----------------------------------------------------
     */
    if ( $publish_as === 'archive' ) {

        $target_id =
            wp_insert_post(
                array(
                    'post_type'    => 'jfa_archive',
                    'post_status'  => 'publish',
                    'post_title'   => $title,
                    'post_content' => $description,
                ),
                true
            );


        if (
            is_wp_error(
                $target_id
            )
            || ! $target_id
        ) {
            wp_die(
                esc_html__(
            'The archive item could not be created.',
            'family-archive'
        )
            );
        }


        $meta_result =
            jfa_update_archive_meta(
                $target_id,
                array(
                    'date'   => $date,
                    'place'  => $place,
                    'source' => $source,
                    'people' => $people,
                )
            );


        if (
            is_wp_error(
                $meta_result
            )
        ) {

            wp_delete_post(
                $target_id,
                true
            );

            wp_die(
                esc_html(
                    $meta_result->
                        get_error_message()
                )
            );
        }


        $files_result =
            jfa_update_archive_files(
                $target_id,
                $files,
                array(),
                array(
                    $target_id,
                    $contribution_id,
                )
            );


        if (
            is_wp_error(
                $files_result
            )
        ) {

            wp_delete_post(
                $target_id,
                true
            );

            wp_die(
                esc_html(
                    $files_result->
                        get_error_message()
                )
            );
        }


        jfa_copy_contribution_provenance(
            $contribution_id,
            $target_id
        );


        jfa_finish_contribution(
            $contribution_id,
            'published',
            $target_id
        );


        wp_safe_redirect(
            add_query_arg(
                array(
                    'jfa_result' => 'published',
                    'target_id'  => $target_id,
                ),
                admin_url(
                    'admin.php?page=jfa-contributions'
                )
            )
        );

        exit;
    }


    wp_die(
        esc_html__(
            'Choose whether the material should be published as a photo or archive material.',
            'family-archive'
        )
    );
}


add_action(
    'admin_post_jfa_contribution_admin_action',
    'jfa_handle_contribution_admin_action'
);
