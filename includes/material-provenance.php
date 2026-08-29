<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


/**
 * =========================================================
 * MATERIAL PROVENANCE
 * =========================================================
 *
 * Gemensam frivillig metadata för JFA:s materialtyper.
 *
 * Befintliga source-fält behålls på sina historiska
 * metanycklar. De nya fälten använder gemensamma nycklar
 * eftersom betydelsen är densamma för foto, album och
 * arkivobjekt.
 */


/**
 * Hämta befintlig source-metanyckel för en materialtyp.
 */
function jfa_material_provenance_source_meta_key(
    $post_type
) {

    $keys =
        array(
            'jfa_photo' =>
                '_jfa_photo_source',

            'jfa_album' =>
                '_jfa_album_source',

            'jfa_archive' =>
                '_jfa_archive_source',
        );

    return isset(
        $keys[
            $post_type
        ]
    )
        ? $keys[
            $post_type
        ]
        : '';
}


/**
 * Kontrollera att posten är en materialtyp som stöds.
 */
function jfa_material_provenance_supported(
    $post_id
) {

    $post_id =
        absint(
            $post_id
        );

    if ( ! $post_id ) {
        return false;
    }

    return
        jfa_material_provenance_source_meta_key(
            get_post_type(
                $post_id
            )
        ) !== '';
}


/**
 * Gemensamma metanycklar för de nya N10-fälten.
 */
function jfa_material_provenance_meta_keys() {

    return array(
        'original_url' =>
            '_jfa_material_original_url',

        'creator' =>
            '_jfa_material_creator',

        'institution' =>
            '_jfa_material_institution',

        'rights' =>
            '_jfa_material_rights',

        'digitized_by' =>
            '_jfa_material_digitized_by',
    );
}


/**
 * Hämta samlad proveniensmetadata.
 */
function jfa_get_material_provenance(
    $post_id
) {

    $post_id =
        absint(
            $post_id
        );

    $empty =
        array(
            'source' =>
                '',

            'original_url' =>
                '',

            'creator' =>
                '',

            'institution' =>
                '',

            'rights' =>
                '',

            'digitized_by' =>
                '',
        );


    if (
        ! jfa_material_provenance_supported(
            $post_id
        )
    ) {
        return $empty;
    }


    $source_key =
        jfa_material_provenance_source_meta_key(
            get_post_type(
                $post_id
            )
        );


    $result =
        $empty;


    $result[
        'source'
    ] =
        trim(
            (string)
            get_post_meta(
                $post_id,
                $source_key,
                true
            )
        );


    foreach (
        jfa_material_provenance_meta_keys()
        as $field => $meta_key
    ) {

        $result[
            $field
        ] =
            trim(
                (string)
                get_post_meta(
                    $post_id,
                    $meta_key,
                    true
                )
            );
    }


    return $result;
}


/**
 * Spara proveniensmetadata.
 *
 * Endast nycklar som uttryckligen skickas in ändras.
 * Samtliga fält är frivilliga.
 *
 * Tomma fält raderas ur postmeta.
 *
 * @return true|WP_Error
 */
function jfa_update_material_provenance(
    $post_id,
    $data
) {

    $post_id =
        absint(
            $post_id
        );


    if (
        ! jfa_material_provenance_supported(
            $post_id
        )
    ) {

        return new WP_Error(
            'jfa_invalid_material_provenance_target',
            __(
                'The material could not be found.',
                'family-archive'
            )
        );
    }


    if ( ! is_array( $data ) ) {

        return new WP_Error(
            'jfa_invalid_material_provenance',
            __(
                'The provenance information is invalid.',
                'family-archive'
            )
        );
    }


    $meta_keys =
        jfa_material_provenance_meta_keys();


    $meta_keys[
        'source'
    ] =
        jfa_material_provenance_source_meta_key(
            get_post_type(
                $post_id
            )
        );


    foreach (
        $meta_keys
        as $field => $meta_key
    ) {

        if (
            ! array_key_exists(
                $field,
                $data
            )
        ) {
            continue;
        }


        $raw_value =
            trim(
                (string)
                $data[
                    $field
                ]
            );


        if (
            $field ===
            'original_url'
        ) {

            $value =
                $raw_value !== ''
                    ? esc_url_raw(
                        $raw_value,
                        array(
                            'http',
                            'https',
                        )
                    )
                    : '';

        } else {

            $value =
                sanitize_text_field(
                    $raw_value
                );
        }


        if ( $value === '' ) {

            delete_post_meta(
                $post_id,
                $meta_key
            );

            continue;
        }


        update_post_meta(
            $post_id,
            $meta_key,
            $value
        );
    }


    return true;
}


