<?php
/**
 * Alphabetical order of people's names in the site's language.
 *
 * Plain string comparison puts č, ć, đ, š and ž after z.
 *
 * @package SwimClub
 */

namespace SwimClub;

defined( 'ABSPATH' ) || exit;

class Names {

    /** Compare two names; for usort(). */
    public static function compare( string $a, string $b ): int {
        // The intl PHP extension knows each language's own alphabet, but not every host has it.
        if ( class_exists( \Collator::class ) ) {
            static $collators = [];
            $locale              = get_locale();
            $collators[ $locale ] ??= new \Collator( $locale );
            $result              = $collators[ $locale ]->compare( $a, $b );
            if ( false !== $result ) {
                return $result;
            }
        }
        return strcasecmp( remove_accents( $a ), remove_accents( $b ) );
    }
}
