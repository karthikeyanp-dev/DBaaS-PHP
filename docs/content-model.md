# Content model: every field the site has

The fields of every document and section, with the labels, choices, limits and help texts that were settled in the earlier
project. It was generated from that project's CMS definitions on 15 Dec 2026. The names are the ones in
`content/site-content.json`, so this is the starting point for each `defineSection` and for the content import.

This is a reference, not a rule book. Keep the names (the import depends on them), or rename a field in the definition **and**
in the import. The quoted labels are from a form-style CMS: the click-to-edit editor can use shorter, plainer words.

## What has another name since Phase 3

The definitions in `src/sections/*/schema.ts` and `src/cms` are the truth. `src/server/prepared.ts` turns the prepared names into these:

| Here below, and in `content/site-content.json` | In the CMS |
| --- | --- |
| Hero `aside.type` and its fields | `beside`, with `image`, `video`, `poster`, `stats`, `badges`, `contactCards` next to it |
| Certificate `showInHero`, `showOnHome` | Chosen in the section: hero `badges`, badge strip `certificates` |
| `sortOrder` | The order of the list |
| Page `template` | Gone: a page is its hero and its sections |
| Service `category` | `parent`, the page above it |
| `relatedServices`, `useRelatedServices` | Service cards in the style `related`, with their own `services` |
| Service cards `showLinks` | An empty `linkLabel` draws no link |
| Process steps `numbered` with a dark panel | Variant `panel` |
| Service levels `panels` of the kind `table` or `list` | `tables` (up to three columns: `first`, `second`, `third`) and `checklists` |
| FAQ `defaultOpen` (a number) | `firstOpen` (yes or no) |
| Logo grid `showClients`, `showPartners` | `clients` and `partners`, chosen in the section |
| Trust panels `tone` | Gone: the colours follow from the order |
| `certifications` | `certificates` |
| Form `aside` | `beside`, `stepsTitle`, `steps`, `detailsTitle`, `map` |
| Call to action `file`, `fileLabel`, `flipbookUrl`, `flipbookLabel` | Two ordinary buttons |
| Certificate and logo `name` | `title` |
| Site settings and menu | Shorter names: see `src/cms/site.ts` and `src/cms/menu.ts` |

## Shared pieces

| Piece | Holds |
| --- | --- |
| section heading | `eyebrow` (small label above), `heading`, `intro` (one or two sentences below). Without a heading nothing of it is drawn, and the section's card titles become h2. |
| background | `white`, `tint` (light tint) or `deep` (dark purple). |
| anchor | An optional name for links such as `/it-services#catalogue`. Starts with a letter; letters, numbers, hyphens and underscores only. |
| link | `to` (a document, an address, an email address, a phone number or `#anchor`), `label`, `style`, `arrow`, `newTab`. A link to a document that is not published is left out. |
| link style | `primary` (solid purple), `outline`, `text`. `on-dark` in the prepared content becomes `outline`: buttons find their colours on dark backgrounds themselves. |
| picture | `file`, `alt` (description), `focalX` and `focalY`. Description and focus point belong to the place and start from those of the file. |
| hidden | Every section and every item of a list can be hidden. Visitors do not get it. |
| icon | One of the 36 drawings in `design/icons/`. The last five (menu, close, plus, minus, chevron-down) belong to the interface: do not offer them to editors. |
| SEO | `title`, `description`, `image`. The fallbacks are in `docs/site-behaviour.md`. |

A section with nothing to show (no cards, no published services, no logos) draws nothing on the website. In the editor it must
stay visible, with a hint of what is missing.

### Hero

Every page and service has exactly one. Its heading is the only h1.

- `variant`: choice; `tint` (Light tint), `dark` (Dark (deep purple)); default `tint`. "Style".
- `eyebrow`: short text. "Eyebrow". Small label above the heading, for example "About DBaaS Ltd".
- `heading`: short text; required. "Heading (H1)". The only H1 on the page. Keep it to one clear sentence.
- `accentLine`: short text. "Second line (accent colour)". Optional. Shown in lilac on dark heroes and in brand purple on light ones.
- `lead`: text. "Lead paragraph".
- `body`: text. "Body text".
- `buttons`: list of links; max 2. "Buttons".
- `aside`: group. "Side content".
  - `type`: choice; `none` (Nothing), `image` (Image), `video` (Video), `stats` (Key figures panel), `badges` (Accreditation badges), `contactCards` (Contact cards (email, call, WhatsApp)); default `none`. "Show beside the heading".
  - `image`: reference to file. "Image". Leave empty to show a tinted placeholder until a photo is uploaded.
  - `video`: reference to file. "Video file".
  - `poster`: reference to file. "Video poster image". Shown until the visitor presses play.
  - `stats`: group. "Key figures panel".
    - `title`: short text. "Panel title".
    - `items`: list; max 6. "Figures".
      - `label`: short text; required. "Label".
      - `value`: short text; required. "Value".
  - `contactCards`: list; max 4. "Contact cards". The email address, phone number and WhatsApp link come from Settings.
    - `kind`: choice; required; `email` (Email), `phone` (Call), `whatsapp` (WhatsApp). "Kind".
    - `label`: short text; required. "Label".
    - `sublabel`: short text. "Small text under the value".