/**
 * Läs proveniensfält från ett vanligt adminformulär.
 */
function jfa_material_provenance_request_data(
    $prefix
) {

    $prefix =
        sanitize_key(
            $prefix
        );


    $result =
        array();


    foreach (
        array(
            'original_url',
            'creator',
            'institution',
            'rights',
            'digitized_by',
        )
        as $field
    ) {

        $post_key =
            $prefix
            . '_'
            . $field;


        if (
            ! isset(
                $_POST[
                    $post_key
                ]
            )
        ) {
            continue;
        }


        $result[
            $field
        ] =
            wp_unslash(
                $_POST[
                    $post_key
                ]
            );
    }


    return $result;
}


/**
 * Anpassad etikett för upphovsperson beroende på materialtyp.
 */
function jfa_material_provenance_creator_label(
    $post_type
) {

    if (
        $post_type ===
        'jfa_archive'
    ) {

        return __(
            'Creator / author',
            'family-archive'
        );
    }


    return __(
        'Photographer / creator',
        'family-archive'
    );
}


/**
 * Rendera de nya frivilliga N10-fälten i admin.
 *
 * Det befintliga Source / provenance-fältet renderas av
 * respektive materialeditor och lämnas orört.
 */
function jfa_render_material_provenance_admin_fields(
    $post_id,
    $prefix
) {

    $post_id =
        absint(
            $post_id
        );


    if (
        ! jfa_material_provenance_supported(
            $post_id
        )
    ) {
        return;
    }


    $values =
        jfa_get_material_provenance(
            $post_id
        );


    $post_type =
        get_post_type(
            $post_id
        );


    $fields =
        array(
            'original_url' =>
                array(
                    'label' =>
                        __(
                            'Original link',
                            'family-archive'
                        ),

                    'type' =>
                        'url',

                    'placeholder' =>
                        'https://',
                ),

            'creator' =>
                array(
                    'label' =>
                        jfa_material_provenance_creator_label(
                            $post_type
                        ),

                    'type' =>
                        'text',

                    'placeholder' =>
                        '',
                ),

            'institution' =>
                array(
                    'label' =>
                        __(
                            'Institution / archive',
                            'family-archive'
                        ),

                    'type' =>
                        'text',

                    'placeholder' =>
                        '',
                ),

            'rights' =>
                array(
                    'label' =>
                        __(
                            'Rights / license',
                            'family-archive'
                        ),

                    'type' =>
                        'text',

                    'placeholder' =>
                        __(
                            'Example: Public domain, CC BY 4.0, or family collection',
                            'family-archive'
                        ),
                ),

            'digitized_by' =>
                array(
                    'label' =>
                        __(
                            'Digitized by',
                            'family-archive'
                        ),

                    'type' =>
                        'text',

                    'placeholder' =>
                        __(
                            'Name or organisation',
                            'family-archive'
                        ),
                ),
        );


    ?>

    <hr>

    <p class="description">
        <?php
        esc_html_e(
            'All source and provenance information is optional. Leave fields blank when they are not relevant.',
            'family-archive'
        );
        ?>
    </p>


    <?php foreach (
        $fields
        as $field => $config
    ) : ?>

        <?php

        $field_id =
            $prefix
            . '_'
            . $field;

        ?>

        <p>

            <label
                for="<?php
                    echo esc_attr(
                        $field_id
                    );
                ?>"
            >
                <strong>
                    <?php
                    echo esc_html(
                        $config[
                            'label'
                        ]
                    );
                    ?>
                </strong>
            </label>

            <br>

            <input
                type="<?php
                    echo esc_attr(
                        $config[
                            'type'
                        ]
                    );
                ?>"
                id="<?php
                    echo esc_attr(
                        $field_id
                    );
                ?>"
                name="<?php
                    echo esc_attr(
                        $field_id
                    );
                ?>"
                value="<?php
                    echo esc_attr(
                        $values[
                            $field
                        ]
                    );
                ?>"
                class="widefat"
                <?php if (
                    $config[
                        'placeholder'
                    ] !== ''
                ) : ?>
                    placeholder="<?php
                        echo esc_attr(
                            $config[
                                'placeholder'
                            ]
                        );
                    ?>"
                <?php endif; ?>
            >

        </p>

    <?php endforeach; ?>

    <?php
}


