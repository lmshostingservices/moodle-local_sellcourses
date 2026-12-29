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
 * Shared UI helpers.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_sellcourses\local;

/**
 * Shared UI helpers: page shell, navigation pills, money and date formatting.
 */
class ui {
    /**
     * Whether the public catalogue is visible to the current user.
     *
     * @return bool
     */
    public static function catalogue_visible(): bool {
        if (isloggedin() && !isguestuser()) {
            return true;
        }
        return (bool)get_config('local_sellcourses', 'guestcatalogue');
    }

    /**
     * The catalogue title.
     *
     * @return string
     */
    public static function catalogue_title(): string {
        $title = get_config('local_sellcourses', 'cataloguetitle');
        return $title ? format_string($title) : get_string('booktraining', 'local_sellcourses');
    }

    /**
     * Format money.
     *
     * @param float $amount
     * @param string|null $currency
     * @return string
     */
    public static function money(float $amount, ?string $currency = null): string {
        $currency = $currency ?: pricing::currency();
        $symbol = in_array($currency, ['AUD', 'NZD', 'USD', 'CAD']) ? '$' : '';
        $text = $symbol . number_format($amount, 2);
        return $symbol ? $text : $text . ' ' . $currency;
    }

    /**
     * Format a session's date range.
     *
     * @param \stdClass $session
     * @return string
     */
    public static function session_dates(\stdClass $session): string {
        $day = userdate($session->timestart, get_string('strftimedaydate', 'langconfig'));
        $start = userdate($session->timestart, get_string('strftimetime', 'langconfig'));
        if ($session->timeend && userdate($session->timeend, '%Y%m%d') !== userdate($session->timestart, '%Y%m%d')) {
            return $day . ', ' . $start . ' to ' . userdate($session->timeend, get_string('strftimedatetimeshort', 'langconfig'));
        }
        $end = $session->timeend ? ' to ' . userdate($session->timeend, get_string('strftimetime', 'langconfig')) : '';
        return $day . ', ' . $start . $end;
    }

    /**
     * Admin navigation pills.
     *
     * @param string $current
     * @return array template context
     */
    public static function admin_nav(string $current): array {
        $tabs = [
            'dashboard' => '/local/sellcourses/admin/index.php',
            'sessions' => '/local/sellcourses/admin/sessions.php',
            'products' => '/local/sellcourses/admin/products.php',
            'orders' => '/local/sellcourses/admin/orders.php',
            'invoices' => '/local/sellcourses/admin/invoices.php',
            'quotes' => '/local/sellcourses/admin/quotes.php',
            'customers' => '/local/sellcourses/admin/customers.php',
            'promos' => '/local/sellcourses/admin/promos.php',
            'reports' => '/local/sellcourses/admin/reports.php',
            'setup' => '/local/sellcourses/admin/options.php',
        ];
        $aliases = ['venues' => 'setup', 'terms' => 'setup', 'brands' => 'setup', 'pricegroups' => 'setup',
            'xero' => 'setup', 'import' => 'setup', 'widget' => 'setup'];
        $current = $aliases[$current] ?? $current;
        $items = [];
        foreach ($tabs as $key => $url) {
            $items[] = [
                'label' => get_string('nav_' . $key, 'local_sellcourses'),
                'url' => (new \moodle_url($url))->out(false),
                'selected' => $key === $current,
            ];
        }
        return ['items' => $items];
    }

    /**
     * Public navigation pills.
     *
     * @param string $current
     * @return array template context
     */
    public static function public_nav(string $current): array {
        $tabs = ['catalogue' => '/local/sellcourses/index.php'];
        if (isloggedin() && !isguestuser()) {
            global $USER;
            $tabs['mybookings'] = '/local/sellcourses/mybookings.php';
            if (order_manager::user_companies((int)$USER->id)) {
                $tabs['company'] = '/local/sellcourses/company.php';
            }
        }
        $tabs['cart'] = '/local/sellcourses/cart.php';
        $items = [];
        foreach ($tabs as $key => $url) {
            $label = get_string('nav_' . $key, 'local_sellcourses');
            if ($key === 'cart' && ($count = cart::count())) {
                $label .= ' (' . $count . ')';
            }
            $items[] = ['label' => $label, 'url' => (new \moodle_url($url))->out(false), 'selected' => $key === $current];
        }
        return ['items' => $items];
    }

