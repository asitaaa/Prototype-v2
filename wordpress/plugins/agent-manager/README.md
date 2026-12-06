# Agent Manager

WordPress plugin: an admin-only page for managing the site's **own** agent records
and the WordPress user each agent belongs to.

## What it does

- **Settings** (under the site's existing Agents menu) — a user dropdown for the admin user,
  derived from the site on activation: the activating login when it can `manage_options`,
  otherwise that site's first administrator. Nothing is hardcoded.
- **Generate page** — creates a private page containing `[agent_manager]`.
- **Reset — delete generated page** — hard-deletes that page so it can be generated again.
- **Agent CRUD** — on the site's agent post type (`larkline_agent` by default, filterable via
  `agmgr_post_type`), with the fields that post type registers, the bio, the status, the order,
  and any attached taxonomy (Service areas).
- **New agent account** — the create-user dialog prefills the username from the agent's name
  (blanks become underscores), the email from their email field and today's date as the password,
  all editable. Where the site supports it, a ticked-by-default box sets the agent's
  force-password-reset flag so the theme makes them choose a new password at first sign-in.

  That flag is the **host theme's** mechanism, not this plugin's. Support is detected by asking
  whether the agent post type registers the meta key (`agmgr_force_reset_meta_key`, default
  `_larkline_force_password_reset`). On a site without it the box is hidden, nothing is written,
  and the dialog warns that the account keeps the password you set and that you should use your
  own process - hand it over securely and have them change it, or send a reset from Users. The
  settings screen carries the same note.
- **Agent user role** — both the settings screen and the agent manager show whether the role an
  agent signs in with (`larkline_agent_user` by default, filterable via `agmgr_agent_role`) exists
  on this site. When it does not, they say so and the **Create the “Larkline agent” role** button is
  enabled; when it does, the same button is drawn disabled, so the mechanism stays visible on a
  healthy site. The handler re-checks and refuses when the role is already there, so an existing
  role's capabilities are never overwritten.

  The role is created with `read`, `upload_files` and the host theme's own capability (taken from
  `larkline_dashboard_capability()` when the theme exposes it, otherwise
  `larkline_manage_own_properties`; filterable via `agmgr_agent_role_caps`) and nothing else, which
  is what the theme itself registers. Creating it needs `manage_options` — a designated non-admin
  sees the message but no button.

  This exists because the theme registers that role only once: it stamps a version into an option
  and skips the work on every later load, so a role deleted afterwards never comes back on its own,
  and from then on accounts created here fall through to subscriber and cannot reach the agent
  dashboard.

  Creating the role also gives that same capability back to the office's own roles (`administrator`
  and `editor` by default, filterable via `agmgr_office_roles`) wherever they exist and lack it -
  the theme grants those in the same run-once block, so a site that lost the role has usually lost
  the office grants too, and an office account that cannot edit a property is the same breakage
  wearing a different hat. Only roles that exist and actually lack the capability are touched, so
  running it twice writes nothing, and the panel says which roles will be repaired before the
  button is pressed.
- **Agent ↔ user** — reads and writes the post type's own `_larkline_user_id` meta, so the link
  is the same one the theme's agent dashboard uses. One user per agent; a user already linked to
  another agent is refused.

## It stores no agents of its own

Deleting an agent asks for confirmation naming the linked account, trashes the agent, and
permanently deletes that WordPress user - reassigning anything they authored to the admin user.
An administrator, the designated admin user, your own account, and multisite accounts are never
deleted; the agent is still trashed and the notice says why the account was kept.

Fields are read from `get_registered_meta_keys()` for the agent post type, so a field the theme
adds later appears on the form automatically, and `update_post_meta()` runs the post type's own
`sanitize_callback`. Deleting an agent moves it to the trash, recoverable in wp-admin.

Version 1 kept agents in custom tables. On upgrade, anything left there is migrated into real
agent records as **drafts** (tagged with `_agmgr_legacy_id`) and the old tables are left in place;
drop them by hand once you are satisfied.

## Leftover accounts

Accounts the dialog creates are stamped with `_agmgr_created_at` / `_agmgr_created_for`. The
settings screen lists any agent account linked to no agent - created here for an agent that was
later deleted, created but never linked, or simply given the agent role elsewhere - and deletes
them one at a time. The handler re-checks that the account really is orphaned before deleting, so
a tampered form cannot point it at a working account, and the same guards as agent deletion apply
(administrator, designated admin user, your own account, multisite).

## Access control

Every screen, the shortcode, and every form handler call `AGMGR_Access::is_admin_user()`:
allowed if the user has `manage_options`, **or** is the user designated in Settings.
Settings writes (save / generate / reset) additionally require `manage_options`.

The generated page is `private`, so a designated non-administrator without `read_private_pages`
sees a 404 — publish the page if you want it reachable by them; the shortcode still gates it.

## Files

| File | Role |
| --- | --- |
| `agent-manager.php` | Bootstrap, constants, activation hook |
| `includes/class-agmgr-install.php` | Settings seeding, legacy migration |
| `includes/class-agmgr-settings.php` | Option accessors, site-derived default admin user |
| `includes/class-agmgr-access.php` | Permission checks |
| `includes/class-agmgr-agents.php` | Agent post type data layer |
| `includes/class-agmgr-controller.php` | `admin-post.php` handlers, nonces, notices |
| `includes/class-agmgr-ui.php` | Settings + manager renderers |
| `includes/class-agmgr-admin.php` | Settings screen under the Agents menu |
| `includes/class-agmgr-shortcode.php` | `[agent_manager]` |
| `assets/agmgr.css` | Styling for both the generated page and the settings screen |
| `uninstall.php` | Removes this plugin's options and legacy tables only |
