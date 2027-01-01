<?php

defined('ABSPATH') || exit;

/**
 * Picks the booking engine.
 *
 * Only the built-in engine ships. 1.0.0 also had placeholder bridges for other
 * booking plugins; they returned no slots and saved no bookings, so they are gone.
 */
final class WRB_Compat
{
    public static function resolve_engine(): WRB_Engine_Interface
    {
        return new WRB_Native_Engine;
    }
}
