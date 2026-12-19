# Design: test.dbaasltd.com revamp (v3)

Approved look for the rebuild. `screenshots/` shows every page in full; `mockups/` has the same pages as plain
HTML + CSS (open them in a browser; links between them work, images load from `../../assets/`).
The mockups use inline styles because they came from a design canvas: rebuild them as Tailwind components.

| File | Page |
| --- | --- |
| 00-Sitemap | All 42 URLs grouped by template (reference only, not a site page) |
| 01-Home / 10-Home-Phone-360 | Home, desktop and 360 px phone |
| 02-About | About and company profile |
| 03-IT-Services | IT services hub (also /cloud-computing) |
| 04-Web-Services | Web services hub |
| 05-Service-Detail-Managed-IT | Service detail template (22 service URLs) |
| 06-Careers / 11-Careers-Phone-360 | Careers with filter tabs and expandable roles |
| 07-Accreditations | Certificates and the certificate request form |
| 08-Contact | Contact and get a quote |
| 09-Policy-GDPR | Policy and statement template (10 URLs) |

Interactive parts are shown in their default state: FAQ accordion (first item open), careers filter ("All roles")
with the first role expanded, mobile menu closed.

## Colour tokens

| Token | Hex | Use |
| --- | --- | --- |
| deep | #23072D | Top bar, home hero, dark bands, footer, CTA band |
| deep-card | #33103F | Cards and picture slots on dark |
| deep-line | #4A2357 | Borders and rules on dark |
| brand | #813A96 | Primary buttons, links, icons, eyebrows |
| brand-hover | #6A2C7D | Primary button hover |
| link-hover | #5F2870 | Text link hover |
| lilac | #E2C2EE | Accent text on dark (hero second line, eyebrows on dark) |
| ink | #171129 | Headings |
| body | #4B4558 | Body text |
| muted | #6B6578 | Secondary text, captions |
| on-dark | #E6D7EE / #CDB8D8 | Body text on dark |
| tint | #F8EFFB | Light sections, icon chips |
| tint-2 | #F1E4F6 | Tile borders, tags |
| tile | #FBF6FD | Service tiles (home "all services") |
| slot | #ECDDF3 | Picture slot placeholder |
| line | #E9DDEF | Card borders, dividers |
| field-line | #D9C9E1 | Form field borders |

## Type

- Headings: Plus Jakarta Sans 700 to 800, letter-spacing about -0.02em. Body: Inter 400 to 600.
- Home h1 68 px / 1.04; inner page h1 58 px / 1.07; policy h1 52 px / 1.08 (`text-h1-doc`); h2 42 px / 1.15; card titles 19 to 24 px; body 17 px / 1.6; small 15 px.
- At 640 px and below: h1 38 px, h2 29 px, lead 17 px.
- Eyebrow: 13 px, 700, uppercase, letter-spacing 0.12em, brand colour (lilac on dark).

## Layout

- Container max 1280 px with 24 px side padding. Section padding 104 px (96 on some), 64 px at 640 px and below.
- Breakpoints used: 1000 px (desktop nav hides, mobile menu shows, stats card goes 2 x 2) and 640 px (phone sizes).
- Radii: 28 px large panels and forms, 24 px cards, 18 px logo tiles, 14 px icon chips and service tiles, pills fully round.
- Shadow (stats card only): `0 28px 60px -28px rgba(35, 7, 45, 0.45)`. Everything else is flat with 1 px borders.
- Card hover: border turns brand, slight lift. Service tile hover: white background, brand border, arrow button filled brand.

## Components seen in the mockups

TopBar (email, phone, "Enquiries answered within 3 hours"), sticky Header with Get a quote button, mobile menu,
Breadcrumb, Hero (dark on Home, tint on inner pages, picture slot on the right), StatsCard straddling the hero edge,
BadgeStrip (ISO, Cyber Essentials Plus, Living Wage, Disability Confident), value cards with numbered icon chips,
two-column "engine" lists, cloud partner cards (AWS, Azure, Oracle, Google), service tiles with round arrow buttons,
ProcessSteps on dark ("STEP" label + 38 px number at 40% opacity), client LogoGrid, partner pills, SLA tables,
FAQ accordion, careers filter tabs and expandable roles, forms with "(required)" on the label line, policy page with
contents list and PDF download, CTA band, Footer (columns, badges, G-Cloud and CCS logos, policy links),
StickyPhoneBar (Call us / Get a quote) on phones.

## Icons

`icons/` has the 36 line icons of the mockups as SVG files: 24 x 24, stroke `currentColor` at 1.8 px, round caps and joins, no
fill. `menu` and `close` use 2 px. The file name is the name used in the content. `menu`, `close`, `plus`, `minus` and
`chevron-down` are for the interface (header, accordion, drop-downs) and are not offered to editors.

## Assets

Real files are in `/assets` (logos, badges, client and cloud logos), taken from test.dbaasltd.com. The logos are
small rasters: ask the client for a vector logo. Grey "picture slot" boxes need photos from the client.
