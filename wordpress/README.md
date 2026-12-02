# Larkline Estates on WordPress

The prototype in this folder's parent, converted into a custom WordPress theme
that works with the Pencilino plugin. Live at https://asita3.sg-host.com/

## What is here

- `larkline-estates/` — the theme, exactly as deployed. The design system is the
  prototype's own framework, every framework class and variable now carrying the
  `pcl-` prefix. Project classes carry no prefix.
- `snippets/` — the site's own code, as it is stored in FluentSnippets. These are
  not theme files: they register the Homes and Agents collections, the service
  area taxonomy, and the valuation form handling, so a redesign never takes them
  away. Each one is a separate snippet that can be switched off on its own.

## Who owns what

- The theme owns layout, markup, CSS, JavaScript and responsive behaviour.
- Pencilino owns the static client-facing text and images, by stable field ID.
- WordPress owns the pages, menus, media, listings, agents and journal posts.
