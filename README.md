# rest-wordpress

Modular WordPress starter for restaurants, bars, cafés and venue groups. Every
feature is its own plugin, switched on per project.

*Česky níže.*

## Features

| Plugin | What it adds |
|---|---|
| rest-core | Content model, field boxes, REST meta, feature switchboard, site profiles, WP-CLI (`wp restaurant`) |
| rest-security (required) | Hardening baseline, login attempt limiting |
| rest-venues | Venues with address, hours, contacts, map, video, social links, Restaurant/BarOrPub structured data, `[rest_venue_info]`, `[rest_other_venues]` |
| rest-menus | À la carte, daily, drinks, seasonal and group menus with optional PDF and dates from/to; `[rest_menus kind="daily" show="full"]` |
| rest-reservations | One phone-friendly form for tables, vouchers, venue hire and apartments: no CAPTCHA (honeypot and timing), email to the venue, confirmation to the guest, requests kept in the admin, JSON endpoint `POST /wp-json/rest-site/v1/requests` |
| rest-vouchers | Gift vouchers with price and validity, `[rest_vouchers]` (order through the form or an outside shop) |
| rest-spaces | Venue hire: seated/standing capacity, size, amenities, price, floor plan; `[rest_spaces]` |
| rest-apartments | Apartments: guests, beds, size, amenities, price, booking link; `[rest_apartments]` |
| rest-dishes | Dishes and drinks with price, portion, the 14 EU allergens and diet labels, grouped into sections; MenuItem structured data |
| rest-events | Tastings, live music, special dinners: date, price, booking link, Event structured data |
| rest-notices | Holiday hours, closures and a site-wide banner; special opening hours in structured data |
| rest-ordering | Wolt, Foodora, Bolt Food or own e-shop links, takeaway hours, outside booking system (Restu, Reservio, TheFork, OpenTable) |
| rest-seo | Meta description, Open Graph, opening hours parsed into OpeningHoursSpecification, Organization with all venues, a search check on every venue |
| rest-jobs | Jobs with JobPosting structured data |
| rest-newsletter | Newsletter with double opt-in, unsubscribe, CSV, webhook, JSON endpoint |
| rest-analytics | GA4 with consent banner and Consent Mode v2 |
| rest-multilingual | Czech, English, German… through Polylang or WPML, language switcher |

**rest-base** is a quiet block theme: reservations and vouchers sit side by side
in the header, every venue page uses the same headings in the same order
(visit us, today's menu, menus, booking, vouchers, venue hire, apartments,
other venues). Czech translations for the theme and plugins are in
`rest-base/languages` (build them with `python3 tools/make_mo.py`).

### Profiles

`full` (every feature on), `single-restaurant`, `restaurant-group`, `bar-and-events`:

```bash
wp restaurant profile apply restaurant-group
wp restaurant features list
```

## Development

```bash
composer install
vendor/bin/phpunit --testsuite unit
vendor/bin/phpunit --testsuite integration   # needs MySQL, see tests/wp-tests-config.php
vendor/bin/phpcs
docker compose up -d                         # local site on http://localhost:8080
```

---

## Česky

Modulární WordPress šablona pro restaurace, bary, kavárny a skupiny podniků.
Každá funkce je samostatný plugin: podniky, menu (i denní a PDF), rezervace a
poptávky jedním formulářem vhodným pro mobil, dárkové poukazy, pronájem
prostor a apartmány. Téma rest-base má poukazy hned vedle rezervací a na
stránce každého podniku stejné nadpisy ve stejném pořadí. Čeština je součástí
tématu.
