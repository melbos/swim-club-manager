<?php
/**
 * Public template for the membership registration form.
 *
 * Declares the render function only; Registration::render() loads this file
 * once and calls it, so the shortcode can appear more than once on a page.
 *
 * @package SwimClub\Public
 */

defined( 'ABSPATH' ) || exit;

/**
 * @param bool                 $sent   Whether a registration was just accepted.
 * @param string[]             $errors Messages to show above the form.
 * @param array<string,string> $values Submitted values, to refill the form.
 */
function swim_club_manager_render_registration( bool $sent, array $errors, array $values ): void {
    $uid     = wp_unique_id( 'swimclma-reg-' );
    $privacy = get_privacy_policy_url();

    // The form comes in four steps. Without JavaScript all four show at once;
    // with it, one at a time (public/js/swimclma-public.js).
    // name => [ label, type, required, autocomplete, hint ]
    $sections = [
        __( 'Member', 'swim-club-manager' ) => [
            'first_name'    => [ __( 'First name', 'swim-club-manager' ), 'text', true, 'off', '' ],
            'last_name'     => [ __( 'Last name', 'swim-club-manager' ), 'text', true, 'off', '' ],
            'date_of_birth' => [ __( 'Date of birth', 'swim-club-manager' ), 'date', true, 'off', '' ],
            'oib'           => [ __( 'OIB', 'swim-club-manager' ), 'text', false, 'off', __( '11 digits. Needed for the federation and payment slips; you can also give it to the club later.', 'swim-club-manager' ) ],
        ],
        __( 'Parent', 'swim-club-manager' ) => [
            'guardian_name' => [ __( 'Parent or guardian', 'swim-club-manager' ), 'text', false, 'name', __( 'Required for members under 18.', 'swim-club-manager' ) ],
            'email'         => [ __( 'Email', 'swim-club-manager' ), 'email', true, 'email', '' ],
            'phone'         => [ __( 'Phone', 'swim-club-manager' ), 'tel', true, 'tel', '' ],
            'street'        => [ __( 'Street and number', 'swim-club-manager' ), 'text', false, 'street-address', '' ],
            'city'          => [ __( 'City', 'swim-club-manager' ), 'text', false, 'address-level2', '' ],
        ],
        __( 'Programme', 'swim-club-manager' ) => [],
        __( 'Consents', 'swim-club-manager' )  => [],
    ];
    $steps    = array_keys( $sections );
    $programs = \SwimClub\Registration::programs();
    ?>
<div class="swimclma-registration" id="swimclma-registration">

    <?php if ( $sent && ! $errors ) : ?>
        <p class="sc-reg-notice sc-reg-notice--success" role="status">
            <?php esc_html_e( 'Thank you. We received your registration and the club will contact you.', 'swim-club-manager' ); ?>
        </p>
        </div>
        <?php
        return;
    endif;
    ?>

    <?php if ( $errors ) : ?>
        <div class="sc-reg-notice sc-reg-notice--error" role="alert">
            <ul>
                <?php foreach ( $errors as $error ) : ?>
                    <li><?php echo esc_html( $error ); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="<?php echo esc_url( get_permalink() . '#swimclma-registration' ); ?>">
        <input type="hidden" name="swimclma_registration_nonce"
               value="<?php echo esc_attr( wp_create_nonce( \SwimClub\Registration::ACTION ) ); ?>">

        <!-- Honeypot: left blank by people, hidden from screen readers and sighted users alike. -->
        <p class="sc-eq-hp" aria-hidden="true">
            <label>Website
                <input type="text" name="swimclma_website" tabindex="-1" autocomplete="off">
            </label>
        </p>

        <ol class="sc-reg-steps" aria-hidden="true">
            <?php foreach ( $steps as $i => $step ) : ?>
                <li<?php echo 0 === $i ? ' class="is-current"' : ''; ?>><?php echo esc_html( ( $i + 1 ) . '. ' . $step ); ?></li>
            <?php endforeach; ?>
        </ol>

        <p class="sc-reg-hint"><?php esc_html_e( 'Fields marked * are required.', 'swim-club-manager' ); ?></p>

        <?php $step = 0; foreach ( $sections as $legend => $fields ) : ++$step; ?>
        <fieldset class="sc-reg-step" data-step="<?php echo esc_attr( (string) $step ); ?>">
            <legend><?php echo esc_html( $legend ); ?></legend>
            <?php if ( 3 === $step ) : ?>
                <div class="sc-reg-radios" role="radiogroup" aria-labelledby="<?php echo esc_attr( $uid . '-level' ); ?>">
                    <p class="sc-reg-label" id="<?php echo esc_attr( $uid . '-level' ); ?>"><?php esc_html_e( 'Can the member swim?', 'swim-club-manager' ); ?></p>
                    <?php foreach ( \SwimClub\Registration::swim_levels() as $key => $label ) : ?>
                        <label class="sc-reg-radio"><input type="radio" name="swimclma_swim_level" value="<?php echo esc_attr( $key ); ?>" <?php checked( $values['swim_level'] ?? '', $key ); ?>> <?php echo esc_html( $label ); ?></label>
                    <?php endforeach; ?>
                </div>
                <?php if ( $programs ) : ?>
                    <p>
                        <label for="<?php echo esc_attr( $uid . '-program' ); ?>"><?php esc_html_e( 'Programme', 'swim-club-manager' ); ?></label>
                        <select id="<?php echo esc_attr( $uid . '-program' ); ?>" name="swimclma_program">
                            <option value=""><?php esc_html_e( 'Not sure, the coach will suggest one', 'swim-club-manager' ); ?></option>
                            <?php foreach ( $programs as $term_id => $name ) : ?>
                                <option value="<?php echo esc_attr( (string) $term_id ); ?>" <?php selected( (string) ( $values['program'] ?? '' ), (string) $term_id ); ?>><?php echo esc_html( $name ); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </p>
                <?php endif; ?>
                <?php swim_club_manager_registration_notes( $uid, $values ); ?>
            <?php elseif ( 4 === $step ) : ?>
                <?php swim_club_manager_registration_consents( $values, $privacy ); ?>
            <?php endif; ?>
            <?php if ( $fields ) : ?>
            <div class="sc-reg-grid">
                <?php foreach ( $fields as $name => [ $label, $type, $required, $autocomplete, $hint ] ) :
                    $id = $uid . '-' . $name;
                ?>
                <p>
                    <label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label . ( $required ? ' *' : '' ) ); ?></label>
                    <input type="<?php echo esc_attr( $type ); ?>"
                           id="<?php echo esc_attr( $id ); ?>"
                           name="<?php echo esc_attr( 'swimclma_' . $name ); ?>"
                           value="<?php echo esc_attr( $values[ $name ] ?? '' ); ?>"
                           maxlength="<?php echo esc_attr( (string) \SwimClub\Registration::MAX_LENGTH ); ?>"
                           autocomplete="<?php echo esc_attr( $autocomplete ); ?>"
                           <?php if ( 'oib' === $name ) : ?>inputmode="numeric"<?php endif; ?>
                           <?php if ( $hint ) : ?>aria-describedby="<?php echo esc_attr( $id . '-hint' ); ?>"<?php endif; ?>
                           <?php echo $required ? 'required' : ''; ?>>
                    <?php if ( $hint ) : ?>
                        <span class="sc-reg-hint" id="<?php echo esc_attr( $id . '-hint' ); ?>"><?php echo esc_html( $hint ); ?></span>
                    <?php endif; ?>
                </p>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
            <div class="sc-reg-nav">
                <?php if ( $step > 1 ) : ?>
                    <button type="button" class="button sc-reg-back" hidden><?php esc_html_e( 'Back', 'swim-club-manager' ); ?></button>
                <?php endif; ?>
                <?php if ( $step < count( $steps ) ) : ?>
                    <span class="sc-reg-count" hidden>
                        <?php
                        /* translators: 1: step number, 2: number of steps */
                        echo esc_html( sprintf( __( 'Step %1$d of %2$d', 'swim-club-manager' ), $step, count( $steps ) ) );
                        ?>
                    </span>
                    <button type="button" class="button wp-element-button sc-reg-next" hidden>
                        <?php
                        /* translators: %s: name of the next step */
                        echo esc_html( sprintf( __( 'Next: %s', 'swim-club-manager' ), mb_strtolower( $steps[ $step ] ) ) );
                        ?>
                    </button>
                <?php else : ?>
                    <button type="submit" class="button wp-element-button"><?php esc_html_e( 'Send registration', 'swim-club-manager' ); ?></button>
                <?php endif; ?>
            </div>
        </fieldset>
        <?php endforeach; ?>

    </form>
