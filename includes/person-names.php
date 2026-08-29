<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


/**
 * =========================================================
 * JFA NATIVE PERSON NAMES
 * =========================================================
 *
 * Namn är egna strukturerade objekt.
 *
 * Importerade namn och manuellt kuraterade namn hålls
 * åtskilda. En framtida import får därmed uppdatera sin
 * egen källpost utan att skriva över ett namn som
 * arkivförvaltaren har korrigerat i JFA.
 */


/**
 * Tabellnamn.
 */
function jfa_person_names_table_name() {

    global $wpdb;

    return $wpdb->prefix
        . 'jfa_person_names';
}


/**
 * Skapa/uppdatera namntabellen.
 */
function jfa_install_person_names_table() {

    global $wpdb;

    require_once ABSPATH
        . 'wp-admin/includes/upgrade.php';

    $table =
        jfa_person_names_table_name();

    $charset_collate =
        $wpdb->get_charset_collate();

    $sql = "CREATE TABLE {$table} (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        native_name_id char(36) NOT NULL,
        person_post_id bigint(20) unsigned NOT NULL,
        given_names varchar(191) NOT NULL DEFAULT '',
        surname varchar(191) NOT NULL DEFAULT '',
        surname_prefix varchar(100) NOT NULL DEFAULT '',
        nickname varchar(191) NOT NULL DEFAULT '',
        title varchar(191) NOT NULL DEFAULT '',
        prefix varchar(100) NOT NULL DEFAULT '',
        suffix varchar(100) NOT NULL DEFAULT '',
        name_order tinyint(3) unsigned NOT NULL DEFAULT 0,
        name_type varchar(30) NOT NULL DEFAULT 'unknown',
        is_preferred tinyint(1) NOT NULL DEFAULT 0,
        is_curated tinyint(1) NOT NULL DEFAULT 0,
        valid_from varchar(100) NOT NULL DEFAULT '',
        valid_to varchar(100) NOT NULL DEFAULT '',
        source_provider varchar(50) NOT NULL DEFAULT '',
        source_tree_id varchar(191) NOT NULL DEFAULT '',
        source_person_id varchar(191) NOT NULL DEFAULT '',
        source_name_id varchar(191) NOT NULL DEFAULT '',
        source_name_type varchar(50) NOT NULL DEFAULT '',
        source_is_primary tinyint(1) NOT NULL DEFAULT 0,
        source_active tinyint(1) NOT NULL DEFAULT 1,
        source_key char(64) DEFAULT NULL,
        source_raw longtext NULL,
        created_at datetime NOT NULL,
        updated_at datetime NOT NULL,
        PRIMARY KEY  (id),
        UNIQUE KEY native_name_id (native_name_id),
        UNIQUE KEY source_key (source_key),
        KEY person_post_id (person_post_id),
        KEY preferred_name (person_post_id,is_preferred),
        KEY source_person (person_post_id,source_provider,source_active)
    ) {$charset_collate};";

    dbDelta( $sql );
}


/**
 * Stabil nyckel för en importerad namnpost.
 */
function jfa_person_name_source_key(
    $provider_id,
    $tree_id,
    $external_person_id,
    $external_name_id
) {

    $provider_id =
        sanitize_key(
            (string) $provider_id
        );

    $tree_id =
        (string) $tree_id;

    $external_person_id =
        (string) $external_person_id;

    $external_name_id =
        (string) $external_name_id;


    if (
        $provider_id === ''
        || $tree_id === ''
        || $external_person_id === ''
        || $external_name_id === ''
    ) {
        return '';
    }


    return hash(
        'sha256',
        $provider_id
        . "\0"
        . $tree_id
        . "\0"
        . $external_person_id
        . "\0"
        . $external_name_id
    );
}


/**
 * Hämta manuellt valt visningsnamn.
 *
 * Endast en kuraterad namnpost kan styra presentationen.
 * Importdata får aldrig automatiskt bli ett manuellt
 * preferred-namn.
 */
function jfa_get_preferred_curated_person_name(
    $post_id
) {

    global $wpdb;

    $post_id =
        absint( $post_id );

    if ( ! $post_id ) {
        return null;
    }

    $table =
        jfa_person_names_table_name();

    return $wpdb->get_row(
        $wpdb->prepare(
            "SELECT *
             FROM {$table}
             WHERE person_post_id = %d
               AND is_curated = 1
               AND is_preferred = 1
             ORDER BY id ASC
             LIMIT 1",
            $post_id
        ),
        ARRAY_A
    );
}


/**
 * Hämta bästa aktiva importerade namnpost.
 */
function jfa_get_primary_imported_person_name(
    $post_id
) {

    global $wpdb;

    $post_id =
        absint( $post_id );

    if ( ! $post_id ) {
        return null;
    }

    $table =
        jfa_person_names_table_name();

    return $wpdb->get_row(
        $wpdb->prepare(
            "SELECT *
             FROM {$table}
             WHERE person_post_id = %d
               AND is_curated = 0
               AND source_active = 1
             ORDER BY source_is_primary DESC,
                      name_order ASC,
                      id ASC
             LIMIT 1",
            $post_id
        ),
        ARRAY_A
    );
}


/**
 * Bygg ett begripligt visningsnamn från en namnpost.
 */
