<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


/*
 * =========================================================
 * INLOGGNING
 * =========================================================
 */

$login_error = '';

if (
    ! is_user_logged_in()
    && isset( $_POST['jfa_login_submit'] )
) {

    if (
        ! isset( $_POST['jfa_login_nonce'] )
        || ! wp_verify_nonce(
            sanitize_text_field(
                wp_unslash(
                    $_POST['jfa_login_nonce']
                )
            ),
            'jfa_login'
        )
    ) {

        $login_error =
            __(
                'The login request could not be verified. Please try again.',
                'family-archive'
            );

    } else {

        $username = isset(
            $_POST['jfa_login_username']
        )
            ? sanitize_text_field(
                wp_unslash(
                    $_POST['jfa_login_username']
                )
            )
            : '';

        $password = isset(
            $_POST['jfa_login_password']
        )
            ? (string) wp_unslash(
                $_POST['jfa_login_password']
            )
            : '';

        $remember = ! empty(
            $_POST['jfa_login_remember']
        );

        if (
            $username === ''
            || $password === ''
        ) {

            $login_error =
                __(
                    'Enter your username or email address and password.',
                    'family-archive'
                );

        } else {

            $credentials = array(
                'user_login'    => $username,
                'user_password' => $password,
                'remember'      => $remember,
            );

            $user = wp_signon(
                $credentials,
                is_ssl()
            );

            if ( is_wp_error( $user ) ) {

                $login_error =
                    __(
                        'Incorrect username/email address or password.',
                        'family-archive'
                    );

            } else {

                wp_safe_redirect(
                    jfa_family_archive_entry_url()
                );

                exit;
            }
        }
    }
}


/*
 * =========================================================
 * VISUELLA ARKIVGLIMTAR
 * =========================================================
 *
 * Bara inloggade användare med JFA-behörighet får se detta.
 * Vi använder publicerade JFA-poster som faktiskt har en
 * utvald bild. Finns inga sådana bilder visas en grafisk
 * reservyta i stället.
 */

$home_highlights = array();

if (
    is_user_logged_in()
    && jfa_user_can_view_private_archive()
    && function_exists( 'jfa_private_post_types' )
) {

    $private_post_types = jfa_private_post_types();

    if ( ! empty( $private_post_types ) ) {

        $candidate_ids = get_posts(
            array(
                'post_type'              => $private_post_types,
                'post_status'            => 'publish',
                'posts_per_page'         => 36,
                'orderby'                => 'date',
                'order'                  => 'DESC',
                'fields'                 => 'ids',
                'no_found_rows'          => true,
                'update_post_meta_cache' => false,
                'update_post_term_cache' => false,
            )
        );

        foreach ( $candidate_ids as $candidate_id ) {

            $thumbnail_id = get_post_thumbnail_id(
                $candidate_id
            );

            if (
                ! $thumbnail_id
                || ! function_exists( 'jfa_private_media_url' )
            ) {
                continue;
            }

            /*
             * JFA:s media är privat och får inte hämtas via
             * WordPress vanliga publika attachment-URL.
             * Använd samma behörighetskontrollerade route som
             * fotoöversikten och övriga JFA-vyer.
             */
            $hero_image_url = jfa_private_media_url(
                $thumbnail_id,
                false,
                'large'
            );

            $card_image_url = jfa_private_media_url(
                $thumbnail_id,
                false,
                'medium'
            );

            if ( ! $hero_image_url || ! $card_image_url ) {
                continue;
            }

            $home_highlights[] = array(
                'id'             => $candidate_id,
                'title'          => get_the_title( $candidate_id ),
                'url'            => get_permalink( $candidate_id ),
                'hero_image_url' => $hero_image_url,
                'card_image_url' => $card_image_url,
            );

            if ( count( $home_highlights ) >= 4 ) {
                break;
            }
        }
    }
}


/*
 * =========================================================
 * EGET JFA-SKAL
 * =========================================================
 */

?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php wp_head(); ?>
    <?php

    $family_archive_css_path =
        dirname( __DIR__ )
        . '/assets/css/family-archive.css';

    $family_archive_css_version =
        file_exists( $family_archive_css_path )
            ? (string) filemtime(
                $family_archive_css_path
            )
            : '1.0.0';

    ?>

    <link
        rel="stylesheet"
        href="<?php
            echo esc_url(
                add_query_arg(
                    'ver',
                    $family_archive_css_version,
                    plugins_url(
                        '../assets/css/family-archive.css',
                        __FILE__
                    )
                )
            );
        ?>"
    >
</head>
<body <?php body_class(); ?>>

