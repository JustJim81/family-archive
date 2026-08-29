<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


/**
 * =========================================================
 * FIRST INSTALL ONBOARDING
 * =========================================================
 *
 * Onboarding är ett tunt adminlager ovanpå JFA:s vanliga
 * installer, settings och GEDCOM-import.
 *
 * Flödet är avsiktligt reserverat för verkliga
 * nyinstallationer. Befintliga installationer som saknar
 * onboarding-optionen betraktas som färdigkonfigurerade.
 */


/**
 * Aktuell onboardingstatus.
 */
function jfa_get_onboarding_status() {

    $status =
        sanitize_key(
            (string)
            get_option(
                'jfa_onboarding_status',
                ''
            )
        );


    if (
        in_array(
            $status,
            array(
                'pending',
                'complete',
            ),
            true
        )
    ) {
        return $status;
    }


    /*
     * Bakåtkompatibilitet:
     *
     * Installationer som fanns innan onboardingen infördes
     * får aldrig börja visa first-install-guiden.
     */
    return 'complete';
}


/**
 * Väntar installationen på första konfiguration?
 */
function jfa_onboarding_is_pending() {

    return jfa_get_onboarding_status()
        === 'pending';
}


/**
 * Tillåtna steg.
 */
function jfa_onboarding_steps() {

    return array(
        'archive',
        'genealogy',
        'done',
    );
}


/**
 * Normalisera aktuellt steg.
 */
function jfa_onboarding_step(
    $step = ''
) {

    $step =
        sanitize_key(
            (string)
            $step
        );


    return in_array(
        $step,
        jfa_onboarding_steps(),
        true
    )
        ? $step
        : 'archive';
}


/**
 * URL till setup-sidan.
 */
function jfa_onboarding_admin_url(
    $step = ''
) {

    $args =
        array(
            'page' =>
                'jfa-onboarding',
        );


    $step =
        sanitize_key(
            (string)
            $step
        );


    if (
        in_array(
            $step,
            jfa_onboarding_steps(),
            true
        )
    ) {

        $args['step'] =
            $step;
    }


    return add_query_arg(
        $args,
        admin_url(
            'admin.php'
        )
    );
}


/**
 * Registrera onboarding-sidan i adminmenyn vid behov.
 */
function jfa_onboarding_admin_menu() {

    /*
     * Under en pågående first-install setup är guiden ett
     * riktigt Family Archive-undermenyalternativ.
     *
     * Det gör sidan fullt registrerad i WordPress och ger
     * samtidigt användaren en naturlig väg tillbaka om
     * setupflödet avbryts.
     *
     * Efter slutförd setup registreras menyalternativet inte
     * längre. Undantaget är en direkt request till sidan,
     * exempelvis slutbekräftelsen efter Finish setup.
     */
    $page =
        isset(
            $_GET['page']
        )
            ? sanitize_key(
                wp_unslash(
                    $_GET['page']
                )
            )
            : '';


    if (
        ! jfa_onboarding_is_pending()
        && $page !== 'jfa-onboarding'
    ) {
        return;
    }


    add_submenu_page(
        'jfa-admin',
        __(
            'Set up Family Archive',
            'family-archive'
        ),
        __(
            'Set up Family Archive',
            'family-archive'
        ),
        'jfa_manage_settings',
        'jfa-onboarding',
        'jfa_onboarding_admin_page'
    );
}

add_action(
    'admin_menu',
    'jfa_onboarding_admin_menu',
    20
);


/**
 * Spara endast de inställningar som onboardingens
 * arkivsteg faktiskt äger.
 *
 * Övriga Archive Profile-inställningar lämnas orörda.
 */
