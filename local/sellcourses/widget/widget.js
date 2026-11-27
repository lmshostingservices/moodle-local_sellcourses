// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Sell Courses website widget: shows courses and live dates from a Moodle site on any web page.
 *
 * Usage: <script src="https://moodle.example/local/sellcourses/widget/widget.js" data-brand="" data-limit="4" async></script>
 * Optional attributes: data-target (element id), data-product (code), data-accent (#hex), data-title.
 *
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
(function() {
    'use strict';
    var script = document.currentScript;
    if (!script) {
        return;
    }
    var d = script.dataset;
    var base = script.src.replace(/\/widget\/widget\.js.*$/, '');
    var accent = /^#[0-9a-fA-F]{3,8}$/.test(d.accent || '') ? d.accent : '#0f6cbf';
    var host = d.target ? document.getElementById(d.target) : null;
    if (!host) {
        host = document.createElement('div');
        script.parentNode.insertBefore(host, script.nextSibling);
    }
    var root = host.attachShadow ? host.attachShadow({mode: 'open'}) : host;

    var css = ':host{all:initial;display:block}' +
        '.w{font-family:"Noto Sans",system-ui,-apple-system,"Segoe UI",sans-serif;color:#1d2125;--a:' + accent + '}' +
        '.h{font-size:20px;font-weight:600;letter-spacing:-.01em;margin:0 0 12px}' +
        '.g{display:grid;gap:16px;grid-template-columns:repeat(auto-fill,minmax(260px,1fr))}' +
        '.c{background:#fff;border:1px solid #e1e4e8;border-radius:12px;padding:20px;' +
        'box-shadow:0 1px 2px rgba(16,24,40,.06),0 1px 3px rgba(16,24,40,.08);display:flex;flex-direction:column;gap:10px}' +
        '.k{font-size:12px;font-weight:600;color:var(--a);letter-spacing:.04em;text-transform:uppercase}' +
        '.n{font-size:17px;font-weight:600;line-height:1.3;margin:0}' +
        '.m{font-size:13px;color:#6a737b}' +
        '.p{font-size:20px;font-weight:600}' +
        '.dl{list-style:none;margin:0;padding:0;display:flex;flex-direction:column;gap:6px}' +
        '.dl a{display:flex;justify-content:space-between;gap:8px;align-items:center;padding:8px 10px;border:1px solid #eceef1;' +
        'border-radius:8px;text-decoration:none;color:inherit;font-size:13px;transition:border-color .15s,background .15s}' +
        '.dl a:hover{border-color:var(--a);background:#f7f8fa}' +
        '.dl a:focus-visible{outline:2px solid var(--a);outline-offset:2px}' +
        '.b{font-size:11px;font-weight:600;border-radius:999px;padding:2px 8px;white-space:nowrap}' +
        '.b-open{background:#e6f2e6;color:#2b6328}.b-fewleft{background:#fdf1dd;color:#7a4d06}' +
        '.b-full{background:#f9e1de;color:#9e2618}.b-lm{background:#fde7f3;color:#a3135f}' +
        '.btn{margin-top:auto;display:inline-block;text-align:center;background:var(--a);color:#fff;text-decoration:none;' +
        'font-weight:500;font-size:14px;border-radius:8px;padding:9px 14px}' +
        '.btn:focus-visible{outline:2px solid var(--a);outline-offset:2px}' +
        '.e{color:#6a737b;font-size:14px}' +
        '.f{font-size:12px;color:#6a737b;margin-top:10px}' +
        '@media (prefers-color-scheme:dark){.w.auto{color:#e8eaed}.w.auto .c{background:#161a1f;border-color:#2c333a}' +
        '.w.auto .dl a{border-color:#2c333a}.w.auto .dl a:hover{background:#1c2127}}';

    var el = function(tag, cls, text) {
        var e = document.createElement(tag);
        if (cls) {
            e.className = cls;
        }
        if (text !== undefined) {
            e.textContent = text;
        }
        return e;
    };
    var money = function(v, cur) {
        try {
            return new Intl.NumberFormat('en-AU', {style: 'currency', currency: cur || 'AUD'}).format(v);
        } catch (e) {
            return '$' + Number(v).toFixed(2);
        }
    };

    var style = document.createElement('style');
    style.textContent = css;
    root.appendChild(style);
    var wrap = el('div', 'w' + (d.theme === 'auto' ? ' auto' : ''));
    root.appendChild(wrap);
    wrap.appendChild(el('div', 'e', 'Loading courses…'));

    var q = [];
    if (d.brand) {
        q.push('brand=' + encodeURIComponent(d.brand));
    }
    if (d.product) {
        q.push('product=' + encodeURIComponent(d.product));
    }
    q.push('limit=' + encodeURIComponent(d.limit || '4'));

    fetch(base + '/feed.php?' + q.join('&'), {credentials: 'omit'})
        .then(function(r) {
            if (!r.ok) {
                throw new Error(r.status);
            }
            return r.json();
        })
        .then(function(feed) {
            wrap.textContent = '';
            if (d.title) {
                wrap.appendChild(el('h2', 'h', d.title));
            }
            if (!feed.products.length) {
                wrap.appendChild(el('div', 'e', 'No courses are on sale right now.'));
                return;
            }
            var grid = el('div', 'g');
            feed.products.forEach(function(p) {
                var card = el('div', 'c');
                card.appendChild(el('div', 'k', p.code + ' · ' + p.deliverylabel));
                card.appendChild(el('h3', 'n', p.name));
                if (p.duration) {
                    card.appendChild(el('div', 'm', p.duration));
                }
                card.appendChild(el('div', 'p', 'From ' + money(p.price, feed.currency)));
                var list = el('ul', 'dl');
                p.dates.forEach(function(s) {
                    var li = el('li');
                    var a = el('a');
                    a.href = s.bookurl;
                    a.target = '_top';
                    var left = el('span', '', s.label + (s.venue ? ' · ' + s.venue : ''));
                    var badge;
                    if (s.status === 'full') {
                        badge = el('span', 'b b-full', 'Full: join waitlist');
                    } else if (s.lastminute) {
                        badge = el('span', 'b b-lm', money(s.price, feed.currency) + ' deal');
                    } else if (s.status === 'fewleft') {
                        badge = el('span', 'b b-fewleft', s.seatsleft + ' left');
                    } else {
                        badge = el('span', 'b b-open', s.seatsleft + ' seats');
                    }
                    a.appendChild(left);
                    a.appendChild(badge);
                    li.appendChild(a);
                    list.appendChild(li);
                });
                if (!p.dates.length) {
                    list.appendChild(el('li', 'm', 'New dates coming soon'));
                }
                card.appendChild(list);
                var btn = el('a', 'btn', 'See all dates');
                btn.href = p.url;
                btn.target = '_top';
                card.appendChild(btn);
                grid.appendChild(card);
            });
            wrap.appendChild(grid);
            wrap.appendChild(el('div', 'f', feed.pricenote));
        })
        .catch(function() {
            wrap.textContent = '';
            var a = el('a', '', 'See our courses');
            a.href = base + '/index.php';
            wrap.appendChild(a);
        });
})();