function jfa_format_person_name(
    $name
) {

    if ( ! is_array( $name ) ) {
        return '';
    }

    $parts = array();

    if ( ! empty( $name['prefix'] ) ) {
        $parts[] =
            trim(
                (string) $name['prefix']
            );
    }

    if ( ! empty( $name['given_names'] ) ) {
        $parts[] =
            trim(
                (string) $name['given_names']
            );
    }

    $surname = trim(
        (
            isset( $name['surname_prefix'] )
                ? (string)
                    $name['surname_prefix']
                : ''
        )
        . ' '
        . (
            isset( $name['surname'] )
                ? (string)
                    $name['surname']
                : ''
        )
    );

    if ( $surname !== '' ) {
        $parts[] = $surname;
    }

    if ( ! empty( $name['suffix'] ) ) {
        $parts[] =
            trim(
                (string) $name['suffix']
            );
    }

    return trim(
        implode(
            ' ',
            array_filter(
                $parts,
                static function ( $value ) {
                    return $value !== '';
                }
            )
        )
    );
}


/**
 * Returnera titel från ett manuellt valt JFA-namn.
 *
 * Används före providersynk så att importen inte tillfälligt
 * skriver om post_title till källsystemets namn.
 */
function jfa_get_preferred_person_display_title(
    $post_id
) {

    $name =
        jfa_get_preferred_curated_person_name(
            $post_id
        );

    return $name
        ? jfa_format_person_name( $name )
        : '';
}


/**
 * Uppdatera JFA:s snabbåtkomliga visningsnamn/cache.
 *
 * Prioritet:
 * 1. manuellt preferred JFA-namn
 * 2. aktivt primärt importnamn
 * 3. angiven fallback
 */
function jfa_refresh_person_display_name_cache(
    $post_id,
    $fallback_first_name = '',
    $fallback_last_name = ''
) {

    $post_id =
        absint( $post_id );

    if (
        ! $post_id
        || get_post_type( $post_id )
            !== 'jfa_person'
    ) {
        return false;
    }


    $name =
        jfa_get_preferred_curated_person_name(
            $post_id
        );

    if ( ! $name ) {

        $name =
            jfa_get_primary_imported_person_name(
                $post_id
            );
    }


    if ( $name ) {

        $first_name =
            isset( $name['given_names'] )
                ? (string)
                    $name['given_names']
                : '';

        $last_name = trim(
            (
                isset(
                    $name['surname_prefix']
                )
                    ? (string)
                        $name['surname_prefix']
                    : ''
            )
            . ' '
            . (
                isset( $name['surname'] )
                    ? (string)
                        $name['surname']
                    : ''
            )
        );

        $display_name =
            jfa_format_person_name(
                $name
            );

    } else {

        $first_name =
            (string) $fallback_first_name;

        $last_name =
            (string) $fallback_last_name;

        $display_name = trim(
            $first_name
            . ' '
            . $last_name
        );
    }


    update_post_meta(
        $post_id,
        '_jfa_first_name',
        sanitize_text_field(
            $first_name
        )
    );

    update_post_meta(
        $post_id,
        '_jfa_last_name',
        sanitize_text_field(
            $last_name
        )
    );


    if ( $display_name !== '' ) {

        wp_update_post(
            array(
                'ID' =>
                    $post_id,

                'post_title' =>
                    sanitize_text_field(
                        $display_name
                    ),
            )
        );
    }


    return true;
}


/**
 * Spara eller uppdatera en importerad namnpost.
 *
 * Importen äger endast den importerade raden.
 * Kuraterade JFA-namn berörs aldrig här.
 */
function jfa_upsert_imported_person_name(
    $post_id,
    $provider_id,
    $tree_id,
    $external_person_id,
    $name
) {

    global $wpdb;

    $post_id =
        absint( $post_id );

    if (
        ! $post_id
        || ! is_array( $name )
    ) {
        return false;
    }


    $external_name_id =
        isset( $name['external_id'] )
            ? (string)
                $name['external_id']
            : '';

    $source_key =
        jfa_person_name_source_key(
            $provider_id,
            $tree_id,
            $external_person_id,
            $external_name_id
        );

    if ( $source_key === '' ) {
        return false;
    }


    $table =
        jfa_person_names_table_name();

    $existing_id =
        absint(
            $wpdb->get_var(
                $wpdb->prepare(
                    "SELECT id
                     FROM {$table}
                     WHERE source_key = %s
                     LIMIT 1",
                    $source_key
                )
            )
        );


    $source_raw =
        isset( $name['source_raw'] )
            ? wp_json_encode(
                $name['source_raw'],
                JSON_UNESCAPED_UNICODE
                | JSON_UNESCAPED_SLASHES
            )
            : null;


    $data = array(
        'person_post_id' =>
            $post_id,

        'given_names' =>
            sanitize_text_field(
                isset( $name['first_name'] )
                    ? (string)
                        $name['first_name']
                    : ''
            ),

        'surname' =>
            sanitize_text_field(
                isset( $name['last_name'] )
                    ? (string)
                        $name['last_name']
                    : ''
            ),

        'surname_prefix' =>
            sanitize_text_field(
                isset(
                    $name['surname_prefix']
                )
                    ? (string)
                        $name['surname_prefix']
                    : ''
            ),

        'nickname' =>
            sanitize_text_field(
                isset( $name['nickname'] )
                    ? (string)
                        $name['nickname']
                    : ''
            ),

        'title' =>
            sanitize_text_field(
                isset( $name['title'] )
                    ? (string)
                        $name['title']
                    : ''
            ),

        'prefix' =>
            sanitize_text_field(
                isset( $name['prefix'] )
                    ? (string)
                        $name['prefix']
                    : ''
            ),

        'suffix' =>
            sanitize_text_field(
                isset( $name['suffix'] )
                    ? (string)
                        $name['suffix']
                    : ''
            ),

        'name_order' =>
            isset( $name['name_order'] )
                ? absint(
                    $name['name_order']
                )
                : 0,

        /*
         * Rå source_type betraktas inte automatiskt som
         * genealogisk sanning.
         *
         * Ett importlager får däremot skicka en redan
         * normaliserad JFA-typ i name_type. Det används
         * exempelvis för GEDCOM TYPE married.
         */
        'name_type' =>
            isset( $name['name_type'] )
                ? jfa_sanitize_person_name_type(
                    (string)
                        $name['name_type']
                )
                : 'unknown',

        'is_preferred' =>
            0,

        'is_curated' =>
            0,

        'source_provider' =>
            sanitize_key(
                (string) $provider_id
            ),

        'source_tree_id' =>
            (string) $tree_id,

        'source_person_id' =>
            (string)
                $external_person_id,

        'source_name_id' =>
            $external_name_id,

        'source_name_type' =>
            sanitize_key(
                isset( $name['source_type'] )
                    ? (string)
                        $name['source_type']
                    : ''
            ),

        'source_is_primary' =>
            ! empty( $name['is_primary'] )
                ? 1
                : 0,

        'source_active' =>
            1,

        'source_key' =>
            $source_key,

        'source_raw' =>
            $source_raw,

        'updated_at' =>
            current_time(
                'mysql',
                true
            ),
    );


    if ( $existing_id ) {

        return $wpdb->update(
            $table,
            $data,
            array(
                'id' =>
                    $existing_id,
            )
        ) !== false;
    }


    $data['native_name_id'] =
        wp_generate_uuid4();

    $data['created_at'] =
        current_time(
            'mysql',
            true
        );


    return $wpdb->insert(
        $table,
        $data
    ) !== false;
}


