# Content pack

| File | What it is |
| --- | --- |
| `pages.json`, `pages/*.md`, `all-pages.md` | The crawl of test.dbaasltd.com: every URL, title, meta description and page text, as published there. |
| `site-content.json` | The prepared content of the new site: the crawl, edited into sections, in British spelling, with the approved mockup copy. |
| `media.json` | Every picture, PDF and video under `assets/`, with alt text, size and checksum. |

`site-content.json` and `media.json` came from the earlier Payload project (`pnpm export:content` there) on 15 Dec 2026.
One thing was added by hand afterwards: `wording.serviceCategories`, two names that were fixed in the earlier project's code.
They fill the new CMS once. After that the CMS is the source, so changing these files does not change the site.

What each field means, with its choices and limits, is in `docs/content-model.md`.

## Format of site-content.json

Plain JSON with no database ids. Empty fields are left out.

| Key | Holds |
| --- | --- |
| `pages`, `services`, `policies` | The 42 pages. `slug` is the address, exact case; `home` is `/`. Array order is the order to show them in. |
| `vacancies`, `certificates`, `logos` | The shared lists, in display order. `certificates` and `logos` have a `key`. |
| `site`, `menu`, `wording` | Company details and settings; header and footer; form labels, messages, emails and other interface text. |
| `redirects` | `from`, `to` and `status`. |

A page or service has `hero`, `sections` (each with a `type`) and `seo`.

Special values, anywhere in the file:

| Value | Means |
| --- | --- |
| `{ "$ref": "service/aws-cloud" }` | Another document: `page/…`, `service/…`, `policy/…` or `vacancy/…` by slug, `certificate/…` or `logo/…` by key. |
| `{ "$media": "editorial/home-hero.webp" }` | A file, by its path under `assets/`, as listed in `media.json`. |
| `{ "$markdown": "…" }` | Long text as Markdown. |
| `{ "to": …, "label": …, "style": …, "arrow": true, "newTab": true }` | A link. `to` is a `$ref` or a string (`#anchor`, `https:`, `mailto:`, `tel:`). |
