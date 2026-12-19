# DBaaS Ltd website revamp: proposal and quotation

Sent to the client on 11 Dec 2026. Source: https://claude.ai/artifact/Sa362JpzPyuamjPh8zBnKf (section 7, contact and availability, left out of this copy).

## 1. Overview

This proposal covers a complete rebuild of the DBaaS Ltd website ([test.dbaasltd.com](https://test.dbaasltd.com/)) on a modern, fast and secure platform, hosted on Microsoft Azure. The new website can go live within 2–3 days, and content management is added on top of it.

Two packages are offered:

| Package | What it includes | Timeline | Price |
| --- | --- | --- | --- |
| A. Website with complete CMS | Full website, with every page, service, document and setting editable from an admin panel | 12–14 days | ₹20,000 |
| B. Website with selected update options | Full website, with selected sections editable (career vacancies, ISO certifications and similar) | 4–5 days | ₹15,000 |

In both packages the website is live within the first 2–3 days. The CMS work continues on the live site without downtime.

## 2. Scope of work

All existing pages, content and features are carried over, with the improvements listed below.

### Pages

| Section | Pages |
| --- | --- |
| Home | Home page |
| About Us | About, Modern Slavery, Carbon Reduction Plan, Ethical Statement, Sustainability, Diversity and Inclusion |
| IT Services | Overview and 13 service pages: Consulting, IT Managed, IT Governance, IT Support, QA Testing, Cloud Computing, Oracle Cloud, Microsoft Cloud, AWS Cloud, Google Cloud, SaaS Platform, Artificial Intelligence, Software Services |
| Web Services | Overview and 7 service pages: Web Design and Revamp, Mobile App Development, Digital Marketing, E-commerce Development, UI and UX Design, Branding and Infographic, Custom Software Development |
| Profile | Company Profile, Accreditations, Frameworks |
| Careers | Current vacancies and online application |
| Contact | Contact Us, Get a Quote |
| Legal | GDPR, Privacy, Terms, Acceptable Use, Security policies |

### Features

- Contact and quote forms with service selection, file attachment and spam protection.
- Careers page with vacancy listing, department filter and CV upload (PDF, DOC, DOCX).
- Downloadable PDF statements and company profile.
- Site search, cookie consent, chat widget, video embeds and social links.
- Email alerts for every form submission.

### Improvements included

- **Speed:** pages built to load in under 2 seconds on mobile, targeting a Lighthouse score of 90+.
- **Search visibility:** correct page titles, descriptions and headings on every page, an XML sitemap and redirects for any changed URLs.
- **Privacy:** cookie consent that meets UK GDPR, with optional cookies off until the visitor accepts them.
- **Security:** server-side form validation, fixed email recipients, private storage for uploaded CVs and HTTPS throughout.
- **Accessibility:** WCAG 2.1 AA colour contrast, alt text and keyboard navigation.
- **Mobile:** fully responsive from small phones to large desktop screens.

## 3. Design approach

The design keeps the DBaaS logo and purple brand colours. It gives the site a cleaner, more modern feel.

- **Consistent templates:** one layout each for the home page, service pages, statements and policies, careers and contact, so every page looks and behaves the same.
- **Clean layout:** more white space, clear headings, card-based service sections and one strong call to action per page.
- **Trust up front:** ISO certifications and accreditations shown as a clear badge strip near the top of the home page.
- **Focused first visit:** only the cookie notice appears on arrival. Promotions and chat open when the visitor chooses.
- **Light imagery:** optimized images in modern formats, icons in one consistent style and subtle scroll animations, with no heavy sliders.
- **Mobile first:** designed for phones first, with touch-friendly buttons and a simple full-screen menu.

The home page and one service page are shared for approval first. All other pages follow the approved design.

## 4. Technology and hosting

The website and its CMS run as a single modern JavaScript application on Microsoft Azure. Development is accelerated with AI coding agents under developer review, which allows the short delivery times in this proposal.

### Technology stack

| Layer | Technology |
| --- | --- |
| Website | Next.js (React) with Tailwind CSS; pages pre-built for speed |
| CMS | Payload CMS, built into the same application, admin panel at /admin |
| Database | PostgreSQL |
| Media and documents | Azure Blob Storage, with private storage for CVs |
| Forms and email | Built-in form handling with email alerts through the existing mail service or Azure Communication Services |
| Spam protection | Invisible challenge (Cloudflare Turnstile or Google reCAPTCHA) |
| Source code | Client's Git repository, handed over at completion |

All software used is open source, with no licence fees.

### Azure server requirements

| Resource | Recommended size | Purpose |
| --- | --- | --- |
| App Service (Linux) or virtual machine | 2 vCPU, 4 GB RAM (e.g. App Service B2, or VM B2s) with Node.js 22 LTS | Runs the website and admin panel |
| Azure Database for PostgreSQL, Flexible Server | Burstable B1ms (1 vCore, 2 GB RAM), 32 GB storage, automated backups | Stores content and form submissions |
| Azure Blob Storage | Standard, locally redundant (LRS) | Images, PDFs and CV uploads |
| CDN and SSL | Azure Front Door or Cloudflare, with a free SSL certificate | Fast delivery and HTTPS |
| Domain and DNS | Existing domain | Pointing the domain to the new site |

Package B can run on the same set-up. Access to the Azure subscription (contributor role on one resource group) is needed for deployment.

## 5. Delivery process and timeline

The work runs in short, visible steps with a review link available throughout.

| Step | Activity | Package A | Package B |
| --- | --- | --- | --- |
| 1. Kick-off | Confirm content, brand assets, form recipients and Azure access | Day 1 | Day 1 |
| 2. Design | Home page and one service page shared for approval | Day 1 | Day 1 |
| 3. Website build | All pages, forms and features built on a staging link for review | Days 1–3 | Days 1–3 |
| 4. Website launch | Deployment to Azure, domain switch, redirects and final checks | Day 3 | Day 3 |
| 5. CMS | Admin panel, content editing set-up and content loaded into the CMS | Days 4–13 | Days 4–5 |
| 6. Handover | Admin training (online, about 1 hour), login details, source code and a short user guide | Day 14 | Day 5 |

### Required to start

- Logo in vector format (SVG, AI or EPS) or a high-resolution PNG.
- Any updated text, images or certificates to replace current content.
- Email addresses to receive contact, quote and career submissions.
- Access to the Azure subscription and the domain's DNS settings.

Timelines assume feedback on each review within the same or next working day.

## 6. Quotations

### Quotation A: Website with complete CMS

| Item | Timeline | Price |
| --- | --- | --- |
| Website design and development (all pages, forms and features in section 2) | 2–3 days | ₹10,000 |
| Complete CMS: every page, service, vacancy, certification, document, menu and contact detail editable from the admin panel; form submissions and CVs viewable in the admin | 10 days | ₹10,000 |
| **Total** | **12–14 days** | **₹20,000** |

### Quotation B: Website with selected update options

| Item | Timeline | Price |
| --- | --- | --- |
| Website design and development (all pages, forms and features in section 2) | 2–3 days | ₹10,000 |
| Selected update options from the admin panel (listed below); form submissions and CVs viewable in the admin | 2 days | ₹5,000 |
| **Total** | **4–5 days** | **₹15,000** |

Editable sections in Quotation B:

- Career job vacancies: add, edit and close openings
- ISO certifications and accreditations
- Contact details & Social Network Links

All other content in Quotation B is updated on request. Quotation B can be upgraded to the complete CMS later.

### Payment terms

| Milestone | Quotation A | Quotation B |
| --- | --- | --- |
| On design approval | ₹3,000 | ₹3,000 |
| On website completion | ₹7,000 | ₹7,000 |
| On CMS completion | ₹10,000 | ₹5,000 |
| **Total** | **₹20,000** | **₹15,000** |

### Included in both quotations

- Responsive design for mobile, tablet and desktop
- Speed, search and accessibility improvements listed in section 2
- Deployment on Azure and domain switch-over
- Source code and admin access handed over at completion

### Not included

- Azure hosting charges, domain renewal and any paid third-party services
- New content writing, photography or stock image licences