</div>
    <?php
}

/** The free-text note to the club, in step 3. */
function swim_club_manager_registration_notes( string $uid, array $values ): void {
    ?>
        <p>
            <label for="<?php echo esc_attr( $uid . '-notes' ); ?>"><?php esc_html_e( 'Note for the club', 'swim-club-manager' ); ?></label>
            <textarea id="<?php echo esc_attr( $uid . '-notes' ); ?>" name="swimclma_notes" rows="3"
                      maxlength="<?php echo esc_attr( (string) \SwimClub\Registration::MAX_NOTES_LENGTH ); ?>"
                      aria-describedby="<?php echo esc_attr( $uid . '-notes-hint' ); ?>"><?php echo esc_textarea( $values['notes'] ?? '' ); ?></textarea>
            <span class="sc-reg-hint" id="<?php echo esc_attr( $uid . '-notes-hint' ); ?>">
                <?php esc_html_e( 'For example, previous swimming experience. Please do not send health information here.', 'swim-club-manager' ); ?>
            </span>
        </p>

    <?php
}

/** The two consents, in step 4. */
function swim_club_manager_registration_consents( array $values, string $privacy ): void {
    ?>
        <p class="sc-reg-check">
            <label>
                <input type="checkbox" name="swimclma_show_public" value="1" <?php checked( $values['show_public'] ?? '', '1' ); ?>>
                <?php esc_html_e( 'The member\'s name and year of birth may be shown on the club website, for example in the group list. This is optional.', 'swim-club-manager' ); ?>
            </label>
        </p>
        <p class="sc-reg-check">
            <label>
                <input type="checkbox" name="swimclma_consent" value="1" required <?php checked( $values['consent'] ?? '', '1' ); ?>>
                <?php esc_html_e( 'I agree that the club may use this information to process the registration. *', 'swim-club-manager' ); ?>
            </label>
            <?php if ( $privacy ) : ?>
                <a href="<?php echo esc_url( $privacy ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Privacy policy', 'swim-club-manager' ); ?></a>
            <?php endif; ?>
        </p>

    <?php
}
