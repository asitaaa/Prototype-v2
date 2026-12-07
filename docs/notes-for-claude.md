---
title: Notes for Claude
---

Anything written on this page is read as an instruction for Claude when work
starts on the Larkline Estates project. Write in plain language; headings and
lists are fine.

This page is paired with the private **Notes for Claude** page on
https://asita3.sg-host.com (page ID 68), which can be edited from WP admin. The
two are kept the same by asking Claude to sync them: it reads both sides, shows
what differs, and copies across. Either side may hold the newer note, so neither
one silently overwrites the other.

---

## Notes

Written a test note to see if the sync works.

## Requests

| # | Request | Status | Evidence | Check it |
| --- | --- | --- | --- | --- |
| 1 | A link below the floor plan that pops open a virtual tour | Done | `1a9377c` | Open `property.html` in the prototype, scroll to Floor plan, click "Walk through the house in a virtual tour" |
| 2 | Port that virtual tour to the WordPress theme | Done | `506ff2c`, and Novamira group `7a154a5a38bae26359c368d4af2c929c` for the site side | [Orange Avenue Ranch](https://asita3.sg-host.com/homes/orange-avenue-ranch/) &mdash; the link under the floor plan. Listings with no stops have no link, by design. |
| 3 | Rooms on every listing, floor plan hover, and no more panning | Done | `35434c2`, and Novamira group `d4a3753e0ada044737aaf34c05c721c6` for the site side | [Orange Avenue Ranch](https://asita3.sg-host.com/homes/orange-avenue-ranch/) &mdash; point at a room on the plan; the tour fits each photo instead of panning. All eight listings now have a tour. |
| 4 | Delete the old tour meta and panoramas; mock floor plans everywhere | Done | `b611769`, and Novamira group `ab5bf2ed7097e9c4d27c631c31282577` for the site side | Any listing, for example [Los Alamitos Townhome](https://asita3.sg-host.com/homes/los-alamitos-townhome/) &mdash; every one of the eight now has a plan you can point at. |
| 5 | Give every listing its own photos, and delete the shared ones | Done | `990d3de`, and Novamira group `6467a716b75265dbe038f7bf08ba9e3a` for the site side | Open two listings side by side &mdash; no photo appears on both. 75 rooms, 75 photos. |
| 6 | Every relevant field on Properties and Agents, with the listing agent readable from both sides | Done | `a9fb628`, and Novamira group `c82219fe8c4c3a51e375b54d14f4195d` for the site side | [Daniel Reyes](https://asita3.sg-host.com/agents/daniel-reyes/) &mdash; a new agent page listing his three properties. Ten new listing fields and six new agent fields sit on their edit screens, empty until someone types into them. |
| 7 | A logged-in dashboard, and a header-and-detail screen for editing a property | Done | `9aadb58`, `2bb5e4e`, and Novamira group `21cf10bbb1f7cd74339c64607ed15406` for the site side | Sign in and open [My properties](https://asita3.sg-host.com/my-properties/). Signed out it sends you to the sign-in screen. |
| 8 | A role that can manage properties and nothing else | Done | `9aadb58`, and Novamira group `9f22232932fe7235d610f6637c3b2e2a` for the site side | Users &rarr; Add user &rarr; the role **Larkline agent**. It holds `read`, `upload_files` and `larkline_manage_own_properties`, and nothing else. |
| 9 | The agent's login, a password field and a force-reset flag | Done | `73f9714`, and Novamira group `69affbf288c3dad571f109362fda0942` for the site side | Any agent &rarr; the **Signing in** box. The password is write-only: it sets the WordPress account and is never stored on the agent. |
| 10 | An agent never sees wp-admin, and can put a property in the trash | Done | `065e75b`, and Novamira group `10a98d421280956c2045b7b089f40d45` for the site side | As an agent, typing a wp-admin address lands on My properties instead. Delete on any row asks first, then trashes. |
| 11 | A strip across the top for whoever is signed in | Done | `02ef68b`, and Novamira group `e94b03d66517d3f74ecac245749c2645` for the site side | Any page while signed in &mdash; photo, name, My properties and Log out. Signed out there is no strip at all. |
| 12 | Log out to a sign-in screen that matches the site | Done | `2bb88e6`, and Novamira group `55fd6c7f543b5e6fd62e9f97bdaef347` for the site side | [The sign-in screen](https://asita3.sg-host.com/wp-login.php) &mdash; the Larkline logo, the brand colours and the site's own font. Logging out lands there. |
| 13 | The live site and the GitHub Pages prototype are not synced | Done | `b0dbd7c`, and Novamira group `643ea6213e413790763568fa0566fda8` for the site side | The streets headings on [the homepage](https://asita3.sg-host.com/) &mdash; "Cypress, La Palma &amp; Buena Park", not "Cypress &amp; La Palma &amp; Buena Park". GitHub Pages was already serving the current commit, so the drift was all on the WordPress side. |
| 14 | An agent clicks their photo in the strip to update their own info, with a profile picture from their own computer | Done | `d2c9b00`, and Novamira group `26f02d99fedc49d02dc2489569a6ef2a` for the site side | Sign in as the agent and click the photo at the top left &rarr; [My profile](https://asita3.sg-host.com/my-profile/). Eleven fields and a file picker for the photo. One real save was **not** exercised over HTTP &mdash; see the follow-ups. |
| 15 | Role should be office-only, moved to read-only | Done | `db54c26`, and Novamira group `4a1010f505502bef7d71d161d12ec4b6` for the site side | [My profile](https://asita3.sg-host.com/my-profile/) as the agent &mdash; the job title is now text under "Set by the office", not a field. Ten fields are editable, one is not, and the save loop walks only the editable ten, so a crafted form cannot write it either. |
| 16 | Reuse photos the prototype already has for the tour | Done | `ed1b425` | Open `property.html`, click "Walk through the house in a virtual tour": thirteen rooms, not four. No photograph was added &mdash; the prototype already described all thirteen for the floor plan, and the tour now reads that same table. |
| 17 | The office's photo in the strip should go somewhere too | Done | `dc91809`, and Novamira group `368ca3674f032bd160955d83c702a226` for the site side | Signed in as `asitaaa`, the initials at the top left now link to Agents in wp-admin. As the agent they still link to [My profile](https://asita3.sg-host.com/my-profile/). |
| 18 | A floating mortgage calculator on every screen, closable, with a link in the header menu | Done | `879e6da`, and Novamira group `d307759b979b0b808b951dccd524f420` for the site side | [Any page on the live site](https://asita3.sg-host.com/) &mdash; the pill at the bottom left, or **Mortgage calculator** in the header menu. Close returns it to the pill. The same calculator is in the prototype's two pages. |
| 19 | Give back-to-top the same clearance over the mobile contact bar | Done | `bc3ffbb`, and Novamira group `6698140bbbd3423f438460032e3e8f87` for the site side | [Orange Avenue Ranch](https://asita3.sg-host.com/homes/orange-avenue-ranch/) on a phone, scrolled down &mdash; the arrow and the calculator pill sit on one line, 16px above the WhatsApp/Call bar. It used to overlap it by 5px. |
| 20 | The invisible pages: a privacy policy, dashboard screens out of search, and a way out of an empty search | Done | `973b37b`, and Novamira group `a20d9c51bf49024041d58ca866eab8da` for the site side | [The privacy policy](https://asita3.sg-host.com/privacy-policy/), linked beside the copyright in every footer and under the valuation form. Searching [“property”](https://asita3.sg-host.com/?s=property) no longer returns **Edit property**. [An empty search](https://asita3.sg-host.com/?s=zzzqqqnothingmatches) now offers three ways out. |
| 21 | Make the force-a-new-password tick actually force one, with a front-end screen, a strength meter and password suggestions | Done | `f1413b8` and `a753a48`, and Novamira group `fcc94c32e278a6f59005995241b7a575` for the site side | Tick **Make this agent choose a new password** on an agent, then sign in as them: every page sends you to [Choose a new password](https://asita3.sg-host.com/choose-a-new-password/) until you set one. The meter is WordPress's own, so `Larkline2026` reads **Very weak**, and the suggestion chips fill both boxes. Daniel Reyes is still flagged, so he will meet it at his next sign-in. |
| 22 | Create the “Larkline agent” role from the plugin when the site has lost it, from Settings and from the agent maintenance page | Done | `80336c9`, which mirrors the plugin into `wordpress/plugins/` &mdash; every file verified byte-for-byte against the server. Novamira groups `b534ed0bb50d1d3a5aaa8fccfc52eb4e` and `8aa97fd253cec005988b4664db768699` for the site side | [Agents &rarr; Agent Manager](https://asita3.sg-host.com/wp-admin/edit.php?post_type=larkline_agent&page=agent-manager-settings) &mdash; the new **Agent user role** section says the role exists and **Create the Larkline agent role** is greyed out. The same panel sits at the top of [Agent Management](https://asita3.sg-host.com/agent-management/). Delete the role and both turn into an amber notice with the button live; pressing it rebuilds it with `read`, `upload_files` and `larkline_manage_own_properties`, and gives that last one back to Administrator and Editor if they lost it too. |
| 23 | Colour each admin menu icon individually, without a plugin | Done | `7d7da58`, which mirrors the FluentSnippets snippet `8-admin-menu-icon-colours.php` into `wordpress/snippets/`. There is **no** Novamira group for this one: FluentSnippets stores snippets as files rather than database rows, so it leaves no AI Activity entry | Any wp-admin screen &mdash; view source for `<style id="larkline-menu-icon-colors">`, or just look at the menu. The first attempt was wrong and the screenshot caught it: setting `background` painted solid blocks over Homes, Agents and Valuation requests, because those were Dashicons rather than Adminino's Lucide masks. The snippet now branches on all three kinds of icon in the menu. |
| 24 | Lucide icons for Homes, Agents and Valuation requests | Done | Novamira group `c156559635f45e5794e83d950a154643` &mdash; one row in the option `mk_ame_icons`. Nothing in the repository, because this is a site setting | [Adminino &rarr; Items](https://asita3.sg-host.com/wp-admin/admin.php?page=mk-admin-menu&tab=left) &mdash; the three now carry `house`, `contact-round` and `mail`. `contact-round` rather than `users` so Agents does not read as a duplicate of the Users item. They took the green from request 23 automatically, because a Lucide icon moves an item onto that snippet's masked branch. |

Statuses are **Open**, **Doing**, **Done**, **Blocked** and **Won't**. Blocked
always names what it is waiting on. Won't stays in the table rather than
disappearing, so a declined request does not look like a forgotten one.

Evidence is an identifier you can check without asking Claude: a commit SHA for
anything in the repository, a Novamira group ID for anything in the WordPress
database, or a URL for anything a visitor can see. Note that site changes such as
menus never appear in the repository at all.

## Open follow-ups

- **The floor plans on seven listings are mock-ups, not real plans.** They are
  drawn by `tools/make-mock-floor-plans.py` and match each listing's bedroom and
  bathroom count and rough size, but they are invented. Orange Avenue Ranch keeps
  its original plan. Replacing any of them means uploading the real drawing and
  retyping that listing's room positions.
- **Every room has its own photo**: 75 rooms, 75 distinct Unsplash photos, none
  shared between listings. Each attachment is named for its listing and room,
  carries the photographer's credit in its caption, and keeps the Unsplash ID in
  `_larkline_unsplash_id`. They are still stock photographs of other people's
  houses, not these homes.
- **The gallery is still a list of attachment IDs.** On the WordPress screen it
  is a comma-separated text field, which the field rules say it should not be. It
  and the floor plan are both withheld from the agent's own form for that reason,
  so those two stay with the office.
- **A new agent's photo picker looks empty.** The Media Library shows someone
  only their own uploads, and all 75 room photos belong to `asitaaa`. An agent can
  upload their own, but cannot pick from what is already there. Letting agents
  browse the shared library is a one-line change if that turns out to matter.
- **The force-password-reset flag is enforced as of request 21.** A flagged
  agent is held on Choose a new password until they set one. Two things it still
  does not do: an agent who never signs in is never prompted, and setting a
  password from the Signing in box does not tick the box for you, so the office
  must do both if it wants the usual temporary-password flow.
- **Two paths are built but unexercised.** Setting a password for an account
  other than your own has only ever hit the "this is your own account" branch,
  because there was one user at the time. And the sign-in screen has been checked
  at desktop width only, not on a phone.
- **A test property is in the trash.** "Delete path test (safe to remove)", ID
  183, left there deliberately rather than deleted permanently.

- **Saving the profile works, confirmed by a real save.** On 3 December 2026 the
  agent signed in and changed their photo and phone through the form. The
  attachment belongs to `asitaaa_agent` and its alt text is the agent's name,
  which is set by the save handler and not by WordPress, so the save really did
  come through the front-end form. The upload was a 1707x2560 phone portrait and
  the theme cropped it into its own frame without disturbing the layout. The
  twelve sizes include the 160x160 the signed-in strip uses.

- **A test agent and its photo are in the trash.** "Profile test (safe to
  remove)", ID 188, and attachment ID 189. They were used to exercise the
  upload as my own account rather than as somebody else's. Daniel Reyes was
  left untouched.

- **Three of the four agents have no login.** Only Daniel Reyes is linked to a
  WordPress account, so he is the only one who can reach My profile. Priya
  Nair, Marcus Bell and Sofia Lindqvist are edited by the office under Agents
  until someone gives them one, in the Signing in box.

- **The two sites do not have the same pages, and are not meant to.** The
  prototype on GitHub Pages is two files, `index.html` and `property.html`.
  Everything else on asita3 &mdash; the listings, the agents, the journal, My
  properties, the property editor, My profile and the sign-in screen &mdash; is
  WordPress, and needs PHP, a database and a signed-in session. So
  `asitaaa.github.io/Prototype-v2/my-profile/` returns 404 and always will:
  there is no visitor to have a profile and nowhere to upload a photo to. From
  request 7 onwards the logged-in side was built straight in the theme and was
  never mocked up in the prototype. When these notes say the two sites are out
  of step, that means the copy on the two pages they share, not the page list.

- **Three differences between the two sites are deliberate.** The prototype's
  footer says "Prototype v2." and the live one does not; the live valuation
  form has a real error message because it really submits; and the journal
  cards are ordered by post date on the live site and by hand in the
  prototype.

- **The audit of the invisible pages found five gaps; three were fixed.** Left
  undone on purpose, by decision: **terms and conditions**, which a brochure
  site with no transactions does not strictly need and which is worth adding
  only to govern reuse of the listing photos, plans and tours; and a
  **maintenance page**, skipped because WordPress shows its own message for the
  few seconds a core update takes and there is no scheduled downtime. A cookie
  banner was recommended against: the site sets no analytics, advertising or
  tracking cookies, so there is nothing to consent to.

- **Nobody who fills in the valuation form hears from the site again.** The
  request reaches the office inbox and is stored as a private record, but the
  person who typed their phone number gets only the message on screen. A short
  auto-reply naming the agent for their city was proposed and not built.

- **The privacy policy carries the fictional contact details.** Lincoln Avenue,
  714-555-0100 and hello@larkline.example, matching the rest of the site. The
  last paragraph of the page says so in italics. All of it must be replaced
  with the real address, telephone number and email before launch, along with
  the two-year retention period, which was chosen as a sensible default and not
  by anyone with authority to choose it.

- **The mortgage calculator pill sits on top of the footer on short pages.** On
  the 404 and on an empty search the footer is inside the viewport, and the pill
  covers the copyright line. It is the same family of problem as request 19, but
  against the footer rather than the mobile contact bar. Found during the audit,
  not fixed.


- **The password screen is the heaviest page on the site.** Matching wp-admin's
  judgement means loading WordPress's own meter, which depends on jQuery and
  fetches zxcvbn, 803 KB, on the first keystroke. It loads on that one page and
  nowhere else, and the media library was taken off it in the same change. A
  hand-written scorer would be about a kilobyte, but it would not agree with
  what wp-admin tells the same person.

- **Two things the forced reset still does not do.** An agent who never signs in
  is never prompted, and setting a password in the Signing in box does not tick
  the force box for you, so the office must do both for the usual
  temporary-password flow.