> The badges are the certificates with `showInHero`. Contact cards take the address, number and link from `site`. A hero video
> loads when the visitor presses play, and its description is the name of the play button.

## Documents

### page

The main pages of the site. The page with the slug "home" is the home page (the address "/").

- `title`: short text; required. "Page title".
- `slug`: short text; required. "Address". Letters, numbers and hyphens only, for example "cloud-computing". Changing it adds a redirect by itself.
- `template`: choice; required; `home` (Home), `about` (About), `hub` (Hub or general page), `careers` (Careers), `accreditations` (Accreditations), `contact` (Contact); default `hub`. "Template". Controls the few things that differ between page types.
- `parent`: reference to page. "Parent page (for breadcrumbs)". Optional. The page that appears before this one in the breadcrumb trail.
- `hero`: hero.
- `sections`: list of sections. "Page sections". Add, reorder or remove the sections below the hero.
- `seo`: SEO.

### service

The 23 service documents. Each one also supplies the cards and links that appear elsewhere on the site.

- `title`: short text; required. "Service name".
- `slug`: short text; required. "Address". Letters, numbers and hyphens only, for example "cloud-computing". Changing it adds a redirect by itself.
- `category`: choice; required; `it` (IT services), `web` (Web and app services), `company` (Company); default `it`. "Category". Sets the breadcrumb and which list the service appears in.
- `cardTitle`: short text. "Card title". Leave empty to use the service name.
- `cardSummary`: text. "Card summary". One or two sentences.
- `icon`: icon.
- `logo`: reference to file. "Logo (for logo-style cards)". Used by the cloud partner cards (AWS, Azure, Oracle, Google).
- `hero`: hero.
- `sections`: list of sections. "Page sections". Add, reorder or remove the sections below the hero.
- `relatedServices`: list of references to service. "Related services". Shown in the "Related services" section of the page.
- `seo`: SEO.

### policy

Legal and company policies (GDPR, security, modern slavery and so on).

- `title`: short text; required. "Policy title (H1)".
- `slug`: short text; required. "Address". Letters, numbers and hyphens only, for example "cloud-computing". Changing it adds a redirect by itself.
- `eyebrow`: short text. "Eyebrow". Small line above the title, for example "Data protection policy 2025 to 2026".
- `effectiveDate`: date. "Effective from".
- `nextReview`: date. "Next review".
- `owner`: short text. "Owner". For example "Data Protection Officer".
- `version`: short text. "Version". For example "2.0".
- `body`: long text. "Policy text". Use Heading 2 for each numbered section: they build the "On this page" contents list.
- `pdf`: reference to file. "PDF download". Optional. Shows a "Download PDF" button.
- `relatedDocuments`: list. "Related documents". Optional extra downloads, for example a second statement that belongs with this policy.
  - `label`: short text; required. "Link text".
  - `file`: reference to file; required. "File".
- `seo`: SEO.

### vacancy

Roles shown on the Careers page. Set a role to "Closed" to hide it without deleting it.

- `title`: short text; required. "Job title".
- `slug`: short text; required. "Key". Vacancies have no page of their own; "Apply now" uses the key to choose the role in the CV form.
- `department`: choice; required; `engineering` (Engineering), `creative-marketing` (Creative and marketing), `operations` (Operations); default `engineering`. "Department".
- `location`: short text. "Location". For example "Remote" or "Chennai, onsite".
- `type`: short text. "Contract type". For example "Full-time".
- `summary`: text. "Summary". Shown when the role is expanded.
- `responsibilities`: list. "Responsibilities".
  - `text`: short text; required. "Responsibility".
- `requirements`: list. "Requirements".
  - `text`: short text; required. "Requirement".
- `description`: long text. "Full job description (optional)". Only needed if the role needs more than the summary above.
- `status`: choice; required; `open` (Open), `closed` (Closed); default `open`. "Status".
- `closingDate`: date. "Closing date".
- `sortOrder`: number; default `100`. "Sort order". Lower numbers appear first.

### certificate

ISO standards, security accreditations and commitments. They appear in the badge strip, the footer, the Accreditations page and the certificate request form.

