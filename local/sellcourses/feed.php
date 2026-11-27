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
 * Public JSON feed of courses and dates for the website widget.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// phpcs:ignore moodle.Files.RequireLogin.Missing -- Public read-only feed, turned on in Settings.
require(__DIR__ . '/../../config.php');

use local_sellcourses\local\brands;
use local_sellcourses\local\catalogue;

$brand = optional_param('brand', '', PARAM_ALPHANUMEXT);
$code = optional_param('product', '', PARAM_TEXT);
$limit = min(20, max(1, optional_param('limit', 6, PARAM_INT)));

// CORS: answer only the origins the admin allowed.
// Reading the Origin header is the only way to answer CORS for a list of sites; it is only echoed back on an exact match.
$origin = clean_param($_SERVER['HTTP_ORIGIN'] ?? '', PARAM_URL);
$allowed = array_filter(array_map('trim', preg_split('/[\s,]+/', (string)get_config('local_sellcourses', 'feedorigins'))));
if ($origin !== '' && (in_array('*', $allowed) || in_array(rtrim($origin, '/'), array_map(fn($a) => rtrim($a, '/'), $allowed)))) {
    header('Access-Control-Allow-Origin: ' . (in_array('*', $allowed) ? '*' : $origin));
    header('Vary: Origin');
}
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: public, max-age=120');
header('X-Content-Type-Options: nosniff');

if (!get_config('local_sellcourses', 'feedenabled')) {
    http_response_code(404);
    echo json_encode(['error' => 'disabled']);
    die();
}
$brandid = null;
if ($brand !== '') {
    $b = brands::by_shortname($brand);
    $brandid = $b ? (int)$b->id : -1;
}
$PAGE->set_context(context_system::instance());
// Anonymous visitors read the public feed; a signed-in user still gets the usual session checks.
if (isloggedin() && !isguestuser()) {
    require_login(null, false);
}
echo json_encode(catalogue::feed($brandid, $code, $limit), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
