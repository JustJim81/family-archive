<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


/**
 * =========================================================
 * FAMILY ARCHIVE ADMIN NAVIGATION
 * =========================================================
 *
 * JFA grupperar administrationsfunktionerna efter
 * arbetsområde i stället för att exponera varje teknisk
 * sida som ett eget menyalternativ.
 */


/**
 * Registrera JFA:s primära gruppsidor.
 */
function jfa_register_admin_navigation() {

    add_submenu_page(
        'jfa-admin',
        __(
            'Overview',
            'family-archive'
        ),
        __(
            'Overview',
            'family-archive'
        ),
        'jfa_access_admin',
        'jfa-admin',
        'jfa_admin_page'
    );


    add_submenu_page(
        'jfa-admin',
        __(
            'Material',
            'family-archive'
        ),
        __(
            'Material',
            'family-archive'
        ),
        'jfa_access_admin',
        'jfa-material',
        'jfa_material_admin_page'
    );


    add_submenu_page(
        'jfa-admin',
        __(
            'People & Genealogy',
            'family-archive'
        ),
        __(
            'People & Genealogy',
            'family-archive'
        ),
        'jfa_access_admin',
        'jfa-genealogy',
        'jfa_genealogy_admin_page'
    );


    add_submenu_page(
        'jfa-admin',
        __(
            'Contributions & Review',
            'family-archive'
        ),
        __(
            'Contributions & Review',
            'family-archive'
        ),
        'jfa_access_admin',
        'jfa-workflow',
        'jfa_workflow_admin_page'
    );


    add_submenu_page(
        'jfa-admin',
        __(
            'System Status',
            'family-archive'
        ),
        __(
            'System Status',
            'family-archive'
        ),
        'jfa_access_admin',
        'jfa-system-status',
        'jfa_system_status_admin_page'
    );
}

add_action(
    'admin_menu',
    'jfa_register_admin_navigation',
    15
);


/**
 * Dölj äldre direkta CPT-menyer.
 *
 * Specialiserade JFA-adminsidor registreras själva som
 * dolda WordPress-sidor och nås via JFA:s gruppsidor.
 */
function jfa_simplify_admin_menu() {

    /*
     * JFA:s publika post types.
     */
    remove_menu_page(
        'edit.php?post_type=jfa_person'
    );

    remove_menu_page(
        'edit.php?post_type=jfa_photo'
    );

    remove_menu_page(
        'edit.php?post_type=jfa_album'
    );

    remove_menu_page(
        'edit.php?post_type=jfa_archive'
    );



}

add_action(
    'admin_menu',
    'jfa_simplify_admin_menu',
    999
);


/**
 * Rendera ett navigationskort.
 */
function jfa_admin_navigation_card(
    $title,
    $description,
    $url,
    $capability = ''
) {

    if (
        $capability !== ''
        && ! current_user_can(
            $capability
        )
    ) {
        return;
    }

    ?>
    <div class="jfa-admin-card">
        <h2>
            <?php echo esc_html( $title ); ?>
        </h2>

        <p>
            <?php echo esc_html( $description ); ?>
        </p>

        <p>
            <a
                class="button button-secondary"
                href="<?php echo esc_url( $url ); ?>"
            >
                <?php
                echo esc_html__(
                    'Open',
                    'family-archive'
                );
                ?>
            </a>
        </p>
    </div>
    <?php
}


/**
 * Gemensam layout för gruppsidor.
 */
function jfa_admin_navigation_start(
    $title,
    $description = ''
) {

    ?>
    <div class="wrap jfa-admin-hub">

        <h1>
            <?php echo esc_html( $title ); ?>
        </h1>

        <?php if ( $description !== '' ) : ?>
            <p class="description">
                <?php echo esc_html( $description ); ?>
            </p>
        <?php endif; ?>

        <div class="jfa-admin-card-grid">
    <?php
}


function jfa_admin_navigation_end() {

    ?>
        </div>
    </div>

    <style>
        .jfa-admin-card-grid {
            display: grid;
            grid-template-columns:
                repeat(
                    auto-fit,
                    minmax(240px, 1fr)
                );
            gap: 16px;
            max-width: 1000px;
            margin-top: 24px;
        }

        .jfa-admin-card {
            box-sizing: border-box;
            padding: 18px 20px;
            background: #fff;
            border: 1px solid #dcdcde;
            border-radius: 4px;
        }

        .jfa-admin-card h2 {
            margin-top: 0;
        }
    </style>
    <?php
}


