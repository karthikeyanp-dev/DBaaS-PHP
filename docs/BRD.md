# DBaaS website requirement analysis (BRD) and quote

> **Read this first.** This BRD was written on 11 Dec 2026 as the requirement analysis of test.dbaasltd.com.
> Its requirements, defects, acceptance criteria and tracking matrix still apply.
> Its "Price and timeline" section (Option 1 / Option 2, hourly rate, 6 to 8 weeks) is SUPERSEDED by docs/proposal.md
> (Package A complete CMS, 12 to 14 days, Rs 20,000). Source: https://claude.ai/artifact/UtFfGMz9JMpjEsAJYPCQ3K


Dec 11, 2026 · @Karthik Arwin

## 1. Project overview

DBaaS Software Pvt Ltd wants its website rebuilt so that the team can manage content without a developer. This document analyses the current test website, [test.dbaasltd.com](https://test.dbaasltd.com/), and sets out the requirements, gaps and acceptance criteria for the rebuild. It closes with a price and timeline for the two options in the client's questionnaire.

| Item | Detail |
| --- | --- |
| Client | DBaaS Software Pvt Ltd |
| Website analysed | test.dbaasltd.com (custom PHP site, 44 HTML pages and 3 PDFs reached) |
| Entity shown on the site | DBaaS Ltd (United Kingdom), company no. 11779791, 34 Snow Hill, Wolverhampton WV2 4AG |
| Date of analysis | 11 Dec 2026 |
| Method | Crawl of every internal link from the home page, inspection of page markup and forms, desktop review in Chrome |
| Audience for this document | DBaaS Business Analyst, then the development team |

**What was not done.** In line with the brief, no form was submitted, no content was changed and nothing was deployed. Form submission, email delivery and the backend were therefore not tested and are marked as such. Mobile and tablet layouts were not checked on real devices in this pass; they are on the testing checklist in section 15.

**ID scheme.** BR = business requirement, FR = functional, NFR = non-functional, UX = UI/UX, DEF = confirmed defect, ENH = proposed enhancement, BAQ = BA clarification required. Each item states whether it is **Existing** (observed on the site) or **Proposed** (new).

## 2. Project objectives

The rebuild must keep every genuine page and feature of the current site while making it faster, easier to manage and safer.

1. Keep all existing pages, services, policies, accreditations and careers content, with the DBaaS logo and purple brand colours.
2. Let the DBaaS team update content without a developer: fully for Option 2, and for one CMS-managed page plus careers for Option 1.
3. Generate more qualified enquiries through the contact, quote and careers forms, with every submission stored and emailed.
4. Load fast on phones: a mobile Lighthouse performance score of 95 or more and under 2 s to show the main content (Proposed targets, section 6).
5. Meet UK GDPR and PECR for cookies and personal data, and WCAG 2.1 AA for accessibility.
6. Keep search rankings by preserving URLs and redirecting the ones that change.

## 3. Existing website analysis

The test site is a hand-built PHP site with 44 pages, three working forms and no CMS. Content can only be changed by editing code. Every page carries the same heavy header, footer and three pop-ups.

### Technology observed

| Item | Observation |
| --- | --- |
| Platform | Custom PHP. Forms post to save\_contact.php, save\_landingpage.php and save\_careers.php; site search uses search.php |
| CMS | None found. /admin and /wp-admin return 404 |
| Third-party services | Google reCAPTCHA, Google Fonts, jsDelivr and cdnjs libraries, HubSpot file hosting, Vimeo and YouTube embeds, Google Maps link |
| Pages | 44 HTML pages, 3 PDF statements, 1 custom 404 page |
| Blog or news | None (/blog returns 404) |
| sitemap.xml | Lists 93 URLs on the live domain dbaasltd.com, not the test domain |
| robots.txt | Allows all crawlers on the test domain |

### Site structure

| Menu | Pages |
| --- | --- |
| Home | / |
| About Us | /about, /modern-slavery, /carbon-reduction-plan, /ethical-statement, /sustainability, /diversity-inclusion |
| IT Services | /it-services, /consulting-services, /it-managed-services, /it-governance-services, /it-support-services, /qa-testing-services, /cloud-computing, /oracle-cloud, /microsoft-cloud, /aws-cloud, /google-cloud, /saas-platform, /artificial-intelligence, /Software-services |
| Web Services | /website-services, /web-design-and-revamp, /mobile-app-development, /digital-marketing, /ecommerce-web-development, /ui-and-ux-design, /branding-and-infographic, /custom-software-development |
| Careers | /careers (job list and application form) |
| Profile | /company-profile, /accreditations, /frameworks |
| Contact Us | /contact |
| Get Quote button | /get-quote |
| Not in the menu | /branding, /web-design-and-app, /gdpr-policy, /terms, /acceptable-user-policy, /security-policy, /privacy-policy |

### Forms

| Form | Where | Fields | Spam check |
| --- | --- | --- | --- |
| Contact | /contact | First and last name, email, phone, country, company, service, sub-service, message (all required), optional file attachment, terms checkbox, plus a hidden recipient email field | Text question CAPTCHA and reCAPTCHA script |
| Quote | /get-quote | Same fields as Contact; terms checkbox not required | reCAPTCHA script |
| Careers application | /careers | Job title (hidden), name, email, phone, designation, location, message, resume (.pdf, .doc, .docx); no field marked required | reCAPTCHA script |
| Chat lead form | Pop-up on every page | Name, email, phone | Not observed |
| Site search | Header of every page | Search term | None |

### Home page load (one desktop sample in Chrome, not a lab test)

| Measure | Result |
| --- | --- |
| Requests | 136 |
| Data transferred | about 5.7 MB |
| Time to first byte | 1.3 s |
| Page fully loaded | 12.3 s |
| Largest files | Two PDF statements (339 KB and 362 KB) loaded on the home page, six accreditation logos of about 270–325 KB each, reCAPTCHA script 358 KB |

A lab Lighthouse test on mobile is part of the baseline in week 1 (DEV-01).

## 4. Business requirements

The site exists to win IT and web service enquiries from UK organisations, prove DBaaS is a trustworthy supplier and recruit staff. Target audiences seen in the content are IT and operations decision makers, public-sector buyers (Crown Commercial Service, Disability Confident and Living Wage references) and job seekers.

| ID | Requirement | Status | Source |
| --- | --- | --- | --- |
| BR-001 | Present DBaaS as a single provider of IT services and web/creative services (the "dual-engine" portfolio) | Existing | Home page |
| BR-002 | Describe each of the 20 services (13 IT, 7 web) on its own page so buyers can find the one they need | Existing | IT and Web Services menus |
| BR-003 | Capture enquiries through contact and quote forms and route them to the right team | Existing | /contact, /get-quote |
| BR-004 | Show compliance and trust: accreditations, frameworks, modern slavery, carbon reduction, ethics, sustainability, diversity statements | Existing | About and Profile menus |
| BR-005 | Advertise open roles and accept applications with a CV | Existing | /careers |
| BR-006 | Publish legal policies: GDPR, privacy, terms, acceptable use, security | Existing | Footer links |
| BR-007 | Let the DBaaS team update pages, jobs and documents without a developer | Proposed | Client brief, Option 2 (Option 1: careers and one page only) |
| BR-008 | Keep the DBaaS logo, purple brand colours and all genuine content | Proposed | Client brief |
| BR-009 | Rank in search for the services offered and keep existing rankings | Proposed | Inferred from meta descriptions on 24 pages; BA to confirm |
| BR-010 | Make it clear which legal entity and market the site serves (UK DBaaS Ltd and/or India DBaaS Software Pvt Ltd) | BA Clarification Required | Brief names the Indian company; site shows the UK company |

## 5. Functional requirements

Every feature the current site offers carries over, and Option 2 adds the content management behind it.

| ID | Requirement | Status |
| --- | --- | --- |
| FR-001 | Header with logo, main menu (Home, About Us, IT Services, Web Services, Careers, Profile, Contact Us), Get Quote button, email, phone and social links | Existing |
| FR-002 | Drop-down menus for About Us, IT Services, Web Services and Profile; on phones, a full-screen menu | Existing (phone menu to be verified) |
| FR-003 | Site search across pages | Existing (results not tested) |
| FR-004 | Contact form with service and sub-service selection, optional attachment, consent checkbox and spam protection; submission stored and emailed to a fixed address set by the admin | Existing form; storage and fixed recipient Proposed |
| FR-005 | Quote form, same as FR-004, reached from the Get Quote button | Existing |
| FR-006 | Careers page listing open roles, filterable by department (All, Engineering, Creative & Marketing, Operations) | Existing |
| FR-007 | Job application form with CV upload (.pdf, .doc, .docx, size limit to be set), linked to the role applied for | Existing |
| FR-008 | Download of PDF statements (modern slavery, human trafficking, carbon reduction plan) and the company profile | Existing |
| FR-009 | Video embeds (Vimeo, YouTube) on content pages | Existing |
| FR-010 | Cookie consent banner with Accept all, Reject all and per-category choice | Existing |
| FR-011 | Live chat widget with lead capture (name, email, phone) | Existing (backend not observed; BAQ-05) |
| FR-012 | Admin login to edit every page, service, job, document and global setting (phone, email, address, social links, menus) | Proposed, Option 2 |
| FR-013 | Admin login to manage job openings and one further page; all other pages fixed in code | Proposed, Option 1 |
| FR-014 | Admin list of form submissions and job applications with CV download, plus email alerts | Proposed |
| FR-015 | Document library: admin uploads and replaces PDFs (statements, policies, profile) without a developer | Proposed, Option 2 |
| FR-016 | 301 redirects for changed URLs, editable by admin | Proposed |
| FR-017 | Auto-generated sitemap.xml and robots.txt for the live domain | Proposed |

## 6. Non-functional requirements

All targets below are Proposed; none is stated in the client brief, so the BA should confirm them (BAQ-08).

| ID | Area | Requirement |
| --- | --- | --- |
| NFR-001 | Speed | Mobile Lighthouse performance score of 95 or more on every page template |
| NFR-002 | Speed | Largest Contentful Paint under 2.0 s, Interaction to Next Paint under 200 ms, Cumulative Layout Shift under 0.05 on mobile |
| NFR-003 | Page weight | Under 600 KB and under 30 requests per page on first load; no PDF or video loaded until the visitor asks for it |
| NFR-004 | Responsive | Works without sideways scrolling from 320 px to 1920 px wide; tested at 360, 390, 768, 1024, 1366 and 1920 px |
| NFR-005 | Accessibility | WCAG 2.1 AA: contrast, alt text, heading order, keyboard use, visible focus, labelled form fields |
| NFR-006 | Privacy | UK GDPR and PECR: non-essential cookies off until the visitor opts in; privacy notice linked from every form |
| NFR-007 | Security | HTTPS only, security headers, server-side validation on every form, file type and size checks on uploads, uploaded CVs not publicly reachable, admin protected by strong passwords and rate limiting |
| NFR-008 | Spam | Every public form protected by an invisible challenge (e.g. reCAPTCHA v3 or Cloudflare Turnstile) and a honeypot |
| NFR-009 | SEO | Unique title, meta description and one H1 per page; Open Graph tags; sitemap.xml for the live domain; test environments set to noindex |
| NFR-010 | Reliability | Nightly backups of database and uploads kept off the server for 30 days; restore tested before launch |
| NFR-011 | Browsers | Latest two versions of Chrome, Edge, Safari and Firefox, plus Safari on iOS and Chrome on Android |
| NFR-012 | Maintainability | Code in a Git repository, automated checks on every change, written handover notes |

## 7. UI/UX requirements

The current look (purple brand, white cards, clear service tiles) is a sound base; the problems are overlays, weight and consistency rather than the visual style.

| ID | Requirement | Status |
| --- | --- | --- |
| UX-001 | Keep the DBaaS logo and the purple brand palette; use one gradient consistently on buttons and bands | Existing palette, Proposed rule |
| UX-002 | One page template per page type: home, service, statement or policy, careers, contact or quote, profile | Proposed |
| UX-003 | At most one overlay on first visit: the cookie banner. The promo pop-up and auto-opening chat appear only after the visitor scrolls or clicks | Proposed |
| UX-004 | One H1 per page that matches the page's headline | Proposed |
| UX-005 | Forms ask only for what sales needs to qualify a lead; country, company and sub-service become optional (BAQ-06) | Proposed |
| UX-006 | Clear success and error messages on every form, without reloading the page | Existing on careers ("Application Submitted!"), to be checked elsewhere |
| UX-007 | Accreditation logos shown as a light badge strip, sized for display (about 20 KB each) | Proposed |
| UX-008 | Phone and email open the dialler and mail app; WhatsApp link opens WhatsApp | Existing (tel: and mailto: links present) |
| UX-009 | Touch targets at least 44 × 44 px on phones | Proposed |
| UX-010 | Consistent icon style, spacing and font sizes across all service pages | Proposed |

## 8. Page-wise requirement analysis

All 44 pages returned HTTP 200. Pages are grouped by the template they should share in the rebuild.

| Page group | Pages | Purpose | Observed | Requirement for rebuild |
| --- | --- | --- | --- | --- |
| Home | / | Introduce DBaaS, route visitors to services and enquiry | H1 reads "Branding, UI/UX, Visualisation and Design" while the headline is an H2; promo pop-up, chat and cookie banner open together; 5.7 MB | One H1 matching the headline; one overlay; under 600 KB |
| About | /about | Company story and values | No meta description | Keep content; add meta description |
| Statements | /modern-slavery, /carbon-reduction-plan, /ethical-statement, /sustainability, /diversity-inclusion | Compliance evidence for buyers | No meta descriptions; PDF versions linked | One statement template with PDF download; managed in CMS for Option 2 |
| IT services | 13 pages, /it-services overview | Explain each IT service and drive enquiries | /saas-platform has no H1; /it-managed-services and /artificial-intelligence have no meta description; /Software-services has an upper-case URL and an H1 about compliance and asset optimisation | One service template; fix H1s; lower-case URL with redirect (BAQ-04) |
| Web services | 7 pages, /website-services overview | Explain each web or creative service | /branding-and-infographic H1 reads "Software Development for Bes…"; two pages share the title "Custom Software Development Services in…" | Same service template; correct H1 and titles |
| Extra service pages | /branding, /web-design-and-app | Unclear | Not in the menu; overlap with /branding-and-infographic and /web-design-and-revamp | BAQ-03: keep, merge or redirect |
| Careers | /careers | Recruit staff | Roles listed with department filter; application form with CV upload; no field marked required | Jobs managed in CMS (both options); required fields and file size limit |
| Profile | /company-profile, /accreditations, /frameworks | Supplier credentials | No meta descriptions; accreditation logos 270–325 KB each | Badge images resized; content managed in CMS for Option 2 |
| Contact | /contact | Enquiries and company registration details | 13 required fields; hidden recipient email field in the form | Shorter form, fixed recipient on the server |
| Get quote | /get-quote | Quote requests | No H1; same fields as contact | Add H1; share the form component with contact |
| Legal | /gdpr-policy, /terms, /acceptable-user-policy, /security-policy, /privacy-policy | Legal compliance | Not in main menu; no meta descriptions | Legal template; linked in footer and from forms |
| PDFs | Modern Slavery Statement, Human Trafficking statement, Carbon Reduction Plan 2025–2026 | Downloadable evidence | Two of them load on the home page | Load only when clicked; managed in document library |

## 9. Existing issues and observations

Fifteen confirmed issues were observed, of which five are High priority: test-site indexing, cookie consent defaults, the hidden recipient field, page weight and stacked pop-ups. Untested items are listed separately so nothing is assumed to work or fail.

### Confirmed defects

| ID | Issue | Evidence | Priority |
| --- | --- | --- | --- |
| DEF-001 | Test site can be indexed by search engines, risking duplicate content against the live site | robots.txt on test.dbaasltd.com reads "Allow: /" and no noindex tag was found | High |
| DEF-002 | Analytics and personalisation cookies are switched on by default in the consent banner | Both toggles shown on at first visit; UK GDPR and PECR require opt-in | High |
| DEF-003 | Contact form sends a hidden recipient email field from the browser | Hidden input recipient\_email in the /contact form. If the server uses it, the form could be misused to send mail elsewhere (not tested) | High |
| DEF-004 | Home page is heavy and slow | 136 requests, about 5.7 MB, 12.3 s to finish loading in one desktop sample | High |
| DEF-005 | Three overlays open together on first visit (promo pop-up, chat with lead form, cookie banner) | Screenshot of home page at first load | High |
| DEF-006 | Two PDFs (701 KB together) download on every home page visit | Resource list of home page | Medium |
| DEF-007 | Accreditation logos are 268–325 KB each | Six PNG files on home page | Medium |
| DEF-008 | Wrong or missing H1 | Home H1 is a service list, not the headline; /saas-platform and /get-quote have no H1; /branding-and-infographic H1 is about software development | Medium |
| DEF-009 | Missing meta descriptions on 20 of 44 pages | About, all 5 statements, all 5 legal pages, contact, get-quote, profile pages and others | Medium |
| DEF-010 | Duplicate page title on two pages | Title "Custom Software Development Services in…" used twice | Low |
| DEF-011 | Images without alt text: about 10 on every page, up to 19 on /it-support-services | Shared header and footer images lack alt | Medium |
| DEF-012 | sitemap.xml lists the live domain (93 URLs) rather than the test site's 44 pages | sitemap.xml content | Low |
| DEF-013 | Four internal links redirect to another host | /about-us, /privacy, /contact-us and /profile-download respond with a redirect; the destination could not be confirmed from the browser | Medium |
| DEF-014 | Careers form marks no field as required | No required attribute on any field; server-side checks not tested | Medium |
| DEF-015 | Upper-case URL /Software-services | URL in IT Services menu | Low |

### Not tested (limitations)

- Form submission, confirmation emails, where submissions are stored, and server-side validation: not submitted, per the brief.
- Site search results.
- Chat widget backend: whether leads reach a person or a CRM.
- Mobile and tablet layouts on real devices.
- Backend, database, hosting, access control and admin security: no access was given.

## 10. Expected results

At launch the new site has the same pages and forms as today, with every confirmed defect fixed and the content editable by the DBaaS team.

- All 44 pages and 3 PDFs available at the same URLs, or redirected where the BA approves a change.
- Home page under 600 KB and a mobile Lighthouse performance score of 95 or more.
- Contact, quote and careers submissions saved in the admin and emailed to fixed addresses, with no spam getting through in the first month.
- Cookie banner that sets no non-essential cookie before consent.
- Zero broken internal links, one correct H1 and a meta description on every page.
- Option 2: DBaaS staff edit any page, service, job, document or contact detail after a one-hour training session. Option 1: staff manage jobs, CVs and one page; other changes go through a developer.

## 11. Recommended improvements

These are recommendations, not confirmed requirements. Each needs BA approval before it enters scope.

| ID | Recommendation | Benefit | Priority |
| --- | --- | --- | --- |
| ENH-001 | Rebuild on Next.js with Payload CMS (admin at /admin), hosted on one small server with Cloudflare in front | Pages pre-built for speed; one system to host and back up; no licence fees | High |
| ENH-002 | Replace the text-question CAPTCHA with invisible Cloudflare Turnstile plus a honeypot field | Less friction for real visitors; reCAPTCHA's 358 KB script removed | Medium |
| ENH-003 | Open the chat widget only when the visitor clicks it, and load its script after the page is idle | Faster first load; fewer overlays | Medium |
| ENH-004 | Add a blog or insights section managed in the CMS | Search traffic and fresh content (not on the site today) | Low |
| ENH-005 | Self-host fonts and libraries instead of Google Fonts, jsDelivr and cdnjs | Fewer third-party connections; GDPR-friendlier | Medium |
| ENH-006 | Serve images as AVIF or WebP in several sizes, generated automatically | Lower page weight on phones | High |
| ENH-007 | Shorten the contact and quote forms (BAQ-06) | Higher completion rate | Medium |
| ENH-008 | Send each submission to a CRM (e.g. HubSpot, already used for file hosting) | One place to follow up leads | Low |
| ENH-009 | Password-protect or noindex every test and staging site | Prevents duplicate content | High |

## 12. Technical dependencies

Items marked Assumption were not verified and depend on access the team does not yet have.

| Dependency | Needed for | Owner | Status |
| --- | --- | --- | --- |
| Domain and DNS access (dbaasltd.com and test domain) | Launch, redirects, Cloudflare | DBaaS | Not provided |
| Current hosting and database access | Copying content and form data, checking backend behaviour | DBaaS | Not provided |
| Where current submissions go (database table, email inbox) | Migrating past enquiries and applications | DBaaS | Assumption: stored by the save\_\*.php scripts; not verified |
| Email sending service (SMTP or API) | Form alerts and applicant confirmations | DBaaS / developer | To choose |
| reCAPTCHA or Turnstile keys | Spam protection | DBaaS | To create |
| Chat provider account | Chat widget | DBaaS | Provider not identified (BAQ-05) |
| HubSpot account | Files currently hosted on HubSpot; possible CRM link | DBaaS | Assumption: account exists |
| Google Search Console and Analytics | Baseline traffic, redirect decisions, launch checks | DBaaS | Not provided |
| Hosting for the new site (small VPS, 2–4 GB RAM) | Option 1 and 2 | DBaaS | To buy; about ₹600–1,000 a month |
| Brand assets: vector logo, fonts, photos, accreditation certificates | Design and build | DBaaS | Not provided |
| Git repository | Code, reviews, automated checks | Developer | To create |

## 13. Requirement gaps and BA clarifications

Ten points are marked "BA Clarification Required". BAQ-01 and BAQ-02 decide the scope and should be answered first.

| ID | Question | Why it matters |
| --- | --- | --- |
| BAQ-01 | Which company and market is the site for? The brief names DBaaS Software Pvt Ltd; the site shows DBaaS Ltd (UK), a +44 number and a Wolverhampton address. | Content, currency, legal pages and cookie rules |
| BAQ-02 | Is test.dbaasltd.com the content to keep, or should the rebuild follow the live dbaasltd.com (93 URLs in its sitemap) or dbaasltd.co.in? | Page count, migration effort and price |
| BAQ-03 | Keep, merge or redirect /branding and /web-design-and-app, which overlap other service pages and are not in the menu? | Duplicate content and page count |
| BAQ-04 | May /Software-services change to a lower-case URL with a redirect? | SEO and consistency |
| BAQ-05 | Which chat provider is used, and who answers chats? | Whether the widget is kept, replaced or removed |
| BAQ-06 | Which contact and quote fields does sales actually need? | Form length and completion rate |
| BAQ-07 | Which email addresses receive contact, quote and career submissions? | Fixed server-side recipients (fixes DEF-003) |
| BAQ-08 | Are the proposed speed, accessibility and browser targets (section 6) accepted? | Acceptance criteria |
| BAQ-09 | For Option 1, which page should be CMS-managed? Careers job openings is recommended because it changes most often. | Option 1 scope |
| BAQ-10 | Should past submissions and CVs be migrated, and how long should CVs be kept? | Data protection and migration effort |

## 14. Developer action items

Items are split into confirmed defects, proposed enhancements and new business requirements, as the brief asks. Defects are fixed in the rebuild rather than patched on the test site.

### Confirmed defects

| ID | Fixes | Page or module | Implementation | Priority | Testing | Acceptance criteria |
| --- | --- | --- | --- | --- | --- | --- |
| DEV-01 | DEF-004, DEF-006, DEF-007 | All pages, home first | Baseline Lighthouse; image pipeline (AVIF/WebP); PDFs and video load on click; budgets in CI | High | Lighthouse mobile on each template | Score 95+; under 600 KB |
| DEV-02 | DEF-001, DEF-012 | robots.txt, sitemap.xml | noindex and password on staging; sitemap generated per environment | High | Fetch robots.txt and headers on staging and live | Staging not indexable; live sitemap lists live URLs only |
| DEV-03 | DEF-002 | Cookie banner | Non-essential categories off by default; scripts load only after consent | High | Fresh browser, check cookies before and after consent | No analytics cookie before opt-in |
| DEV-04 | DEF-003, DEF-014 | Contact, quote, careers forms | Recipient set in admin, never from the browser; server-side validation; required fields | High | Submit valid, invalid and tampered requests | Tampered recipient ignored; invalid input rejected with message |
| DEV-05 | DEF-005 | Pop-up, chat | Show promo after 30 s or 50% scroll, once per visitor; chat opens on click | High | First visit on phone and desktop | Only the cookie banner on first view |
| DEV-06 | DEF-008, DEF-009, DEF-010 | All pages | SEO fields required in the CMS; one H1 per template | Medium | Crawl with an SEO checker | Every page: one H1, unique title, meta description |
| DEV-07 | DEF-011 | All images | Alt text field required in media library | Medium | Accessibility scan (axe) | No missing alt on meaningful images |
| DEV-08 | DEF-013, DEF-015 | Links | Replace redirected links with final URLs; add redirects for changed URLs | Medium | Link checker | Zero internal redirects or 404s |

### Proposed enhancements (need BA approval)

| ID | From | Implementation | Priority | Acceptance criteria |
| --- | --- | --- | --- | --- |
| DEV-09 | ENH-002 | Turnstile plus honeypot on all forms | Medium | Spam test submissions blocked; real ones pass |
| DEV-10 | ENH-003, ENH-005 | Self-hosted fonts; chat and third-party scripts deferred | Medium | No third-party request before interaction except consented analytics |
| DEV-11 | ENH-007 | Shortened forms per BAQ-06 | Medium | Fields match the agreed list |
| DEV-12 | ENH-004 | Blog section in CMS | Low | Admin can publish a post with image and SEO fields |
| DEV-13 | ENH-008 | CRM hand-off of submissions | Low | Test lead appears in CRM within 1 minute |

### New business requirements

| ID | From | Implementation | Option | Acceptance criteria |
| --- | --- | --- | --- | --- |
| DEV-14 | BR-007, FR-012 | CMS for all pages, services, documents, settings, menus | 2 | Staff change any page text and see it live after Save |
| DEV-15 | FR-013 | CMS for jobs and one agreed page only | 1 | Staff add, edit and close a job |
| DEV-16 | FR-014 | Submissions and applications list in admin with CV download; CVs in private storage | 1 and 2 | CV link works only for logged-in admins |
| DEV-17 | FR-015 | Document library for PDFs | 2 | Replacing a PDF updates every link to it |
| DEV-18 | FR-016, FR-017 | Redirect manager; generated sitemap | 1 and 2 | Admin adds a redirect and it works within 1 minute |

## 15. Acceptance criteria and testing checklist

The site is accepted when every High item in the tracking matrix passes and the checklist below is ticked on the staging site.

### Acceptance criteria

- Every page in section 8 exists at its agreed URL with the approved content.
- All three forms save the submission, email the agreed recipients and show a success message; invalid input is rejected with a clear message.
- Mobile Lighthouse performance 95+, accessibility 95+, SEO 100 on the home, service, careers and contact templates.
- No non-essential cookie set before consent.
- Zero broken links and zero redirects in internal links.
- Option 2: a DBaaS staff member edits a service page, adds a job and replaces a PDF without help after training.

### Testing checklist

- [ ] Navigation: every menu item and drop-down on desktop and phone
- [ ] Links: crawl reports zero 404s and zero internal redirects
- [ ] Contact form: valid, missing field, bad email, oversized attachment, spam bot
- [ ] Quote form: same cases as contact
- [ ] Careers form: CV in .pdf, .doc and .docx; wrong type and oversized file refused
- [ ] Emails: admin alert and applicant confirmation arrive and are not in spam
- [ ] Submissions visible in admin; CV download blocked when logged out
- [ ] Cookie banner: reject all, accept all, custom choice, and choice remembered
- [ ] Site search returns relevant pages
- [ ] Layout at 360, 390, 768, 1024, 1366 and 1920 px; no sideways scrolling
- [ ] Real devices: mid-range Android, iPhone, iPad, portrait and landscape
- [ ] Browsers: Chrome, Edge, Safari, Firefox
- [ ] Accessibility: axe scan clean, full keyboard pass, screen reader spot check
- [ ] Lighthouse mobile on each template meets NFR-001 to NFR-003
- [ ] SEO: titles, meta descriptions, H1s, Open Graph, sitemap, robots per environment
- [ ] Redirects: every old URL in the redirect list lands on the right page
- [ ] Security headers, HTTPS redirect, admin login rate limit
- [ ] Backup and restore tested once before launch

## 16. Conclusion and recommendations

The test site's content and structure are worth keeping, but it has no CMS, it is heavy, and five High issues need fixing: indexing, cookie defaults, the hidden form recipient, page weight and stacked pop-ups. A rebuild fixes these more cheaply than patching the PHP code.

1. Answer BAQ-01 and BAQ-02 first. They decide which company, which domain and how many pages the rebuild covers, and so the final price.
2. Choose Option 2, the fully CMS-managed site, at about ₹2,90,000 over 8 weeks. It costs about ₹80,000 more than Option 1 and frees the team from developer changes.
3. Put noindex on the test site now (DEF-001) and switch the non-essential cookie toggles off (DEF-002). Both are small fixes that reduce risk while the rebuild runs.
4. Approve the proposed targets in section 6 so they become acceptance criteria.

## Requirement tracking matrix

One row per requirement, using the columns from the brief. Developer action items (DEV) in section 14 point back to these IDs.

| Requirement ID | Page/Module | Requirement description | Current behaviour | Expected behaviour | Priority | Acceptance criteria |
| --- | --- | --- | --- | --- | --- | --- |
| BR-001 | Home | Present IT and web services as one portfolio | Dual-engine tabs on home page | Kept, lighter layout | High | Both service groups reachable in one click from home |
| BR-002 | Services | One page per service | 20 service pages, 2 overviews | Same pages on one template | High | All 20 pages live with approved copy |
| BR-003 | Contact, Get quote | Capture and route enquiries | Forms post to PHP scripts; storage not verified | Stored in admin and emailed | High | Test submission in admin and inbox within 1 min |
| BR-004 | About, Profile | Show compliance and trust | 5 statements, accreditations, frameworks, 3 PDFs | Kept; PDFs load on click | High | All statements and PDFs reachable |
| BR-005 | Careers | Recruit with CV upload | Job list and form with CV upload | Jobs in CMS; CVs stored privately | High | Application with CV visible to admin only |
| BR-006 | Legal | Publish legal policies | 5 policy pages, not in main menu | Linked from footer and forms | Medium | Every form links to privacy policy |
| BR-007 | Whole site | Staff update content without a developer | No CMS | CMS (scope per option) | High | Staff edit and publish after training |
| BR-008 | Whole site | Keep brand and genuine content | Purple brand, DBaaS logo | Same brand, refreshed layout | High | Client sign-off on designs |
| BR-009 | Whole site | Keep search rankings | 20 pages lack meta descriptions | Full SEO fields; URLs kept | Medium | No ranking page returns 404 after launch |
| BR-010 | Whole site | Confirm entity and market | UK entity shown; brief names Indian company | BA Clarification Required | High | BAQ-01 answered |
| FR-001 | Header | Logo, menu, Get Quote, contact and social links | Present | Kept | High | All header links work on desktop and phone |
| FR-002 | Header | Drop-down and phone menu | Drop-downs present; phone menu not tested | Accessible drop-downs; full-screen phone menu | High | Keyboard and touch both work |
| FR-003 | Header | Site search | search.php; results not tested | CMS-backed search | Low | Search for a service name finds its page |
| FR-004 | Contact | Contact form | 13 required fields, hidden recipient field | Agreed fields, server-side recipient | High | Tampered recipient ignored |
| FR-005 | Get quote | Quote form | Same as contact | Shares contact component | High | As FR-004 |
| FR-006 | Careers | Job list with filter | Present | Jobs from CMS, same filter | High | Closing a job hides it |
| FR-007 | Careers | Application with CV | No required fields | Required fields, type and size checks | High | Wrong file type refused |
| FR-008 | Statements | PDF downloads | Present; two load on home | Load on click | Medium | No PDF in home page requests |
| FR-009 | Content pages | Video embeds | Vimeo and YouTube embeds | Click-to-load embeds | Medium | No video script before click |
| FR-010 | Whole site | Cookie consent | Non-essential on by default | Off by default | High | No analytics cookie before opt-in |
| FR-011 | Whole site | Chat widget | Opens with lead form on load | Opens on click | Medium | Not shown on first view |
| FR-012 | Admin | Full CMS | None | All content editable | High (Option 2) | DEV-14 criteria |
| FR-013 | Admin | Jobs and one page in CMS | None | Jobs and one page editable | High (Option 1) | DEV-15 criteria |
| FR-014 | Admin | Submissions and CVs in admin | Not observed | List with CV download | High | DEV-16 criteria |
| FR-015 | Admin | Document library | PDFs in code | Admin uploads and replaces PDFs | Medium | DEV-17 criteria |
| FR-016 | Admin | Redirect manager | Not available | Admin-managed redirects | Medium | DEV-18 criteria |
| FR-017 | SEO | Sitemap and robots | Sitemap lists live domain; robots allows all on test | Generated per environment | Medium | Staging not indexable |
| NFR-001 | Whole site | Mobile Lighthouse 95+ | Not measured (desktop load 12.3 s) | 95+ | High | Lighthouse CI report |
| NFR-003 | Whole site | Page weight | Home 5.7 MB, 136 requests | Under 600 KB, under 30 requests | High | Lighthouse CI report |
| NFR-004 | Whole site | Responsive 320–1920 px | Not tested on devices | No sideways scroll | High | Screenshot tests at 6 widths |
| NFR-005 | Whole site | WCAG 2.1 AA | About 10 images without alt per page | Compliant | High | axe scan clean |
| NFR-006 | Whole site | UK GDPR and PECR | Pre-enabled cookies | Opt-in | High | As FR-010 |
| NFR-007 | Forms, admin | Security | Not tested | Validation, private uploads, rate limits | High | Security checklist passed |
| NFR-009 | Whole site | SEO basics | Missing H1s and descriptions | Complete | Medium | SEO crawl clean |
| NFR-010 | Hosting | Backups | Not known | Nightly, off-server | Medium | Restore test passed |

## Price and timeline

Option 1 costs about ₹2,10,000 and takes 6 weeks. Option 2 costs about ₹2,90,000 and takes 8 weeks. Both are measured from scope approval and use test.dbaasltd.com (44 pages, 3 PDFs) as the reference.

**Pricing basis (to confirm before sending):** a blended rate of ₹1,200 an hour, one full-time developer and a part-time designer, and client feedback within 2 working days at each sign-off. Prices exclude GST, hosting and third-party fees. Hosting runs about ₹600–1,000 a month for either option.

### Option 1: static website with selected CMS features

| Item | Hours | Cost (₹) |
| --- | --- | --- |
| Static pages: discovery, design of 8 templates, build of 44 pages, content entry, contact and quote forms, SEO, speed, testing, launch | 122–154 | 1,46,400–1,84,800 |
| Careers page: job list with department filter and application form | 10–12 | 12,000–14,400 |
| Document upload: CV and attachment upload, private storage, admin download, email alerts | 8–10 | 9,600–12,000 |
| One CMS-managed page: CMS setup, admin login, editing for job openings and one agreed page | 14–18 | 16,800–21,600 |
| **Total** | **154–194** | **1,84,800–2,32,800** |

Quoted fixed price: **₹2,10,000**. Timeline: **6 weeks**.

**Document upload workflow covered.** Job applicants upload a CV (.pdf, .doc or .docx, up to 5 MB). Contact and quote visitors can attach one file. Files go to private storage and an email alert goes to the agreed address. Only logged-in DBaaS admins can view or download them. DBaaS admins also post and close job openings. Policy PDFs stay fixed in code; replacing one needs a developer.

### Option 2: fully CMS-managed website

| Item | Hours | Cost (₹) |
| --- | --- | --- |
| CMS setup: content model for pages, services, jobs, documents, accreditations, forms, menus, site settings, redirects; admin roles | 28–36 | 33,600–43,200 |
| Page development: discovery, design, templates and content blocks, forms, SEO, speed, testing, launch, staff training | 144–183 | 1,72,800–2,19,600 |
| Content migration: 44 pages, 3 PDFs, job openings and redirects, checked against the old site | 20–26 | 24,000–31,200 |
| Careers: jobs managed in CMS, application form, applications list in admin | 12–16 | 14,400–19,200 |
| Document management: PDF library, private CV storage, replace-in-place for documents | 8–10 | 9,600–12,000 |
| **Total** | **212–271** | **2,54,400–3,25,200** |

Quoted fixed price: **₹2,90,000**. Timeline: **8 weeks**.

**Pages and features included.** All 44 pages in section 8 (home, about, 5 statements, 13 IT service pages and overview, 7 web service pages and overview, /branding and /web-design-and-app subject to BAQ-03, careers, 3 profile pages, contact, get quote, 5 legal pages), the 3 PDFs, contact, quote and careers forms, site search, cookie consent, chat widget placement, redirects and sitemap. A blog (ENH-004) and CRM link (ENH-008) are not included.

### Delivery plan

| Weeks (Option 1) | Weeks (Option 2) | Work | Client sign-off |
| --- | --- | --- | --- |
| 1 | 1 | Discovery, content audit, baseline speed test | BA answers BAQ-01 to BAQ-10 |
| 1–2 | 1–3 | Design of templates, desktop and phone | Design approval |
| 2–5 | 2–6 | Build, CMS, forms, content entry or migration | Staging review |
| 5–6 | 7–8 | Testing, fixes, training, launch | Go-live approval |

**Why Option 1 is not much cheaper.** With 44 pages, most of the cost is design and page building, which both options share. Option 2 adds about ₹80,000 and two weeks, and removes the need for a developer for every later content change. It is the recommended option.
