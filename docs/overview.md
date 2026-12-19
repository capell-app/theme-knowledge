# Theme Knowledge

<!-- prettier-ignore-start -->

Down the left of every guide runs a page tree with folders that open and close. Inside each article an On this page list marks where the reader has got to. The home page opens on your popular pages, with a search box above them when Search is installed and public search is on. A software team can publish its guides, API reference and release notes here.

Knowledge is the light look and Late Edition the dark one. Knowledge has a near-white page, near-black text and deep green accents, with Source Serif 4 headings above Inter text. The dark look has a near-black page, cream text and bright green, with Newsreader headings above Source Sans 3 text. Callout boxes such as Note and Warning sit inside articles. Each entry in the changelog is flagged Breaking, Minor or Patch.

This theme doesn't create articles. The separate Knowledge Base package holds them and runs the help centre. You type the tree, the contents list and every block yourself. The feedback section shows Yes and No buttons when the Knowledge Base package is installed and you give the section a collection and an article. Without those it says feedback is not available. In the tree, the page you name as the current one is highlighted for readers.

## What this theme gives you

Knowledge suits product documentation, help centres, technical handbooks and API references.

## How to use it

1. Open the theme-management entry for **Theme Knowledge**, note the site's current theme, and select only the site you intend to review.
2. Choose **Preview Theme Knowledge** to view this theme privately on that site's existing content without changing its selected theme. Check available page areas, sections and the mobile layout; create a page first if there is nothing to preview.
3. When ready, choose **Apply Theme Knowledge** for that site. This changes its public design immediately, including already-published pages.
4. In Theme Studio, choose **Knowledge** for the light paper-style preset or **Late Edition** for the dark reading preset, then adjust the standard theme controls.
5. Build documentation pages in Layout Builder. Place the document tree in the Knowledge-only sidebar area and add the contents list, API table, changelog, callout, search or feedback sections you need.
6. Preview long pages and the sidebar at desktop and mobile sizes after saving changes.

To recover the previous design, reopen the previous theme's management entry, select the same site and choose its **Apply** button. This restores the theme selection; it does not undo content or shared Theme Studio settings. Saving those settings can affect public pages using that theme, so do not treat settings edits as private preview changes.

## What it adds

- A responsive documentation frame with a theme-scoped sidebar.
- Sections for page trees, in-article contents, search, changelogs, API parameters, callout boxes and article feedback.
- Optional Search forms and contextual Knowledge Base article feedback when each package and its public route are available.

## Good to know

- Install **Foundation Theme** and **Layout Builder** first.
- This theme is separate from the Knowledge Base package. The theme controls presentation; Knowledge Base owns collections, articles, feedback storage, and its public endpoints.
- To enable the search section, install and enable **Search** and keep its public search route available. Follow the [Search setup guide](../../search/docs/overview.md); Knowledge Base is not required for search. Without Search or its public route, the section offers curated page links without a search form. The Search setting **Enable header search integration** controls the header entry only; turning it off does not hide this section’s search form.
- Article feedback separately requires **Knowledge Base**, its public feedback route, and both collection and article context on the widget. Without these, the feedback section stays in a non-submitting fallback state.
- The theme adds no package-specific settings, permissions, public routes, or database tables. Content access, publishing, and retention remain the responsibility of the packages that own the underlying content.
- `capell:theme-knowledge-demo` can install sample pages for selected sites and languages. Scoped setup rewrites demo page content and layouts; `--force` also replaces site configuration; replace fictional documentation and endpoints before publishing.

## Try fictional demo content safely

Use private theme Preview for existing content. Ask a developer to follow [safe demo setup](../../theme-foundation/docs/demo-setup.md) in a disposable local site when you want fictional sample pages instead.

A scoped demo run writes sample pages, widgets and demo layouts, including on repeats, and can adopt the site recovery page. An unscoped run refuses existing sites; a scoped run preserves site configuration unless the developer deliberately chooses the documented overwrite option. Review the target, languages and domains together before setup.

---

For developers: see the [README](../README.md).

<!-- prettier-ignore-end -->
