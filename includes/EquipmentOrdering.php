<?php
/**
 * Who may order club equipment on the website, and for whom.
 *
 * Orders belong to a member, so only a logged-in account linked to one can
 * place them. Everyone else gets a link that opens their own email program:
 * there is no public form to send spam through.
 *
 * @package SwimClub
 */

namespace SwimClub;

defined( 'ABSPATH' ) || exit;

class EquipmentOrdering {

    /**
     * Active members the current account may order for.
     *
     * @return array<int,string> Member ID => name.
     */
    public static function members(): array {
        $members = [];
        foreach ( PostTypes\Member::linked_member_ids( get_current_user_id() ) as $id ) {
            $status = get_post_meta( $id, '_swimclma_status', true ) ?: 'active';
            if ( 'active' === $status ) {
                $members[ (int) $id ] = (string) get_post_field( 'post_title', $id, 'raw' );
            }
        }
        uasort( $members, [ Names::class, 'compare' ] );
        return $members;
    }

    /** How many pieces can be ordered; null when the club does not track stock for the item. */
    public static function available( int $equipment_id, string $size = '' ): ?int {
        if ( get_post_meta( $equipment_id, '_swimclma_size_type', true ) ) {
            $stock = get_post_meta( $equipment_id, '_swimclma_size_stock', true );
            return (int) ( is_array( $stock ) ? ( $stock[ $size ]['avail'] ?? 0 ) : 0 );
        }
        $available = get_post_meta( $equipment_id, '_swimclma_available', true );
        return '' === $available ? null : (int) $available;
    }

    public static function club_email(): string {
        return (string) ( get_option( 'swimclma_club_email' ) ?: get_option( 'admin_email' ) );
    }

    /** Link that opens the visitor's own email program, optionally about one item. */
    public static function inquiry_url( string $item = '' ): string {
        // Written as character codes, which browsers read and simple address harvesters do not.
        $url = 'mailto:' . antispambot( self::club_email() );
        if ( '' !== $item ) {
            /* translators: %s: equipment item name */
            $url .= '?subject=' . rawurlencode( sprintf( __( 'Question about club equipment: %s', 'swim-club-manager' ), wp_specialchars_decode( $item, ENT_QUOTES ) ) );
        }
        return $url;
    }
}