- `name`: short text; required. "Name". The card title, for example "ISO 9001" or "Cyber Essentials Plus".
- `subtitle`: short text. "What it covers". Shown under the name, for example "Quality management".
- `standardCode`: short text. "Standard code". For example "ISO/IEC 27001:2022".
- `kind`: choice; required; `iso` (ISO standard), `security` (Security accreditation), `commitment` (Commitment); default `iso`. "Kind".
- `badge`: reference to file; required. "Badge image".
- `certificate`: reference to file. "Certificate (PDF)". Optional. Kept for sending verified copies; not shown publicly.
- `issuer`: short text. "Issuing body".
- `summary`: text. "Summary". One or two sentences shown on the certificate card.
- `validUntil`: date. "Valid until".
- `sortOrder`: number; default `100`. "Sort order". Lower numbers appear first.
- `showOnHome`: yes/no. "Show in the home page badge strip".
- `showInHero`: yes/no. "Show in the accreditations hero".

### logo

Client, partner, cloud and government framework logos.

- `name`: short text; required. "Name". Also used as the alt text fallback.
- `image`: reference to file. "Logo image". Required, except for partners: partner pills show the name only.
- `kind`: choice; required; `client` (Client), `partner` (Partner (vendor)), `cloud` (Cloud platform), `framework` (Government framework); default `client`. "Kind".
- `sortOrder`: number; default `100`. "Sort order". Lower numbers appear first.

### file (the `media` table)

Images, public PDFs and short videos used on the website. Every file needs a description for screen readers. The prepared values are in `content/media.json`.

- `alt`: short text; required. "Alt text". Describe the image for screen readers
- `caption`: short text. "Caption". Optional. Shown under the file where the page design allows.

## Sections

### statsCard

"Key figures card"

> Straddles the bottom edge of the hero, so it only fits as the first section.

- `stats`: list; min 2; max 4. "Figures". The white card of figures that straddles the bottom of the hero. Two to four figures.
  - `icon`: icon; required.
  - `value`: short text; required. "Value". For example "99.9%" or "< 3 hrs".
  - `label`: short text; required. "Label".
- `anchor`: anchor.

### badgeStrip

"Accreditation badge strip"

> Shows the certificates with `showOnHome`, in order. Nothing is drawn when there are none.

- `heading`: short text. "Heading (optional)". The badges come from Certificates that are ticked "Show in the home page badge strip", in sort order.
- `link`: link, always in the text style. "Link (optional)".
- `background`: background; default `tint`.
- `anchor`: anchor.

### cardsGrid

"Cards grid"

> The number in the numbered style comes from the order. The icon is optional in every style.

- `intro`: section heading.
- `variant`: choice; `icon` (Icon cards (boxed)), `numbered` (Numbered cards (01, 02 ...)), `plain` (Plain cards (no box, icon optional)), `dark` (Dark cards), `horizontal` (Horizontal icon cards); default `icon`. "Card style".
- `columns`: choice; `2`, `3`, `4`; default `3`. "Columns".
- `splitHeading`: yes/no. "Heading on the left, cards on the right".
- `cards`: list; min 1. "Cards".
  - `icon`: icon.
  - `title`: short text; required. "Title".
  - `text`: text. "Text".
  - `link`: link, always in the text style. "Link (optional)".
- `background`: background; default `white`.
- `anchor`: anchor.

### servicePortfolio

"Two-engine service portfolio"

> An item linked to a service makes the whole row a link. If that service is not published, the item stays without a link.

- `intro`: section heading.
- `engines`: list; min 2; max 2. "Engines". Exactly two.
  - `eyebrow`: short text. "Label". For example "Creative & Growth Engine".
  - `icon`: icon.
  - `title`: short text; required. "Title".
  - `text`: text. "Text".
  - `items`: list. "Items".
    - `icon`: icon.
    - `title`: short text; required. "Title".
    - `text`: text. "Text".
    - `service`: reference to service. "Links to service (optional)".
  - `link`: link, always in the text style. "Link (optional)".
- `background`: background; default `tint`.
- `anchor`: anchor.

### serviceCards

"Service cards"

> Title, text, icon and logo come from each service (`cardTitle` or `title`, `cardSummary`, `icon`, `logo`), so editing a card edits the service.
>
> With `useRelatedServices` on a service page it lists that service's `relatedServices` in the smaller related-card look with the service name.

- `intro`: section heading.
- `style`: choice; `card` (Standard cards (icon, title, summary)), `logo` (Logo cards (for cloud platforms)); default `card`. "Card style".
- `services`: list of references to service. "Services". Cards show in this order. Text and icon come from each service's card fields.
- `useRelatedServices`: yes/no. "On a service page: use its "Related services" instead". Ignored on pages. When ticked, the list above is not used.
- `showLinks`: yes/no; default yes. "Show links".
- `linkLabel`: short text; default `Read more`. "Link text". The words on each card link, for example Read more or Learn more.
- `background`: background; default `white`.
- `anchor`: anchor.

### serviceLists

"Service lists"

> Tiles show the service name. A list without published services is left out.

- `intro`: section heading.
- `lists`: list; min 1; max 2. "Lists".
  - `title`: short text; required. "List title".
  - `description`: text. "Short description".
  - `services`: list of references to service. "Services".
  - `link`: link, always in the text style. "Link (optional)".
