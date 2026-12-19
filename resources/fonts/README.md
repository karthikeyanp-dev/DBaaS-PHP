# Fonts

Plus Jakarta Sans (headings, weights 500 to 800) and Inter (text, weights 400 to 600), the two fonts of the design
(`design/README.md`, "Type"). Both are free under the SIL Open Font License 1.1: the licences are `OFL-PlusJakartaSans.txt`
and `OFL-Inter.txt`, beside the files.

Downloaded once from Google Fonts on 20 Dec 2026 (Plus Jakarta Sans v12, Inter v21), as the variable `woff2` files that
Google serves to current browsers for `wght@500..800` and `wght@400..600`:

| File | Letters |
| --- | --- |
| `plus-jakarta-sans-latin.woff2`, `inter-latin.woff2` | Latin, with £, € and the usual punctuation. Preloaded on every page |
| `plus-jakarta-sans-latin-ext.woff2`, `inter-latin-ext.woff2` | Extended Latin (accented letters). Loaded only when a page uses one |

## The fallback faces

Until a font has arrived the text is drawn in Arial, resized and moved so that it takes the same room
(`resources/css/fonts.css`). The values were measured on 20 Dec 2026 from Google's static files of the same version
(Inter 400 and 600, Plus Jakarta Sans 600, 700 and 800) against Windows' Arial and Arial Bold:

- `size-adjust`: the average width of a letter in the font divided by the same in Arial, each letter counted as often as
  it appears in `content/site-content.json` (212,236 letters);
- `ascent-override`, `descent-override`, `line-gap-override`: the font's `hhea` values divided by its units per em and by
  the size adjustment.

Measure again only when the font files are replaced.
