# Changelog

## Unreleased

- The form of a widget no longer offers words, buttons or a picture that its page does not show. What was already filled in stays.
- An uploaded picture shows on a site without https too. Visitors saw none there.
- With Privacy Centre, the **Cookie settings** link stands with the legal links at the foot of the page.
- The search box of a help centre below a path searches its own guides.
- The whole page has one ground, light and dark: the header, the opening, the text, the search page and the footer. In dark mode the page was brown between a blue header and footer. A page colour you chose stays.
- A click on a tall picture with one link opens that link. With several links the picture leads nowhere, because it could mean any of them. Needs Layout Builder 1.0.68 or later.
- The title of a page is never too large for its column. A long word could break in the middle.
- The header stays on one line with a long name or long menu words. What does not fit goes into the menu, the button too.
- Requires Theme Foundation 1.0.67 or later, which has a class this theme uses.
- The sample no longer says that travellers are insured in Ireland. The answer has a gap in square brackets to fill in.
- The title of a guide stands once when **Page content** follows the opening of the guide.
- The big heading of an article shows the formatting the page's title was given with **Edit as HTML**.
- An email address in the footer goes onto the next line after its @ or a dot. On a window 1024 px wide it was cut in the middle of a word. A link of two lines has the same space around it as a link of one.
- On a contact page the words stand beside the picture on a wide window. The sample contact page shows opening hours and how soon an answer comes.
- The colours window of the visual editor says what **Primary colour** is for: the dark bands, the buttons on pale sections and the tint behind panels.
- The form of a section shows its words, links and pictures first. Style and the small line are under **Look**. The page menu, the example and the last check of a guide each have a group of their own that says what it holds.
- The suggestions on an error page line up with the rest of the page. They could touch the edge of the window.
- The text under the heading of a content listing takes the theme's own colour in every presentation. In the grid, the rows and the masonry it could be too pale on a page colour you chose yourself.
- Page widgets take Knowledge's own colours, so they can be read in light and dark.
- A background colour that you choose for the page's own text now shows.
- Links in the footer are as tall on a wide screen as on a phone, so they are easy to tap.
- New look: evening blue bands, lamp yellow buttons and soft serif headings, in light and dark.
- New section **Tall picture links**: two to four panels, each with a heading, a picture and up to three links. A panel without a picture is a plain coloured one.
- The search section has a third style, **Title of a guide**, with the day of the last check and who made it.
- The callout section has a phone band for the urgent case.
- Every section of the theme can be filled in from the editor. Values the editor does not show are kept.
- Customer words, process steps, questions and text sections have their own look here, and stand on plain colour when they have no background picture.
- A background colour that you choose for a quote, steps, questions or text section stays, and its words turn black or white so that they can be read on it.
- The page tree shows every level, and marks the page being read under a language address too.
- The opening has fields for its small line, its page menu and the example beside the heading.
- The list of headings can stand in a wide box with columns.
- The page tree marks the page being read, opens its folder and puts links to the page before and after it below the text.
- A row in the changelog can link to a page, and shows a label only when you choose one.
- On a phone the header action stays beside the menu button, and parameter tables are stacked so that nothing is cut off.
- The sample site is a campervan hire firm with ten full guides, with free photographs in place of generated ones.
- The links of the demo work on a site that stands under a path, such as `example.test/shop`, and in each language. They led to the root of the domain, where there was no page. A demo that is installed already keeps its old links; install the demo on a new site to get the new ones.
- Running the demo again keeps what you changed. Each site now has demo sections of its own, so an edit on one site no longer shows on another, and a second run refreshes only the sections, pages and layouts that nobody has touched. At its end the command says how many it left alone. Demos installed before this version stay as they are. Pictures and lists that you removed from the sample home page no longer come back.
- Requires Core 1.0.100 and Layout Builder 1.0.67 or later.
- The demo wording has no em dashes.
- The code sample in the search hero wraps, so no line is cut off. **On this page** in the demo guide lists the parts of the guide only.
- The main heading of a demo page is its own title, once. It carried the site name, and the page for no results had two main headings.
- Search and feedback leave no notice behind on a site without the packages that answer them, and the demo pages speak to the reader.
- Every page shows the site's own name, logo, menus, footer text, contact details and social links. The footer no longer names the sample company, and a block without entries is left out.
- The theme's own styles work as soon as it is applied, without building the front end again, and the site's own stylesheet stays linked.
- The logo suits the colour behind it. On a dark header or footer your inverted logo is shown. Without one, the ordinary logo stands on a white plate.
- A wide screen shows one menu. The phone menu stood as plain text beside it.
- The contents list beside an article marks the part being read. Its script was never loaded.
- A header or footer container hidden in Layout Builder leaves its navigation and footer links out of the page.

- Preserve the documentation layout when container presentation identifiers are opaque.

- Apply the active Content Security Policy nonce to inline interaction scripts.

### Upgrade note: your header and footer now come from your site

- The header and footer show your site's own logo, menus and contact details. If you added your own menu or contact block to the header or footer in Layout Builder, both now appear. Remove your block to show them once.
- On your own pages these class names are gone: `.rr-navbar` and `.rr-footer`, and every name that begins with them, such as `.rr-navbar-links` and `.rr-footer-grid`. If your own styles use them, use `.rr-site-header` and `.rr-site-footer` instead. Pages of the theme's demo keep the old names.
- If your project has its own copy of the theme's header or footer view, it keeps working and keeps its old look. Compare it with the new view to get your own logo and menus there.
- Update with `composer update capell-app/theme-knowledge --with-all-dependencies`, so the matching Foundation comes with it. Then run `php artisan capell:upgrade`, which also clears the stored copies of your pages.