    /**
     * Start an admin page body: wrapper, navigation pills and the page heading.
     *
     * @param string $nav current nav key
     * @param string $eyebrow
     * @param string $title
     * @param string $lead
     * @param string $actions HTML for buttons on the right
     * @return string HTML
     */
    public static function admin_start(
        string $nav,
        string $eyebrow,
        string $title,
        string $lead = '',
        string $actions = ''
    ): string {
        global $OUTPUT;
        $hero = \html_writer::div(\html_writer::div(s($eyebrow), 'lx-eyebrow') .
            \html_writer::tag('h2', $title, ['class' => 'lx-title']) .
            ($lead !== '' ? \html_writer::tag('p', $lead, ['class' => 'lx-lead']) : ''));
        if ($actions !== '') {
            $hero .= \html_writer::div($actions, 'd-flex flex-wrap gap-2 lx-noprint');
        }
        return \html_writer::start_div('local-sellcourses') . \html_writer::div($hero, 'lx-hero') .
            $OUTPUT->render_from_template('local_sellcourses/nav', self::admin_nav($nav));
    }

    /**
     * End an admin page body.
     *
     * @return string HTML
     */
    public static function admin_end(): string {
        return \html_writer::end_div();
    }

    /**
     * An MDS button link.
     *
     * @param \moodle_url|string $url
     * @param string $label
     * @param string $variant primary, secondary, outline-primary, ghost, danger
     * @param string $icon Font Awesome class, e.g. fa-plus
     * @param string $size sm or md
     * @return string HTML
     */
    public static function button(
        $url,
        string $label,
        string $variant = 'secondary',
        string $icon = '',
        string $size = 'md'
    ): string {
        $html = ($icon ? \html_writer::tag('i', '', ['class' => 'fa ' . $icon . ' me-2',
            'aria-hidden' => 'true']) : '') . s($label);
        return \html_writer::link($url, $html, ['class' => "mds-btn btn btn-{$variant} mds-btn--size-{$size}"]);
    }

    /**
     * A one-click POST button (with sesskey) for actions that change data.
     *
     * @param \moodle_url $url action URL including its parameters
     * @param string $label
     * @param string $variant
     * @param string $icon
     * @param string $size
     * @return string HTML
     */
    public static function post_button(
        \moodle_url $url,
        string $label,
        string $variant = 'secondary',
        string $icon = '',
        string $size = 'md'
    ): string {
        $inputs = \html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
        foreach ($url->params() as $k => $v) {
            $inputs .= \html_writer::empty_tag('input', ['type' => 'hidden', 'name' => $k, 'value' => $v]);
        }
        $html = ($icon ? \html_writer::tag('i', '', ['class' => 'fa ' . $icon . ' me-2',
            'aria-hidden' => 'true']) : '') . s($label);
        $inputs .= \html_writer::tag('button', $html, ['type' => 'submit',
            'class' => "mds-btn btn btn-{$variant} mds-btn--size-{$size}"]);
        return \html_writer::tag('form', $inputs, ['method' => 'post', 'action' => $url->out_omit_querystring(),
            'class' => 'd-inline-block']);
    }

    /**
     * Filter pills (links) for a list page.
     *
     * @param \moodle_url $base
     * @param string $param
     * @param array $options value => label
     * @param string $current
     * @return string HTML
     */
    public static function filter_pills(\moodle_url $base, string $param, array $options, string $current): string {
        $html = '';
        foreach ($options as $value => $label) {
            $html .= \html_writer::link(
                new \moodle_url($base, [$param => $value]),
                s($label),
                (string)$value === $current ? ['aria-current' => 'page'] : []
            );
        }
        return \html_writer::div($html, 'lx-nav mb-0');
    }

    /**
     * Render a badge.
     *
     * @param string $status
     * @param string|null $label text to show instead of the status name
     * @return string HTML
     */
    public static function badge_html(string $status, ?string $label = null): string {
        global $OUTPUT;
        $context = self::badge($status);
        if ($label !== null) {
            $context['label'] = $label;
        }
        return $OUTPUT->render_from_template('local_sellcourses/badge', $context);
    }

    /**
     * Status badge context.
     *
     * @param string $status
     * @return array
     */
    public static function badge(string $status): array {
        $map = [
            'held' => 'warning', 'awaitingpayment' => 'warning', 'confirmed' => 'success', 'paid' => 'success',
            'booked' => 'success', 'attended' => 'info', 'cancelled' => 'secondary', 'expired' => 'secondary',
            'issued' => 'primary', 'void' => 'secondary', 'refunded' => 'secondary', 'scheduled' => 'primary',
            'full' => 'danger', 'closed' => 'secondary', 'open' => 'success', 'fewleft' => 'warning',
            'unnamed' => 'warning', 'invited' => 'info', 'overdue' => 'danger',
            'reserved' => 'info', 'requested' => 'warning', 'draft' => 'secondary', 'sent' => 'primary',
            'accepted' => 'success', 'declined' => 'secondary', 'waiting' => 'info', 'offered' => 'warning',
            'lastminute' => 'warning', 'ok' => 'success', 'error' => 'danger', 'active' => 'success',
            'inactive' => 'secondary', 'consolidated' => 'info', 'group' => 'info',
        ];
        return [
            'label' => get_string('status_' . $status, 'local_sellcourses'),
            'variant' => $map[$status] ?? 'secondary',
        ];
    }
}