- `background`: background; default `tint`.
- `anchor`: anchor.

### processSteps

"Process steps"

> The dark style always stands on the deep background. The other two never do: deep falls back to white.
>
> The label is used by the timeline, `aside` by the numbered style.

- `intro`: section heading.
- `variant`: choice; `dark` (Dark steps (STEP 01, 02 ...)), `timeline` (Timeline (with a label per step)), `numbered` (Numbered circles (with an optional side panel)); default `dark`. "Style".
- `stepLabel`: short text; default `Step`. "Word before the number". Shown above each number in the dark style, for example "Step".
- `steps`: list; min 1. "Steps".
  - `label`: short text. "Label (timeline only)". For example "The spark".
  - `title`: short text; required. "Title".
  - `text`: text. "Text".
- `aside`: group. "Side panel (numbered style only)". For example the "Backed by our service levels" panel on service pages.
  - `title`: short text. "Panel title".
  - `items`: list. "Figures".
    - `label`: short text; required. "Label".
    - `value`: short text; required. "Value".
- `background`: background; default `deep`.
- `anchor`: anchor.

### numberedList

"Numbered list"

- `intro`: section heading.
- `items`: list; min 1. "Items".
  - `title`: short text; required. "Title".
  - `text`: text. "Text".
- `background`: background; default `white`.
- `anchor`: anchor.

### slaTables

"Service levels (tables and lists)"

> Drawn for light backgrounds only: white or tint.
>
> After another white section the space above is smaller, as in mockup 03.

- `intro`: section heading.
- `panels`: list; min 1. "Panels". Each panel is either a table (such as incident response) or a checklist (such as change notice).
  - `title`: short text; required. "Panel title".
  - `kind`: choice; required; `table` (Table), `list` (Checklist); default `table`. "Panel type".
  - `headers`: list. "Table column headings".
    - `text`: short text; required. "Heading".
  - `rows`: list. "Table rows". Give each row one cell per column heading.
    - `cells`: list. "Cells".
      - `text`: short text; required. "Cell text".
  - `items`: list. "Checklist items".
    - `text`: short text; required. "Item".
- `background`: background; default `tint`.
- `anchor`: anchor.

### faq

"FAQ"

> `defaultOpen` says which question is open when the page loads, counted from 0. -1 means none.

- `intro`: section heading.
- `items`: list; min 1. "Questions".
  - `question`: short text; required. "Question".
  - `answer`: long text; required. "Answer".
- `defaultOpen`: number; default `0`. "Question open on load". 0 opens the first question, 1 the second, and so on. Use -1 to start with all closed.
- `background`: background; default `white`.
- `anchor`: anchor.

### logoGrid

"Client and partner logos"

> Clients need a picture. Partners show as pills, with the name when there is no picture.

- `intro`: section heading.
- `showClients`: yes/no; default yes. "Show client logos".
- `showPartners`: yes/no; default yes. "Show partner pills".
- `partnersLabel`: short text. "Label before the partner pills". For example "Collaborators and vendor partners". Logos come from Logos, by kind and sort order.
- `background`: background; default `white`.
- `anchor`: anchor.

### trustPanels

"Frameworks and vendor panels"

> Logos and badges without a picture are left out.

- `panels`: list; min 1; max 3. "Panels".
  - `title`: short text; required. "Title".
  - `intro`: text. "Introduction".
  - `logos`: list of references to logo. "Logos". For example the government frameworks.
  - `certifications`: list of references to certificate. "Certifications and commitments". Shown after the logos, for example Living Wage Employer.
  - `items`: list. "Ticked list". For example "Dell Technologies supplier".
    - `text`: short text; required. "Text".
  - `tone`: choice; `deep` (Dark (deep purple)), `tint` (Light tint); default `deep`. "Panel colour".
- `background`: background; default `white`.
- `anchor`: anchor.

### certificationGrid

"Certification cards"

> The button jumps to the section with the anchor in `requestAnchor`. Without both texts there is no button.

- `intro`: section heading.
- `certifications`: list of references to certificate. "Certifications". Leave empty to show every ISO and security certification, in sort order.
- `requestLabel`: short text; default `Request a copy`. "Button text".
- `requestAnchor`: short text; default `request`. "Button goes to section". The "Link anchor" of the request form section on this page.
- `background`: background; default `white`.
- `anchor`: anchor.

### jobBoard

"Job board"

> Lists the vacancies with status open, in order. The first is open when the page loads.
>
> Filter tabs show a count and appear only for departments that have open roles, in the order Engineering, Creative and marketing, Operations. The names come from `wording.jobs.departments`.
>
> "Apply now" goes to the CV form on the same page and chooses the role there. Without a CV form with an anchor there is no button.