/**
 * Rendera frivilliga N10-fält i ett ingest-formulär.
 *
 * Source / provenance renderas av respektive ingest-vy.
 * Den här funktionen renderar bara de fem kompletterande
 * gemensamma proveniensfälten.
 */
function jfa_render_material_provenance_ingest_fields(
    $context,
    $post_type
) {

    $context =
        sanitize_key(
            $context
        );


    if ( $context === '' ) {
        return;
    }


    $fields =
        array(
            'original_url' =>
                array(
                    'label' =>
                        __(
                            'Original link',
                            'family-archive'
                        ),

                    'type' =>
                        'url',

                    'placeholder' =>
                        'https://',

                    'wide' =>
                        true,
                ),

            'creator' =>
                array(
                    'label' =>
                        jfa_material_provenance_creator_label(
                            $post_type
                        ),

                    'type' =>
                        'text',

                    'placeholder' =>
                        '',

                    'wide' =>
                        false,
                ),

            'institution' =>
                array(
                    'label' =>
                        __(
                            'Institution / archive',
                            'family-archive'
                        ),

                    'type' =>
                        'text',

                    'placeholder' =>
                        '',

                    'wide' =>
                        false,
                ),

            'rights' =>
                array(
                    'label' =>
                        __(
                            'Rights / license',
                            'family-archive'
                        ),

                    'type' =>
                        'text',

                    'placeholder' =>
                        __(
                            'Example: Public domain, CC BY 4.0, or family collection',
                            'family-archive'
                        ),

                    'wide' =>
                        false,
                ),

            'digitized_by' =>
                array(
                    'label' =>
                        __(
                            'Digitized by',
                            'family-archive'
                        ),

                    'type' =>
                        'text',

                    'placeholder' =>
                        __(
                            'Name or organisation',
                            'family-archive'
                        ),

                    'wide' =>
                        false,
                ),
        );

    ?>

    <p class="description is-wide">
        <?php
        esc_html_e(
            'All source and provenance information is optional. Leave fields blank when they are not relevant.',
            'family-archive'
        );
        ?>
    </p>


    <?php foreach (
        $fields
        as $field => $config
    ) : ?>

        <?php
        $data_field =
            str_replace(
                '_',
                '-',
                $field
            );
        ?>

        <label
            class="<?php
                echo $config['wide']
                    ? 'is-wide'
                    : '';
            ?>"
        >

            <span>
                <?php
                echo esc_html(
                    $config[
                        'label'
                    ]
                );
                ?>
            </span>

            <input
                type="<?php
                    echo esc_attr(
                        $config[
                            'type'
                        ]
                    );
                ?>"
                data-jfa-<?php
                    echo esc_attr(
                        $context
                    );
                ?>-<?php
                    echo esc_attr(
                        $data_field
                    );
                ?>
                <?php if (
                    $config[
                        'placeholder'
                    ] !== ''
                ) : ?>
                    placeholder="<?php
                        echo esc_attr(
                            $config[
                                'placeholder'
                            ]
                        );
                    ?>"
                <?php endif; ?>
            >

        </label>

    <?php endforeach; ?>

    <?php
}


/**
 * Finns det någon proveniensinformation att visa?
 */
