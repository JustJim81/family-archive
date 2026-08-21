<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


/**
 * =========================================================
 * MENY
 * =========================================================
 */

function jfa_users_admin_menu() {

    add_submenu_page(
        null,
        __(
            'Family accounts',
            'family-archive'
        ),
        __(
            'Family accounts',
            'family-archive'
        ),
        'jfa_manage_users',
        'jfa-users',
        'jfa_users_admin_page'
    );
}

add_action(
    'admin_menu',
    'jfa_users_admin_menu',
    20
);


/**
 * =========================================================
 * KONTOSTATUS
 * =========================================================
 */

function jfa_user_account_is_enabled( $user_id ) {

    $value = get_user_meta(
        $user_id,
        '_jfa_account_enabled',
        true
    );

    if ( $value === '' ) {
        return true;
    }

    return (string) $value === '1';
}


/**
 * Har användaren satt sitt eget lösenord?
 *
 * Äldre konton utan meta betraktas som klara.
 */
function jfa_user_password_is_ready( $user_id ) {

    $value = get_user_meta(
        $user_id,
        '_jfa_password_ready',
        true
    );

    if ( $value === '' ) {
        return true;
    }

    return (string) $value === '1';
}


/**
 * Markera lösenordet som klart när WordPress
 * genomfört en lösenordsåterställning.
 */
function jfa_mark_family_password_ready(
    $user,
    $new_pass
) {

    if (
        ! $user instanceof WP_User
        || ! in_array(
            'jfa_family_member',
            (array) $user->roles,
            true
        )
    ) {
        return;
    }

    update_user_meta(
        $user->ID,
        '_jfa_password_ready',
        1
    );
}

add_action(
    'after_password_reset',
    'jfa_mark_family_password_ready',
    10,
    2
);


/**
 * =========================================================
 * LÖSENORDSLÄNK
 * =========================================================
 */

function jfa_create_family_password_link(
    $user
) {

    if ( ! $user instanceof WP_User ) {

        return new WP_Error(
            'jfa_invalid_user',
            __(
                'Invalid user.',
                'family-archive'
            )
        );
    }


    $key =
        get_password_reset_key(
            $user
        );


    if ( is_wp_error( $key ) ) {
        return $key;
    }


    return site_url(
        'wp-login.php?action=rp'
        . '&key='
        . rawurlencode( $key )
        . '&login='
        . rawurlencode(
            $user->user_login
        ),
        'login'
    );
}


/**
 * Spara lösenordslänken tillfälligt så att den kan visas
 * efter redirect utan att hamna permanent i databasen.
 */
function jfa_store_admin_invite_link(
    $user,
    $link
) {

    set_transient(
        'jfa_invite_'
        . get_current_user_id(),
        array(
            'user_id' => $user->ID,
            'name'    => $user->display_name,
            'login'   => $user->user_login,
            'email'   => $user->user_email,
            'link'    => $link,
        ),
        10 * MINUTE_IN_SECONDS
    );
}


/**
 * =========================================================
 * SKAPA FAMILJEKONTO
 * =========================================================
 */

