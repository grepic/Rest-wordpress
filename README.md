# rest-wordpress

Modular WordPress starter for restaurants, bars, cafés and venue groups. Every
feature is its own plugin, switched on per project.

*Česky níže.*

## Features

Built for US restaurants by default: Settings → General → Restaurant market sets USD, the 9 major allergens and the 12-hour clock (Europe and Czech Republic are the other choices).

| Plugin | What it adds |
|---|---|
| rest-core | Content model, field boxes, REST meta, feature switchboard, site profiles, WP-CLI (`wp restaurant`) |
| rest-security (required) | Hardening baseline, login attempt limiting |
| rest-venues | Locations with address, hours ("Mon–Thu 11am–10pm" or 24-hour), contacts, cuisine, price range, accessibility, map, video, social links, Restaurant/BarOrPub structured data, `[rest_venue_info]`, `[rest_other_venues]`, `[rest_open_now]` („Open now · closes 10 PM“, holiday hours from Notices) |
| rest-menus | Brunch, lunch, dinner, happy hour, kids, dessert, drinks, catering, daily and seasonal menus with "served" times, optional PDF and dates from/to; `[rest_menus kind="happy_hour"]` |
| rest-reservations | One phone-friendly form for tables, gift cards, private events, catering and apartments: no CAPTCHA (honeypot and timing), email to the venue, confirmation to the guest, requests kept in the admin, JSON endpoint `POST /wp-json/rest-site/v1/requests` |
| rest-vouchers | Gift cards (eGift or physical) with amount, validity and a balance link, sold through your Toast, Square or Clover gift card page or the form; `[rest_vouchers]` |
| rest-spaces | Private dining and buyouts: seated/standing capacity, size, amenities, price or food and beverage minimum, floor plan; `[rest_spaces]` |
| rest-apartments | Apartments: guests, beds, size, amenities, price, booking link; `[rest_apartments]` |
| rest-dishes | Dishes and drinks with price, portion, calories, the 9 US major allergens ("Contains: milk, wheat") or the 14 EU ones, diet labels (vegan, gluten free, halal, kosher…), raw or undercooked advisory and the allergy notice; optional nutrition facts (sodium, fat, carbs, sugars, protein); guest filter „leave out peanuts / show only vegan“ (dishes without allergen data are left out); MenuItem structured data with USD prices |
| rest-events | Tastings, live music, special dinners: date, price, booking link, Event structured data |
| rest-notices | Holiday hours, closures and a site-wide banner; special opening hours in structured data |
| rest-ordering | Own online ordering first (Toast, Square, ChowNow, Olo), then DoorDash, Uber Eats, Grubhub and ezCater catering; pickup hours, curbside, delivery note; outside booking (OpenTable, Resy, Tock, SevenRooms, Yelp) and waitlist; booking and ordering widgets in the page, framed only from those services' own https domains; OrderAction in structured data |
| rest-catering | Catering packages: serves, price per person or tray, minimum, lead time, order link or catering inquiry; `[rest_catering]` |
| rest-team | Chef and team pages: role, venue, bio, awards, Instagram; `[rest_team]` with Person structured data |
| rest-faq | Guest questions by topic (parking, dress code, kids, dogs, accessibility, corkage); `[rest_faq]` with FAQPage structured data |
| rest-press | Press mentions and awards, awards first; `[rest_press]`, awards in the Restaurant structured data |
| rest-reviews | "Review us" links to Google, Yelp, Tripadvisor, OpenTable and guest quotes published only with consent; `[rest_reviews]` |
| rest-loyalty | Rewards program block with a Join link to your POS loyalty (Toast, Square, Thanx, Punchh); `[rest_loyalty]` |
| rest-seo | Automatic titles, descriptions, canonical links, Open Graph and X cards, a share image made from the title, breadcrumbs and schema.org per content type, clean XML sitemap, a "Search and sharing" box to override; opening hours as OpeningHoursSpecification, the group with all venues, a search check on every venue |
| rest-media | Alt text, title and caption filled in on upload (photo data, page, file name, optional AI), Media → To check list for alt text and video captions |
| rest-performance | WebP or AVIF uploads, card and share image sizes, responsive sizes, caching headers, inlined small CSS, deferred scripts, no emoji scripts |
| rest-jobs | Jobs with JobPosting structured data |
| rest-newsletter | Newsletter with double opt-in, unsubscribe, CSV, webhook, JSON endpoint |
| rest-analytics | GA4 with consent banner and Consent Mode v2 |
| rest-multilingual | English and Spanish (or any language) through Polylang or WPML, language switcher |

**rest-base** is a quiet block theme: reservations and vouchers sit side by side
in the header, every venue page uses the same headings in the same order
(visit us, today's menu, menus, booking, vouchers, venue hire, apartments,
other venues). Czech translations for the theme and plugins are in
`rest-base/languages` (build them with `python3 tools/make_mo.py`).

### Profiles

`full` (every feature on), `single-restaurant`, `restaurant-group`, `fast-casual`, `bar-and-events`:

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

## Designy

Šablona má 4 designy se stejným HTML. Přepínají se ve WordPressu v Vzhled → Editor → Styly (výchozí je v theme.json, další v styles/). Barvy a písma odpovídají Next.js šabloně a každý design splňuje kontrast WCAG 2.1 AA (tests/unit/DesignsTest.php).