function jfa_material_provenance_has_values(
    $values
) {

    if ( ! is_array( $values ) ) {
        return false;
    }


    foreach (
        array(
            'source',
            'original_url',
            'creator',
            'institution',
            'rights',
            'digitized_by',
        )
        as $field
    ) {

        if (
            isset(
                $values[
                    $field
                ]
            )
            && trim(
                (string)
                $values[
                    $field
                ]
            ) !== ''
        ) {
            return true;
        }
    }


    return false;
}


/**
 * Rendera frivillig proveniensmetadata på frontend.
 *
 * Inget HTML-element skrivs ut om samtliga fält är tomma.
 *
 * @return bool True om något renderades.
 */
function jfa_render_material_provenance_frontend(
    $post_id
) {

    $post_id =
        absint(
            $post_id
        );


    if (
        ! jfa_material_provenance_supported(
            $post_id
        )
    ) {
        return false;
    }


    $values =
        jfa_get_material_provenance(
            $post_id
        );


    if (
        ! jfa_material_provenance_has_values(
            $values
        )
    ) {
        return false;
    }


    $post_type =
        get_post_type(
            $post_id
        );


    $items =
        array();


    if (
        $values[
            'source'
        ] !== ''
    ) {

        $items[] =
            array(
                'label' =>
                    __(
                        'Source',
                        'family-archive'
                    ),

                'value' =>
                    $values[
                        'source'
                    ],

                'url' =>
                    '',
            );
    }


    if (
        $values[
            'original_url'
        ] !== ''
    ) {

        $items[] =
            array(
                'label' =>
                    __(
                        'Original link',
                        'family-archive'
                    ),

                'value' =>
                    __(
                        'Open original',
                        'family-archive'
                    ),

                'url' =>
                    $values[
                        'original_url'
                    ],
            );
    }


    if (
        $values[
            'creator'
        ] !== ''
    ) {

        $items[] =
            array(
                'label' =>
                    jfa_material_provenance_creator_label(
                        $post_type
                    ),

                'value' =>
                    $values[
                        'creator'
                    ],

                'url' =>
                    '',
            );
    }


    if (
        $values[
            'institution'
        ] !== ''
    ) {

        $items[] =
            array(
                'label' =>
                    __(
                        'Institution / archive',
                        'family-archive'
                    ),

                'value' =>
                    $values[
                        'institution'
                    ],

                'url' =>
                    '',
            );
    }


    if (
        $values[
            'rights'
        ] !== ''
    ) {

        $items[] =
            array(
                'label' =>
                    __(
                        'Rights / license',
                        'family-archive'
                    ),

                'value' =>
                    $values[
                        'rights'
                    ],

                'url' =>
                    '',
            );
    }


    if (
        $values[
            'digitized_by'
        ] !== ''
    ) {

        $items[] =
            array(
                'label' =>
                    __(
                        'Digitized by',
                        'family-archive'
                    ),

                'value' =>
                    $values[
                        'digitized_by'
                    ],

                'url' =>
                    '',
            );
    }


    ?>

    <section
        class="
            jfa-card
            jfa-material-provenance-card
        "
    >

        <h2>
            <?php
            esc_html_e(
                'Source and provenance',
                'family-archive'
            );
            ?>
        </h2>


        <div class="jfa-material-provenance-list">

            <?php foreach (
                $items
                as $item
            ) : ?>

                <p class="jfa-material-provenance-item">

                    <strong>
                        <?php
                        echo esc_html(
                            $item[
                                'label'
                            ]
                        );
                        ?>:
                    </strong>

                    <?php if (
                        $item[
                            'url'
                        ] !== ''
                    ) : ?>

                        <a
                            href="<?php
                                echo esc_url(
                                    $item[
                                        'url'
                                    ]
                                );
                            ?>"
                            target="_blank"
                            rel="noopener noreferrer"
                        >
                            <?php
                            echo esc_html(
                                $item[
                                    'value'
                                ]
                            );
                            ?>
                        </a>

                    <?php else : ?>

                        <?php
                        echo esc_html(
                            $item[
                                'value'
                            ]
                        );
                        ?>

                    <?php endif; ?>

                </p>

            <?php endforeach; ?>

        </div>

    </section>

    <?php

    return true;
}
