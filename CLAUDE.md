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

The paired surfaces are:

| GitHub (Pages CMS) | WordPress (private page) |
| --- | --- |
| `docs/notes-for-claude.md` | **Notes for Claude**, page ID 68, slug `notes-for-claude` |

Pair any new note by matching the filename to the page slug, and keep the
WordPress side private so no visitor can read it.

Keeping them in step is mirror-on-request, not background automation: when he asks
to sync, read both sides, show him what differs, then copy across. Never run a
silent one-way overwrite — either side may hold the newer note.

Note that the ordinary site pages — Home, Journal, Brand guide — are *not* part of
this. Their `post_content` is empty; their words live in theme templates and
Pencilino fields, so there is nothing in a page body to mirror.

## How a request is tracked

Work is asked for in chat; the notes page is context and an async inbox, not a
trigger — nothing notifies a session when a note is saved, so it is read at the
start of the next session and no earlier. Never imply a saved note causes work to
happen.

Every request follows this, because Asit should be able to confirm the work
without taking Claude's word for it:

1. **Restate it** in one line before starting, so a misread surfaces immediately.
2. **Do it, then verify it** — load the page, re-read the row, run the command.
   "Should work" is not done.
3. **Report with an identifier from a ledger he can read without Claude**, plus
   the one thing he would look at to disbelieve it.
4. **Say what was not done** — parts skipped, assumptions made.
5. **Record it in the Requests table** on both halves of the notes page, so the
   status survives the session ending.

Which ledger depends on where the change landed:

| Change | Ledger | Identifier |
| --- | --- | --- |
| Code — theme, prototype, snippets | `git log` on asitaaa/Prototype-v2 | commit SHA |
| Site database — menus, pages, settings, listings | Novamira AI Activity | `group_id`, via `novamira/list-changes` |
| Anything visitor-facing | the live site | a URL and what should be seen there |

Site changes leave **no trace in the repository**, so when the work was a menu,
page, setting or listing, say so explicitly — otherwise he looks in GitHub, finds
nothing, and reasonably concludes it was not done. Always call
`novamira/describe-changes` with the request's `request_id` when WordPress work is
finished, so the entry is recognizable in AI Activity later.

Statuses in the Requests table are Open, Doing, Done, Blocked and Won't. Blocked
names what it is waiting on. Won't stays in the table rather than being deleted,
so a declined request never looks like a forgotten one.

## The live site is asita3, reached through Novamira

The theme in `wordpress/larkline-estates/` is deployed to
https://asita3.sg-host.com. Reach that site through the **Novamira** connector,
not WPVibe: Novamira is authenticated against this install as WordPress user ID 1
and has full read and write access, including PHP execution, the filesystem and
WP-CLI. Asit's WPVibe account holds aithal.me, darshini.art, asita2.sg-host.com
and darshiniart.staging.wpmudev.host — none of them is the Larkline site.

Confirm you are on the right install by its fingerprint: active theme "Larkline
Estates" by Pencilino, with Fluent Snippets, Pencilino and Speed Optimizer
active.

Novamira's own site instructions apply, and it serves them on every
`discover-abilities` call: read the Pencilino instructions
(`pencilino/get-instructions`) in full before building or changing the theme, put
code snippets in Fluent Snippets rather than the sandbox, and ask before deleting
anything from the database. Never modify the Novamira plugin or user ID 1's
credentials — that cuts the connection being used to do the work.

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