function jfa_onboarding_save_archive_settings(
    $input
) {

    if ( ! is_array( $input ) ) {

        return new WP_Error(
            'jfa_onboarding_invalid_archive_input',
            __(
                'The archive settings could not be read.',
                'family-archive'
            )
        );
    }


    $settings =
        get_option(
            'jfa_settings',
            array()
        );


    if ( ! is_array( $settings ) ) {

        $settings =
            jfa_default_settings();
    }


    $archive_name =
        isset(
            $input[
                'archive_name'
            ]
        )
            ? sanitize_text_field(
                wp_unslash(
                    $input[
                        'archive_name'
                    ]
                )
            )
            : '';


    if ( $archive_name === '' ) {

        return new WP_Error(
            'jfa_onboarding_archive_name_required',
            __(
                'Enter a name for the family archive.',
                'family-archive'
            )
        );
    }


    $homepage_mode =
        isset(
            $input[
                'homepage_mode'
            ]
        )
            ? sanitize_key(
                wp_unslash(
                    $input[
                        'homepage_mode'
                    ]
                )
            )
            : 'wordpress';


    if (
        ! in_array(
            $homepage_mode,
            array(
                'wordpress',
                'archive',
            ),
            true
        )
    ) {
        $homepage_mode =
            'wordpress';
    }


    $settings[
        'archive_name'
    ] =
        $archive_name;

    $settings[
        'homepage_mode'
    ] =
        $homepage_mode;


    $updated =
        update_option(
            'jfa_settings',
            $settings,
            false
        );


    /*
     * update_option() returnerar false även när det nya
     * värdet är identiskt med det befintliga. Verifiera
     * därför resultatet genom att läsa tillbaka optionen.
     */
    unset(
        $updated
    );


    $saved =
        get_option(
            'jfa_settings',
            array()
        );


    if (
        ! is_array(
            $saved
        )
        || (
            $saved[
                'archive_name'
            ]
            ?? ''
        ) !== $archive_name
        || (
            $saved[
                'homepage_mode'
            ]
            ?? ''
        ) !== $homepage_mode
    ) {

        return new WP_Error(
            'jfa_onboarding_archive_save_failed',
            __(
                'The archive settings could not be saved.',
                'family-archive'
            )
        );
    }


    return true;
}


/**
 * POST: Arkivsteget.
 */
function jfa_handle_onboarding_archive() {

    if (
        ! current_user_can(
            'jfa_manage_settings'
        )
    ) {

        wp_die(
            esc_html__(
                'You do not have permission to configure Family Archive.',
                'family-archive'
            )
        );
    }


    check_admin_referer(
        'jfa_onboarding_archive',
        'jfa_onboarding_nonce'
    );


    if (
        ! jfa_onboarding_is_pending()
    ) {

        wp_safe_redirect(
            admin_url(
                'admin.php?page=jfa-settings'
            )
        );

        exit;
    }


    $input =
        isset(
            $_POST[
                'jfa_onboarding'
            ]
        )
        && is_array(
            $_POST[
                'jfa_onboarding'
            ]
        )
            ? $_POST[
                'jfa_onboarding'
            ]
            : array();


    $result =
        jfa_onboarding_save_archive_settings(
            $input
        );


    if (
        is_wp_error(
            $result
        )
    ) {

        set_transient(
            'jfa_onboarding_error_'
            . get_current_user_id(),
            $result->get_error_message(),
            5 * MINUTE_IN_SECONDS
        );


        wp_safe_redirect(
            jfa_onboarding_admin_url(
                'archive'
            )
        );

        exit;
    }


    wp_safe_redirect(
        jfa_onboarding_admin_url(
            'genealogy'
        )
    );

    exit;
}

add_action(
    'admin_post_jfa_onboarding_archive',
    'jfa_handle_onboarding_archive'
);


/**
 * POST: Slutför setup.
 */
function jfa_handle_onboarding_complete() {

    if (
        ! current_user_can(
            'jfa_manage_settings'
        )
    ) {

        wp_die(
            esc_html__(
                'You do not have permission to configure Family Archive.',
                'family-archive'
            )
        );
    }


    check_admin_referer(
        'jfa_onboarding_complete',
        'jfa_onboarding_nonce'
    );


    if (
        jfa_onboarding_is_pending()
    ) {

        update_option(
            'jfa_onboarding_status',
            'complete',
            false
        );
    }


    delete_option(
        'jfa_onboarding_redirect_pending'
    );


    wp_safe_redirect(
        add_query_arg(
            array(
                'page' =>
                    'jfa-onboarding',

                'step' =>
                    'done',

                'completed' =>
                    '1',
            ),
            admin_url(
                'admin.php'
            )
        )
    );

    exit;
}