function jfa_handle_create_family_user() {

    if (
        ! current_user_can(
            'jfa_manage_users'
        )
    ) {
        wp_die(
            esc_html__(
                'You do not have permission to perform this action.',
                'family-archive'
            )
        );
    }


    check_admin_referer(
        'jfa_create_family_user',
        'jfa_user_nonce'
    );


    $username = isset(
        $_POST['jfa_username']
    )
        ? sanitize_user(
            wp_unslash(
                $_POST['jfa_username']
            ),
            true
        )
        : '';


    $email = isset(
        $_POST['jfa_email']
    )
        ? sanitize_email(
            wp_unslash(
                $_POST['jfa_email']
            )
        )
        : '';


    $first_name = isset(
        $_POST['jfa_first_name']
    )
        ? sanitize_text_field(
            wp_unslash(
                $_POST['jfa_first_name']
            )
        )
        : '';


    $last_name = isset(
        $_POST['jfa_last_name']
    )
        ? sanitize_text_field(
            wp_unslash(
                $_POST['jfa_last_name']
            )
        )
        : '';


    if (
        $username === ''
        || $email === ''
    ) {
        jfa_users_admin_redirect(
            'missing'
        );
    }


    if (
        ! is_email(
            $email
        )
    ) {
        jfa_users_admin_redirect(
            'email'
        );
    }


    if (
        username_exists(
            $username
        )
    ) {
        jfa_users_admin_redirect(
            'username_exists'
        );
    }


    if (
        email_exists(
            $email
        )
    ) {
        jfa_users_admin_redirect(
            'email_exists'
        );
    }


    $display_name = trim(
        $first_name
        . ' '
        . $last_name
    );

    if ( $display_name === '' ) {
        $display_name = $username;
    }


    /*
     * Kontot behöver ett faktiskt lösenord i WordPress,
     * men administratören ska aldrig behöva känna till det.
     */
    $random_password =
        wp_generate_password(
            32,
            true,
            true
        );


    $user_id =
        wp_insert_user(
            array(
                'user_login'   => $username,
                'user_email'   => $email,
                'user_pass'    => $random_password,
                'first_name'   => $first_name,
                'last_name'    => $last_name,
                'display_name' => $display_name,
                'role'         => 'jfa_family_member',
            )
        );


    if (
        is_wp_error(
            $user_id
        )
    ) {
        jfa_users_admin_redirect(
            'error'
        );
    }


    update_user_meta(
        $user_id,
        '_jfa_account_enabled',
        1
    );

    update_user_meta(
        $user_id,
        '_jfa_password_ready',
        0
    );


    $user =
        get_userdata(
            $user_id
        );


    $link =
        jfa_create_family_password_link(
            $user
        );


    if (
        is_wp_error(
            $link
        )
    ) {
        jfa_users_admin_redirect(
            'created_no_link'
        );
    }


    jfa_store_admin_invite_link(
        $user,
        $link
    );


    jfa_users_admin_redirect(
        'created'
    );
}

add_action(
    'admin_post_jfa_create_family_user',
    'jfa_handle_create_family_user'
);


/**
 * =========================================================
 * SKAPA NY LÖSENORDSLÄNK
 * =========================================================
 */

function jfa_handle_generate_family_invite() {

    if (
        ! current_user_can(
            'jfa_manage_users'
        )
    ) {
        wp_die(
            esc_html__(
                'You do not have permission to perform this action.',
                'family-archive'
            )
        );
    }


    $user_id = isset(
        $_POST['jfa_user_id']
    )
        ? absint(
            $_POST['jfa_user_id']
        )
        : 0;


    if ( ! $user_id ) {
        wp_die(
            esc_html__(
                'Invalid user.',
                'family-archive'
            )
        );
    }


    check_admin_referer(
        'jfa_generate_invite_'
        . $user_id,
        'jfa_generate_invite_nonce'
    );


    $user =
        get_userdata(
            $user_id
        );


    if (
        ! $user
        || ! in_array(
            'jfa_family_member',
            (array) $user->roles,
            true
        )
    ) {
        wp_die(
            esc_html__(
                'Invalid family account.',
                'family-archive'
            )
        );
    }


    $link =
        jfa_create_family_password_link(
            $user
        );


    if (
        is_wp_error(
            $link
        )
    ) {
        wp_die(
            esc_html(
                $link->get_error_message()
            )
        );
    }


    update_user_meta(
        $user->ID,
        '_jfa_password_ready',
        0
    );


    jfa_store_admin_invite_link(
        $user,
        $link
    );


    jfa_users_admin_redirect(
        'invite'
    );
}

add_action(
    'admin_post_jfa_generate_family_invite',
    'jfa_handle_generate_family_invite'
);


/**
 * =========================================================
 * AKTIVERA / INAKTIVERA
 * =========================================================
 */

