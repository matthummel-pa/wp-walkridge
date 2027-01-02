<?php

/**
 * Walkridge Pro.
 *
 * Everything in this folder is Pro-only. Freemius removes it when it generates the
 * free version (see @fs_premium_only in style.css), and bin/build-theme-zip.sh does
 * the same for the local free zip. functions.php loads this file only when
 * walkridge_is_pro() is true.
 *
 * Pro adds:
 * - Walkridge Bookings (date and time slots, party pricing) as an installable plugin
 * - Walkridge Field Map (interactive map of your stops) as an installable plugin
 * - Tools → Block Generator (no-code custom blocks)
 */

namespace App;

defined('ABSPATH') || exit;

require_once __DIR__.'/block-generator.php';
require_once __DIR__.'/companion-plugins.php';
