<?php
/**
 * Lightweight pagination helper for admin/public list-style tables.
 *
 * @package SwimClub
 */

namespace SwimClub;

defined( 'ABSPATH' ) || exit;

class Pagination {

    const DEFAULT_PER_PAGE = 10;

    /**
     * Read the current page number from $_GET[ $param ], defaulting to 1.
     */
    public static function current_page( string $param ): int {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only pagination link, not a form submission.
        return isset( $_GET[ $param ] ) ? max( 1, absint( $_GET[ $param ] ) ) : 1;
    }

    /**
     * Slice an array of items for the given page, clamping the page number
     * to the valid range.
     *
     * @return array{items: array, total: int, total_pages: int, current_page: int}
     */
    public static function slice( array $items, int $page, int $per_page = self::DEFAULT_PER_PAGE ): array {
        $total       = count( $items );
        $total_pages = max( 1, (int) ceil( $total / $per_page ) );
        $page        = min( max( 1, $page ), $total_pages );

        return [
            'items'        => array_slice( $items, ( $page - 1 ) * $per_page, $per_page, true ),
            'total'        => $total,
            'total_pages'  => $total_pages,
            'current_page' => $page,
        ];
    }

    /**
     * Render Previous/Next links flanking a centered "Page X of Y" indicator.
     */
    public static function render_links( string $base_url, string $param, int $current_page, int $total_pages ): void {
        if ( $total_pages <= 1 ) {
            return;
        }
        ?>
        <div class="sc-pagination tablenav-pages"
             style="margin-top:10px;display:flex;align-items:center;justify-content:space-between;gap:10px;">
            <span style="flex:1;text-align:left;">
                <?php if ( $current_page > 1 ) : ?>
                    <a class="button" href="<?php echo esc_url( add_query_arg( $param, $current_page - 1, $base_url ) ); ?>">
                        <?php esc_html_e( '‹ Previous', 'swim-club-manager' ); ?>
                    </a>
                <?php endif; ?>
            </span>
            <span class="displaying-num" style="color:#50575e;white-space:nowrap;">
                <?php
                printf(
                    /* translators: 1: current page number, 2: total number of pages */
                    esc_html__( 'Page %1$d of %2$d', 'swim-club-manager' ),
                    absint( $current_page ),
                    absint( $total_pages )
                );
                ?>
            </span>
            <span style="flex:1;text-align:right;">
                <?php if ( $current_page < $total_pages ) : ?>
                    <a class="button" href="<?php echo esc_url( add_query_arg( $param, $current_page + 1, $base_url ) ); ?>">
                        <?php esc_html_e( 'Next ›', 'swim-club-manager' ); ?>
                    </a>
                <?php endif; ?>
            </span>
        </div>
        <?php
    }
}