- `intro`: section heading.
- `allRolesLabel`: short text; default `All roles`. "Label of the "all" filter tab".
- `emptyText`: text. "Text when there are no open roles". Open roles come from Vacancies, in sort order.
- `background`: background; default `white`.
- `anchor`: anchor.

### form

"Form"

> Fields and rules per form are in `docs/site-behaviour.md`.
>
> `aside` belongs to the contact and quote forms: numbered steps, company details from `site`, and the office map with the address as a link to a map.

- `formType`: choice; required; `contact` (Contact enquiry), `quote` (Quote request), `certificate-request` (Certificate request), `cv` (CV (Send us your CV)); default `contact`. "Form". The fields are fixed for each form. Emails go to the address set in Settings.
- `eyebrow`: short text. "Eyebrow".
- `title`: short text; required. "Heading".
- `intro`: text. "Introduction".
- `note`: short text. "Note under the introduction". For example "Usually sent within one working day". Shown with a clock icon.
- `submitLabel`: short text; default `Send`. "Submit button text".
- `successMessage`: text. "Message after sending". Leave empty to use the confirmation message for this kind of form from Wording, Emails.
- `consentLabel`: text. "Consent checkbox text". Shown next to the consent tick box. Links to the privacy and GDPR policies are added automatically.
- `aside`: group. "Side content (optional)".
  - `stepsTitle`: short text. "Steps heading". For example "What happens next".
  - `steps`: list. "Steps".
    - `title`: short text; required. "Title".
    - `text`: text. "Text".
  - `showCompanyDetails`: yes/no. "Show company details (name, number, registered office)". Taken from Settings.
  - `companyDetailsTitle`: short text; default `Company details`. "Company details heading".
  - `mapImage`: reference to file. "Office map image".
- `background`: background; default `white`.
- `anchor`: anchor.

### imageText

"Image and text"

> Not used by the prepared content, but part of the gallery.

- `intro`: section heading.
- `image`: reference to file. "Image". Leave empty to show a tinted placeholder until a photo is uploaded.
- `body`: long text. "Text".
- `buttons`: list of links; max 2. "Buttons".
- `imagePosition`: choice; `left` (Image on the left), `right` (Image on the right); default `right`. "Image position".
- `background`: background; default `white`.
- `anchor`: anchor.

### richText

"Text"

- `content`: long text; required. "Content".
- `width`: choice; `narrow` (Narrow (easier to read)), `wide` (Wide); default `narrow`. "Width".
- `background`: background; default `white`.
- `anchor`: anchor.

### video

"Video"

> Not used by the prepared content, but part of the gallery. A file wins over an address. YouTube goes through youtube-nocookie.com and Vimeo through player.vimeo.com, and nothing loads before the visitor presses play.

- `title`: short text; required. "Title". Also read out to screen reader users.
- `video`: reference to file. "Video file (MP4 or WebM)".
- `embedUrl`: short text. "Or a YouTube or Vimeo address". Used when no video file is chosen. Loads only after the visitor presses play.
- `poster`: reference to file. "Poster image". Shown before the video loads.
- `caption`: short text. "Caption".
- `background`: background; default `white`.
- `anchor`: anchor.

### cta

"Call to action"

> `panel` is the company profile panel of mockup 02. A missing file or flipbook address leaves its button out.
>
> `band` uses at most two buttons: the first solid, the second outlined.

- `variant`: choice; `band` (Band (full width, deep purple)), `panel` (Panel with cover image and download (like Company profile)); default `band`. "Style".
- `eyebrow`: short text. "Eyebrow".
- `heading`: short text; required. "Heading".
- `text`: text. "Text".
- `buttons`: list of links; max 2. "Buttons".
- `image`: reference to file. "Cover image".
- `file`: reference to file. "Download file (PDF)".
- `fileLabel`: short text; default `Download profile (PDF)`. "Download button text".
- `flipbookUrl`: short text. "Flipbook address (optional)".
- `flipbookLabel`: short text; default `View flipbook`. "Flipbook button text".
- `anchor`: anchor.

## Single records

### site

- `companyName`: short text; required. "Company name".
- `legalName`: short text. "Legal name".
- `companyNumber`: short text. "Company number".
- `vatNumber`: short text. "VAT number".
- `address`: group. "Registered address".
  - `line1`: short text. "Address line 1".
  - `line2`: short text. "Address line 2".
  - `town`: short text. "Town or city".
  - `postcode`: short text. "Postcode".
  - `country`: short text. "Country".
- `logos`: group. "Logos".
  - `onLight`: reference to file. "Logo for light backgrounds".
  - `onDark`: reference to file. "Logo for dark backgrounds (white)".
  - `icon`: reference to file. "Browser tab icon (favicon)". A square PNG or SVG, at least 48 by 48 pixels.
