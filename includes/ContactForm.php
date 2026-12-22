<?php
/**
 * Two small public forms that email the club:
 *
 *   [swimclma_contact_form]  name, email, message, consent.
 *   [swimclma_event_form event="Mini marathon" options="400 m|1.5 km|3 km"]
 *                            entry for a club event: name, year of birth,
 *                            race, email, and acceptance of the event rules.
 *
 * Nothing is stored on the site; the message goes to the club email set in
 * Swim Club Manager → Settings (or the site admin email), with Reply-To set
 * to the sender. A nonce, a hidden honeypot field and a per-visitor limit
 * keep automated posts out.
 *
 * @package SwimClub
 */

namespace SwimClub;

defined( 'ABSPATH' ) || exit;

class ContactForm {

    public const CONTACT = 'swimclma_contact_form';
    public const EVENT   = 'swimclma_event_form';
    private const ACTION = 'swimclma_contact';
    private const LIMIT  = 5; // Messages per visitor per hour.

    /** @var array<string,array{errors:string[],values:array<string,string>}> Last submission, by form id. */
    private static array $state = [];

    public function register(): void {
        add_shortcode( self::CONTACT, [ $this, 'contact' ] );
        add_shortcode( self::EVENT, [ $this, 'event' ] );
        add_action( 'template_redirect', [ $this, 'handle' ] );
    }

    public function contact( $atts ): string {
        $atts = shortcode_atts( [ 'subject' => '' ], (array) $atts, self::CONTACT );
        return $this->form( 'contact', [
            'name'    => [ __( 'Full name', 'swim-club-manager' ), 'text', 'name' ],
            'email'   => [ __( 'Email', 'swim-club-manager' ), 'email', 'email' ],
            'message' => [ __( 'Message', 'swim-club-manager' ), 'textarea', '' ],
        ], __( 'I agree that the club uses my details only to answer this message.', 'swim-club-manager' ),
            __( 'Send', 'swim-club-manager' ), sanitize_text_field( $atts['subject'] ) );
    }

    public function event( $atts ): string {
        $atts    = shortcode_atts( [ 'event' => '', 'options' => '', 'label' => '' ], (array) $atts, self::EVENT );
        $options = array_values( array_filter( array_map( 'trim', explode( '|', sanitize_text_field( $atts['options'] ) ) ) ) );
        $fields  = [
            'name' => [ __( 'Full name', 'swim-club-manager' ), 'text', 'name' ],
            'year' => [ __( 'Year of birth', 'swim-club-manager' ), 'year', 'off' ],
        ];
        if ( $options ) {
            $fields['choice'] = [ sanitize_text_field( $atts['label'] ) ?: __( 'Race', 'swim-club-manager' ), 'select', '', $options ];
        }
        $fields['email'] = [ __( 'Email', 'swim-club-manager' ), 'email', 'email' ];

        return $this->form( 'event', $fields,
            __( 'For a participant under 18 the parent sends the entry and accepts the event rules.', 'swim-club-manager' ),
            __( 'Send entry', 'swim-club-manager' ), sanitize_text_field( $atts['event'] ) );
    }