<?php wp_body_open(); ?>

<?php

/*
 * =========================================================
 * UTLOGGAD
 * =========================================================
 */

if ( ! is_user_logged_in() ) :

?>

<main class="jfa-home-login-shell">

    <section class="jfa-home-login-intro">

        <a
            class="jfa-home-public-brand"
            href="<?php echo esc_url( jfa_family_archive_entry_url() ); ?>"
            aria-label="<?php
                echo esc_attr(
                    sprintf(
                        /* translators: %s: archive name. */
                        __(
                            '%s – family archive home',
                            'family-archive'
                        ),
                        jfa_get_archive_name()
                    )
                );
            ?>"
        >
            <svg
                class="jfa-home-public-mark"
                viewBox="0 0 92 106"
                aria-hidden="true"
                focusable="false"
            >
                <path
                    d="M46 7 C19 23 19 40 45 53 C71 66 72 83 46 99"
                    class="jfa-brand-helix-pink"
                />
                <path
                    d="M46 7 C73 23 73 40 47 53 C21 66 20 83 46 99"
                    class="jfa-brand-helix-teal"
                />
                <path d="M32 28 L60 28" class="jfa-brand-helix-rung" />
                <path d="M28 43 L64 43" class="jfa-brand-helix-rung" />
                <path d="M28 64 L64 64" class="jfa-brand-helix-rung" />
                <path d="M32 79 L60 79" class="jfa-brand-helix-rung" />
            </svg>

            <span>
                <?php
                    echo esc_html(
                        jfa_get_archive_name()
                    );
                ?>
            </span>
        </a>

        <div class="jfa-home-login-copy">
            <p class="jfa-home-kicker">
                <?php esc_html_e( 'Private family archive', 'family-archive' ); ?>
            </p>

            <h1>
                <?php esc_html_e( 'Family history,', 'family-archive' ); ?><br>
                <em>
                    <?php esc_html_e( 'kept together in one place.', 'family-archive' ); ?>
                </em>
            </h1>

            <p class="jfa-home-login-lead">
                <?php
                esc_html_e(
                    'Photos, documents, stories, and family relationships from several generations — preserved for the family.',
                    'family-archive'
                );
                ?>
            </p>
        </div>

        <div class="jfa-home-login-art" aria-hidden="true">
            <svg
                class="jfa-home-login-art-mark"
                viewBox="0 0 92 106"
                focusable="false"
            >
                <path
                    d="M46 7 C19 23 19 40 45 53 C71 66 72 83 46 99"
                    class="jfa-brand-helix-pink"
                />
                <path
                    d="M46 7 C73 23 73 40 47 53 C21 66 20 83 46 99"
                    class="jfa-brand-helix-teal"
                />
                <path d="M32 28 L60 28" class="jfa-brand-helix-rung" />
                <path d="M28 43 L64 43" class="jfa-brand-helix-rung" />
                <path d="M28 64 L64 64" class="jfa-brand-helix-rung" />
                <path d="M32 79 L60 79" class="jfa-brand-helix-rung" />
            </svg>

            <span class="jfa-home-spark jfa-home-spark-1"></span>
            <span class="jfa-home-spark jfa-home-spark-2"></span>
            <span class="jfa-home-spark jfa-home-spark-3"></span>
        </div>

    </section>

    <section class="jfa-home-login-panel" aria-labelledby="jfa-login-title">

        <div class="jfa-home-login-panel-heading">
            <p class="jfa-home-kicker">
                <?php esc_html_e( 'Welcome', 'family-archive' ); ?>
            </p>
            <h2 id="jfa-login-title">
                <?php esc_html_e( 'Log in', 'family-archive' ); ?>
            </h2>
            <p>
                <?php
                esc_html_e(
                    'The archive is private and only available to users with an account.',
                    'family-archive'
                );
                ?>
            </p>
        </div>

        <?php if ( $login_error !== '' ) : ?>

            <div
                class="jfa-login-error"
                role="alert"
            >
                <?php echo esc_html( $login_error ); ?>
            </div>

        <?php endif; ?>

        <form
            method="post"
            action="<?php echo esc_url( jfa_family_archive_entry_url() ); ?>"
            class="jfa-login-form jfa-home-login-form"
        >

            <?php
            wp_nonce_field(
                'jfa_login',
                'jfa_login_nonce'
            );
            ?>

            <div class="jfa-home-form-field">
                <label for="jfa_login_username">
                    <?php
                    esc_html_e(
                        'Username or email address',
                        'family-archive'
                    );
                    ?>
                </label>
                <input
                    type="text"
                    id="jfa_login_username"
                    name="jfa_login_username"
                    autocomplete="username"
                    required
                >
            </div>

            <div class="jfa-home-form-field">
                <label for="jfa_login_password">
                    <?php esc_html_e( 'Password', 'family-archive' ); ?>
                </label>
                <input
                    type="password"
                    id="jfa_login_password"
                    name="jfa_login_password"
                    autocomplete="current-password"
                    required
                >
            </div>

            <label class="jfa-home-remember">
                <input
                    type="checkbox"
                    name="jfa_login_remember"
                    value="1"
                >
                <span>
                    <?php esc_html_e( 'Keep me logged in', 'family-archive' ); ?>
                </span>
            </label>

            <button
                type="submit"
                name="jfa_login_submit"
                value="1"
                class="button jfa-home-login-button"
            >
                <?php esc_html_e( 'Log in', 'family-archive' ); ?>
                <span aria-hidden="true">→</span>
            </button>

        </form>

        <p class="jfa-home-login-note">
            <?php
            esc_html_e(
                'The family archive is private and its contents require you to log in.',
                'family-archive'
            );
            ?>
        </p>

    </section>

