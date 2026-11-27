<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Brands: separate catalogues and invoice details per brand.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_sellcourses\local;

/**
 * Brands: each brand has its own catalogue, colour, logo and invoice details.
 */
class brands {
    /**
     * All brands.
     *
     * @return array
     */
    public static function all(): array {
        global $DB;
        return $DB->get_records('local_sellcourses_brand', null, 'name');
    }

    /**
     * Brand menu for forms.
     *
     * @param string|null $none label for "no brand"
     * @return array
     */
    public static function menu(?string $none = null): array {
        $menu = [0 => $none ?? get_string('brand_default', 'local_sellcourses')];
        foreach (self::all() as $b) {
            $menu[$b->id] = format_string($b->name);
        }
        return $menu;
    }

    /**
     * A brand by short name.
     *
     * @param string $shortname
     * @return \stdClass|null
     */
    public static function by_shortname(string $shortname): ?\stdClass {
        global $DB;
        if ($shortname === '') {
            return null;
        }
        $brand = $DB->get_record('local_sellcourses_brand', ['shortname' => $shortname]);
        return $brand ?: null;
    }

    /**
     * Business details for invoices: the brand's own, falling back to the site settings.
     *
     * @param int $brandid
     * @return \stdClass name, abn, address, email, website, footer, colour, logourl
     */
    public static function business(int $brandid): \stdClass {
        global $DB, $SITE;
        $brand = $brandid ? $DB->get_record('local_sellcourses_brand', ['id' => $brandid]) : null;
        $site = (object)[
            'name' => get_config('local_sellcourses', 'businessname') ?: format_string($SITE->fullname),
            'abn' => (string)get_config('local_sellcourses', 'businessabn'),
            'address' => (string)get_config('local_sellcourses', 'businessaddress'),
            'email' => '', 'website' => '', 'footer' => '', 'colour' => '', 'logourl' => '',
        ];
        if (!$brand) {
            return $site;
        }
        return (object)[
            'name' => $brand->name ?: $site->name,
            'abn' => $brand->abn ?: $site->abn,
            'address' => $brand->address ?: $site->address,
            'email' => (string)$brand->email,
            'website' => (string)$brand->website,
            'footer' => (string)$brand->invoicefooter,
            'colour' => self::safe_colour((string)$brand->colour),
            'logourl' => clean_param((string)$brand->logourl, PARAM_URL),
        ];
    }

    /**
     * A hex colour or empty string.
     *
     * @param string $colour
     * @return string
     */
    public static function safe_colour(string $colour): string {
        return preg_match('/^#[0-9a-fA-F]{3,8}$/', trim($colour)) ? trim($colour) : '';
    }
}