function jfa_handle_family_user_status() {

    if (
        ! current_user_can(
            'jfa_manage_users'
        )
    ) {
        wp_die(
            esc_html__(
                'You do not have permission to perform this action.',
                'family-archive'
            )
        );
    }


    $user_id = isset(
        $_POST['jfa_user_id']
    )
        ? absint(
            $_POST['jfa_user_id']
        )
        : 0;


    $status = isset(
        $_POST['jfa_user_status']
    )
        ? sanitize_key(
            wp_unslash(
                $_POST['jfa_user_status']
            )
        )
        : '';


    if ( ! $user_id ) {
        wp_die(
            esc_html__(
                'Invalid user account.',
                'family-archive'
            )
        );
    }


    check_admin_referer(
        'jfa_family_user_status_'
        . $user_id,
        'jfa_user_status_nonce'
    );


    $user =
        get_userdata(
            $user_id
        );


    if ( ! $user ) {
        wp_die(
            esc_html__(
                'The user does not exist.',
                'family-archive'
            )
        );
    }


    if (
        in_array(
            'administrator',
            (array) $user->roles,
            true
        )
    ) {
        wp_die(
            esc_html__(
                'Administrator accounts cannot be changed here.',
                'family-archive'
            )
        );
    }


    if (
        $status === 'disable'
    ) {

        update_user_meta(
            $user_id,
            '_jfa_account_enabled',
            0
        );

        jfa_users_admin_redirect(
            'disabled'
        );

    } elseif (
        $status === 'enable'
    ) {

        update_user_meta(
            $user_id,
            '_jfa_account_enabled',
            1
        );

        jfa_users_admin_redirect(
            'enabled'
        );
    }


    wp_die(
        esc_html__(
            'Invalid action.',
            'family-archive'
        )
    );
}

add_action(
    'admin_post_jfa_family_user_status',
    'jfa_handle_family_user_status'
);


/**
 * =========================================================
 * REDIRECT
 * =========================================================
 */

function jfa_users_admin_redirect(
    $result
) {

    wp_safe_redirect(
        add_query_arg(
            array(
                'page'       => 'jfa-users',
                'jfa_result' => sanitize_key(
                    $result
                ),
            ),
            admin_url(
                'admin.php'
            )
        )
    );

    exit;
}


/**
 * =========================================================
 * ADMINVY
 * =========================================================
 */