/**
 * =========================================================
 * KURATERADE NAMN
 * =========================================================
 */


/**
 * Namntyper som JFA själv förstår.
 *
 * Visningsnamn är avsiktligt INTE en namnklass.
 * Vilket namn som visas styrs separat av is_preferred.
 */
function jfa_person_name_type_labels() {

    return array(
        'birth' =>
            __(
                'Birth name',
                'family-archive'
            ),

        'married' =>
            __(
                'Name after marriage',
                'family-archive'
            ),

        'changed' =>
            __(
                'Changed name',
                'family-archive'
            ),

        'used' =>
            __(
                'Used name',
                'family-archive'
            ),

        'alias' =>
            __(
                'Alias',
                'family-archive'
            ),

        'other' =>
            __(
                'Other',
                'family-archive'
            ),

        'unknown' =>
            __(
                'Unknown',
                'family-archive'
            ),
    );
}


/**
 * Validera JFA:s egen namnklassificering.
 */
function jfa_sanitize_person_name_type(
    $type
) {

    $type =
        sanitize_key(
            (string) $type
        );

    $labels =
        jfa_person_name_type_labels();


    return isset( $labels[ $type ] )
        ? $type
        : 'unknown';
}


/**
 * Hämta kuraterade namn för en person.
 */
function jfa_get_curated_person_names(
    $post_id
) {

    global $wpdb;

    $post_id =
        absint( $post_id );

    if ( ! $post_id ) {
        return array();
    }

    $table =
        jfa_person_names_table_name();

    return (array) $wpdb->get_results(
        $wpdb->prepare(
            "SELECT *
             FROM {$table}
             WHERE person_post_id = %d
               AND is_curated = 1
             ORDER BY is_preferred DESC,
                      id ASC",
            $post_id
        ),
        ARRAY_A
    );
}


/**
 * Hämta importerade namnposter för en person.
 */
function jfa_get_imported_person_names(
    $post_id
) {

    global $wpdb;

    $post_id =
        absint( $post_id );

    if ( ! $post_id ) {
        return array();
    }

    $table =
        jfa_person_names_table_name();

    return (array) $wpdb->get_results(
        $wpdb->prepare(
            "SELECT *
             FROM {$table}
             WHERE person_post_id = %d
               AND is_curated = 0
             ORDER BY source_active DESC,
                      source_is_primary DESC,
                      name_order ASC,
                      id ASC",
            $post_id
        ),
        ARRAY_A
    );
}


/**
 * HTML-options för namnklassificering.
 */
function jfa_person_name_type_options_html(
    $selected_type = 'unknown'
) {

    $selected_type =
        jfa_sanitize_person_name_type(
            $selected_type
        );

    $html = '';

    foreach (
        jfa_person_name_type_labels()
        as $type => $label
    ) {

        $html .= sprintf(
            '<option value="%1$s"%2$s>%3$s</option>',
            esc_attr( $type ),
            selected(
                $selected_type,
                $type,
                false
            ),
            esc_html( $label )
        );
    }

    return $html;
}


/**
 * Rendera en redigerbar JFA-namnrad.
 */