    /**
     * @param array<string,array> $fields name => [ label, type, autocomplete, options? ]
     */
    private function form( string $kind, array $fields, string $consent, string $button, string $topic ): string {
        $id    = 'swimclma-' . $kind . '-' . substr( md5( $kind . $topic ), 0, 6 );
        $state = self::$state[ $id ] ?? [ 'errors' => [], 'values' => [] ];
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a flag set by our own redirect.
        $sent  = isset( $_GET['swimclma_sent'] ) && sanitize_key( $_GET['swimclma_sent'] ) === $id;

        ob_start();
        ?>
<div class="swimclma-contact swimclma-contact--<?php echo esc_attr( $kind ); ?>" id="<?php echo esc_attr( $id ); ?>">
    <?php if ( $sent ) : ?>
        <p class="sc-reg-notice sc-reg-notice--success" role="status">
            <?php echo esc_html( 'event' === $kind ? __( 'Thank you, your entry was sent. The club confirms it by email.', 'swim-club-manager' ) : __( 'Thank you, your message was sent. The club answers by email.', 'swim-club-manager' ) ); ?>
        </p>
    <?php else : ?>
        <?php if ( $state['errors'] ) : ?>
            <div class="sc-reg-notice sc-reg-notice--error" role="alert"><ul>
                <?php foreach ( $state['errors'] as $error ) : ?><li><?php echo esc_html( $error ); ?></li><?php endforeach; ?>
            </ul></div>
        <?php endif; ?>
        <form method="post" action="<?php echo esc_url( get_permalink() . '#' . $id ); ?>">
            <input type="hidden" name="swimclma_form" value="<?php echo esc_attr( $id ); ?>">
            <input type="hidden" name="swimclma_kind" value="<?php echo esc_attr( $kind ); ?>">
            <input type="hidden" name="swimclma_topic" value="<?php echo esc_attr( $topic ); ?>">
            <?php wp_nonce_field( self::ACTION, 'swimclma_contact_nonce' ); ?>
            <p class="sc-eq-hp" aria-hidden="true"><label>Website <input type="text" name="swimclma_website" tabindex="-1" autocomplete="off"></label></p>
            <div class="sc-contact-grid">
            <?php foreach ( $fields as $name => $field ) :
                [ $label, $type, $auto ] = $field;
                $fid   = $id . '-' . $name;
                $value = $state['values'][ $name ] ?? '';
            ?>
                <p class="sc-contact-field sc-contact-field--<?php echo esc_attr( $name ); ?>">
                    <label for="<?php echo esc_attr( $fid ); ?>"><?php echo esc_html( $label ); ?></label>
                    <?php if ( 'textarea' === $type ) : ?>
                        <textarea id="<?php echo esc_attr( $fid ); ?>" name="swimclma_<?php echo esc_attr( $name ); ?>" rows="5" maxlength="3000" required><?php echo esc_textarea( $value ); ?></textarea>
                    <?php elseif ( 'select' === $type ) : ?>
                        <select id="<?php echo esc_attr( $fid ); ?>" name="swimclma_<?php echo esc_attr( $name ); ?>" required>
                            <?php foreach ( $field[3] as $option ) : ?>
                                <option <?php selected( $value, $option ); ?>><?php echo esc_html( $option ); ?></option>
                            <?php endforeach; ?>
                        </select>
                    <?php elseif ( 'year' === $type ) : ?>
                        <input id="<?php echo esc_attr( $fid ); ?>" type="text" inputmode="numeric" pattern="(19|20)[0-9]{2}" maxlength="4"
                               name="swimclma_<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>"
                               placeholder="<?php echo esc_attr( sprintf( /* translators: %s: example year */ __( 'e.g. %s', 'swim-club-manager' ), (string) ( (int) wp_date( 'Y' ) - 12 ) ) ); ?>" required>
                    <?php else : ?>
                        <input id="<?php echo esc_attr( $fid ); ?>" type="<?php echo esc_attr( $type ); ?>" name="swimclma_<?php echo esc_attr( $name ); ?>"
                               value="<?php echo esc_attr( $value ); ?>" autocomplete="<?php echo esc_attr( $auto ); ?>" maxlength="120" required>
                    <?php endif; ?>
                </p>
            <?php endforeach; ?>
            </div>
            <p class="sc-reg-check">
                <label><input type="checkbox" name="swimclma_consent" value="1" required <?php checked( $state['values']['consent'] ?? '', '1' ); ?>> <?php echo esc_html( $consent ); ?></label>
            </p>
            <p><button type="submit" class="button wp-element-button"><?php echo esc_html( $button ); ?></button></p>
        </form>
    <?php endif; ?>
</div>
        <?php
        return (string) ob_get_clean();
    }