- `footerBlurb`: text. "Footer introduction". A sentence or two about the company, shown in the footer.
- `phone`: short text. "Phone (as shown)". For example +44 7480 080202.
- `phoneHref`: short text. "Phone link". For example tel:+447480080202. No spaces.
- `email`: email. "Public email address".
- `whatsappUrl`: short text. "WhatsApp link". For example https://wa.me/447480080202.
- `enquiriesNote`: short text. "Top bar note". For example "Enquiries answered within 3 hours".
- `socialLinks`: list. "Social links".
  - `platform`: choice; required; `linkedin` (LinkedIn), `x` (X), `facebook` (Facebook), `instagram` (Instagram), `youtube` (YouTube). "Platform".
  - `url`: short text; required. "Address".
- `formRecipients`: group. "Where form submissions are emailed". Submissions are always saved under Enquiries as well. These addresses are fixed: they are never taken from the form. If an address is empty, that kind of submission is only saved and no email is sent.
  - `contact`: email. "Contact enquiries". Fixed address; never taken from the form
  - `quote`: email. "Quote requests". Fixed address; never taken from the form
  - `careers`: email. "Careers (CVs)". Fixed address; never taken from the form
  - `certificateRequest`: email. "Certificate requests". Fixed address; never taken from the form
- `stickyBar`: group. "Sticky bar on phones".
  - `callLabel`: short text; default `Call us`. "Call button text".
  - `quoteLabel`: short text; default `Get a quote`. "Quote button text".
  - `quoteLink`: link. "Quote button destination".
- `defaultSeo`: group. "Defaults for pages without their own SEO settings".
  - `titleSuffix`: short text; default ` | DBaaS Ltd`. "Title suffix".
  - `description`: text. "Default description". A page without its own SEO description uses its introduction. This text is only used when it has no introduction either.
  - `image`: reference to file. "Default social sharing image".
- `cookieBanner`: group. "Cookie banner text". The banner is shown until a visitor chooses. It needs every heading, text and button below except those marked optional: while one of them is empty there is no banner and no optional cookies are used.
  - `heading`: short text. "Heading".
  - `body`: text. "Text".
  - `acceptLabel`: short text. "Accept button".
  - `rejectLabel`: short text. "Reject button".
  - `settingsLabel`: short text. "Settings button". Opens the window with a choice per kind of cookie.
  - `policyLink`: link. "Cookie or privacy policy link (optional)".
  - `footerLabel`: short text. "Footer link". At the bottom of every page, so that visitors can change their choice. For example "Cookie settings".
  - `preferencesHeading`: short text. "Heading of the settings window".
  - `preferencesBody`: text. "Text of the settings window (optional)".
  - `saveLabel`: short text. "Save button of the settings window".
  - `closeLabel`: short text. "Close button of the settings window (for screen readers)".
  - `alwaysOnLabel`: short text. "Text next to the essential cookies (optional)". For example "Always on".
  - `necessary`: group. "Essential cookies". Always on: the site cannot work without them.
    - `name`: short text. "Name".
    - `description`: text. "What it is for".
  - `analytics`: group. "Analytics cookies". Off until the visitor accepts. Empty the name to remove this kind from the site: it then stays off for everyone.
    - `name`: short text. "Name".
    - `description`: text. "What it is for".
  - `functional`: group. "Extra features, such as live chat". Off until the visitor accepts. Empty the name to remove this kind from the site: it then stays off for everyone.
    - `name`: short text. "Name".
    - `description`: text. "What it is for".
- `notFound`: group. "Page not found (404)". Shown when someone opens an address that does not exist on the site.
  - `heading`: short text. "Heading". The main heading, for example Page not found.
  - `text`: text. "Text". A short, friendly explanation under the heading.
  - `buttons`: list of links; max 2. "Buttons". Up to two buttons that help visitors find their way, such as the home page.

### menu

- `mainMenu`: list. "Main menu".
  - `label`: short text; required. "Label".
  - `link`: link. "Link".
  - `children`: list. "Sub-menu items (optional)". Shown in a drop-down on computers, and under the item on phones.
    - `label`: short text; required. "Label".
    - `link`: link. "Link".
    - `subItems`: list. "Items under this one (optional)". For example the cloud platforms under "Cloud computing".
      - `label`: short text; required. "Label".
      - `link`: link. "Link".
- `headerCta`: link. "Header button (Get a quote)".
- `homeLabel`: short text; default `Home`. "Home link text". The first item in the menu and the first step in breadcrumbs.
- `mobileMenu`: group. "Phone menu labels (for screen readers)".
  - `open`: short text; default `Open menu`. "Open menu button".
  - `close`: short text; default `Close menu`. "Close menu button".
  - `menu`: short text; default `Main menu`. "Menu name".
- `submenuLabel`: short text; default `{name} sub-menu`. "Sub-menu button (for screen readers)". Use {name} for the menu item, such as "IT Services".
- `skipLinkLabel`: short text; default `Skip to content`. "Skip link (for keyboard users)". The first link on every page. It appears when someone presses Tab and jumps over the menu.
- `footerColumns`: list. "Footer columns".
  - `heading`: short text; required. "Heading".
  - `links`: list. "Links".
    - `label`: short text; required. "Label".
    - `link`: link. "Link".
