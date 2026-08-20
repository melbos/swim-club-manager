<?php
/**
 * Custom Post Type: swimclma_equipment — Club equipment inventory.
 *
 * @package SwimClub\PostTypes
 */

namespace SwimClub\PostTypes;

defined( 'ABSPATH' ) || exit;

class Equipment {

    const POST_TYPE = 'swimclma_equipment';

    const META_FIELDS = [
        '_swimclma_category'   => 'sanitize_text_field',  // fins, goggles, kickboards, etc.
        '_swimclma_price'      => 'sanitize_text_field',   // price in EUR, e.g. "7.00"
        '_swimclma_quantity'   => 'absint',                // total across all sizes — recomputed automatically when sizing is used
        '_swimclma_available'  => 'absint',                // available across all sizes — recomputed automatically when sizing is used
        '_swimclma_condition'  => 'sanitize_key',          // good|fair|poor
        '_swimclma_status'     => 'sanitize_key',          // active|inactive — inactive items are hidden from the public catalog
        '_swimclma_purchase_date' => 'sanitize_text_field',
        '_swimclma_notes'      => 'wp_kses_post',
        '_swimclma_photo_id'   => 'absint',
        '_swimclma_size_type'  => 'sanitize_key',          // ''|adult|kids — '' means no per-size sizing
        '_swimclma_size_stock' => 'SwimClub\PostTypes\Equipment::sanitize_size_stock', // slug => ['qty'=>int,'avail'=>int]
    ];

    // Adult sizing.
    const ADULT_SIZES = [ 'xs' => 'XS', 's' => 'S', 'm' => 'M', 'l' => 'L', 'xl' => 'XL' ];

    // Kids sizing — by age in years.
    const KIDS_SIZES = [
        '5'  => '5',  '6'  => '6',  '7'  => '7',  '8'  => '8',  '9'  => '9',
        '10' => '10', '11' => '11', '12' => '12', '13' => '13', '14' => '14',
    ];

    public function register(): void {
        register_post_type( self::POST_TYPE, [
            'labels'       => $this->labels(),
            'public'       => false,
            'show_ui'      => true,
            'show_in_menu' => false,
            'show_in_rest' => true,
            'supports'     => [ 'title' ],
            'rewrite'      => false,
            'capabilities' => [
                'edit_posts'             => 'manage_swimclma_equipment',
                'edit_others_posts'      => 'manage_swimclma_equipment',
                'publish_posts'          => 'manage_swimclma_equipment',
                'read_private_posts'     => 'manage_swimclma_equipment',
                'delete_posts'           => 'manage_swimclma_equipment',
                'delete_private_posts'   => 'manage_swimclma_equipment',
                'delete_published_posts' => 'manage_swimclma_equipment',
                'delete_others_posts'    => 'manage_swimclma_equipment',
                'edit_private_posts'     => 'manage_swimclma_equipment',
                'edit_published_posts'   => 'manage_swimclma_equipment',
                'create_posts'           => 'manage_swimclma_equipment',
            ],
            'map_meta_cap' => true,
        ] );

        $this->register_meta();
    }

    private function register_meta(): void {
        foreach ( self::META_FIELDS as $key => $cb ) {
            $args = [
                'single'            => true,
                'type'              => '_swimclma_size_stock' === $key ? 'array' : 'string',
                'show_in_rest'      => false,
                'sanitize_callback' => $cb,
                'auth_callback'     => fn() => current_user_can( 'manage_swimclma_equipment' ),
            ];
            if ( '_swimclma_status' === $key ) {
                $args['default'] = 'active';
            }
            register_post_meta( self::POST_TYPE, $key, $args );
        }
    }

    /**
     * Human label for a status, e.g. "Active" or "Inactive".
     */
    public static function status_label( string $status ): string {
        return match ( $status ) {
            'inactive' => __( 'Inactive', 'swim-club-manager' ),
            default    => __( 'Active',   'swim-club-manager' ),
        };
    }

    /**
     * Human label for a size type, e.g. "Adult" or "Kids".
     */
    public static function size_type_label( string $type ): string {
        return match ( $type ) {
            'adult' => __( 'Adult', 'swim-club-manager' ),
            'kids'  => __( 'Kids',  'swim-club-manager' ),
            default => '',
        };
    }

    /**
     * Human label for a single size within a type, e.g. "M" or "10y".
     */
    public static function size_label( string $type, string $slug ): string {
        $sizes = 'kids' === $type ? self::KIDS_SIZES : self::ADULT_SIZES;
        $label = $sizes[ $slug ] ?? strtoupper( $slug );
        return 'kids' === $type ? $label . __( 'y', 'swim-club-manager' ) : $label;
    }

    /**
     * Sanitize the per-size stock table submitted from the admin form:
     * slug => ['qty' => int, 'avail' => int], keyed to known adult/kids size slugs.
     * Rows where quantity is zero are dropped so the meta stays tidy.
     *
     * Available always equals quantity — nothing in this plugin decrements stock
     * automatically when an order is placed, so a separately entered "available"
     * figure was just a second number staff had to remember to fill in. Leaving it
     * blank defaulted to 0, which silently showed the item as out of stock on the
     * public catalog even though quantity was set.
     */
    public static function sanitize_size_stock( $value ): array {
        if ( ! is_array( $value ) ) {
            return [];
        }

        // Kids size keys ('5'..'14') are numeric strings — PHP normalizes them to
        // integer array keys, so array_keys() returns ints for them while
        // sanitize_key() always returns a string. Cast to string here so the
        // strict in_array() below actually matches kids sizes too.
        $allowed = array_map( 'strval', array_merge( array_keys( self::ADULT_SIZES ), array_keys( self::KIDS_SIZES ) ) );
        $clean   = [];

        foreach ( $value as $slug => $row ) {
            $slug = sanitize_key( $slug );
            if ( ! in_array( $slug, $allowed, true ) || ! is_array( $row ) ) {
                continue;
            }
            $qty = absint( $row['qty'] ?? 0 );
            if ( $qty > 0 ) {
                $clean[ $slug ] = [ 'qty' => $qty, 'avail' => $qty ];
            }
        }

        return $clean;
    }

    /**
     * Sum quantity/available across a per-size stock table.
     *
     * @return array{quantity:int, available:int}
     */
    public static function stock_totals( array $stock ): array {
        $quantity = 0;
        $available = 0;
        foreach ( $stock as $row ) {
            $quantity  += (int) ( $row['qty']   ?? 0 );
            $available += (int) ( $row['avail'] ?? 0 );
        }
        return [ 'quantity' => $quantity, 'available' => $available ];
    }

    private function labels(): array {
        return [
            'name'               => __( 'Club Equipment',              'swim-club-manager' ),
            'singular_name'      => __( 'Club Equipment Item',         'swim-club-manager' ),
            'add_new'            => __( 'Add Club Equipment',          'swim-club-manager' ),
            'add_new_item'       => __( 'Add New Club Equipment',      'swim-club-manager' ),
            'edit_item'          => __( 'Edit Club Equipment',         'swim-club-manager' ),
            'new_item'           => __( 'New Club Equipment Item',     'swim-club-manager' ),
            'view_item'          => __( 'View Club Equipment',         'swim-club-manager' ),
            'search_items'       => __( 'Search Club Equipment',       'swim-club-manager' ),
            'not_found'          => __( 'No club equipment found.',    'swim-club-manager' ),
            'not_found_in_trash' => __( 'No club equipment in trash.', 'swim-club-manager' ),
        ];
    }
}