    public function handle(): void {
        if ( empty( $_POST['swimclma_contact_nonce'] ) || empty( $_POST['swimclma_form'] ) ) {
            return;
        }
        $id   = sanitize_key( wp_unslash( $_POST['swimclma_form'] ) );
        $kind = 'event' === sanitize_key( wp_unslash( $_POST['swimclma_kind'] ?? '' ) ) ? 'event' : 'contact';
        if ( ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['swimclma_contact_nonce'] ) ), self::ACTION ) ) {
            self::$state[ $id ] = [ 'errors' => [ __( 'The form expired. Please send it again.', 'swim-club-manager' ) ], 'values' => [] ];
            return;
        }
        $get = static fn( string $key, int $max = 120 ): string => mb_substr( sanitize_text_field( wp_unslash( $_POST[ 'swimclma_' . $key ] ?? '' ) ), 0, $max );
        $v   = [
            'name'    => $get( 'name' ),
            'email'   => sanitize_email( $get( 'email' ) ),
            'message' => mb_substr( sanitize_textarea_field( wp_unslash( $_POST['swimclma_message'] ?? '' ) ), 0, 3000 ),
            'year'    => $get( 'year', 4 ),
            'choice'  => $get( 'choice' ),
            'topic'   => $get( 'topic' ),
            'consent' => empty( $_POST['swimclma_consent'] ) ? '' : '1',
        ];

        // A filled honeypot means a bot: act as if it was sent.
        if ( ! empty( $_POST['swimclma_website'] ) ) {
            $this->done( $id );
        }

        $errors = [];
        if ( '' === $v['name'] ) {
            $errors[] = __( 'Please enter your name.', 'swim-club-manager' );
        }
        if ( ! is_email( $v['email'] ) ) {
            $errors[] = __( 'Please enter a valid email address.', 'swim-club-manager' );
        }
        if ( 'contact' === $kind && '' === trim( $v['message'] ) ) {
            $errors[] = __( 'Please write a message.', 'swim-club-manager' );
        }
        if ( 'event' === $kind && ! preg_match( '/^(19|20)\d{2}$/', $v['year'] ) ) {
            $errors[] = __( 'Please enter the year of birth, for example 2012.', 'swim-club-manager' );
        }
        if ( ! $v['consent'] ) {
            $errors[] = __( 'Please tick the consent box.', 'swim-club-manager' );
        }
        $limit_key = 'swimclma_contact_' . substr( wp_hash( sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) ) ), 0, 20 );
        $count     = (int) get_transient( $limit_key );
        if ( ! $errors && $count >= self::LIMIT ) {
            $errors[] = __( 'Too many messages from this connection. Please try again later or write to the club directly.', 'swim-club-manager' );
        }
        if ( $errors ) {
            self::$state[ $id ] = [ 'errors' => $errors, 'values' => $v ];
            return;
        }

        $club = wp_specialchars_decode( get_option( 'swimclma_club_name' ) ?: get_bloginfo( 'name' ), ENT_QUOTES );
        if ( 'event' === $kind ) {
            /* translators: 1: event name, 2: participant name */
            $subject = sprintf( __( 'Entry: %1$s – %2$s', 'swim-club-manager' ), $v['topic'] ?: $club, $v['name'] );
            $lines   = [
                __( 'Full name', 'swim-club-manager' ) . ': ' . $v['name'],
                __( 'Year of birth', 'swim-club-manager' ) . ': ' . $v['year'],
                __( 'Race', 'swim-club-manager' ) . ': ' . ( $v['choice'] ?: '—' ),
                __( 'Email', 'swim-club-manager' ) . ': ' . $v['email'],
            ];
        } else {
            /* translators: %s: sender name */
            $subject = $v['topic'] ?: sprintf( __( 'Message from the website: %s', 'swim-club-manager' ), $v['name'] );
            $lines   = [ $v['name'] . ' <' . $v['email'] . '>', '', $v['message'] ];
        }

        $to   = get_option( 'swimclma_club_email' ) ?: get_option( 'admin_email' );
        $sent = wp_mail( $to, '[' . $club . '] ' . $subject, implode( "\n", $lines ), [ 'Reply-To: ' . $v['name'] . ' <' . $v['email'] . '>' ] );
        if ( ! $sent ) {
            self::$state[ $id ] = [ 'errors' => [ __( 'The message could not be sent. Please write to the club by email.', 'swim-club-manager' ) ], 'values' => $v ];
            return;
        }
        set_transient( $limit_key, $count + 1, HOUR_IN_SECONDS );
        $this->done( $id );
    }

    private function done( string $id ): void {
        wp_safe_redirect( add_query_arg( 'swimclma_sent', $id, (string) get_permalink() ) . '#' . $id );
        exit;
    }
}
