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
 * Generera ett starkt men relativt lättläst lösenord.
 *
 * Vi undviker tecken som lätt kan förväxlas vid avskrift
 * och grupperar lösenordet för att göra det enklare att
 * lämna över muntligt eller på papper.
 */
function jfa_generate_family_password() {

    $alphabet = 'abcdefghjkmnpqrstuvwxyz23456789';
    $groups   = array();

    for ( $group = 0; $group < 4; $group++ ) {

        $part = '';

        for ( $char = 0; $char < 4; $char++ ) {

            $part .= $alphabet[
                wp_rand(
                    0,
                    strlen( $alphabet ) - 1
                )
            ];
        }

        $groups[] = $part;
    }

    return implode(
        '-',
        $groups
    );
}


/**
 * Spara nyss skapade inloggningsuppgifter tillfälligt.
 *
 * Klartextlösenordet behöver kunna visas för arkivansvarig
 * efter redirect, men ska aldrig lagras permanent av JFA.
 *
 * Transienten tas bort så snart adminvyn har läst den.
 */
function jfa_store_admin_account_credentials(
    $user,
    $password
) {

    if ( ! $user instanceof WP_User ) {
        return;
    }


    set_transient(
        'jfa_credentials_'
        . get_current_user_id(),
        array(
            'user_id'  => $user->ID,
            'name'     => $user->display_name,
            'login'    => $user->user_login,
            'email'    => $user->user_email,
            'password' => $password,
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
     * Kontot skapas direkt med ett fungerande lösenord.
     * Klartexten visas endast som engångsuppgift för
     * arkivansvarig och lagras därefter bara hashad av
     * WordPress.
     */
    $random_password =
        jfa_generate_family_password();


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

    $user =
        get_userdata(
            $user_id
        );

    jfa_store_admin_account_credentials(
        $user,
        $random_password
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
 * GENERERA NYTT LÖSENORD
 * =========================================================
 */

function jfa_handle_generate_family_password() {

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
        'jfa_generate_password_'
        . $user_id,
        'jfa_generate_password_nonce'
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


    $password =
        jfa_generate_family_password();


    wp_set_password(
        $password,
        $user->ID
    );


    /*
     * Ett administrativt lösenordsbyte avslutar även
     * användarens befintliga inloggningssessioner.
     */
    if (
        class_exists(
            'WP_Session_Tokens'
        )
    ) {
        WP_Session_Tokens::get_instance(
            $user->ID
        )->destroy_all();
    }


    jfa_store_admin_account_credentials(
        $user,
        $password
    );


    jfa_users_admin_redirect(
        'password'
    );
}

add_action(
    'admin_post_jfa_generate_family_password',
    'jfa_handle_generate_family_password'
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


    $credentials =
        get_transient(
            'jfa_credentials_'
            . get_current_user_id()
        );


    if ( $credentials ) {

        delete_transient(
            'jfa_credentials_'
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
            in_array(
                $result,
                array(
                    'created',
                    'password',
                ),
                true
            )
            && $credentials
        ) : ?>

            <div
                class="notice notice-success"
            >

                <p>
                    <strong>
                        <?php
                        if (
                            $result === 'password'
                        ) {
                            printf(
                                /* translators: %s: family member name. */
                                esc_html__(
                                    'A new password has been generated for %s.',
                                    'family-archive'
                                ),
                                esc_html(
                                    $credentials['name']
                                )
                            );
                        } else {
                            esc_html_e(
                                'The family account has been created.',
                                'family-archive'
                            );
                        }
                        ?>
                    </strong>
                </p>

                <p>
                    <?php
                    printf(
                        /* translators: %s: family member name. */
                        esc_html__(
                            'Give these sign-in details to %s. The password is shown only this time.',
                            'family-archive'
                        ),
                        esc_html(
                            $credentials['name']
                        )
                    );
                    ?>
                </p>

                <p>
                    <strong>
                        <?php
                        esc_html_e(
                            'Username',
                            'family-archive'
                        );
                        ?>
                    </strong>
                    <br>

                    <input
                        type="text"
                        readonly
                        class="regular-text code"
                        value="<?php
                            echo esc_attr(
                                $credentials['login']
                            );
                        ?>"
                        onclick="this.select();"
                    >
                </p>

                <p>
                    <strong>
                        <?php
                        esc_html_e(
                            'Password',
                            'family-archive'
                        );
                        ?>
                    </strong>
                    <br>

                    <input
                        type="text"
                        readonly
                        class="regular-text code"
                        value="<?php
                            echo esc_attr(
                                $credentials['password']
                            );
                        ?>"
                        onclick="this.select();"
                    >
                </p>

                <p>
                    <strong>
                        <?php
                        esc_html_e(
                            'Sign-in page',
                            'family-archive'
                        );
                        ?>
                    </strong>
                    <br>

                    <input
                        type="text"
                        readonly
                        class="large-text code"
                        value="<?php
                            echo esc_attr(
                                jfa_family_archive_entry_url()
                            );
                        ?>"
                        onclick="this.select();"
                    >
                </p>

                <p>
                    <?php
                    esc_html_e(
                        'Copy the details now. Family Archive does not keep a readable copy of the password and cannot show it again later.',
                        'family-archive'
                    );
                    ?>
                </p>

            </div>


        <?php elseif (
            in_array(
                $result,
                array(
                    'created',
                    'password',
                ),
                true
            )
        ) : ?>

            <div
                class="notice notice-info is-dismissible"
            >
                <p>
                    <?php
                    if (
                        $result === 'password'
                    ) {
                        esc_html_e(
                            'The new password was shown only once and is no longer available. Generate another password if needed.',
                            'family-archive'
                        );
                    } else {
                        esc_html_e(
                            'The account was created successfully. The password was shown only once and is no longer available. Generate a new password if needed.',
                            'family-archive'
                        );
                    }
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
                                            value="jfa_generate_family_password"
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
                                            'jfa_generate_password_'
                                            . $user->ID,
                                            'jfa_generate_password_nonce'
                                        );
                                        ?>

                                        <button
                                            type="submit"
                                            class="button"
                                        >
                                            <?php
                                            esc_html_e(
                                                'Generate new password',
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
                'Enter the person’s details. Family Archive will create the account and generate a password that you can give to them directly.',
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
