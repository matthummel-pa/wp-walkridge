<?php

defined('ABSPATH') || exit;

/**
 * Picks the booking engine.
 *
 * Only the built-in engine ships. 1.0.0 also had placeholder bridges for other
 * booking plugins; they returned no slots and saved no bookings, so they are gone.
 * A developer can supply a complete engine with the wrb_engine filter.
 */
final class WRB_Compat
{
    public static function resolve_engine(): WRB_Engine_Interface
    {
        $native = new WRB_Native_Engine;

        /**
         * Filter the booking engine. Anything that isn't a WRB_Engine_Interface is ignored.
         *
         * @param  WRB_Engine_Interface  $engine
         */
        $engine = apply_filters('wrb_engine', $native);

        return $engine instanceof WRB_Engine_Interface ? $engine : $native;
    }
}