add_action(
    'admin_post_jfa_onboarding_complete',
    'jfa_handle_onboarding_complete'
);


/**
 * Engångsredirect efter verklig nyinstallation.
 */
function jfa_maybe_redirect_to_onboarding() {

    if (
        ! jfa_onboarding_is_pending()
        || ! get_option(
            'jfa_onboarding_redirect_pending',
            0
        )
    ) {
        return;
    }


    if (
        ! current_user_can(
            'jfa_manage_settings'
        )
    ) {
        return;
    }


    if (
        wp_doing_ajax()
        || wp_doing_cron()
        || is_network_admin()
    ) {
        return;
    }


    /*
     * Vid bulkaktivering ska WordPress få avsluta sitt eget
     * aktiveringsflöde. Flaggan lämnas då kvar till nästa
     * vanlig adminrequest.
     */
    if (
        isset(
            $_GET[
                'activate-multi'
            ]
        )
    ) {
        return;
    }


    $page =
        isset(
            $_GET[
                'page'
            ]
        )
            ? sanitize_key(
                wp_unslash(
                    $_GET[
                        'page'
                    ]
                )
            )
            : '';


    if (
        $page === 'jfa-onboarding'
    ) {

        delete_option(
            'jfa_onboarding_redirect_pending'
        );

        return;
    }


    delete_option(
        'jfa_onboarding_redirect_pending'
    );


    wp_safe_redirect(
        jfa_onboarding_admin_url(
            'archive'
        )
    );

    exit;
}

add_action(
    'admin_init',
    'jfa_maybe_redirect_to_onboarding',
    30
);


/**
 * Om setup avbröts efter engångsredirecten ska användaren
 * fortfarande kunna hitta tillbaka till guiden.
 */