</main>

<?php

/*
 * =========================================================
 * INLOGGAD MEN UTAN AKTIV JFA-BEHÖRIGHET
 * =========================================================
 */

elseif ( ! jfa_user_can_view_private_archive() ) :

?>

<main class="jfa-wrap jfa-family-archive jfa-home-access-denied">

    <a
        class="jfa-home-public-brand"
        href="<?php echo esc_url( jfa_family_archive_entry_url() ); ?>"
    >
        <svg
            class="jfa-home-public-mark"
            viewBox="0 0 92 106"
            aria-hidden="true"
            focusable="false"
        >
            <path
                d="M46 7 C19 23 19 40 45 53 C71 66 72 83 46 99"
                class="jfa-brand-helix-pink"
            />
            <path
                d="M46 7 C73 23 73 40 47 53 C21 66 20 83 46 99"
                class="jfa-brand-helix-teal"
            />
            <path d="M32 28 L60 28" class="jfa-brand-helix-rung" />
            <path d="M28 43 L64 43" class="jfa-brand-helix-rung" />
            <path d="M28 64 L64 64" class="jfa-brand-helix-rung" />
            <path d="M32 79 L60 79" class="jfa-brand-helix-rung" />
        </svg>

        <span>
            <?php
                echo esc_html(
                    jfa_get_archive_name()
                );
            ?>
        </span>
    </a>

    <section class="jfa-home-message-card">
        <p class="jfa-home-kicker">
            <?php esc_html_e( 'Family archive', 'family-archive' ); ?>
        </p>
        <h1>
            <?php esc_html_e( 'Access unavailable', 'family-archive' ); ?>
        </h1>
        <p>
            <?php
            esc_html_e(
                'Your account is signed in but does not have access to the family archive. Contact the administrator if the account should be activated.',
                'family-archive'
            );
            ?>
        </p>
        <a
            class="jfa-home-text-action"
            href="<?php
                echo esc_url(
                    wp_logout_url(
                        jfa_family_archive_entry_url()
                    )
                );
            ?>"
        >
            <?php esc_html_e( 'Log out →', 'family-archive' ); ?>
        </a>
    </section>

</main>

<?php

/*
 * =========================================================
 * INLOGGAD MED AKTIV JFA-BEHÖRIGHET
 * =========================================================
 */

else :

    $current_user = wp_get_current_user();

    $welcome_name = $current_user->first_name !== ''
        ? $current_user->first_name
        : $current_user->display_name;

?>