- `footerAccreditations`: list of references to certificate. "Accreditation badges in the footer". In the order they should appear.
- `footerFrameworks`: list of references to logo. "Government framework logos in the footer". Only logos of kind "Government framework" can be chosen.
- `policyLinks`: list. "Policy links (bottom row)".
  - `label`: short text; required. "Label".
  - `link`: link. "Link".
- `copyrightText`: short text. "Copyright text". For example "© 2026 DBaaS Limited. Company no. 11779791."
- `policiesLabel`: short text; default `Policies`. "Policies nav name".
- `accreditationsLabel`: short text; default `Accreditations`. "Accreditations name".
- `frameworksLabel`: short text; default `Government frameworks`. "Frameworks name".

### wording

- `policy`: group. "Policy pages".
  - `contents`: short text. "Contents heading". Heading above the list of sections.
  - `otherPolicies`: short text. "Other policies heading".
  - `effective`: short text. "Effective date label".
  - `nextReview`: short text. "Next review label".
  - `owner`: short text. "Owner label".
  - `version`: short text. "Version label".
  - `download`: short text. "Download button".
  - `relatedDocuments`: short text. "Related documents heading".
- `jobs`: group. "Job listings".
  - `openRolesOne`: short text. "Open roles (one)". Use {count} where the number goes.
  - `openRolesMany`: short text. "Open roles (several)". {count} is replaced by the number of open roles.
  - `filterLabel`: short text. "Name of the team filter". Read out by screen readers for the row of team buttons.
  - `viewRole`: short text. "Show details button".
  - `hideDetails`: short text. "Hide details button".
  - `apply`: short text. "Apply button".
  - `fullDescription`: short text. "Full description link".
  - `departments`: group. "Department names".
    - `engineering`: short text. "Engineering".
    - `creativeMarketing`: short text. "Creative and marketing".
    - `operations`: short text. "Operations".
- `search`: group. "Site search".
  - `linkLabel`: short text. "Search link in the header". Read out by screen readers for the magnifying glass, and shown in the phone menu. Empty it to hide the search from the header.
  - `heading`: short text. "Page heading".
  - `fieldLabel`: short text. "Label of the search field".
  - `buttonLabel`: short text. "Search button".
  - `resultsOne`: short text. "One result". Use {query} for the words searched for.
  - `resultsMany`: short text. "Several results". Use {count} for the number and {query} for the words searched for.
  - `noResults`: short text. "No results". Use {query} for the words searched for.
  - `noResultsHint`: text. "Advice when there are no results".
  - `tooShort`: short text. "Too few letters". Use {min} for the number of letters needed.