/**
 * Material.
 */
function jfa_material_admin_page() {

    if (
        ! current_user_can(
            'jfa_access_admin'
        )
    ) {
        return;
    }


    jfa_admin_navigation_start(
        __(
            'Material',
            'family-archive'
        ),
        __(
            'Manage the photos, albums, and documents in the family archive.',
            'family-archive'
        )
    );


    jfa_admin_navigation_card(
        __(
            'Photos',
            'family-archive'
        ),
        __(
            'Manage individual photographs and their metadata.',
            'family-archive'
        ),
        admin_url(
            'admin.php?page=jfa-photo-manager'
        )
    );


    jfa_admin_navigation_card(
        __(
            'Photo albums',
            'family-archive'
        ),
        __(
            'Manage albums and the photographs they contain.',
            'family-archive'
        ),
        admin_url(
            'edit.php?post_type=jfa_album'
        )
    );


    jfa_admin_navigation_card(
        __(
            'Documents',
            'family-archive'
        ),
        __(
            'Manage documents and other archive material.',
            'family-archive'
        ),
        admin_url(
            'admin.php?page=jfa-document-manager'
        )
    );


    jfa_admin_navigation_end();
}


/**
 * Personer och släktforskning.
 */
function jfa_genealogy_admin_page() {

    if (
        ! current_user_can(
            'jfa_access_admin'
        )
    ) {
        return;
    }


    jfa_admin_navigation_start(
        __(
            'People & Genealogy',
            'family-archive'
        ),
        __(
            'Manage people, relationships, and genealogical data.',
            'family-archive'
        )
    );


    jfa_admin_navigation_card(
        __(
            'People',
            'family-archive'
        ),
        __(
            'Manage the people represented in the family archive.',
            'family-archive'
        ),
        admin_url(
            'edit.php?post_type=jfa_person'
        ),
        'jfa_manage_people'
    );


    jfa_admin_navigation_card(
        __(
            'Parent relationships',
            'family-archive'
        ),
        __(
            'Review and classify parent relationships.',
            'family-archive'
        ),
        admin_url(
            'admin.php?page=jfa-parent-relations'
        ),
        'jfa_manage_people'
    );


    jfa_admin_navigation_card(
        __(
            'Import GEDCOM',
            'family-archive'
        ),
        __(
            'Preview and import genealogical data from a GEDCOM file.',
            'family-archive'
        ),
        admin_url(
            'admin.php?page=jfa-gedcom-import'
        ),
        'jfa_manage_people'
    );


    jfa_admin_navigation_end();
}


/**
 * Bidrag och granskning.
 */
function jfa_workflow_admin_page() {

    if (
        ! current_user_can(
            'jfa_access_admin'
        )
    ) {
        return;
    }


    jfa_admin_navigation_start(
        __(
            'Contributions & Review',
            'family-archive'
        ),
        __(
            'Review material and suggestions submitted by family members.',
            'family-archive'
        )
    );


    jfa_admin_navigation_card(
        __(
            'Submitted material',
            'family-archive'
        ),
        __(
            'Review material submitted to the archive.',
            'family-archive'
        ),
        admin_url(
            'admin.php?page=jfa-contributions'
        ),
        'jfa_moderate'
    );


    jfa_admin_navigation_card(
        __(
            'Photo identification suggestions',
            'family-archive'
        ),
        __(
            'Review suggestions about people shown in photographs.',
            'family-archive'
        ),
        admin_url(
            'admin.php?page=jfa-identifications'
        ),
        'jfa_moderate'
    );


    jfa_admin_navigation_card(
        __(
            'Story submissions',
            'family-archive'
        ),
        __(
            'Review stories suggested by family members.',
            'family-archive'
        ),
        admin_url(
            'admin.php?page=jfa-stories'
        ),
        'jfa_moderate'
    );


    jfa_admin_navigation_card(
        __(
            'Review requests',
            'family-archive'
        ),
        __(
            'Review archive items awaiting editorial review.',
            'family-archive'
        ),
        admin_url(
            'admin.php?page=jfa-review'
        ),
        'jfa_moderate'
    );


    jfa_admin_navigation_card(
        __(
            'Family accounts',
            'family-archive'
        ),
        __(
            'Manage accounts and access for family members.',
            'family-archive'
        ),
        admin_url(
            'admin.php?page=jfa-users'
        ),
        'jfa_manage_users'
    );


    jfa_admin_navigation_end();
}