<main class="jfa-wrap jfa-family-archive jfa-home-dashboard">

    <?php if (
        isset(
            $_GET['jfa_review_requested']
        )
        && sanitize_text_field(
            wp_unslash(
                $_GET['jfa_review_requested']
            )
        ) === '1'
    ) : ?>

        <div
            class="jfa-home-status jfa-home-status-success"
            role="status"
        >
            <div class="jfa-home-status-content">

                <strong>
                    <?php
                    esc_html_e(
                        'The review request has been submitted.',
                        'family-archive'
                    );
                    ?>
                </strong>

                <p>
                    <?php
                    esc_html_e(
                        'The material is temporarily hidden while an administrator reviews it.',
                        'family-archive'
                    );
                    ?>
                </p>

            </div>
        </div>

    <?php endif; ?>


    <section class="jfa-home-hero">

        <div class="jfa-home-hero-copy">
            <p class="jfa-home-kicker">
                <?php
                printf(
                    /* translators: %s: family member display name. */
                    esc_html__(
                        'Welcome back, %s',
                        'family-archive'
                    ),
                    esc_html(
                        $welcome_name
                    )
                );
                ?>
            </p>

            <h1>
                <?php esc_html_e( 'Family history.', 'family-archive' ); ?><br>
                <em>
                    <?php esc_html_e( 'Alive and close.', 'family-archive' ); ?>
                </em>
            </h1>

            <p class="jfa-home-hero-lead">
                <?php
                esc_html_e(
                    'Explore people, photos, documents, and family relationships — and discover stories that might otherwise be lost over time.',
                    'family-archive'
                );
                ?>
            </p>

            <div class="jfa-home-hero-actions">
                <a
                    class="jfa-home-primary-action"
                    href="<?php echo esc_url( jfa_get_route_url( 'people' ) ); ?>"
                >
                    <?php esc_html_e( 'Explore people', 'family-archive' ); ?>
                    <span aria-hidden="true">→</span>
                </a>

                <a
                    class="jfa-home-secondary-action"
                    href="<?php echo esc_url( jfa_get_route_url( 'photos' ) ); ?>"
                >
                    <?php esc_html_e( 'Browse photos', 'family-archive' ); ?>
                </a>
            </div>
        </div>

        <div class="jfa-home-hero-visual">

            <?php if ( ! empty( $home_highlights ) ) : ?>

                <div class="jfa-home-collage">

                    <?php foreach ( array_slice( $home_highlights, 0, 3 ) as $index => $highlight ) : ?>

                        <a
                            class="jfa-home-collage-item jfa-home-collage-item-<?php echo esc_attr( (string) ( $index + 1 ) ); ?>"
                            href="<?php echo esc_url( $highlight['url'] ); ?>"
                            aria-label="<?php
                                echo esc_attr(
                                    $highlight['title'] !== ''
                                        ? $highlight['title']
                                        : __(
                                            'Open item in the family archive',
                                            'family-archive'
                                        )
                                );
                            ?>"
                        >
                            <img
                                src="<?php echo esc_url( $highlight['hero_image_url'] ); ?>"
                                alt=""
                                loading="eager"
                            >
                        </a>

                    <?php endforeach; ?>

                </div>

            <?php else : ?>

                <div class="jfa-home-hero-graphic" aria-hidden="true">
                    <svg
                        viewBox="0 0 92 106"
                        focusable="false"
                    >
                        <path
                            d="M46 7 C19 23 19 40 45 53 C71 66 72 83 46 99"
                            class="jfa-brand-helix-pink"
                        />
                        <path
                            d="M46 7 C73 23 73 40 47 53 C21 66 20 83 46 99"
                            class="jfa-brand-helix-teal"
                        />
                        <path d="M32 28 L60 28" class="jfa-brand-helix-rung" />
                        <path d="M28 43 L64 43" class="jfa-brand-helix-rung" />
                        <path d="M28 64 L64 64" class="jfa-brand-helix-rung" />
                        <path d="M32 79 L60 79" class="jfa-brand-helix-rung" />
                    </svg>
                </div>

            <?php endif; ?>

        </div>

    </section>


    <section class="jfa-home-section" aria-labelledby="jfa-home-explore-title">

        <div class="jfa-home-section-heading">
            <p class="jfa-home-kicker">
                <?php esc_html_e( 'Explore the archive', 'family-archive' ); ?>
            </p>
            <h2 id="jfa-home-explore-title">
                <?php esc_html_e( 'What would you like to find?', 'family-archive' ); ?>
            </h2>
        </div>

        <div class="jfa-family-archive-grid jfa-home-explore-grid">

            <a
                href="<?php echo esc_url( jfa_get_route_url( 'people' ) ); ?>"
                class="jfa-family-archive-card"
            >
                <span class="dashicons dashicons-groups" aria-hidden="true"></span>
                <h3><?php esc_html_e( 'People', 'family-archive' ); ?></h3>
                <p>
                    <?php
                    esc_html_e(
                        'Relatives, families, biographies, and relationships.',
                        'family-archive'
                    );
                    ?>
                </p>
                <span class="jfa-home-card-arrow" aria-hidden="true">→</span>
            </a>

            <a
                href="<?php echo esc_url( jfa_get_route_url( 'photos' ) ); ?>"
                class="jfa-family-archive-card"
            >
                <span class="dashicons dashicons-format-image" aria-hidden="true"></span>
                <h3><?php esc_html_e( 'Photos', 'family-archive' ); ?></h3>
                <p>
                    <?php
                    esc_html_e(
                        'Browse photos and identified people.',
                        'family-archive'
                    );
                    ?>
                </p>
                <span class="jfa-home-card-arrow" aria-hidden="true">→</span>
            </a>

            <a
                href="<?php echo esc_url( jfa_get_route_url( 'albums' ) ); ?>"
                class="jfa-family-archive-card"
            >
                <span class="dashicons dashicons-images-alt2" aria-hidden="true"></span>
                <h3><?php esc_html_e( 'Photo albums', 'family-archive' ); ?></h3>
                <p>
                    <?php
                    esc_html_e(
                        'Albums, photo series, and memories kept together.',
                        'family-archive'
                    );
                    ?>
                </p>
                <span class="jfa-home-card-arrow" aria-hidden="true">→</span>
            </a>

            <a
                href="<?php echo esc_url( jfa_get_route_url( 'documents' ) ); ?>"
                class="jfa-family-archive-card"
            >
                <span class="dashicons dashicons-archive" aria-hidden="true"></span>
                <h3><?php esc_html_e( 'Archive', 'family-archive' ); ?></h3>
                <p>
                    <?php
                    esc_html_e(
                        'Records, wills, letters, and other documents.',
                        'family-archive'
                    );
                    ?>
                </p>
                <span class="jfa-home-card-arrow" aria-hidden="true">→</span>
            </a>

            <a
                href="<?php echo esc_url( jfa_get_route_url( 'tree' ) ); ?>"
                class="jfa-family-archive-card"
            >
                <span class="dashicons dashicons-networking" aria-hidden="true"></span>
                <h3><?php esc_html_e( 'Family tree', 'family-archive' ); ?></h3>
                <p>
                    <?php
                    esc_html_e(
                        'Follow relationships and generations through the family.',
                        'family-archive'
                    );
                    ?>
                </p>
                <span class="jfa-home-card-arrow" aria-hidden="true">→</span>
            </a>

        </div>

    </section>


    <?php if ( ! empty( $home_highlights ) ) : ?>

        <section class="jfa-home-section jfa-home-archive-glimpse" aria-labelledby="jfa-home-glimpse-title">

            <div class="jfa-home-section-heading jfa-home-section-heading-row">
                <div>
                    <p class="jfa-home-kicker">
                        <?php esc_html_e( 'From the family archive', 'family-archive' ); ?>
                    </p>
                    <h2 id="jfa-home-glimpse-title">
                        <?php esc_html_e( 'A few glimpses', 'family-archive' ); ?>
                    </h2>
                </div>

                <a
                    class="jfa-home-text-action"
                    href="<?php echo esc_url( jfa_get_route_url( 'photos' ) ); ?>"
                >
                    <?php esc_html_e( 'View all photos →', 'family-archive' ); ?>
                </a>
            </div>

            <div class="jfa-home-glimpse-grid">

                <?php foreach ( $home_highlights as $highlight ) : ?>

                    <a
                        class="jfa-home-glimpse-card"
                        href="<?php echo esc_url( $highlight['url'] ); ?>"
                    >
                        <img
                            src="<?php echo esc_url( $highlight['card_image_url'] ); ?>"
                            alt=""
                            loading="lazy"
                        >
                        <span>
                            <?php
                            echo esc_html(
                                $highlight['title'] !== ''
                                    ? $highlight['title']
                                    : __(
                                        'From the family archive',
                                        'family-archive'
                                    )
                            );
                            ?>
                        </span>
                    </a>

                <?php endforeach; ?>

            </div>

        </section>

    <?php endif; ?>


    <?php if ( jfa_current_user_can_contribute() ) : ?>

        <section class="jfa-home-contribute">

            <div>
                <p class="jfa-home-kicker">
                    <?php esc_html_e( 'Do you have something to add?', 'family-archive' ); ?>
                </p>
                <h2>
                    <?php esc_html_e( 'The family archive grows stronger together.', 'family-archive' ); ?>
                </h2>
                <p>
                    <?php
                    esc_html_e(
                        'If you have photos, documents, videos, or information that belongs here, you can submit it for review.',
                        'family-archive'
                    );
                    ?>
                </p>
            </div>

            <a
                class="jfa-home-primary-action"
                href="<?php echo esc_url( jfa_get_route_url( 'contribute' ) ); ?>"
            >
                <?php esc_html_e( 'Contribute material', 'family-archive' ); ?>
                <span aria-hidden="true">→</span>
            </a>

        </section>

    <?php endif; ?>

</main>

<?php endif; ?>

<?php wp_footer(); ?>

</body>
</html>
