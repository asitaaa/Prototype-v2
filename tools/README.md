# tools

## make-mock-floor-plans.py

Draws the mock floor plans for the seven listings that had none, in the same
visual language as the prototype's own plan: a 780 × 560 viewBox, so every room
rectangle doubles straight into the 1560 × 1120 image the theme shows.

The same rectangles become the hotspots. Because the image is exactly 2× the
viewBox, a room at `x=310` in the drawing is at `39.74%` across the picture, and
the hover lines up without anyone measuring anything by hand.

```bash
python3 tools/make-mock-floor-plans.py          # writes /tmp/plans/out/*.svg + manifest.json
node <browser-automation>/browser.mjs about:blank \
  --script tools/make-mock-floor-plans.render.mjs   # rasterises them to PNG
```

The PNGs are then converted to WebP and attached to each listing on the site;
they are listing content, so they live in the Media Library, not in this repo.

The script checks its own output before it draws: no marker may sit on top of a
room, and no interior room may stick out through the wall outline. Both caught
real mistakes the first time round.