function jfa_users_admin_page() {

    if (
        ! current_user_can(
            'jfa_manage_users'
        )
    ) {
        return;
    }


    $result = isset(
        $_GET['jfa_result']
    )
        ? sanitize_key(
            wp_unslash(
                $_GET['jfa_result']
            )
        )
        : '';


    $invite =
        get_transient(
            'jfa_invite_'
            . get_current_user_id()
        );


    if ( $invite ) {

        delete_transient(
            'jfa_invite_'
            . get_current_user_id()
        );
    }


    $users =
        get_users(
            array(
                'role'    => 'jfa_family_member',
                'orderby' => 'display_name',
                'order'   => 'ASC',
            )
        );

    ?>

    <div class="wrap">

        <h1>
            <?php
            esc_html_e(
                'Family accounts',
                'family-archive'
            );
            ?>
        </h1>


        <?php if (
            $result === 'created'
            && $invite
        ) : ?>

            <div
                class="notice notice-success"
            >

                <p>
                    <strong>
                        <?php
                        esc_html_e(
                            'The family account has been created.',
                            'family-archive'
                        );
                        ?>
                    </strong>
                </p>

                <p>
                    <?php
                    printf(
                        /* translators: %s: family member name. */
                        esc_html__(
                            'Send the link below to %s. They can use it to choose their own password.',
                            'family-archive'
                        ),
                        esc_html(
                            $invite['name']
                        )
                    );
                    ?>
                </p>

                <p>

                    <input
                        type="text"
                        readonly
                        class="large-text code"
                        value="<?php
                            echo esc_attr(
                                $invite['link']
                            );
                        ?>"
                        onclick="this.select();"
                    >

                </p>

                <p>
                    <a
                        href="<?php
                            echo esc_url(
                                $invite['link']
                            );
                        ?>"
                        target="_blank"
                        rel="noopener"
                    >
                        <?php
                        esc_html_e(
                            'Test password link',
                            'family-archive'
                        );
                        ?>
                    </a>
                </p>

            </div>


        <?php elseif (
            $result === 'invite'
            && $invite
        ) : ?>

            <div
                class="notice notice-success"
            >

                <p>
                    <strong>
                        <?php
                        printf(
                            /* translators: %s: family member name. */
                            esc_html__(
                                'A new password link has been created for %s.',
                                'family-archive'
                            ),
                            esc_html(
                                $invite['name']
                            )
                        );
                        ?>
                    </strong>
                </p>

                <p>

                    <input
                        type="text"
                        readonly
                        class="large-text code"
                        value="<?php
                            echo esc_attr(
                                $invite['link']
                            );
                        ?>"
                        onclick="this.select();"
                    >

                </p>

            </div>


        <?php elseif (
            $result === 'created_no_link'
        ) : ?>

            <div
                class="notice notice-warning"
            >
                <p>
                    <?php
                    esc_html_e(
                        'The account was created, but the password link could not be created. Generate a new link from the account actions below.',
                        'family-archive'
                    );
                    ?>
                </p>
            </div>


        <?php elseif (
            $result === 'disabled'
        ) : ?>

            <div
                class="notice notice-success is-dismissible"
            >
                <p>
                    <?php
                    esc_html_e(
                        'The account has been disabled.',
                        'family-archive'
                    );
                    ?>
                </p>
            </div>


        <?php elseif (
            $result === 'enabled'
        ) : ?>

            <div
                class="notice notice-success is-dismissible"
            >
                <p>
                    <?php
                    esc_html_e(
                        'The account has been enabled again.',
                        'family-archive'
                    );
                    ?>
                </p>
            </div>


        <?php elseif (
            $result === 'username_exists'
        ) : ?>

            <div class="notice notice-error">
                <p>
                    <?php
                    esc_html_e(
                        'The username is already in use.',
                        'family-archive'
                    );
                    ?>
                </p>
            </div>


        <?php elseif (
            $result === 'email_exists'
        ) : ?>

            <div class="notice notice-error">
                <p>
                    <?php
                    esc_html_e(
                        'The email address is already in use.',
                        'family-archive'
                    );
                    ?>
                </p>
            </div>


        <?php elseif (
            $result === 'email'
        ) : ?>

            <div class="notice notice-error">
                <p>
                    <?php
                    esc_html_e(
                        'Enter a valid email address.',
                        'family-archive'
                    );
                    ?>
                </p>
            </div>


        <?php elseif (
            $result !== ''
        ) : ?>

            <div class="notice notice-error">
                <p>
                    <?php
                    esc_html_e(
                        'The account could not be created. Check the details and try again.',
                        'family-archive'
                    );
                    ?>
                </p>
            </div>

        <?php endif; ?>


        <h2>
            <?php
            esc_html_e(
                'Existing family accounts',
                'family-archive'
            );
            ?>
        </h2>


        <?php if ( ! $users ) : ?>

            <p>
                <?php
                esc_html_e(
                    'There are no family accounts yet.',
                    'family-archive'
                );
                ?>
            </p>

        <?php else : ?>

            <table class="widefat striped">

                <thead>

                    <tr>
                        <th><?php esc_html_e( 'Name', 'family-archive' ); ?></th>
                        <th><?php esc_html_e( 'Username', 'family-archive' ); ?></th>
                        <th><?php esc_html_e( 'Email', 'family-archive' ); ?></th>
                        <th><?php esc_html_e( 'Status', 'family-archive' ); ?></th>
                        <th><?php esc_html_e( 'Actions', 'family-archive' ); ?></th>
                    </tr>

                </thead>


                <tbody>

                    <?php foreach (
                        $users
                        as $user
                    ) : ?>

                        <?php

                        $enabled =
                            jfa_user_account_is_enabled(
                                $user->ID
                            );

                        $password_ready =
                            jfa_user_password_is_ready(
                                $user->ID
                            );

                        ?>

                        <tr>

                            <td>
                                <strong>
                                    <?php
                                    echo esc_html(
                                        $user->display_name
                                    );
                                    ?>
                                </strong>
                            </td>


                            <td>
                                <?php
                                echo esc_html(
                                    $user->user_login
                                );
                                ?>
                            </td>


                            <td>
                                <?php
                                echo esc_html(
                                    $user->user_email
                                );
                                ?>
                            </td>


                            <td>

                                <?php if (
                                    ! $enabled
                                ) : ?>

                                    <strong>
                                        <?php
                                        esc_html_e(
                                            'Disabled',
                                            'family-archive'
                                        );
                                        ?>
                                    </strong>

                                <?php elseif (
                                    ! $password_ready
                                ) : ?>

                                    <?php
                                    esc_html_e(
                                        'Waiting for password',
                                        'family-archive'
                                    );
                                    ?>

                                <?php else : ?>

                                    <?php
                                    esc_html_e(
                                        'Active',
                                        'family-archive'
                                    );
                                    ?>

                                <?php endif; ?>

                            </td>


                            <td>

                                <div
                                    style="
                                        display:flex;
                                        gap:6px;
                                        flex-wrap:wrap;
                                    "
                                >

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
                                            value="jfa_family_user_status"
                                        >

                                        <input
                                            type="hidden"
                                            name="jfa_user_id"
                                            value="<?php
                                                echo esc_attr(
                                                    $user->ID
                                                );
                                            ?>"
                                        >

                                        <?php
                                        wp_nonce_field(
                                            'jfa_family_user_status_'
                                            . $user->ID,
                                            'jfa_user_status_nonce'
                                        );
                                        ?>


                                        <?php if (
                                            $enabled
                                        ) : ?>

                                            <button
                                                type="submit"
                                                name="jfa_user_status"
                                                value="disable"
                                                class="button"
                                            >
                                                <?php
                                                esc_html_e(
                                                    'Disable',
                                                    'family-archive'
                                                );
                                                ?>
                                            </button>

                                        <?php else : ?>

                                            <button
                                                type="submit"
                                                name="jfa_user_status"
                                                value="enable"
                                                class="button button-primary"
                                            >
                                                <?php
                                                esc_html_e(
                                                    'Enable',
                                                    'family-archive'
                                                );
                                                ?>
                                            </button>

                                        <?php endif; ?>

                                    </form>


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
                                            value="jfa_generate_family_invite"
                                        >

                                        <input
                                            type="hidden"
                                            name="jfa_user_id"
                                            value="<?php
                                                echo esc_attr(
                                                    $user->ID
                                                );
                                            ?>"
                                        >

                                        <?php
                                        wp_nonce_field(
                                            'jfa_generate_invite_'
                                            . $user->ID,
                                            'jfa_generate_invite_nonce'
                                        );
                                        ?>

                                        <button
                                            type="submit"
                                            class="button"
                                        >
                                            <?php
                                            esc_html_e(
                                                'Generate password link',
                                                'family-archive'
                                            );
                                            ?>
                                        </button>

                                    </form>

                                </div>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        <?php endif; ?>


        <hr>


        <h2>
            <?php
            esc_html_e(
                'Create family account',
                'family-archive'
            );
            ?>
        </h2>

        <p>
            <?php
            esc_html_e(
                'Enter the person’s details. After the account is created, you will receive a link they can use to choose their own password.',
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
                value="jfa_create_family_user"
            >

            <?php
            wp_nonce_field(
                'jfa_create_family_user',
                'jfa_user_nonce'
            );
            ?>


            <table class="form-table">

                <tr>

                    <th>
                        <label for="jfa_first_name">
                            <?php esc_html_e( 'First name', 'family-archive' ); ?>
                        </label>
                    </th>

                    <td>
                        <input
                            type="text"
                            id="jfa_first_name"
                            name="jfa_first_name"
                            class="regular-text"
                        >
                    </td>

                </tr>


                <tr>

                    <th>
                        <label for="jfa_last_name">
                            <?php esc_html_e( 'Last name', 'family-archive' ); ?>
                        </label>
                    </th>

                    <td>
                        <input
                            type="text"
                            id="jfa_last_name"
                            name="jfa_last_name"
                            class="regular-text"
                        >
                    </td>

                </tr>


                <tr>

                    <th>
                        <label for="jfa_username">
                            <?php esc_html_e( 'Username', 'family-archive' ); ?>
                        </label>
                    </th>

                    <td>
                        <input
                            type="text"
                            id="jfa_username"
                            name="jfa_username"
                            class="regular-text"
                            required
                            autocomplete="off"
                        >
                    </td>

                </tr>


                <tr>

                    <th>
                        <label for="jfa_email">
                            <?php esc_html_e( 'Email', 'family-archive' ); ?>
                        </label>
                    </th>

                    <td>
                        <input
                            type="email"
                            id="jfa_email"
                            name="jfa_email"
                            class="regular-text"
                            required
                            autocomplete="off"
                        >
                    </td>

                </tr>

            </table>


            <?php
            submit_button(
                __(
                    'Create family account',
                    'family-archive'
                )
            );
            ?>

        </form>

    </div>

    <?php
}
