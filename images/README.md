# Replacing Template Images with Real Photos

The site no longer uses the old template stock photos. Everything now points at
`images/brand/` (logo) and `images/photos/` (photo slots). Each slot holds a
licensed stock photograph so the site previews as finished — replace the file at
the same path with your own photo (same file name, any size) and the whole site
updates automatically. No code changes needed.

### Photo credits

The current photographs in `images/photos/*.jpg` come from Pexels
(https://www.pexels.com/license/ — free to use, no attribution required).
They are stand-ins: swap in photographs of Grace Fellowship itself, which will
always look better than generic stock.

| Slot | Source photograph |
| --- | --- |
| `hero-welcome.jpg` | Aisle of a Gothic church — Pexels 8146869 |
| `mosaic-1.jpg` | Pews and Bibles, church interior — Pexels 13368187 |
| `mosaic-2.jpg` | Silhouetted hands raised in worship with a cross — Pexels 39009429 |
| `mosaic-3.jpg` | Congregation gathered for a service — Pexels 29117524 |
| `banner-about.jpg` | Beam of light on a pew with a carved cross — Pexels 9733644 |
| `banner-events.jpg` | Silhouette of a worshipper with a raised hand — Pexels 13899663 |
| `banner-gallery.jpg` | Blurred church interior with blue windows — Pexels 2061525 |
| `banner-giving.jpg` | Cross silhouetted against a golden sunset — Pexels 7431127 |
| `banner-news.jpg` | Wooden pews in a sunlit church — Pexels 29281308 |
| `banner-programmes.jpg` | Sanctuary aisle with a rose window — Pexels 5549515 |
| `banner-visit.jpg` | Church bell tower at dusk — Pexels 18689710 |
| `banner-contact.jpg` | Hands open in prayer — Pexels 35985950 |
| `banner-default.jpg` | Congregation seen from behind during a service — Pexels 33816295 |
| `welcome-section.jpg`, `gallery-fallback.jpg`, `event-worship.jpg` | Church choir in Lagos — Pexels 30550589 |
| `blog-fallback.jpg`, `event-prayer.jpg` | Congregation in prayer, Benin City — Pexels 16274229 |
| `giving.jpg`, `event-youth.jpg` | Man praying at a pew, Ibadan — Pexels 30356537 |
| `event-community.jpg` | Devotion in a Nigerian church, Ibadan — Pexels 30356539 |
| `event-outreach.jpg` | Clergyman preaching — Pexels 34170759 |
| `event-fellowship.jpg` | African congregation in black and white — Pexels 18859686 |

Keep the file names exactly as they are.

## Logo

| File | What it is | Recommended |
| --- | --- | --- |
| `brand/logo.svg` | Logo in the header, footer and favicon | Your logo as SVG (or PNG renamed to `logo.svg` is not needed — see below) |

If you only have a PNG/JPG logo, replace `images/brand/logo.svg` with your own
SVG, **or** drop your file at `images/brand/logo.png` and update the three
`images/brand/logo.svg` references in `header.php` / `footer.php` to
`images/brand/logo.png`.

## Photo slots

| File | Where it appears | Best photo | Size |
| --- | --- | --- | --- |
| `photos/hero-welcome.jpg` | Homepage hero (full screen) | Wide worship/service shot | 1920×900+ |
| `photos/mosaic-1.jpg` | Homepage mosaic, "Get to Know Us" | Portrait or square, architecture/detail | 4:5, ~1200×1500 |
| `photos/mosaic-2.jpg` | Homepage mosaic, "Events" | Portrait or square, worship moment | 4:5, ~1200×1500 |
| `photos/mosaic-3.jpg` | Homepage mosaic, "Plan a Visit" | Portrait or square, congregation | 4:5, ~1200×1500 |
| `photos/welcome-section.jpg` | Homepage welcome block | Congregation or building | 4:3, ~1200×900 |
| `photos/banner-about.jpg` | About Us page banner | Church family or building | 1920×630 |
| `photos/banner-programmes.jpg` | Programmes page banner | Small group / Bible study | 1920×630 |
| `photos/banner-events.jpg` | Events page banner | People at an event | 1920×630 |
| `photos/banner-news.jpg` | News page banner | Ministry activity | 1920×630 |
| `photos/banner-gallery.jpg` | Gallery page banner | Worship or celebration | 1920×630 |
| `photos/banner-visit.jpg` | Plan Your Visit banner | Welcoming / front entrance | 1920×630 |
| `photos/banner-default.jpg` | Fallback for any page without a banner | Generic church photo | 1920×630 |
| `photos/giving.jpg` | Give / Support page | Offering / giving moment | 4:3, ~1200×900 |
| `photos/blog-fallback.jpg` | News card when a post has no image | Generic ministry photo | 16:10, ~1280×800 |
| `photos/gallery-fallback.jpg` | Gallery tile when a photo is missing | Generic church photo | 4:3, ~1200×900 |

### Notes

- Use `.jpg` or `.png` files in place of the `.svg` placeholders if you prefer —
  just keep the same file name. E.g. replace `photos/hero-welcome.jpg` with
  `photos/hero-welcome.jpg`.
- SVG placeholders scale perfectly; JPG/PNG will be cropped with
  `background-size: cover`, so upload the largest version you have.
- News and gallery images added through the admin panel are stored in
  `uploads/` and take priority over these placeholders automatically.
- The old template files (`slide1.jpg`, `slide2.jpg`, `para1.jpg`,
  `newhere.jpg`, `logo.png`, `blog-image*.jpg`, `gallery-img*.jpg`) are kept in
  `images/` for backwards compatibility with old database entries and can be
  deleted later once no longer referenced.
