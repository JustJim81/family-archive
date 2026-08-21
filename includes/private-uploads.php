<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


/**
 * Bestäm privat JFA-katalog utifrån posten
 * som uppladdningen hör till.
 */
function jfa_private_upload_subdir() {

    $post_id = 0;

    /*
     * WordPress media uploader skickar normalt post_id.
     */
    if ( isset( $_REQUEST['post_id'] ) ) {
        $post_id = absint(
            $_REQUEST['post_id']
        );
    }

    if ( ! $post_id ) {
        return '';
    }

    $post_type = get_post_type(
        $post_id
    );

    switch ( $post_type ) {

        case 'jfa_person':
            return '/jfa-private/personer';

        case 'jfa_photo':
            return '/jfa-private/fotografier';

        case 'jfa_archive':
            return '/jfa-private/arkiv';

        case 'jfa_album':
            return '/jfa-private/fotoalbum';

        case 'jfa_contribution':
            return '/jfa-private/inskickat';

        default:
            return '';
    }
}


/**
 * Styr uppladdningar från privata JFA-poster
 * till jfa-private.
 *
 * Vanliga WordPress-inlägg/sidor påverkas inte.
 */
function jfa_filter_private_upload_dir( $uploads ) {

    $private_subdir =
        jfa_private_upload_subdir();

    if ( $private_subdir === '' ) {
        return $uploads;
    }

    $uploads['subdir'] =
        $private_subdir;

    $uploads['path'] =
        $uploads['basedir']
        . $private_subdir;

    /*
     * URL:en blir tekniskt denna adress i WordPress,
     * men Apache blockerar direkt åtkomst.
     * Frontend ska använda vår privata media-route.
     */
    $uploads['url'] =
        $uploads['baseurl']
        . $private_subdir;

    return $uploads;
}

add_filter(
    'upload_dir',
    'jfa_filter_private_upload_dir'
);


/**
 * Se till att privata huvudkataloger finns.
 */
function jfa_ensure_private_upload_directories() {

    $uploads = wp_upload_dir();

    $directories = array(
        $uploads['basedir'] . '/jfa-private',
        $uploads['basedir'] . '/jfa-private/personer',
        $uploads['basedir'] . '/jfa-private/fotografier',
        $uploads['basedir'] . '/jfa-private/arkiv',
        $uploads['basedir'] . '/jfa-private/fotoalbum',
        $uploads['basedir'] . '/jfa-private/inskickat',
    );

    foreach ( $directories as $directory ) {

        if ( ! is_dir( $directory ) ) {
            wp_mkdir_p(
                $directory
            );
        }
    }

    /*
     * Apache-skyddet ska ligga i roten och ärvas
     * av underkatalogerna.
     */
    $htaccess =
        $uploads['basedir']
        . '/jfa-private/.htaccess';

    if ( ! file_exists( $htaccess ) ) {

        file_put_contents(
            $htaccess,
            "Require all denied\n"
        );
    }
}

add_action(
    'init',
    'jfa_ensure_private_upload_directories'
);


/**
 * Kontrollera om jfa-private kan hämtas direkt från webben.
 *
 * Returnerar:
 *
 * protected = testfilen kunde inte hämtas direkt
 * exposed   = testfilen kunde hämtas direkt
 * unknown   = kontrollen kunde inte avgöra resultatet
 */
function jfa_check_private_upload_protection() {

    $uploads = wp_get_upload_dir();

    if (
        empty( $uploads['basedir'] )
        || empty( $uploads['baseurl'] )
    ) {
        return array(
            'status' => 'unknown',
            'detail' => 'upload_directory_unavailable',
        );
    }

    $private_dir =
        trailingslashit(
            $uploads['basedir']
        )
        . 'jfa-private';

    if (
        ! is_dir( $private_dir )
        && ! wp_mkdir_p( $private_dir )
    ) {
        return array(
            'status' => 'unknown',
            'detail' => 'private_directory_unavailable',
        );
    }

    $token =
        wp_generate_password(
            32,
            false,
            false
        );

    $filename =
        'jfa-security-test-'
        . wp_generate_password(
            12,
            false,
            false
        )
        . '.txt';

    $path =
        trailingslashit(
            $private_dir
        )
        . $filename;

    $written =
        file_put_contents(
            $path,
            $token
        );

    if ( $written === false ) {
        return array(
            'status' => 'unknown',
            'detail' => 'test_file_write_failed',
        );
    }

    $url =
        trailingslashit(
            $uploads['baseurl']
        )
        . 'jfa-private/'
        . rawurlencode(
            $filename
        );

    $response =
        wp_safe_remote_get(
            $url,
            array(
                'timeout'     => 5,
                'redirection' => 2,
                'cache'       => false,
                'headers'     => array(
                    'Cache-Control' => 'no-cache',
                ),
            )
        );

    @unlink( $path );

    if ( is_wp_error( $response ) ) {
        return array(
            'status' => 'unknown',
            'detail' => 'http_request_failed',
        );
    }

    $code =
        (int) wp_remote_retrieve_response_code(
            $response
        );

    $body =
        (string) wp_remote_retrieve_body(
            $response
        );

    if (
        $code === 200
        && hash_equals(
            $token,
            trim( $body )
        )
    ) {
        return array(
            'status' => 'exposed',
            'detail' => 'direct_access_confirmed',
        );
    }

    if (
        in_array(
            $code,
            array(
                401,
                403,
                404,
            ),
            true
        )
    ) {
        return array(
            'status' => 'protected',
            'detail' => 'direct_access_blocked',
        );
    }

    return array(
        'status' => 'unknown',
        'detail' => 'unexpected_http_response',
    );
}