function jfa_render_person_name_edit_row(
    $key,
    $name = array(),
    $is_new = false
) {

    $key =
        (string) $key;

    $root =
        $is_new
            ? 'jfa_new_names'
            : 'jfa_existing_names';

    $field_base =
        $root
        . '['
        . $key
        . ']';

    $given_names =
        isset( $name['given_names'] )
            ? (string)
                $name['given_names']
            : '';

    $surname =
        isset( $name['surname'] )
            ? (string)
                $name['surname']
            : '';

    $type =
        isset( $name['name_type'] )
            ? (string)
                $name['name_type']
            : 'unknown';

    $valid_from =
        isset( $name['valid_from'] )
            ? (string)
                $name['valid_from']
            : '';

    $valid_to =
        isset( $name['valid_to'] )
            ? (string)
                $name['valid_to']
            : '';

    $preferred =
        ! empty(
            $name['is_preferred']
        );

    $radio_value =
        (
            $is_new
                ? 'new:'
                : 'existing:'
        )
        . $key;
    ?>
    <tr class="jfa-person-name-edit-row">
        <td>
            <input
                type="text"
                class="regular-text"
                name="<?php
                    echo esc_attr(
                        $field_base
                        . '[given_names]'
                    );
                ?>"
                value="<?php
                    echo esc_attr(
                        $given_names
                    );
                ?>"
            >
        </td>

        <td>
            <input
                type="text"
                class="regular-text"
                name="<?php
                    echo esc_attr(
                        $field_base
                        . '[surname]'
                    );
                ?>"
                value="<?php
                    echo esc_attr(
                        $surname
                    );
                ?>"
            >
        </td>

        <td>
            <select
                name="<?php
                    echo esc_attr(
                        $field_base
                        . '[name_type]'
                    );
                ?>"
            >
                <?php
                echo jfa_person_name_type_options_html(
                    $type
                ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                ?>
            </select>
        </td>

        <td>
            <input
                type="text"
                class="small-text"
                name="<?php
                    echo esc_attr(
                        $field_base
                        . '[valid_from]'
                    );
                ?>"
                value="<?php
                    echo esc_attr(
                        $valid_from
                    );
                ?>"
                placeholder="<?php
                    echo esc_attr__(
                        'e.g. 1957',
                        'family-archive'
                    );
                ?>"
            >
        </td>

        <td>
            <input
                type="text"
                class="small-text"
                name="<?php
                    echo esc_attr(
                        $field_base
                        . '[valid_to]'
                    );
                ?>"
                value="<?php
                    echo esc_attr(
                        $valid_to
                    );
                ?>"
                placeholder="<?php
                    echo esc_attr__(
                        'e.g. 1984',
                        'family-archive'
                    );
                ?>"
            >
        </td>

        <td style="text-align:center">
            <input
                type="radio"
                name="jfa_preferred_name"
                value="<?php
                    echo esc_attr(
                        $radio_value
                    );
                ?>"
                <?php
                checked(
                    $preferred
                );
                ?>
            >
        </td>

        <td style="text-align:center">
            <?php if ( ! $is_new ) : ?>
                <input
                    type="checkbox"
                    name="<?php
                        echo esc_attr(
                            $field_base
                            . '[delete]'
                        );
                    ?>"
                    value="1"
                >
            <?php else : ?>
                &mdash;
            <?php endif; ?>
        </td>
    </tr>
    <?php
}


/**
 * Lägg till namn-metabox på JFA-personer.
 */
function jfa_person_names_add_meta_box() {

    if (
        ! current_user_can(
            'jfa_manage_people'
        )
    ) {
        return;
    }

    add_meta_box(
        'jfa-person-names',
        __(
            'Names',
            'family-archive'
        ),
        'jfa_person_names_meta_box',
        'jfa_person',
        'normal',
        'high'
    );
}

add_action(
    'add_meta_boxes_jfa_person',
    'jfa_person_names_add_meta_box'
);


/**
 * Rendera namnredigeringen.
 */
function jfa_person_names_meta_box(
    $post
) {

    $post_id =
        absint( $post->ID );

    $curated =
        jfa_get_curated_person_names(
            $post_id
        );

    $imported =
        jfa_get_imported_person_names(
            $post_id
        );

    $preferred =
        jfa_get_preferred_curated_person_name(
            $post_id
        );

    $preferred_native_id =
        is_array( $preferred )
        && isset(
            $preferred[
                'native_name_id'
            ]
        )
            ? (string)
                $preferred[
                    'native_name_id'
                ]
            : '';

    wp_nonce_field(
        'jfa_save_person_names',
        'jfa_person_names_nonce'
    );
    ?>

    <p>
        <?php
        esc_html_e(
            'JFA names are curated archive data. Imported names are kept separately and cannot overwrite your corrections.',
            'family-archive'
        );
        ?>
    </p>

    <h3>
        <?php
        esc_html_e(
            'Names in JFA',
            'family-archive'
        );
        ?>
    </h3>

    <p>
        <label>
            <input
                type="radio"
                name="jfa_preferred_name"
                value="imported"
                <?php
                checked(
                    $preferred_native_id,
                    ''
                );
                ?>
            >
            <?php
            esc_html_e(
                'Use the imported/default name as display name',
                'family-archive'
            );
            ?>
        </label>
    </p>

    <div style="overflow-x:auto">
        <table class="widefat striped">
            <thead>
                <tr>
                    <th>
                        <?php
                        esc_html_e(
                            'Given names',
                            'family-archive'
                        );
                        ?>
                    </th>
                    <th>
                        <?php
                        esc_html_e(
                            'Surname',
                            'family-archive'
                        );
                        ?>
                    </th>
                    <th>
                        <?php
                        esc_html_e(
                            'Name type',
                            'family-archive'
                        );
                        ?>
                    </th>
                    <th>
                        <?php
                        esc_html_e(
                            'Valid from',
                            'family-archive'
                        );
                        ?>
                    </th>
                    <th>
                        <?php
                        esc_html_e(
                            'Valid to',
                            'family-archive'
                        );
                        ?>
                    </th>
                    <th>
                        <?php
                        esc_html_e(
                            'Display',
                            'family-archive'
                        );
                        ?>
                    </th>
                    <th>
                        <?php
                        esc_html_e(
                            'Delete',
                            'family-archive'
                        );
                        ?>
                    </th>
                </tr>
            </thead>

            <tbody id="jfa-person-name-rows">
                <?php
                foreach (
                    $curated
                    as $name
                ) {

                    jfa_render_person_name_edit_row(
                        $name['native_name_id'],
                        $name,
                        false
                    );
                }

                jfa_render_person_name_edit_row(
                    '0',
                    array(),
                    true
                );
                ?>
            </tbody>
        </table>
    </div>

    <p>
        <button
            type="button"
            class="button"
            id="jfa-add-person-name"
        >
            <?php
            esc_html_e(
                'Add another name',
                'family-archive'
            );
            ?>
        </button>
    </p>

    <p class="description">
        <?php
        esc_html_e(
            'Dates may be approximate text for now, for example “circa 1957”.',
            'family-archive'
        );
        ?>
    </p>


    <h3 style="margin-top:2em">
        <?php
        esc_html_e(
            'Imported name information',
            'family-archive'
        );
        ?>
    </h3>

    <?php if ( $imported ) : ?>

        <p class="description">
            <?php
            esc_html_e(
                'These rows are read-only source data. JFA does not assume that the source name type is correct.',
                'family-archive'
            );
            ?>
        </p>

        <table class="widefat striped">
            <thead>
                <tr>
                    <th>
                        <?php
                        esc_html_e(
                            'Imported name',
                            'family-archive'
                        );
                        ?>
                    </th>
                    <th>
                        <?php
                        esc_html_e(
                            'Source',
                            'family-archive'
                        );
                        ?>
                    </th>
                    <th>
                        <?php
                        esc_html_e(
                            'Source type',
                            'family-archive'
                        );
                        ?>
                    </th>
                    <th>
                        <?php
                        esc_html_e(
                            'Primary in source',
                            'family-archive'
                        );
                        ?>
                    </th>
                    <th>
                        <?php
                        esc_html_e(
                            'Status',
                            'family-archive'
                        );
                        ?>
                    </th>
                </tr>
            </thead>

            <tbody>
                <?php
                foreach (
                    $imported
                    as $name
                ) {

                    $provider_id =
                        sanitize_key(
                            (string)
                                $name[
                                    'source_provider'
                                ]
                        );

                    $provider =
                        jfa_get_genealogy_provider(
                            $provider_id
                        );

                    $provider_name =
                        $provider
                            instanceof
                                JFA_Genealogy_Provider_Interface
                            ? (string)
                                $provider->get_name()
                            : $provider_id;
                    ?>
                    <tr>
                        <td>
                            <strong>
                                <?php
                                echo esc_html(
                                    jfa_format_person_name(
                                        $name
                                    )
                                );
                                ?>
                            </strong>
                        </td>

                        <td>
                            <?php
                            echo esc_html(
                                $provider_name
                            );
                            ?>
                        </td>

                        <td>
                            <code>
                                <?php
                                echo esc_html(
                                    $name[
                                        'source_name_type'
                                    ] !== ''
                                        ? $name[
                                            'source_name_type'
                                        ]
                                        : '-'
                                );
                                ?>
                            </code>
                        </td>

                        <td>
                            <?php
                            echo ! empty(
                                $name[
                                    'source_is_primary'
                                ]
                            )
                                ? esc_html__(
                                    'Yes',
                                    'family-archive'
                                )
                                : esc_html__(
                                    'No',
                                    'family-archive'
                                );
                            ?>
                        </td>

                        <td>
                            <?php
                            echo ! empty(
                                $name[
                                    'source_active'
                                ]
                            )
                                ? esc_html__(
                                    'Active',
                                    'family-archive'
                                )
                                : esc_html__(
                                    'No longer present in source',
                                    'family-archive'
                                );
                            ?>
                        </td>
                    </tr>
                    <?php
                }
                ?>
            </tbody>
        </table>

    <?php else : ?>

        <p>
            <?php
            esc_html_e(
                'No imported name information is available.',
                'family-archive'
            );
            ?>
        </p>

    <?php endif; ?>


    <template id="jfa-person-name-template">
        <?php
        jfa_render_person_name_edit_row(
            '__INDEX__',
            array(),
            true
        );
        ?>
    </template>

    <script>
    document.addEventListener(
        'DOMContentLoaded',
        function () {

            const button =
                document.getElementById(
                    'jfa-add-person-name'
                );

            const rows =
                document.getElementById(
                    'jfa-person-name-rows'
                );

            const template =
                document.getElementById(
                    'jfa-person-name-template'
                );

            if (
                ! button
                || ! rows
                || ! template
            ) {
                return;
            }

            let index = 1;

            button.addEventListener(
                'click',
                function () {

                    const html =
                        template.innerHTML.replace(
                            /__INDEX__/g,
                            String( index )
                        );

                    rows.insertAdjacentHTML(
                        'beforeend',
                        html
                    );

                    index++;
                }
            );
        }
    );
    </script>

    <?php
}


/**
 * Sanera en kuraterad namnrad från admin.
 */
function jfa_sanitize_curated_person_name_input(
    $input
) {

    if ( ! is_array( $input ) ) {
        return null;
    }

    $given_names =
        sanitize_text_field(
            isset( $input['given_names'] )
                ? (string)
                    $input['given_names']
                : ''
        );

    $surname =
        sanitize_text_field(
            isset( $input['surname'] )
                ? (string)
                    $input['surname']
                : ''
        );


    /*
     * Tom rad betraktas som att inget nytt namn angavs.
     */
    if (
        $given_names === ''
        && $surname === ''
    ) {
        return null;
    }


    return array(
        'given_names' =>
            $given_names,

        'surname' =>
            $surname,

        'name_type' =>
            jfa_sanitize_person_name_type(
                isset( $input['name_type'] )
                    ? $input['name_type']
                    : 'unknown'
            ),

        'valid_from' =>
            sanitize_text_field(
                isset( $input['valid_from'] )
                    ? (string)
                        $input['valid_from']
                    : ''
            ),

        'valid_to' =>
            sanitize_text_field(
                isset( $input['valid_to'] )
                    ? (string)
                        $input['valid_to']
                    : ''
            ),
    );
}


/**
 * Stabil fingerprint för innehållet i ett kuraterat namn.
 *
 * native_name_id, timestamps och preferred-status ingår
 * avsiktligt inte. Två rader med samma genealogiska
 * namndata betraktas som samma namnpost.
 */
function jfa_curated_person_name_fingerprint(
    $name
) {

    if ( ! is_array( $name ) ) {
        return '';
    }


    $normalized = array(
        'given_names' =>
            isset( $name['given_names'] )
                ? (string) $name['given_names']
                : '',

        'surname' =>
            isset( $name['surname'] )
                ? (string) $name['surname']
                : '',

        'surname_prefix' =>
            isset( $name['surname_prefix'] )
                ? (string) $name['surname_prefix']
                : '',

        'nickname' =>
            isset( $name['nickname'] )
                ? (string) $name['nickname']
                : '',

        'title' =>
            isset( $name['title'] )
                ? (string) $name['title']
                : '',

        'prefix' =>
            isset( $name['prefix'] )
                ? (string) $name['prefix']
                : '',

        'suffix' =>
            isset( $name['suffix'] )
                ? (string) $name['suffix']
                : '',

        'name_order' =>
            isset( $name['name_order'] )
                ? absint( $name['name_order'] )
                : 0,

        'name_type' =>
            isset( $name['name_type'] )
                ? (string) $name['name_type']
                : 'unknown',

        'valid_from' =>
            isset( $name['valid_from'] )
                ? (string) $name['valid_from']
                : '',

        'valid_to' =>
            isset( $name['valid_to'] )
                ? (string) $name['valid_to']
                : '',
    );


    return hash(
        'sha256',
        wp_json_encode(
            $normalized,
            JSON_UNESCAPED_UNICODE
            | JSON_UNESCAPED_SLASHES
        )
    );
}


/**
 * Hitta en redan existerande identisk
 * kuraterad namnpost.
 */
function jfa_find_matching_curated_person_name(
    $post_id,
    $name
) {

    global $wpdb;

    $post_id =
        absint( $post_id );

    if (
        ! $post_id
        || ! is_array( $name )
    ) {
        return null;
    }


    $fingerprint =
        jfa_curated_person_name_fingerprint(
            $name
        );

    if ( $fingerprint === '' ) {
        return null;
    }


    $table =
        jfa_person_names_table_name();

    /*
     * Preferred först. Om gamla Gutenberg-dubbletter
     * redan finns återanvänder vi i första hand den
     * rad som faktiskt används som visningsnamn.
     */
    $rows =
        $wpdb->get_results(
            $wpdb->prepare(
                "SELECT *
                 FROM {$table}
                 WHERE person_post_id = %d
                   AND is_curated = 1
                 ORDER BY is_preferred DESC,
                          id ASC",
                $post_id
            ),
            ARRAY_A
        );


    foreach ( (array) $rows as $row ) {

        if (
            jfa_curated_person_name_fingerprint(
                $row
            ) === $fingerprint
        ) {
            return $row;
        }
    }


    return null;
}


/**
 * Rensa identiska kuraterade dubbletter.
 *
 * Preferred-raden behålls om en sådan finns.
 */
function jfa_deduplicate_curated_person_names(
    $post_id
) {

    global $wpdb;

    $post_id =
        absint( $post_id );

    if ( ! $post_id ) {
        return 0;
    }


    $table =
        jfa_person_names_table_name();

    $rows =
        $wpdb->get_results(
            $wpdb->prepare(
                "SELECT *
                 FROM {$table}
                 WHERE person_post_id = %d
                   AND is_curated = 1
                 ORDER BY is_preferred DESC,
                          id ASC",
                $post_id
            ),
            ARRAY_A
        );


    $seen = array();
    $deleted = 0;


    foreach ( (array) $rows as $row ) {

        $fingerprint =
            jfa_curated_person_name_fingerprint(
                $row
            );

        if ( $fingerprint === '' ) {
            continue;
        }


        if ( ! isset( $seen[ $fingerprint ] ) ) {

            $seen[ $fingerprint ] =
                isset( $row['id'] )
                    ? absint( $row['id'] )
                    : 0;

            continue;
        }


        if (
            ! empty( $row['id'] )
            && $wpdb->delete(
                $table,
                array(
                    'id' =>
                        absint( $row['id'] ),
                ),
                array(
                    '%d',
                )
            )
        ) {
            $deleted++;
        }
    }


    return $deleted;
}


/**
 * Spara kuraterade namn från personredigeringen.
 */
function jfa_save_person_names_meta_box(
    $post_id,
    $post,
    $update
) {

    static $saving = false;


    if ( $saving ) {
        return;
    }


    if (
        defined( 'DOING_AUTOSAVE' )
        && DOING_AUTOSAVE
    ) {
        return;
    }


    if (
        wp_is_post_revision(
            $post_id
        )
        || wp_is_post_autosave(
            $post_id
        )
    ) {
        return;
    }


    if (
        ! $post
        || $post->post_type
            !== 'jfa_person'
    ) {
        return;
    }


    if (
        ! current_user_can(
            'jfa_manage_people'
        )
    ) {
        return;
    }


    if (
        ! isset(
            $_POST[
                'jfa_person_names_nonce'
            ]
        )
        || ! wp_verify_nonce(
            sanitize_text_field(
                wp_unslash(
                    $_POST[
                        'jfa_person_names_nonce'
                    ]
                )
            ),
            'jfa_save_person_names'
        )
    ) {
        return;
    }


    $saving = true;

    global $wpdb;

    $table =
        jfa_person_names_table_name();

    $now =
        current_time(
            'mysql',
            true
        );


    /*
     * Uppdatera/radera befintliga kuraterade namn.
     */
    $existing_rows =
        isset(
            $_POST[
                'jfa_existing_names'
            ]
        )
        && is_array(
            $_POST[
                'jfa_existing_names'
            ]
        )
            ? wp_unslash(
                $_POST[
                    'jfa_existing_names'
                ]
            )
            : array();


    foreach (
        $existing_rows
        as $native_name_id => $input
    ) {

        $native_name_id =
            sanitize_text_field(
                (string)
                    $native_name_id
            );


        $row_id =
            absint(
                $wpdb->get_var(
                    $wpdb->prepare(
                        "SELECT id
                         FROM {$table}
                         WHERE native_name_id = %s
                           AND person_post_id = %d
                           AND is_curated = 1
                         LIMIT 1",
                        $native_name_id,
                        $post_id
                    )
                )
            );


        if ( ! $row_id ) {
            continue;
        }


        if (
            is_array( $input )
            && ! empty(
                $input['delete']
            )
        ) {

            $wpdb->delete(
                $table,
                array(
                    'id' =>
                        $row_id,
                ),
                array(
                    '%d',
                )
            );

            continue;
        }


        $data =
            jfa_sanitize_curated_person_name_input(
                $input
            );


        if ( ! $data ) {
            continue;
        }


        $data['updated_at'] =
            $now;


        $wpdb->update(
            $table,
            $data,
            array(
                'id' =>
                    $row_id,
            )
        );
    }


    /*
     * Lägg till nya namn.
     */
    $new_rows =
        isset(
            $_POST[
                'jfa_new_names'
            ]
        )
        && is_array(
            $_POST[
                'jfa_new_names'
            ]
        )
            ? wp_unslash(
                $_POST[
                    'jfa_new_names'
                ]
            )
            : array();

    $new_native_ids =
        array();


    foreach (
        $new_rows
        as $index => $input
    ) {

        $data =
            jfa_sanitize_curated_person_name_input(
                $input
            );


        if ( ! $data ) {
            continue;
        }


        /*
         * Gutenberg kan skicka samma nya formulärdata
         * i mer än ett sparförlopp. Återanvänd då
         * samma namnpost i stället för att skapa
         * en ny UUID och en dubblett.
         */
        $existing_match =
            jfa_find_matching_curated_person_name(
                $post_id,
                $data
            );


        if ( is_array( $existing_match ) ) {

            $new_native_ids[
                (string) $index
            ] =
                (string)
                    $existing_match[
                        'native_name_id'
                    ];

            continue;
        }


        $native_name_id =
            wp_generate_uuid4();

        $data = array_merge(
            $data,
            array(
                'native_name_id' =>
                    $native_name_id,

                'person_post_id' =>
                    absint(
                        $post_id
                    ),

                'is_preferred' =>
                    0,

                'is_curated' =>
                    1,

                'source_active' =>
                    1,

                'created_at' =>
                    $now,

                'updated_at' =>
                    $now,
            )
        );


        $inserted =
            $wpdb->insert(
                $table,
                $data
            );


        if ( $inserted ) {

            $new_native_ids[
                (string) $index
            ] =
                $native_name_id;
        }
    }


    /*
     * Exakt ett kuraterat namn kan vara valt
     * som visningsnamn. "imported" betyder inget
     * kuraterat preferred-namn.
     */
    $wpdb->update(
        $table,
        array(
            'is_preferred' =>
                0,
        ),
        array(
            'person_post_id' =>
                absint(
                    $post_id
                ),

            'is_curated' =>
                1,
        )
    );


    $preferred =
        isset(
            $_POST[
                'jfa_preferred_name'
            ]
        )
            ? sanitize_text_field(
                wp_unslash(
                    $_POST[
                        'jfa_preferred_name'
                    ]
                )
            )
            : 'imported';


    $preferred_native_id = '';


    if (
        strpos(
            $preferred,
            'existing:'
        ) === 0
    ) {

        $preferred_native_id =
            substr(
                $preferred,
                strlen(
                    'existing:'
                )
            );

    } elseif (
        strpos(
            $preferred,
            'new:'
        ) === 0
    ) {

        $index =
            substr(
                $preferred,
                strlen(
                    'new:'
                )
            );

        if (
            isset(
                $new_native_ids[
                    $index
                ]
            )
        ) {
            $preferred_native_id =
                $new_native_ids[
                    $index
                ];
        }
    }


    if ( $preferred_native_id !== '' ) {

        $wpdb->update(
            $table,
            array(
                'is_preferred' =>
                    1,
            ),
            array(
                'native_name_id' =>
                    $preferred_native_id,

                'person_post_id' =>
                    absint(
                        $post_id
                    ),

                'is_curated' =>
                    1,
            )
        );
    }


    /*
     * Rensa eventuella äldre dubbletter.
     *
     * Körs efter preferred-valet så att den rad som
     * faktiskt används som visningsnamn behålls.
     */
    jfa_deduplicate_curated_person_names(
        $post_id
    );


    /*
     * Uppdatera post_title och JFA:s namncache.
     *
     * Den statiska $saving-flaggan förhindrar att
     * wp_update_post orsakar rekursiv save_post.
     */
    jfa_refresh_person_display_name_cache(
        $post_id
    );


    $saving = false;
}

add_action(
    'save_post_jfa_person',
    'jfa_save_person_names_meta_box',
    10,
    3
);


/**
 * Markera importerade namn från en specifik extern källa
 * inaktiva inför full återimport.
 *
 * Kuraterade JFA-namn berörs aldrig.
 */
function jfa_mark_imported_person_names_inactive_for_source(
    $provider_id,
    $tree_id
) {

    global $wpdb;


    $provider_id =
        sanitize_key(
            (string)
                $provider_id
        );

    $tree_id =
        trim(
            (string)
                $tree_id
        );


    if (
        $provider_id === ''
        || $tree_id === ''
    ) {

        return new WP_Error(
            'jfa_import_names_invalid_source',
            __(
                'The imported-name source is invalid.',
                'family-archive'
            )
        );
    }


    $table =
        jfa_person_names_table_name();


    $result =
        $wpdb->update(
            $table,
            array(
                'source_active' =>
                    0,

                'updated_at' =>
                    current_time(
                        'mysql',
                        true
                    ),
            ),
            array(
                'source_provider' =>
                    $provider_id,

                'source_tree_id' =>
                    $tree_id,

                'is_curated' =>
                    0,
            )
        );


    if ( $result === false ) {

        return new WP_Error(
            'jfa_import_names_deactivate_failed',
            sprintf(
                /* translators: %s: Database error message. */
                __(
                    'The imported names could not be updated: %s',
                    'family-archive'
                ),
                $wpdb->last_error
            )
        );
    }


    return absint(
        $result
    );
}



/**
 * Migrera importerade namnposter när personens externa
 * identitet/XREF ändras men JFA-personen är densamma.
 */
function jfa_rekey_imported_person_names_source_identity(
    $person_post_id,
    $provider_id,
    $tree_id,
    $old_external_person_id,
    $new_external_person_id
) {

    global $wpdb;


    $person_post_id =
        absint(
            $person_post_id
        );

    $provider_id =
        sanitize_key(
            (string) $provider_id
        );

    $tree_id =
        trim(
            (string) $tree_id
        );

    $old_external_person_id =
        trim(
            (string)
                $old_external_person_id
        );

    $new_external_person_id =
        trim(
            (string)
                $new_external_person_id
        );


    if (
        ! $person_post_id
        || $provider_id === ''
        || $tree_id === ''
        || $old_external_person_id === ''
        || $new_external_person_id === ''
        || $old_external_person_id ===
            $new_external_person_id
    ) {
        return true;
    }


    $table =
        jfa_person_names_table_name();


    $rows =
        $wpdb->get_results(
            $wpdb->prepare(
                "SELECT id, source_name_id
                 FROM {$table}
                 WHERE person_post_id = %d
                   AND source_provider = %s
                   AND source_tree_id = %s
                   AND source_person_id = %s
                   AND is_curated = 0
                 ORDER BY id ASC",
                $person_post_id,
                $provider_id,
                $tree_id,
                $old_external_person_id
            ),
            ARRAY_A
        );


    foreach ( $rows as $row ) {

        $row_id =
            absint(
                $row['id']
                ?? 0
            );

        $external_name_id =
            trim(
                (string)
                    (
                        $row['source_name_id']
                        ?? ''
                    )
            );


        if (
            ! $row_id
            || $external_name_id === ''
        ) {
            continue;
        }


        $new_source_key =
            jfa_person_name_source_key(
                $provider_id,
                $tree_id,
                $new_external_person_id,
                $external_name_id
            );


        if ( $new_source_key === '' ) {

            return new WP_Error(
                'jfa_person_name_rekey_key_failed',
                __(
                    'The imported name identity could not be migrated.',
                    'family-archive'
                )
            );
        }


        $conflict_id =
            absint(
                $wpdb->get_var(
                    $wpdb->prepare(
                        "SELECT id
                         FROM {$table}
                         WHERE source_key = %s
                           AND id <> %d
                         LIMIT 1",
                        $new_source_key,
                        $row_id
                    )
                )
            );


        if ( $conflict_id ) {

            return new WP_Error(
                'jfa_person_name_rekey_conflict',
                __(
                    'The new imported name identity already exists.',
                    'family-archive'
                )
            );
        }


        $updated =
            $wpdb->update(
                $table,
                array(
                    'source_person_id' =>
                        $new_external_person_id,

                    'source_key' =>
                        $new_source_key,

                    'updated_at' =>
                        current_time(
                            'mysql',
                            true
                        ),
                ),
                array(
                    'id' =>
                        $row_id,
                ),
                array(
                    '%s',
                    '%s',
                    '%s',
                ),
                array(
                    '%d',
                )
            );


        if ( $updated === false ) {

            return new WP_Error(
                'jfa_person_name_rekey_failed',
                sprintf(
                    /* translators: %s: Database migration error message. */
                    __(
                        'The imported name identity could not be migrated: %s',
                        'family-archive'
                    ),
                    $wpdb->last_error
                )
            );
        }
    }


    return true;
}
