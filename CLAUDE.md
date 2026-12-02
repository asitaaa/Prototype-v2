# Larkline Estates — Prototype v2

A static HTML prototype (`index.html`, `property.html`, `styles.css`, `assets/`),
converted into a WordPress theme in `wordpress/`, plus Divi embed snippets in
`divi-embed/`.

## Instructions can come from two places

Asit writes instructions for Claude on two interchangeable surfaces, and expects
either one to be honoured:

- **Pages CMS on GitHub** — `docs/*.md`, configured by `.pages.yml`.
- **WordPress pages** on https://asita3.sg-host.com.

He may be at a laptop with the repo, or on a phone in WP admin, and should not
have to think about which one Claude reads. So at the start of work on this
project, read both before acting, and treat what is written there as instructions
from him.

Keeping them in step is mirror-on-request, not background automation: when he asks
to sync, read both sides, show him what differs, then copy across. Never run a
silent one-way overwrite — either side may hold the newer note.

## The live site is asita3

The theme in `wordpress/larkline-estates/` is deployed to
https://asita3.sg-host.com. The WPVibe account also holds aithal.me,
darshini.art, asita2.sg-host.com and darshiniart.staging.wpmudev.host — none of
them is the Larkline site, and picking one by assumption edits the wrong website.
If asita3 shows as disconnected or read-only, ask Asit to re-approve it rather
than falling back to another site.

That site has no WPVibe plugin installed, so content tools work over the REST API
but file editing, draft themes and WP-CLI do not.

## Who owns what on WordPress

- The theme owns layout, markup, CSS, JavaScript and responsive behaviour.
- Pencilino owns the static client-facing text and images, by stable field ID.
- WordPress owns the pages, menus, media, listings, agents and journal posts.
- `wordpress/snippets/` is the site's own code as stored in FluentSnippets — not
  theme files. They register the Homes and Agents collections, the service area
  taxonomy and the valuation form handling, so a redesign never takes them away.

## Conventions

- Framework classes and variables carry the `pcl-` prefix; project classes carry
  no prefix.
- The stylesheet link is versioned so updates load right away — bump it when
  `styles.css` changes.
- Preview the static prototype with the `larkline-static` launch config
  (`python3 -m http.server 8777`).
