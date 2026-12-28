# Theme Knowledge

<!-- prettier-ignore-start -->

Three tall photographs on the home page ask where the reader is, and each one leads to the answers wanted most. You choose the pictures, the headings and up to three links for each. A search box stands in the band above them when Search is installed and public search is on.

Knowledge is the light look, with evening blue bands, lamp yellow buttons and soft Fraunces headings above Manrope text. Late Edition is the dark one, with Newsreader headings above Source Sans 3 text. A band with a phone number serves people who cannot wait. Customer words, numbered steps and common questions get their own look here, with or without a photograph.

This theme doesn't create articles. The separate Knowledge Base package holds them and runs the help centre. You type the page tree, the contents list and every block yourself. The feedback section shows Yes and No buttons when that package is installed and you give the section a collection and an article.

Long guides have a page tree with folders that open and close, an On this page list, code samples, a parameter table and callout boxes such as Note and Warning. Links to the page before and after follow the order of the tree, so a manual can be read from front to back.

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
- `capell:theme-knowledge-demo` can install sample pages for selected sites and languages. A repeat keeps what somebody has changed; `--force` also sets the theme, the on-switch and the address of the site; replace fictional documentation and endpoints before publishing.

## Try fictional demo content safely

Use private theme Preview for existing content. Ask a developer to follow [safe demo setup](../../theme-foundation/docs/demo-setup.md) in a disposable local site when you want fictional sample pages instead.

A scoped demo run writes sample pages, sections and demo layouts for that site, and can fill the site recovery page while it still has its first text. A repeat refreshes what nobody has changed and leaves everything else alone. An unscoped run refuses existing sites; a scoped run preserves site configuration unless the developer deliberately chooses the documented overwrite option. Review the target, languages and domains together before setup.

---

For developers: see the [README](../README.md).

<!-- prettier-ignore-end -->
