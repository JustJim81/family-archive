<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


/**
 * JFA:s egna genealogiska runtime-provider.
 *
 * Providern läser endast data som JFA själv äger:
 *
 * - jfa_person
 * - personernas native-meta
 * - jfa_person_names
 * - jfa_families
 * - jfa_family_members
 * - jfa_parent_child_relations
 *
 * Ingen external provider-tabell används.
 */
class JFA_Native_Genealogy_Provider
implements JFA_Genealogy_Provider_Interface {


    /**
     * Provider-ID.
     */
    public function get_id() {

        return 'native';
    }


    /**
     * Visningsnamn.
     */
    public function get_name() {

        return __(
            'Family Archive (native)',
            'family-archive'
        );
    }


    /**
     * Är native-lagret tillgängligt?
     */
    public function is_available() {

        global $wpdb;

        $tables = array(
            jfa_native_families_table_name(),
            jfa_native_family_members_table_name(),
            jfa_native_parent_child_relations_table_name(),
            $wpdb->prefix . 'jfa_person_names',
        );


        foreach ( $tables as $table ) {

            $found =
                $wpdb->get_var(
                    $wpdb->prepare(
                        'SHOW TABLES LIKE %s',
                        $table
                    )
                );


            if ( $found !== $table ) {
                return false;
            }
        }


        return true;
    }


    /**
     * Native tree namespace.
     */
    private function valid_tree(
        $tree_id
    ) {

        return (string) $tree_id === 'jfa';
    }


    /**
     * Hämta profil via native UUID.
     */
    private function get_profile(
        $tree_id,
        $native_person_id
    ) {

        if (
            ! $this->valid_tree(
                $tree_id
            )
        ) {
            return null;
        }


        return jfa_get_profile_post_by_native_id(
            $native_person_id
        );
    }


    /**
     * Hämta native familjerad.
     */
    private function get_family_row(
        $tree_id,
        $native_family_id
    ) {

        if (
            ! $this->valid_tree(
                $tree_id
            )
        ) {
            return null;
        }


        $family =
            jfa_get_native_family_by_native_id(
                $native_family_id
            );


        if (
            ! is_array( $family )
            || empty(
                $family['source_active']
            )
        ) {
            return null;
        }


        return $family;
    }


    /**
     * Hämta personens primära föräldrafamilj.
     */
    private function get_primary_parent_family_id(
        $person_post_id
    ) {

        global $wpdb;

        $members =
            jfa_native_family_members_table_name();

        $families =
            jfa_native_families_table_name();


        return (string)
            $wpdb->get_var(
                $wpdb->prepare(
                    "SELECT
                        f.native_family_id
                     FROM {$members} m
                     INNER JOIN {$families} f
                        ON f.id = m.family_id
                     WHERE m.person_post_id = %d
                       AND m.role = 'child'
                       AND m.is_primary = 1
                       AND m.source_active = 1
                       AND f.source_active = 1
                     ORDER BY m.id ASC
                     LIMIT 1",
                    absint(
                        $person_post_id
                    )
                )
            );
    }


    /**
     * Normalisera en jfa_person.
     */
    private function normalize_person(
        $post
    ) {

        if (
            ! $post instanceof WP_Post
            || $post->post_type
                !== 'jfa_person'
        ) {
            return null;
        }


        $data =
            jfa_get_native_person_data(
                $post->ID
            );


        if (
            ! is_array( $data )
            || empty(
                $data['native_id']
            )
        ) {
            return null;
        }


        return array(
            'provider' =>
                'native',

            'tree_id' =>
                'jfa',

            'external_id' =>
                (string)
                    $data['native_id'],

            /*
             * WordPress post-ID är intern teknisk
             * information, inte genealogisk identitet.
             */
            'source_db_id' =>
                $post->ID,

            'first_name' =>
                isset(
                    $data['first_name']
                )
                    ? (string)
                        $data['first_name']
                    : '',

            'last_name' =>
                isset(
                    $data['last_name']
                )
                    ? (string)
                        $data['last_name']
                    : '',

            'birth_date' =>
                isset(
                    $data['birth_date']
                )
                    ? (string)
                        $data['birth_date']
                    : '',

            'death_date' =>
                isset(
                    $data['death_date']
                )
                    ? (string)
                        $data['death_date']
                    : '',

            'birth_place' =>
                isset(
                    $data['birth_place']
                )
                    ? (string)
                        $data['birth_place']
                    : '',

            'death_place' =>
                isset(
                    $data['death_place']
                )
                    ? (string)
                        $data['death_place']
                    : '',

            'living' =>
                array_key_exists(
                    'living',
                    $data
                )
                    ? $data['living']
                    : null,


            'primary_parent_family_id' =>
                $this
                    ->get_primary_parent_family_id(
                        $post->ID
                    ),
        );
    }


    /**
     * Alla JFA-personer.
     *
     * Även opublicerade personer lämnas av providern.
     * Synlighetsfiltrering görs av JFA:s vanliga
     * profil-/frontendlager.
     */
    public function get_people() {

        $posts =
            get_posts(
                array(
                    'post_type' =>
                        'jfa_person',

                    'post_status' =>
                        'any',

                    'posts_per_page' =>
                        -1,

                    'orderby' =>
                        'title',

                    'order' =>
                        'ASC',
                )
            );


        $people =
            array();


        foreach ( $posts as $post ) {

            $person =
                $this->normalize_person(
                    $post
                );


            if ( $person ) {
                $people[] = $person;
            }
        }


        return $people;
    }


    /**
     * En person.
     */
    public function get_person(
        $tree_id,
        $external_person_id
    ) {

        $profile =
            $this->get_profile(
                $tree_id,
                $external_person_id
            );


        return $profile
            ? $this->normalize_person(
                $profile
            )
            : null;
    }


    /**
     * Personens visningsnamn.
     *
     * Cache-meta hålls uppdaterad av JFA:s namnmodell,
     * inklusive manuellt valt preferred name.
     */
    public function get_primary_name(
        $tree_id,
        $external_person_id
    ) {

        $person =
            $this->get_person(
                $tree_id,
                $external_person_id
            );


        if ( ! is_array( $person ) ) {
            return null;
        }


        return array(
            'first_name' =>
                isset(
                    $person['first_name']
                )
                    ? (string)
                        $person['first_name']
                    : '',

            'last_name' =>
                isset(
                    $person['last_name']
                )
                    ? (string)
                        $person['last_name']
                    : '',
        );
    }


    /**
     * Samtliga JFA-namnposter för en person.
     */
    public function get_names(
        $tree_id,
        $external_person_id
    ) {

        global $wpdb;

        $profile =
            $this->get_profile(
                $tree_id,
                $external_person_id
            );


        if ( ! $profile ) {
            return array();
        }


        $table =
            $wpdb->prefix
            . 'jfa_person_names';


        $rows =
            $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT *
                     FROM {$table}
                     WHERE person_post_id = %d
                       AND (
                            is_curated = 1
                            OR source_active = 1
                       )
                     ORDER BY
                        is_preferred DESC,
                        is_curated DESC,
                        source_is_primary DESC,
                        name_order ASC,
                        id ASC",
                    $profile->ID
                ),
                ARRAY_A
            );


        $names =
            array();


        foreach ( (array) $rows as $row ) {

            $names[] = array(
                'provider' =>
                    'native',

                'tree_id' =>
                    'jfa',

                'external_id' =>
                    isset(
                        $row['native_name_id']
                    )
                        ? (string)
                            $row['native_name_id']
                        : '',

                'first_name' =>
                    isset(
                        $row['given_names']
                    )
                        ? (string)
                            $row['given_names']
                        : '',

                'last_name' =>
                    isset(
                        $row['surname']
                    )
                        ? (string)
                            $row['surname']
                        : '',

                'surname_prefix' =>
                    isset(
                        $row['surname_prefix']
                    )
                        ? (string)
                            $row['surname_prefix']
                        : '',

                'nickname' =>
                    isset(
                        $row['nickname']
                    )
                        ? (string)
                            $row['nickname']
                        : '',

                'title' =>
                    isset(
                        $row['title']
                    )
                        ? (string)
                            $row['title']
                        : '',

                'prefix' =>
                    isset(
                        $row['prefix']
                    )
                        ? (string)
                            $row['prefix']
                        : '',

                'suffix' =>
                    isset(
                        $row['suffix']
                    )
                        ? (string)
                            $row['suffix']
                        : '',

                'name_order' =>
                    isset(
                        $row['name_order']
                    )
                        ? absint(
                            $row['name_order']
                        )
                        : 0,

                'name_type' =>
                    isset(
                        $row['name_type']
                    )
                        ? (string)
                            $row['name_type']
                        : 'unknown',

                'is_primary' =>
                    ! empty(
                        $row['is_preferred']
                    )
                    || ! empty(
                        $row[
                            'source_is_primary'
                        ]
                    ),

                'is_preferred' =>
                    ! empty(
                        $row['is_preferred']
                    ),

                'is_curated' =>
                    ! empty(
                        $row['is_curated']
                    ),

                'valid_from' =>
                    isset(
                        $row['valid_from']
                    )
                        ? (string)
                            $row['valid_from']
                        : '',

                'valid_to' =>
                    isset(
                        $row['valid_to']
                    )
                        ? (string)
                            $row['valid_to']
                        : '',
            );
        }


        return $names;
    }


    /**
     * Aktiva partner/föräldramedlemmar i en familj.
     *
     * husband/wife används endast som bevarad
     * källordning för kompatibilitet med den nuvarande
     * parent_1/parent_2-API:n.
     *
     * Själva native-modellen är könsneutral.
     */
    private function get_partner_rows(
        $family_id
    ) {

        global $wpdb;

        $members =
            jfa_native_family_members_table_name();


        return $wpdb->get_results(
            $wpdb->prepare(
                "SELECT *
                 FROM {$members}
                 WHERE family_id = %d
                   AND role = 'partner'
                   AND source_active = 1
                 ORDER BY
                    CASE source_role
                        WHEN 'husband' THEN 0
                        WHEN 'wife' THEN 1
                        ELSE 2
                    END,
                    id ASC",
                absint(
                    $family_id
                )
            ),
            ARRAY_A
        );
    }


    /**
     * Relationstyp för en specifik parent-child-länk.
     */
    private function get_parent_child_relation(
        $family_id,
        $parent_post_id,
        $child_post_id
    ) {

        global $wpdb;

        if (
            ! $child_post_id
            || ! $parent_post_id
        ) {
            return '';
        }


        $table =
            jfa_native_parent_child_relations_table_name();


        $row =
            $wpdb->get_row(
                $wpdb->prepare(
                    "SELECT *
                     FROM {$table}
                     WHERE family_id = %d
                       AND parent_post_id = %d
                       AND child_post_id = %d
                       AND source_active = 1
                     LIMIT 1",
                    absint(
                        $family_id
                    ),
                    absint(
                        $parent_post_id
                    ),
                    absint(
                        $child_post_id
                    )
                ),
                ARRAY_A
            );


        if ( ! is_array( $row ) ) {
            return '';
        }


        if (
            ! empty(
                $row['is_curated']
            )
            && ! empty(
                $row['relation_type']
            )
            && $row['relation_type']
                !== 'unknown'
        ) {
            return (string)
                $row['relation_type'];
        }


        return isset(
            $row['source_relation_type']
        )
            ? (string)
                $row['source_relation_type']
            : '';
    }


    /**
     * Normalisera familj till det befintliga
     * provider-kontraktet.
     */
    private function normalize_family(
        $family,
        $child_post_id = 0,
        $is_primary = false
    ) {

        if ( ! is_array( $family ) ) {
            return null;
        }


        $family_id =
            isset(
                $family['id']
            )
                ? absint(
                    $family['id']
                )
                : 0;


        $native_family_id =
            isset(
                $family[
                    'native_family_id'
                ]
            )
                ? (string)
                    $family[
                        'native_family_id'
                    ]
                : '';


        if (
            ! $family_id
            || $native_family_id === ''
        ) {
            return null;
        }


        $partner_rows =
            $this->get_partner_rows(
                $family_id
            );


        $partners =
            array();


        foreach (
            (array) $partner_rows
            as $row
        ) {

            $post_id =
                isset(
                    $row['person_post_id']
                )
                    ? absint(
                        $row['person_post_id']
                    )
                    : 0;


            if ( ! $post_id ) {
                continue;
            }


            $native_person_id =
                jfa_get_person_native_id(
                    $post_id
                );


            if ( $native_person_id === '' ) {
                continue;
            }


            $partners[] = array(
                'post_id' =>
                    $post_id,

                'native_id' =>
                    $native_person_id,

                'source_role' =>
                    isset(
                        $row['source_role']
                    )
                        ? (string)
                            $row['source_role']
                        : '',
            );
        }


        $parent_1 =
            isset(
                $partners[0]
            )
                ? $partners[0]
                : null;

        $parent_2 =
            isset(
                $partners[1]
            )
                ? $partners[1]
                : null;


        $result = array(
            'provider' =>
                'native',

            'tree_id' =>
                'jfa',

            'external_id' =>
                $native_family_id,

            'parent_1_id' =>
                $parent_1
                    ? $parent_1[
                        'native_id'
                    ]
                    : '',

            'parent_2_id' =>
                $parent_2
                    ? $parent_2[
                        'native_id'
                    ]
                    : '',

            'parent_1_source_role' =>
                $parent_1
                    ? $parent_1[
                        'source_role'
                    ]
                    : '',

            'parent_2_source_role' =>
                $parent_2
                    ? $parent_2[
                        'source_role'
                    ]
                    : '',

            /*
             * Alla partners bevaras även om det gamla
             * kompatibilitets-API:t bara har två slots.
             */
            'partner_ids' =>
                array_values(
                    array_map(
                        function( $partner ) {
                            return $partner[
                                'native_id'
                            ];
                        },
                        $partners
                    )
                ),

            'is_primary' =>
                $is_primary
                    ? true
                    : false,

            'source_provider' =>
                isset(
                    $family[
                        'source_provider'
                    ]
                )
                    ? (string)
                        $family[
                            'source_provider'
                        ]
                    : '',

            'source_tree_id' =>
                isset(
                    $family[
                        'source_tree_id'
                    ]
                )
                    ? (string)
                        $family[
                            'source_tree_id'
                        ]
                    : '',

            'source_family_id' =>
                isset(
                    $family[
                        'source_family_id'
                    ]
                )
                    ? (string)
                        $family[
                            'source_family_id'
                        ]
                    : '',
        );


        if (
            $child_post_id
            && $parent_1
        ) {

            $result[
                'parent_1_relation'
            ] =
                $this
                    ->get_parent_child_relation(
                        $family_id,
                        $parent_1[
                            'post_id'
                        ],
                        $child_post_id
                    );
        }


        if (
            $child_post_id
            && $parent_2
        ) {

            $result[
                'parent_2_relation'
            ] =
                $this
                    ->get_parent_child_relation(
                        $family_id,
                        $parent_2[
                            'post_id'
                        ],
                        $child_post_id
                    );
        }


        return $result;
    }


    /**
     * Familjer där personen är barn.
     */
    public function get_parent_families(
        $tree_id,
        $external_person_id
    ) {

        global $wpdb;

        $profile =
            $this->get_profile(
                $tree_id,
                $external_person_id
            );


        if ( ! $profile ) {
            return array();
        }


        $members =
            jfa_native_family_members_table_name();

        $families =
            jfa_native_families_table_name();


        $rows =
            $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT
                        f.*,
                        m.is_primary
                            AS child_is_primary
                     FROM {$members} m
                     INNER JOIN {$families} f
                        ON f.id = m.family_id
                     WHERE m.person_post_id = %d
                       AND m.role = 'child'
                       AND m.source_active = 1
                       AND f.source_active = 1
                     ORDER BY
                        m.is_primary DESC,
                        f.id ASC",
                    $profile->ID
                ),
                ARRAY_A
            );


        $result =
            array();


        foreach ( (array) $rows as $row ) {

            $family =
                $this->normalize_family(
                    $row,
                    $profile->ID,
                    ! empty(
                        $row[
                            'child_is_primary'
                        ]
                    )
                );


            if ( $family ) {
                $result[] = $family;
            }
        }


        return $result;
    }


    /**
     * En familj.
     */
    public function get_family(
        $tree_id,
        $external_family_id
    ) {

        $family =
            $this->get_family_row(
                $tree_id,
                $external_family_id
            );


        return $family
            ? $this->normalize_family(
                $family
            )
            : null;
    }


    /**
     * Familjer där personen är partner/förälder.
     */
    public function get_spouse_families(
        $tree_id,
        $external_person_id
    ) {

        global $wpdb;

        $profile =
            $this->get_profile(
                $tree_id,
                $external_person_id
            );


        if ( ! $profile ) {
            return array();
        }


        $members =
            jfa_native_family_members_table_name();

        $families =
            jfa_native_families_table_name();


        $rows =
            $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT f.*
                     FROM {$members} m
                     INNER JOIN {$families} f
                        ON f.id = m.family_id
                     WHERE m.person_post_id = %d
                       AND m.role = 'partner'
                       AND m.source_active = 1
                       AND f.source_active = 1
                     ORDER BY f.id ASC",
                    $profile->ID
                ),
                ARRAY_A
            );


        $result =
            array();


        foreach ( (array) $rows as $row ) {

            $family =
                $this->normalize_family(
                    $row
                );


            if ( $family ) {
                $result[] = $family;
            }
        }


        return $result;
    }


    /**
     * Barn i en familj.
     */
    public function get_children(
        $tree_id,
        $external_family_id
    ) {

        global $wpdb;

        $family =
            $this->get_family_row(
                $tree_id,
                $external_family_id
            );


        if ( ! is_array( $family ) ) {
            return array();
        }


        $members =
            jfa_native_family_members_table_name();


        $rows =
            $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT *
                     FROM {$members}
                     WHERE family_id = %d
                       AND role = 'child'
                       AND source_active = 1
                     ORDER BY
                        sort_order ASC,
                        id ASC",
                    absint(
                        $family['id']
                    )
                ),
                ARRAY_A
            );


        $children =
            array();


        foreach ( (array) $rows as $row ) {

            $post_id =
                isset(
                    $row['person_post_id']
                )
                    ? absint(
                        $row['person_post_id']
                    )
                    : 0;


            if ( ! $post_id ) {
                continue;
            }


            $native_person_id =
                jfa_get_person_native_id(
                    $post_id
                );


            if ( $native_person_id === '' ) {
                continue;
            }


            $children[] = array(
                'provider' =>
                    'native',

                'tree_id' =>
                    'jfa',

                'external_person_id' =>
                    $native_person_id,

                'sort_order' =>
                    isset(
                        $row['sort_order']
                    )
                        ? absint(
                            $row['sort_order']
                        )
                        : 0,
            );
        }


        return $children;
    }


    /**
     * Stabil native personidentitet.
     */
    public function get_stable_person_identity(
        $person
    ) {

        if (
            ! is_array( $person )
            || empty(
                $person['external_id']
            )
        ) {
            return '';
        }


        $tree_id =
            isset(
                $person['tree_id']
            )
                ? (string)
                    $person['tree_id']
                : '';


        if ( $tree_id !== 'jfa' ) {
            return '';
        }


        return implode(
            '|',
            array(
                'native',
                'jfa',
                (string)
                    $person[
                        'external_id'
                    ],
            )
        );
    }
}


/**
 * Registrera JFA:s native-provider.
 */
jfa_register_genealogy_provider(
    new JFA_Native_Genealogy_Provider()
);
