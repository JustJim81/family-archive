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
 * CSS och JavaScript för bidragsinkorg och granskning.
 */
function jfa_contributions_admin_assets(
    $hook_suffix
) {

    if (
        $hook_suffix
        !== 'admin_page_jfa-contributions'
    ) {
        return;
    }


    $css_path =
        dirname( __DIR__ )
        . '/assets/css/contributions-admin.css';


    wp_enqueue_style(
        'jfa-contributions-admin',
        plugins_url(
            '../assets/css/contributions-admin.css',
            __FILE__
        ),
        array(),
        file_exists( $css_path )
            ? (string) filemtime(
                $css_path
            )
            : JFA_VERSION
    );


    $js_path =
        dirname( __DIR__ )
        . '/assets/js/contributions-admin.js';


    wp_enqueue_script(
        'jfa-contributions-admin',
        plugins_url(
            '../assets/js/contributions-admin.js',
            __FILE__
        ),
        array(),
        file_exists( $js_path )
            ? (string) filemtime(
                $js_path
            )
            : JFA_VERSION,
        true
    );
}

add_action(
    'admin_enqueue_scripts',
    'jfa_contributions_admin_assets'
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
                                    'Photographs',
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

                        <p class="description">
                            <?php
                            esc_html_e(
                                'Photographs create one photograph for each submitted image. Archive material keeps all submitted files together as the ordered parts of one archive item.',
                                'family-archive'
                            );
                            ?>
                        </p>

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
                        <?php
                        esc_html_e(
                            'People',
                            'family-archive'
                        );
                        ?>
                    </th>

                    <td>

                        <?php if ( $people ) : ?>

                            <div
                                class="jfa-contribution-person-picker"
                                data-jfa-contribution-person-picker
                                data-remove-label="<?php
                                    /*
                                     * translators: %s: person name.
                                     */
                                    echo esc_attr__(
                                        'Remove %s',
                                        'family-archive'
                                    );
                                ?>"
                            >

                                <input
                                    type="search"
                                    class="jfa-contribution-person-search"
                                    placeholder="<?php
                                        echo esc_attr__(
                                            'Search people',
                                            'family-archive'
                                        );
                                    ?>"
                                    autocomplete="off"
                                    data-jfa-contribution-person-search
                                >

                                <div
                                    class="jfa-contribution-selected-people"
                                    data-jfa-contribution-selected-people
                                    aria-label="<?php
                                        echo esc_attr__(
                                            'Selected people',
                                            'family-archive'
                                        );
                                    ?>"
                                    aria-live="polite"
                                ></div>

                                <div
                                    class="jfa-contribution-person-options"
                                    data-jfa-contribution-person-options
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


                                        $person_name =
                                            function_exists(
                                                'jfa_get_preferred_person_display_title'
                                            )
                                                ? jfa_get_preferred_person_display_title(
                                                    $person->ID
                                                )
                                                : '';


                                        if (
                                            $person_name === ''
                                        ) {
                                            $person_name =
                                                $person->
                                                    post_title;
                                        }

                                        ?>

                                        <label
                                            class="jfa-contribution-person-option"
                                            data-jfa-contribution-person-option
                                            data-person-name="<?php
                                                echo esc_attr(
                                                    $person_name
                                                );
                                            ?>"
                                        >

                                            <input
                                                type="checkbox"
                                                name="jfa_publish_people[]"
                                                value="<?php
                                                    echo esc_attr(
                                                        $person->ID
                                                    );
                                                ?>"
                                                data-jfa-contribution-person-checkbox
                                            >

                                            <span>
                                                <?php
                                                echo esc_html(
                                                    $person_name
                                                );
                                                ?>
                                            </span>

                                        </label>

                                    <?php endforeach; ?>

                                </div>

                                <p
                                    class="jfa-contribution-person-empty"
                                    data-jfa-contribution-person-empty
                                    hidden
                                >
                                    <?php
                                    esc_html_e(
                                        'No people match your search.',
                                        'family-archive'
                                    );
                                    ?>
                                </p>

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
 * Hämta alla färdiga materialobjekt som skapats från
 * ett bidrag.
 *
 * Ny kod använder _jfa_contribution_target_ids.
 * Det äldre scalar-fältet behålls som fallback så
 * tidigare bidrag fortsätter fungera.
 */
function jfa_get_contribution_target_ids(
    $contribution_id
) {

    $contribution_id =
        absint(
            $contribution_id
        );


    if (
        ! $contribution_id
        || get_post_type(
            $contribution_id
        ) !== 'jfa_contribution'
    ) {
        return array();
    }


    $target_ids =
        get_post_meta(
            $contribution_id,
            '_jfa_contribution_target_ids',
            true
        );


    $target_ids =
        array_values(
            array_unique(
                array_filter(
                    array_map(
                        'absint',
                        is_array(
                            $target_ids
                        )
                            ? $target_ids
                            : array()
                    )
                )
            )
        );


    if ( $target_ids ) {
        return $target_ids;
    }


    $legacy_target_id =
        absint(
            get_post_meta(
                $contribution_id,
                '_jfa_contribution_target_id',
                true
            )
        );


    return $legacy_target_id
        ? array(
            $legacy_target_id,
        )
        : array();
}


/**
 * Markera bidraget som färdigbehandlat.
 *
 * Ett bidrag kan skapa flera materialobjekt, exempelvis
 * när flera bilder publiceras som separata fotografier.
 *
 * Det äldre _jfa_contribution_target_id behålls och
 * pekar på det första objektet för bakåtkompatibilitet.
 */
function jfa_finish_contribution(
    $contribution_id,
    $status,
    $target_ids = array()
) {

    $contribution_id =
        absint(
            $contribution_id
        );

    $status =
        sanitize_key(
            $status
        );

    $target_ids =
        array_values(
            array_unique(
                array_filter(
                    array_map(
                        'absint',
                        (array) $target_ids
                    )
                )
            )
        );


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


    if ( $target_ids ) {

        update_post_meta(
            $contribution_id,
            '_jfa_contribution_target_ids',
            $target_ids
        );

        update_post_meta(
            $contribution_id,
            '_jfa_contribution_target_id',
            $target_ids[0]
        );

    } else {

        delete_post_meta(
            $contribution_id,
            '_jfa_contribution_target_ids'
        );

        delete_post_meta(
            $contribution_id,
            '_jfa_contribution_target_id'
        );
    }


    return true;
}


/**
 * Skapa en läsbar titel för ett fotografi som kommer
 * från ett bidrag med flera bilder.
 *
 * Ett ensamt fotografi behåller bidragets titel.
 * En batch får ett enkelt löpnummer och kan därefter
 * finjusteras i Photo Manager.
 */
function jfa_contribution_photo_title(
    $base_title,
    $index,
    $total
) {

    $base_title =
        sanitize_text_field(
            (string) $base_title
        );

    $index =
        max(
            0,
            (int) $index
        );

    $total =
        max(
            1,
            (int) $total
        );


    if ( $total <= 1 ) {
        return $base_title;
    }


    return sanitize_text_field(
        $base_title
        . ' — '
        . ( $index + 1 )
    );
}


/**
 * Återställ fotografier som hunnit skapas från ett
 * bidrag om en senare bild i samma publicering misslyckas.
 *
 * Attachmentet flyttas tillbaka till contribution-posten
 * innan det nyskapade fotografiet tas bort.
 */
function jfa_rollback_contribution_photo_targets(
    $contribution_id,
    $created
) {

    $contribution_id =
        absint(
            $contribution_id
        );


    foreach (
        array_reverse(
            (array) $created
        )
        as $item
    ) {

        if (
            ! is_array(
                $item
            )
        ) {
            continue;
        }


        $photo_id =
            isset(
                $item['photo_id']
            )
                ? absint(
                    $item['photo_id']
                )
                : 0;

        $attachment_id =
            isset(
                $item['attachment_id']
            )
                ? absint(
                    $item['attachment_id']
                )
                : 0;


        if ( $attachment_id ) {

            $attachment =
                get_post(
                    $attachment_id
                );


            if (
                $attachment
                && $attachment->post_type
                    === 'attachment'
                && absint(
                    $attachment->post_parent
                ) === $photo_id
            ) {

                wp_update_post(
                    array(
                        'ID' =>
                            $attachment_id,

                        'post_parent' =>
                            $contribution_id,
                    )
                );
            }
        }


        if (
            $photo_id
            && get_post_type(
                $photo_id
            ) === 'jfa_photo'
        ) {

            wp_delete_post(
                $photo_id,
                true
            );
        }
    }
}


/**
 * Publicera ett granskat bidrag som ett eller flera
 * kanoniska fotografier.
 *
 * Varje bildfil blir ett eget jfa_photo.
 * Ingen fil kopieras.
 *
 * Alla filer valideras innan det första fotografiet
 * skapas så uppenbara fel inte ger delvis publicerade
 * batcher.
 *
 * @return array|WP_Error Skapade photo-ID:n.
 */
function jfa_publish_contribution_as_photos(
    $contribution_id,
    $data
) {

    $contribution_id =
        absint(
            $contribution_id
        );


    if (
        ! $contribution_id
        || get_post_type(
            $contribution_id
        ) !== 'jfa_contribution'
    ) {
        return new WP_Error(
            'jfa_contribution_photo_invalid',
            __(
                'The submission could not be found.',
                'family-archive'
            )
        );
    }


    if (
        get_post_meta(
            $contribution_id,
            '_jfa_contribution_status',
            true
        ) !== 'pending'
    ) {
        return new WP_Error(
            'jfa_contribution_photo_not_pending',
            __(
                'The submission is no longer pending review.',
                'family-archive'
            )
        );
    }


    if ( ! is_array( $data ) ) {
        $data =
            array();
    }


    $files =
        isset(
            $data['files']
        )
            ? $data['files']
            : get_post_meta(
                $contribution_id,
                '_jfa_contribution_files',
                true
            );


    $files =
        array_values(
            array_unique(
                array_filter(
                    array_map(
                        'absint',
                        is_array(
                            $files
                        )
                            ? $files
                            : array()
                    )
                )
            )
        );


    if ( ! $files ) {
        return new WP_Error(
            'jfa_contribution_photo_no_files',
            __(
                'The submission has no files.',
                'family-archive'
            )
        );
    }


    $title =
        isset(
            $data['title']
        )
            ? sanitize_text_field(
                (string) $data['title']
            )
            : sanitize_text_field(
                get_the_title(
                    $contribution_id
                )
            );


    if ( $title === '' ) {
        return new WP_Error(
            'jfa_contribution_photo_title_required',
            __(
                'Enter a title.',
                'family-archive'
            )
        );
    }


    $description =
        isset(
            $data['description']
        )
            ? wp_kses_post(
                (string) $data[
                    'description'
                ]
            )
            : '';

    $date =
        isset(
            $data['date']
        )
            ? sanitize_text_field(
                (string) $data['date']
            )
            : '';

    $place =
        isset(
            $data['place']
        )
            ? sanitize_text_field(
                (string) $data['place']
            )
            : '';

    $source =
        isset(
            $data['source']
        )
            ? sanitize_text_field(
                (string) $data['source']
            )
            : '';

    $people =
        isset(
            $data['people']
        )
            ? jfa_normalize_photo_people(
                $data['people']
            )
            : array();


    /*
     * Förvalidera hela batchen innan något skapas.
     */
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
            || $attachment->post_type
                !== 'attachment'
        ) {
            return new WP_Error(
                'jfa_contribution_photo_missing_attachment',
                __(
                    'One of the submitted files could not be found.',
                    'family-archive'
                )
            );
        }


        if (
            absint(
                $attachment->post_parent
            ) !== $contribution_id
        ) {
            return new WP_Error(
                'jfa_contribution_photo_foreign_attachment',
                __(
                    'One of the submitted files no longer belongs to this submission.',
                    'family-archive'
                )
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
            return new WP_Error(
                'jfa_contribution_photo_not_private',
                __(
                    'One of the submitted files is not stored in protected storage.',
                    'family-archive'
                )
            );
        }


        $mime =
            (string)
            get_post_mime_type(
                $attachment_id
            );


        if (
            $mime === ''
            || strpos(
                $mime,
                'image/'
            ) !== 0
        ) {
            return new WP_Error(
                'jfa_contribution_photo_not_image',
                __(
                    'Only image files can be published as photographs.',
                    'family-archive'
                )
            );
        }


        $existing_photo =
            jfa_get_photo_id_for_attachment(
                $attachment_id
            );


        if (
            is_wp_error(
                $existing_photo
            )
        ) {
            return $existing_photo;
        }


        if ( $existing_photo ) {
            return new WP_Error(
                'jfa_contribution_photo_already_linked',
                __(
                    'One of the submitted images is already linked to a photograph.',
                    'family-archive'
                )
            );
        }
    }


    $created =
        array();

    $photo_ids =
        array();

    $total =
        count(
            $files
        );


    foreach (
        $files
        as $index => $attachment_id
    ) {

        $photo_id =
            jfa_ensure_photo_for_attachment(
                $attachment_id,
                array(
                    'title' =>
                        jfa_contribution_photo_title(
                            $title,
                            $index,
                            $total
                        ),

                    'content' =>
                        $description,

                    'date' =>
                        $date,

                    'place' =>
                        $place,

                    'source' =>
                        $source,

                    'people' =>
                        $people,
                )
            );


        if (
            is_wp_error(
                $photo_id
            )
        ) {

            jfa_rollback_contribution_photo_targets(
                $contribution_id,
                $created
            );

            return $photo_id;
        }


        $photo_id =
            absint(
                $photo_id
            );


        $created[] =
            array(
                'photo_id' =>
                    $photo_id,

                'attachment_id' =>
                    $attachment_id,
            );


        jfa_copy_contribution_provenance(
            $contribution_id,
            $photo_id
        );


        $photo_ids[] =
            $photo_id;
    }


    return $photo_ids;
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

        $target_ids =
            jfa_publish_contribution_as_photos(
                $contribution_id,
                array(
                    'title' =>
                        $title,

                    'description' =>
                        $description,

                    'date' =>
                        $date,

                    'place' =>
                        $place,

                    'source' =>
                        $source,

                    'people' =>
                        $people,

                    'files' =>
                        $files,
                )
            );


        if (
            is_wp_error(
                $target_ids
            )
        ) {
            wp_die(
                esc_html(
                    $target_ids->
                        get_error_message()
                )
            );
        }


        jfa_finish_contribution(
            $contribution_id,
            'published',
            $target_ids
        );


        wp_safe_redirect(
            add_query_arg(
                array(
                    'jfa_result' =>
                        'published',

                    'target_id' =>
                        $target_ids[0],

                    'target_count' =>
                        count(
                            $target_ids
                        ),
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
