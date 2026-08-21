<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

jfa_document_start();

jfa_output_private_navigation();

?>

<main class="jfa-wrap">

    <article class="jfa-contribution-page">

        <header class="jfa-family-archive-header jfa-contribution-header">

            <h1>
                <?php
                esc_html_e(
                    'Contribute material',
                    'family-archive'
                );
                ?>
            </h1>

            <p>
                <?php
                esc_html_e(
                    'Do you have photos, documents, videos, or other material that belongs in the family archive? You can submit it here for an administrator to review.',
                    'family-archive'
                );
                ?>
            </p>

            <p>
                <?php
                esc_html_e(
                    'No material is published automatically.',
                    'family-archive'
                );
                ?>
            </p>

        </header>


        <section class="jfa-card jfa-contribution-card">

            <?php if (
                isset(
                    $_GET['jfa_contribution_sent']
                )
                && $_GET['jfa_contribution_sent']
                    === '1'
            ) : ?>

                <p>
                    <strong>
                        <?php
                        esc_html_e(
                            'Thank you! The material has been submitted.',
                            'family-archive'
                        );
                        ?>
                    </strong>
                </p>

                <p>
                    <?php
                    esc_html_e(
                        'It will be reviewed before anything is published in the family archive.',
                        'family-archive'
                    );
                    ?>
                </p>

            <?php else : ?>

            <form
                class="jfa-form"
                method="post"
                enctype="multipart/form-data"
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
                    value="jfa_submit_contribution"
                >


                <?php
                wp_nonce_field(
                    'jfa_submit_contribution',
                    'jfa_contribution_nonce'
                );
                ?>


                <p>

                    <label for="jfa_contribution_type">
                        <strong>
                            <?php
                            esc_html_e(
                                'What kind of material is this?',
                                'family-archive'
                            );
                            ?>
                        </strong>
                    </label>

                    <br>

                    <select
                        id="jfa_contribution_type"
                        name="jfa_contribution_type"
                        required
                    >

                        <option value="">
                            <?php
                            esc_html_e(
                                '— Select —',
                                'family-archive'
                            );
                            ?>
                        </option>

                        <?php foreach (
                            jfa_contribution_types()
                            as $value => $label
                        ) : ?>

                            <option
                                value="<?php
                                    echo esc_attr(
                                        $value
                                    );
                                ?>"
                            >
                                <?php
                                echo esc_html(
                                    $label
                                );
                                ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </p>


                <p>

                    <label for="jfa_contribution_title">
                        <strong>
                            <?php esc_html_e( 'Title', 'family-archive' ); ?>
                        </strong>
                    </label>

                    <br>

                    <input
                        type="text"
                        id="jfa_contribution_title"
                        name="jfa_contribution_title"
                        class="widefat"
                        required
                        placeholder="<?php
                            echo esc_attr__(
                                'Example: Photos from Grandma’s photo album',
                                'family-archive'
                            );
                        ?>"
                    >

                </p>


                <p>

                    <label for="jfa_contribution_description">
                        <strong>
                            <?php esc_html_e( 'Description', 'family-archive' ); ?>
                        </strong>
                    </label>

                    <br>

                    <textarea
                        id="jfa_contribution_description"
                        name="jfa_contribution_description"
                        rows="6"
                        class="widefat"
                        placeholder="<?php
                            echo esc_attr__(
                                'Describe what the material shows or why it may be of interest.',
                                'family-archive'
                            );
                        ?>"
                    ></textarea>

                </p>


                <p>

                    <label for="jfa_contribution_date">
                        <strong>
                            <?php esc_html_e( 'Approximate date', 'family-archive' ); ?>
                        </strong>
                    </label>

                    <br>

                    <input
                        type="text"
                        id="jfa_contribution_date"
                        name="jfa_contribution_date"
                        class="regular-text"
                        placeholder="<?php
                            echo esc_attr__(
                                'Example: around 1950 or summer 1972',
                                'family-archive'
                            );
                        ?>"
                    >

                </p>


                <p>

                    <label for="jfa_contribution_place">
                        <strong>
                            <?php esc_html_e( 'Place', 'family-archive' ); ?>
                        </strong>
                    </label>

                    <br>

                    <input
                        type="text"
                        id="jfa_contribution_place"
                        name="jfa_contribution_place"
                        class="regular-text"
                        placeholder="<?php
                            echo esc_attr__(
                                'Example: Växjö',
                                'family-archive'
                            );
                        ?>"
                    >

                </p>


                <p>

                    <label for="jfa_contribution_source">
                        <strong>
                            <?php
                            esc_html_e(
                                'Where did the material come from?',
                                'family-archive'
                            );
                            ?>
                        </strong>
                    </label>

                    <br>

                    <input
                        type="text"
                        id="jfa_contribution_source"
                        name="jfa_contribution_source"
                        class="widefat"
                        placeholder="<?php
                            echo esc_attr__(
                                'Example: Grandma Elsa’s photo album',
                                'family-archive'
                            );
                        ?>"
                    >

                </p>


                <p>

                    <label for="jfa_contribution_files">
                        <strong>
                            <?php esc_html_e( 'Files', 'family-archive' ); ?>
                        </strong>
                    </label>

                    <br>

                    <input
                        type="file"
                        id="jfa_contribution_files"
                        name="jfa_contribution_files[]"
                        multiple
                        required
                    >

                </p>


                <p>

                    <button
                        type="submit"
                        class="button"
                    >
                        <?php
                        esc_html_e(
                            'Submit material',
                            'family-archive'
                        );
                        ?>
                    </button>

                </p>


            </form>

            <?php endif; ?>

        </section>

    </article>

</main>

<?php

jfa_document_end();
