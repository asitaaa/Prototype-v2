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
| 5 | Give every listing its own photos, and delete the shared ones | Done | `REPLACE_SHA`, and Novamira group `6467a716b75265dbe038f7bf08ba9e3a` for the site side | Open two listings side by side &mdash; no photo appears on both. 75 rooms, 75 photos. |

Statuses are **Open**, **Doing**, **Done**, **Blocked** and **Won't**. Blocked
always names what it is waiting on. Won't stays in the table rather than
disappearing, so a declined request does not look like a forgotten one.

Evidence is an identifier you can check without asking Claude: a commit SHA for
anything in the repository, a Novamira group ID for anything in the WordPress
database, or a URL for anything a visitor can see. Note that site changes such as
menus never appear in the repository at all.

## Open follow-ups

- **The Homes edit screen is half-converted.** The virtual tour repeater is built
  to the current Pencilino field rules (sections, labels, help text, a real
  repeater, a Media Library picker), and its shared look and behaviour now live
  in the **Fields admin style** and **Fields admin scripts** snippets. The other
  sixteen listing fields above it still use the old `form-table` markup, so the
  one screen shows two styles. Converting them is mechanical but touches every
  field's saving, so it was left out of the tour request rather than done
  quietly. The Agents screen has the same gap.
- **Room photos are shared between listings.** All eight listings have rooms
  now, but they draw on fourteen WebP photos (attachments 80-93, 1600x900, from
  Unsplash), so the same kitchen photo appears on several listings. Real photos
  per listing would replace them one row at a time.
- **Only Orange Avenue Ranch has a floor plan**, so it is the only listing with
  hotspots. Its thirteen rooms are positioned from the prototype's own plan
  geometry. A listing with rooms but no plan simply shows the tour link on its
  own, with no plan section.
- **The floor plans on seven listings are mock-ups, not real plans.** They are
  drawn by `tools/make-mock-floor-plans.py` and match each listing's bedroom and
  bathroom count and rough size, but they are invented. Orange Avenue Ranch keeps
  its original plan. Replacing any of them means uploading the real drawing and
  retyping that listing's room positions.
- **Every room now has its own photo**: 75 rooms, 75 distinct Unsplash photos,
  none shared between listings. Each attachment is named for its listing and
  room, carries the photographer's credit in its caption, and keeps the Unsplash
  ID in `_larkline_unsplash_id` so a photo can be traced back to its source.
  They are still stock photographs of other people's houses, not these homes.