function jfa_onboarding_pending_admin_notice() {

    if (
        ! jfa_onboarding_is_pending()
        || ! current_user_can(
            'jfa_manage_settings'
        )
    ) {
        return;
    }


    $page =
        isset(
            $_GET[
                'page'
            ]
        )
            ? sanitize_key(
                wp_unslash(
                    $_GET[
                        'page'
                    ]
                )
            )
            : '';


    if (
        $page === 'jfa-onboarding'
    ) {
        return;
    }


    ?>
    <div class="notice notice-info">
        <p>
            <strong>
                <?php
                esc_html_e(
                    'Family Archive setup is not finished.',
                    'family-archive'
                );
                ?>
            </strong>

            <a href="<?php
                echo esc_url(
                    jfa_onboarding_admin_url(
                        'archive'
                    )
                );
            ?>">
                <?php
                esc_html_e(
                    'Continue setup',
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
    'jfa_onboarding_pending_admin_notice'
);


/**
 * Stegindikator.
 */
function jfa_onboarding_render_steps(
    $current
) {

    $steps =
        array(
            'archive' =>
                __(
                    'Archive',
                    'family-archive'
                ),

            'genealogy' =>
                __(
                    'Genealogy',
                    'family-archive'
                ),

            'done' =>
                __(
                    'Ready',
                    'family-archive'
                ),
        );


    echo '<p class="jfa-onboarding-steps">';


    $number = 0;


    foreach (
        $steps
        as $step => $label
    ) {

        $number++;


        if ( $number > 1 ) {
            echo ' &nbsp;→&nbsp; ';
        }


        if ( $step === $current ) {

            echo '<strong>';

            echo esc_html(
                $number
                . '. '
                . $label
            );

            echo '</strong>';

        } else {

            echo esc_html(
                $number
                . '. '
                . $label
            );
        }
    }


    echo '</p>';
}


/**
 * Arkivsteg.
 */
function jfa_onboarding_render_archive_step() {

    $settings =
        jfa_get_settings();


    $error_key =
        'jfa_onboarding_error_'
        . get_current_user_id();


    $error =
        get_transient(
            $error_key
        );


    if ( $error !== false ) {

        delete_transient(
            $error_key
        );
    }


    if (
        is_string(
            $error
        )
        && $error !== ''
    ) {

        ?>
        <div class="notice notice-error inline">
            <p>
                <?php echo esc_html( $error ); ?>
            </p>
        </div>
        <?php
    }

    ?>

    <h2>
        <?php
        esc_html_e(
            'Name your family archive',
            'family-archive'
        );
        ?>
    </h2>

    <p>
        <?php
        esc_html_e(
            'Start with the basic identity of the archive. Logo, colours, homepage text, and advanced URL settings can be changed later under Family Archive Settings.',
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
            value="jfa_onboarding_archive"
        >

        <?php
        wp_nonce_field(
            'jfa_onboarding_archive',
            'jfa_onboarding_nonce'
        );
        ?>


        <table
            class="form-table"
            role="presentation"
        >

            <tr>
                <th scope="row">
                    <label for="jfa_onboarding_archive_name">
                        <?php
                        esc_html_e(
                            'Archive name',
                            'family-archive'
                        );
                        ?>
                    </label>
                </th>

                <td>
                    <input
                        class="regular-text"
                        type="text"
                        id="jfa_onboarding_archive_name"
                        name="jfa_onboarding[archive_name]"
                        value="<?php
                            echo esc_attr(
                                $settings[
                                    'archive_name'
                                ]
                            );
                        ?>"
                        required
                    >

                    <p class="description">
                        <?php
                        esc_html_e(
                            'For example: The Andersson Family Archive.',
                            'family-archive'
                        );
                        ?>
                    </p>
                </td>
            </tr>


            <tr>
                <th scope="row">
                    <?php
                    esc_html_e(
                        'Website homepage',
                        'family-archive'
                    );
                    ?>
                </th>

                <td>

                    <fieldset>

                        <label>
                            <input
                                type="radio"
                                name="jfa_onboarding[homepage_mode]"
                                value="wordpress"
                                <?php
                                checked(
                                    $settings[
                                        'homepage_mode'
                                    ],
                                    'wordpress'
                                );
                                ?>
                            >

                            <strong>
                                <?php
                                esc_html_e(
                                    'Keep the WordPress homepage',
                                    'family-archive'
                                );
                                ?>
                            </strong>
                        </label>

                        <p class="description">
                            <?php
                            printf(
                                /* translators: %s: standalone Family Archive URL. */
                                esc_html__(
                                    'Family Archive remains available at %s. This is the safest choice for an existing WordPress website.',
                                    'family-archive'
                                ),
                                esc_html(
                                    jfa_get_standalone_route_url(
                                        'archive'
                                    )
                                )
                            );
                            ?>
                        </p>


                        <br>


                        <label>
                            <input
                                type="radio"
                                name="jfa_onboarding[homepage_mode]"
                                value="archive"
                                <?php
                                checked(
                                    $settings[
                                        'homepage_mode'
                                    ],
                                    'archive'
                                );
                                ?>
                            >

                            <strong>
                                <?php
                                esc_html_e(
                                    'Use Family Archive as the homepage',
                                    'family-archive'
                                );
                                ?>
                            </strong>
                        </label>

                        <p class="description">
                            <?php
                            esc_html_e(
                                'The main website address opens Family Archive. WordPress global homepage settings are not changed.',
                                'family-archive'
                            );
                            ?>
                        </p>

                    </fieldset>

                </td>
            </tr>


            <tr>
                <th scope="row">
                    <?php
                    esc_html_e(
                        'Language',
                        'family-archive'
                    );
                    ?>
                </th>

                <td>
                    <strong>
                        <?php
                        echo esc_html(
                            get_bloginfo(
                                'language'
                            )
                        );
                        ?>
                    </strong>

                    <p class="description">
                        <?php
                        printf(
                            /* translators: %s: link to WordPress General Settings. */
                            esc_html__(
                                'Family Archive follows the WordPress site language. You can change it under %s.',
                                'family-archive'
                            ),
                            '<a href="'
                            . esc_url(
                                admin_url(
                                    'options-general.php'
                                )
                            )
                            . '">'
                            . esc_html__(
                                'Settings → General',
                                'family-archive'
                            )
                            . '</a>'
                        );
                        ?>
                    </p>
                </td>
            </tr>

        </table>


        <?php
        submit_button(
            __(
                'Continue to genealogy',
                'family-archive'
            )
        );
        ?>

    </form>

    <?php
}


/**
 * Släktforskningssteg.
 */
function jfa_onboarding_render_genealogy_step() {

    $person_counts =
        wp_count_posts(
            'jfa_person'
        );


    $person_count =
        isset(
            $person_counts->publish
        )
            ? (int)
                $person_counts->publish
            : 0;


    ?>

    <h2>
        <?php
        esc_html_e(
            'Add genealogical context',
            'family-archive'
        );
        ?>
    </h2>

    <p>
        <?php
        esc_html_e(
            'Genealogy gives photos, documents, and stories their family context. It is optional during setup.',
            'family-archive'
        );
        ?>
    </p>


    <div class="card">

        <h3>
            <?php
            esc_html_e(
                'Import a GEDCOM file',
                'family-archive'
            );
            ?>
        </h3>

        <p>
            <?php
            esc_html_e(
                'If you already use a genealogy program or service, export a GEDCOM file and import it into Family Archive.',
                'family-archive'
            );
            ?>
        </p>

        <p>
            <?php
            esc_html_e(
                'The GEDCOM importer first shows a preview before anything is written to the archive.',
                'family-archive'
            );
            ?>
        </p>


        <?php if (
            current_user_can(
                'jfa_manage_people'
            )
        ) : ?>

            <p>
                <a
                    class="button button-secondary"
                    href="<?php
                        echo esc_url(
                            admin_url(
                                'admin.php?page=jfa-gedcom-import'
                            )
                        );
                    ?>"
                    target="_blank"
                    rel="noopener"
                >
                    <?php
                    esc_html_e(
                        'Open GEDCOM importer',
                        'family-archive'
                    );
                    ?>
                </a>
            </p>

        <?php endif; ?>


        <p>
            <?php
            printf(
                /* translators: %d: number of people currently in the archive. */
                esc_html__(
                    'People currently in the archive: %d',
                    'family-archive'
                ),
                $person_count
            );
            ?>
        </p>

    </div>


    <p>
        <?php
        esc_html_e(
            'You can also skip this step and import GEDCOM later from People & Genealogy.',
            'family-archive'
        );
        ?>
    </p>


    <p>
        <a
            class="button button-primary"
            href="<?php
                echo esc_url(
                    jfa_onboarding_admin_url(
                        'done'
                    )
                );
            ?>"
        >
            <?php
            esc_html_e(
                'Continue',
                'family-archive'
            );
            ?>
        </a>

        &nbsp;

        <a
            class="button"
            href="<?php
                echo esc_url(
                    jfa_onboarding_admin_url(
                        'archive'
                    )
                );
            ?>"
        >
            <?php
            esc_html_e(
                'Back',
                'family-archive'
            );
            ?>
        </a>
    </p>

    <?php
}


/**
 * Sista steget.
 */
function jfa_onboarding_render_done_step() {

    $completed =
        ! jfa_onboarding_is_pending();


    ?>

    <?php if ( $completed ) : ?>

        <div class="notice notice-success inline">
            <p>
                <strong>
                    <?php
                    esc_html_e(
                        'Family Archive setup is complete.',
                        'family-archive'
                    );
                    ?>
                </strong>
            </p>
        </div>

    <?php endif; ?>


    <h2>
        <?php
        esc_html_e(
            'Your family archive is ready',
            'family-archive'
        );
        ?>
    </h2>

    <p>
        <?php
        esc_html_e(
            'The foundation is configured. You can now add archive material, refine the visual profile, create family accounts, and continue working with genealogy.',
            'family-archive'
        );
        ?>
    </p>


    <?php if (
        ! $completed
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
                value="jfa_onboarding_complete"
            >

            <?php
            wp_nonce_field(
                'jfa_onboarding_complete',
                'jfa_onboarding_nonce'
            );
            ?>


            <?php
            submit_button(
                __(
                    'Finish setup',
                    'family-archive'
                )
            );
            ?>

        </form>

    <?php endif; ?>


    <?php if ( $completed ) : ?>

        <p>
            <a
                class="button button-primary"
                href="<?php
                    echo esc_url(
                        admin_url(
                            'admin.php?page=jfa-admin'
                        )
                    );
                ?>"
            >
                <?php
                esc_html_e(
                    'Open Family Archive administration',
                    'family-archive'
                );
                ?>
            </a>

            &nbsp;

            <a
                class="button"
                href="<?php
                    echo esc_url(
                        admin_url(
                            'admin.php?page=jfa-settings'
                        )
                    );
                ?>"
            >
                <?php
                esc_html_e(
                    'Archive settings',
                    'family-archive'
                );
                ?>
            </a>

            &nbsp;

            <a
                class="button"
                href="<?php
                    echo esc_url(
                        jfa_get_route_url(
                            'archive'
                        )
                    );
                ?>"
                target="_blank"
                rel="noopener"
            >
                <?php
                esc_html_e(
                    'View archive',
                    'family-archive'
                );
                ?>
            </a>
        </p>

    <?php else : ?>

        <p>
            <a href="<?php
                echo esc_url(
                    jfa_onboarding_admin_url(
                        'genealogy'
                    )
                );
            ?>">
                <?php
                esc_html_e(
                    'Back to genealogy',
                    'family-archive'
                );
                ?>
            </a>
        </p>

    <?php endif; ?>

    <?php
}


/**
 * Rendera onboarding.
 */
function jfa_onboarding_admin_page() {

    if (
        ! current_user_can(
            'jfa_manage_settings'
        )
    ) {
        return;
    }


    /*
     * En befintlig eller redan färdig installation får inte
     * återanvända first-install-guiden som settings-sida.
     *
     * Sista bekräftelsesidan är undantaget så att redirecten
     * efter Finish setup kan visa sitt resultat.
     */
    $requested_step =
        isset(
            $_GET[
                'step'
            ]
        )
            ? wp_unslash(
                $_GET[
                    'step'
                ]
            )
            : '';


    $step =
        jfa_onboarding_step(
            $requested_step
        );


    $show_completed_page =
        $step === 'done'
        && isset(
            $_GET[
                'completed'
            ]
        )
        && sanitize_key(
            wp_unslash(
                $_GET[
                    'completed'
                ]
            )
        ) === '1';


    if (
        ! jfa_onboarding_is_pending()
        && ! $show_completed_page
    ) {

        ?>
        <div class="wrap">

            <h1>
                <?php
                esc_html_e(
                    'Set up Family Archive',
                    'family-archive'
                );
                ?>
            </h1>

            <div class="notice notice-info inline">
                <p>
                    <?php
                    esc_html_e(
                        'First-time setup is already complete for this installation.',
                        'family-archive'
                    );
                    ?>
                </p>
            </div>

            <p>
                <a
                    class="button button-primary"
                    href="<?php
                        echo esc_url(
                            admin_url(
                                'admin.php?page=jfa-settings'
                            )
                        );
                    ?>"
                >
                    <?php
                    esc_html_e(
                        'Open Archive settings',
                        'family-archive'
                    );
                    ?>
                </a>
            </p>

        </div>
        <?php

        return;
    }


    ?>

    <div class="wrap jfa-onboarding">

        <h1>
            <?php
            esc_html_e(
                'Set up Family Archive',
                'family-archive'
            );
            ?>
        </h1>


        <?php
        jfa_onboarding_render_steps(
            $step
        );
        ?>


        <hr>


        <?php

        switch ( $step ) {

            case 'genealogy':

                jfa_onboarding_render_genealogy_step();

                break;


            case 'done':

                jfa_onboarding_render_done_step();

                break;


            case 'archive':
            default:

                jfa_onboarding_render_archive_step();

                break;
        }

        ?>

    </div>

    <?php
}
