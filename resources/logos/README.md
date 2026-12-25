# Logo packages

Every BIP! logo version (main logo or special edition) is **one self-contained SVG file**.
Admins upload, schedule and download packages in **Admin > Logos**; they are stored in the
`logo_versions` table, and the periods they were displayed in `logo_version_periods`.
Render the displayed logo, or any other version, with `app\components\LogoWidget`.

The files here are the versions used so far. The migrations load them into the database; later
changes are made in Admin > Logos, not here.

| Package | Version |
|---------|---------|
| `main-v1.svg`, `main-v2.svg`, `main-v3.svg` | Earlier main logos |
| `regular.svg` | Current main logo. Also shown when no logo is active or the tables do not exist yet |
| `christmas-2019.svg`, `christmas-2025.svg`, `10-years-static.svg` | Special editions, static |
| `10-years.svg` | Special edition, animated: a good starting point for a new one |

## Rules

- SVG with a `viewBox` cropped to the artwork. Text must be converted to outlines.
- Styles and animations go in a `<style>` element inside the SVG. Each logo is rendered in its
  own shadow DOM, so ids, class names and keyframes cannot clash with the page or other logos.
- No JavaScript, no external files, no backslash escapes in CSS. Uploads breaking this are rejected.
- PNG, JPG and WebP files can be uploaded too: they are wrapped in an SVG automatically.

## Animating on hover

Use both selectors, so that the animation also works when the file is opened on its own:

    svg:hover .flake, svg.is-playing .flake { animation: fall 900ms ease-in; }

On the website `web/js/bipLogo.js` adds `is-playing` on hover/touch and removes it once the
animations have finished, so they are not cut short when the pointer leaves. It also gives every
element with the class `jitter` a random `--jitter` value (0 to 1) each time:

    animation-delay: calc(var(--jitter, 0.4) * 300ms);

Animations without a hover selector simply run all the time. Visitors who prefer reduced motion
get no animation.