- `forms`: group. "Forms".
  - `required`: short text. "Required marker".
  - `optional`: short text. "Optional marker".
  - `selectPlaceholder`: short text. "Drop-down prompt".
  - `otherOption`: short text. "Other option".
  - `fileHint`: short text. "Hint under file fields". For example: PDF, DOC or DOCX, up to 5 MB
  - `honeypotLabel`: short text. "Label of the hidden spam trap field". Visitors normally never see this field. It is a trap for automatic form fillers, and the label is only read out if someone does reach it.
  - `consentLinks`: group. "Consent line". The tick box under the contact and quote forms, and the privacy line under the CV and certificate request forms.
    - `consentIntro`: short text. "Default text before the links". Used by contact and quote forms whose own consent text is empty. For example: I agree to be contacted by DBaaS Ltd about its services, in line with its
    - `privacyPolicy`: reference to policy. "Privacy policy page". Shown as a link in the consent line under each form.
    - `privacyLabel`: short text. "Privacy policy link text".
    - `gdprPolicy`: reference to policy. "GDPR policy page". Shown as a link in the consent line under each form.
    - `gdprLabel`: short text. "GDPR policy link text".
    - `joiner`: short text. "Word between the links".
    - `privacyNote`: short text. "Text before the privacy policy link on the CV and certificate forms". Shown above the send button. For example: To see how we use your details, read our
  - `contact`: group. "Contact and quote forms".
    - `firstName`: short text. "First name".
    - `lastName`: short text. "Last name".
    - `email`: short text. "Email".
    - `phone`: short text. "Phone".
    - `company`: short text. "Company".
    - `country`: short text. "Country".
    - `countryOptions`: list. "Country choices". The choices, in the order they are shown.
      - `label`: short text; required. "Option".
    - `serviceArea`: short text. "Service".
    - `specificService`: short text. "Specific service".
    - `message`: short text. "Message".
    - `messageHint`: short text. "Message hint".
    - `attachment`: short text. "Attachment".
  - `certificateRequest`: group. "Certificate request form".
    - `fullName`: short text. "Full name".
    - `workEmail`: short text. "Work email".
    - `phone`: short text. "Phone".
    - `organisation`: short text. "Organisation".
    - `industry`: short text. "Industry or sector".
    - `industryOptions`: list. "Industry choices". The choices, in the order they are shown.
      - `label`: short text; required. "Option".
    - `isoStatus`: short text. "ISO 27001 status".
    - `isoStatusOptions`: list. "ISO 27001 status choices". The choices, in the order they are shown.
      - `label`: short text; required. "Option".
    - `certificates`: short text. "Certificates needed".
    - `delivery`: short text. "Delivery method".
    - `deliveryOptions`: list. "Delivery choices". The choices, in the order they are shown.
      - `label`: short text; required. "Option".
  - `cv`: group. "CV form".
    - `fullName`: short text. "Full name".
    - `email`: short text. "Email".
    - `role`: short text. "Role list label".
    - `roleAny`: short text. "First choice of the role list". For example: No specific role
    - `expertise`: short text. "Field of expertise".
    - `expertiseOptions`: list. "Expertise choices". The choices, in the order they are shown.
      - `label`: short text; required. "Option".
    - `cv`: short text. "CV upload".
  - `companyDetails`: group. "Company details panel".
    - `registeredCompany`: short text. "Registered company".
    - `registrationNumber`: short text. "Company registration number".
    - `registeredOffice`: short text. "Registered office".
  - `messages`: group. "Form messages". Shown when a form is filled in wrongly or cannot be sent. Keep the words in curly brackets, such as {field}: they are replaced by the site.
    - `summaryHeading`: short text. "Error summary heading". Heading of the list of problems shown above a form.
    - `errorPrefix`: short text. "Error prefix". Read out before each error message, for example: Error:
    - `required`: short text. "Missing field". Use {field} for the name of the field.
    - `choose`: short text. "Nothing chosen (drop-down)". Use {field} for the name of the field.
    - `chooseSeveral`: short text. "Nothing ticked (tick boxes)". Use {field} for the name of the field.
    - `email`: short text. "Invalid email address".
    - `phone`: short text. "Invalid phone number".
    - `phoneForWhatsapp`: short text. "Phone number needed for WhatsApp". Shown when WhatsApp is chosen as the delivery method without a phone number.
    - `tooLong`: short text. "Text too long". Use {field} for the name of the field and {max} for the number of characters allowed.
    - `consent`: short text. "Consent box not ticked".
    - `fileRequired`: short text. "File missing". Use {field} for the name of the field.
    - `fileType`: short text. "Wrong file type".
    - `fileSize`: short text. "File too large". Use {max} for the size limit in MB.
    - `spam`: short text. "Spam check failed".
    - `rateLimit`: short text. "Too many forms sent".
    - `failed`: short text. "Form could not be sent". Shown when something unexpected goes wrong.
    - `sending`: short text. "Button text while sending".
    - `noScript`: short text. "Message when JavaScript is off".
- `emails`: group. "Emails". The words in the emails the forms send. Who receives them is set in Settings, Form recipients, not here.
  - `notification`: group. "Email to your team". Sent to the addresses in Settings, Form recipients.
    - `contactSubject`: short text. "Subject: contact enquiry". Use {name} for the sender's name.
    - `quoteSubject`: short text. "Subject: quote request". Use {name} for the sender's name.
    - `certificateSubject`: short text. "Subject: certificate request". Use {name} for the sender's name.
    - `cvSubject`: short text. "Subject: CV". Use {name} for the sender's name.
    - `intro`: text. "Introduction". First line of the email, above the details of the form.
    - `sourcePage`: short text. "Label of the "sent from page" row".
    - `attachment`: short text. "Text when a file was attached". Shown instead of the file itself, which is never emailed.
    - `openInAdmin`: short text. "Link text to the admin".
  - `confirmation`: group. "Email to the sender". A short thank-you sent to the person who filled in the form.
    - `greeting`: short text. "Greeting with a name". Use {name} for the sender's name.
    - `greetingNoName`: short text. "Greeting without a name".
    - `contactSubject`: short text. "Subject: contact enquiry".
    - `contactBody`: text. "Message: contact enquiry".
    - `quoteSubject`: short text. "Subject: quote request".
    - `quoteBody`: text. "Message: quote request".
    - `certificateSubject`: short text. "Subject: certificate request".
    - `certificateBody`: text. "Message: certificate request".
    - `cvSubject`: short text. "Subject: CV".
    - `cvBody`: text. "Message: CV".
    - `signOff`: text. "Sign-off". Use {company} for the company name.
- `serviceCategories`: group. Names of the service categories in the contact and quote forms. Added on 15 Dec 2026: in the
  earlier project these two names were fixed in the code.
  - `it`: short text. "IT services".
  - `web`: short text. "Web and app services".