/**
 * Hämta cachad status för skyddet av den privata katalogen.
 *
 * En fungerande installation kontrolleras högst var tolfte
 * timme. Exponerad eller okänd status kontrolleras igen
 * efter en timme så att en rättad serverkonfiguration
 * upptäcks snabbare.
 */
function jfa_get_private_upload_protection_status(
    $force = false
) {

    $transient_key =
        'jfa_private_upload_protection';

    if ( ! $force ) {

        $cached =
            get_transient(
                $transient_key
            );

        if (
            is_array( $cached )
            && isset(
                $cached['status']
            )
            && in_array(
                $cached['status'],
                array(
                    'protected',
                    'exposed',
                    'unknown',
                ),
                true
            )
        ) {
            return $cached;
        }
    }

    $result =
        jfa_check_private_upload_protection();

    $result['checked_at'] =
        time();

    $ttl =
        isset( $result['status'] )
        && $result['status'] === 'protected'
            ? 12 * HOUR_IN_SECONDS
            : HOUR_IN_SECONDS;

    set_transient(
        $transient_key,
        $result,
        $ttl
    );

    return $result;
}


/**
 * Varna administratören om pluginet inte kan bekräfta
 * att jfa-private är skyddad från direkt webbåtkomst.
 */
function jfa_private_upload_protection_admin_notice() {

    if (
        ! current_user_can(
            'jfa_manage_settings'
        )
    ) {
        return;
    }

    $result =
        jfa_get_private_upload_protection_status();

    $status =
        isset( $result['status'] )
            ? $result['status']
            : 'unknown';

    if ( $status === 'protected' ) {
        return;
    }

    $check_url =
        wp_nonce_url(
            admin_url(
                'admin-post.php?action=jfa_check_private_upload_protection'
            ),
            'jfa_check_private_upload_protection'
        );

    if ( $status === 'exposed' ) {

        ?>
        <div class="notice notice-error">
            <p>
                <strong>
                    <?php
                    esc_html_e(
                        'Family Archive private storage is exposed.',
                        'family-archive'
                    );
                    ?>
                </strong>
            </p>

            <p>
                <?php
                esc_html_e(
                    'Files in the private archive directory can be accessed directly from the web. Do not store sensitive family material until the web server blocks direct access to this directory.',
                    'family-archive'
                );
                ?>
            </p>

            <p>
                <a
                    class="button button-secondary"
                    href="<?php echo esc_url( $check_url ); ?>"
                >
                    <?php
                    esc_html_e(
                        'Check private storage again',
                        'family-archive'
                    );
                    ?>
                </a>
            </p>
        </div>
        <?php

        return;
    }

    $detail =
        isset( $result['detail'] )
            ? sanitize_key( $result['detail'] )
            : '';

    ?>
    <div class="notice notice-warning">
        <p>
            <strong>
                <?php

                if (
                    $detail === 'http_request_failed'
                ) {
                    esc_html_e(
                        'Family Archive could not run the direct-access check.',
                        'family-archive'
                    );

                } elseif (
                    $detail === 'test_file_write_failed'
                ) {
                    esc_html_e(
                        'Family Archive private storage is not writable.',
                        'family-archive'
                    );

                } else {
                    esc_html_e(
                        'Family Archive could not verify private storage protection.',
                        'family-archive'
                    );
                }

                ?>
            </strong>
        </p>

        <p>
            <?php

            if (
                $detail === 'http_request_failed'
            ) {
                esc_html_e(
                    'The server could not reach the site URL needed for the automatic direct-access test. This does not mean that the private files are exposed, but Family Archive cannot confirm the protection automatically from this server.',
                    'family-archive'
                );

            } elseif (
                $detail === 'test_file_write_failed'
            ) {
                esc_html_e(
                    'WordPress cannot write to the private archive directory. Check the ownership and permissions of the WordPress uploads directory before adding archive material.',
                    'family-archive'
                );

            } else {
                esc_html_e(
                    'The plugin could not determine whether direct web access to the private archive directory is blocked. Check the web server configuration before storing sensitive family material.',
                    'family-archive'
                );
            }

            ?>
        </p>

        <p>
            <a
                class="button button-secondary"
                href="<?php echo esc_url( $check_url ); ?>"
            >
                <?php
                esc_html_e(
                    'Check private storage again',
                    'family-archive'
                );
                ?>
            </a>
        </p>
    </div>
    <?php
}

add_action(
    'admin_notices',
    'jfa_private_upload_protection_admin_notice'
);


/**
 * Kör om kontrollen manuellt från adminvarningen.
 */
function jfa_handle_private_upload_protection_check() {

    if (
        ! current_user_can(
            'jfa_manage_settings'
        )
    ) {
        wp_die(
            esc_html__(
                'You do not have permission to perform this check.',
                'family-archive'
            )
        );
    }

    check_admin_referer(
        'jfa_check_private_upload_protection'
    );

    jfa_get_private_upload_protection_status(
        true
    );

    wp_safe_redirect(
        add_query_arg(
            'page',
            'jfa-settings',
            admin_url(
                'admin.php'
            )
        )
    );

    exit;
}

add_action(
    'admin_post_jfa_check_private_upload_protection',
    'jfa_handle_private_upload_protection_check'
);
