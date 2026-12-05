# Navigation & Mobile Drawer Accessibility Audit

**Project:** Grace Fellowship Church public site  
**Audit date:** 2026-12-05  
**Scope:** Desktop navigation dropdowns, mobile off-canvas drawer, keyboard interaction, ARIA markup, focus management, and CSS delivery.

## Executive summary

The updated navigation has a strong accessibility foundation. The source-level audit passed PHP syntax validation, confirmed unique submenu IDs, verified every `aria-controls` target, and confirmed that desktop and mobile dropdowns emit `aria-haspopup`, `aria-expanded`, and labelled submenu relationships.

The mobile drawer now has an accessible dialog name, focus restoration, a keyboard focus loop, Escape-to-close behavior, and synchronized `aria-expanded`/`hidden` state for submenus. Mobile parent labels are normal destination links with separate disclosure buttons. The desktop navigation now has roving `tabindex`, Left/Right movement between top-level items, Up/Down movement within submenus, Home/End handling, and Escape-to-close behavior.

A true Lighthouse or rendered browser audit was attempted again in this environment. The existing preview tabs at `http://127.0.0.1:8000/index.php` still failed with connection timeouts, and no local HTTP listener was available on ports 80, 443, or 8000. Lighthouse could not be executed without a reachable rendered page. Findings below therefore distinguish verified source behavior from behavior that remains pending live browser and screen-reader confirmation.

## Automated/source checks completed

| Check | Result | Evidence |
|---|---:|---|
| `includes/nav.php` PHP syntax | PASS | `php -l` reported no syntax errors |
| `includes/header.php` PHP syntax | PASS | `php -l` reported no syntax errors |
| `includes/footer.php` PHP syntax | PASS | `php -l` reported no syntax errors |
| Desktop submenu IDs unique | PASS | 5 IDs, all unique |
| Mobile submenu IDs unique | PASS | 5 IDs, all unique |
| Desktop `aria-controls` targets | PASS | 5 controls, all targets present |
| Mobile `aria-controls` targets | PASS | 5 controls, all targets present |
| Dropdown expanded state present | PASS | Desktop and mobile triggers emit `aria-expanded="false"` |
| Submenu names present | PASS | Each submenu has an accessible `aria-label` |
| Mobile dialog naming | PASS | `role="dialog"`, `aria-modal="true"`, `aria-labelledby="mobileMenuTitle"` |
| Production CSS references | PASS | Four minified bundles are referenced with mtime cache-busting |

## Verified accessibility behavior from source

### Desktop navigation

- Dropdown triggers expose `aria-haspopup="true"`, `aria-expanded`, and `aria-controls`.
- Submenus use `role="menu"` and child links use `role="menuitem"`.
- Enter, Space, and Arrow Down open a dropdown from its trigger.
- Opening from the keyboard moves focus to the first submenu link.
- Escape closes the dropdown.
- Focus leaving a dropdown closes it.
- Pointer hover and keyboard focus/open state share the same visible styling.
- Focus-visible outlines are defined and use the gold contrast color.

### Mobile drawer

- The drawer is exposed as a modal dialog with an accessible name.
- The menu button exposes `aria-expanded` and `aria-controls`.
- Opening the drawer moves focus to the close button.
- Closing the drawer restores focus to the menu button.
- Escape closes the drawer.
- Tab and Shift+Tab are trapped inside the drawer while it is open.
- Mobile submenu triggers update `aria-expanded` and the submenu `hidden` state together.
- Submenu chevrons are marked decorative with `aria-hidden="true"`.
- Reduced-motion users do not receive the submenu opening animation.

## WCAG-oriented assessment

| Criterion | Assessment | Notes |
|---|---|---|
| 1.3.1 Info and relationships | Pass at source level | Navigation relationships and submenu ownership are represented in markup and ARIA. |
| 2.1.1 Keyboard | Pass at source level / pending live test | Desktop roving tabindex and Arrow/Home/End/Escape handlers are present; mobile destination links and disclosure buttons are separate. Browser execution was unavailable. |
| 2.1.2 No keyboard trap | Pass at source level | The drawer trap is bounded and Escape provides an exit. Live confirmation remains pending. |
| 2.4.3 Focus order | Pass at source level | Drawer opens on the close button, returns focus to the opener, and cycles through drawer controls. |
| 2.4.7 Focus visible | Pass at source level | `:focus-visible` styles and dark-header focus overrides are defined. |
| 4.1.2 Name, role, value | Pass at source level | Dialog, triggers, controls, expanded state, and submenu labels are represented. |
| 2.4.6 Headings and labels | Pass for menus | Mobile dialog and submenu labels are present; live screen-reader wording is pending. |

## Findings and recommendations

### Resolved: mobile parent links are now independent from disclosure controls

Each mobile dropdown group now has a normal clickable parent link plus a separate, labelled disclosure button. This allows users to open the overview route and expand the submenu independently.

### Resolved at source level: desktop menubar keyboard model

The desktop menubar now uses roving `tabindex`. Left/Right moves between top-level items, Down/Up opens a submenu at its first/last item, Arrow Up/Down cycles submenu links, Home/End moves to the first/last item, and Escape closes a submenu and restores focus to its trigger. Live browser and screen-reader confirmation is still pending because the preview endpoint is unavailable.

### Low: live screen-reader wording is unverified

The markup provides names and states, but the exact announcements depend on the browser and screen reader combination. This needs live testing with NVDA/Firefox or Chrome, JAWS/Chrome or Edge, and VoiceOver/Safari.

### Environment limitation: no Lighthouse result

Lighthouse, axe-core, and browser interaction could not be run because the connected browser could not reach the local preview endpoint. Two existing preview tabs reported connection timeouts for `127.0.0.1:8000/index.php`. Apache configuration syntax was valid, but no active local listener was detected on the expected ports. This is an environment/preview-server issue, not a reported site pass.

## Remaining WCAG gaps to verify live

The source audit does not establish full compliance for rendered visual behavior. The remaining live checks are:

- **1.4.3 Contrast (Minimum):** verify computed contrast for the gold text, muted submenu text, focus rings, and hover states against the actual dark header and mobile drawer backgrounds.
- **1.4.10 Reflow:** verify 320 CSS-pixel width and 200% zoom without horizontal scrolling or clipped drawer controls.
- **2.1.1 Keyboard and 2.4.3 Focus Order:** exercise the roving menubar in Chromium/Edge, Firefox, and Safari to confirm browser-specific focus behavior and that hidden submenu links are never reached by Tab.
- **2.1.2 No Keyboard Trap:** confirm the modal drawer can always be exited with Escape and that focus returns to the opener after resize or route navigation.
- **4.1.2 Name, Role, Value:** verify the exact announcements of `aria-expanded`, `aria-controls`, the dialog name, and separate mobile disclosure buttons with NVDA, Narrator, VoiceOver, and TalkBack.
- **2.5.8 Target Size:** verify the rendered mobile parent links, disclosure buttons, close button, and CTA controls meet the 24 by 24 CSS-pixel minimum and remain comfortably tappable.

## Browser and device test matrix

The following matrix is the recommended live test plan. The status reflects this audit session, not an assumed pass.

| Browser/device | Keyboard or assistive technology | Status | What to verify |
|---|---|---:|---|
| Chrome / Windows desktop | Keyboard only | Pending | Tab order, Enter/Space/Arrow Down opening, Escape close, focus visibility |
| Edge / Windows desktop | Keyboard + Narrator | Pending | Trigger name, expanded/collapsed announcement, submenu reading order |
| Firefox / Windows desktop | Keyboard + NVDA | Pending | Menu semantics, focus movement, Escape behavior, no hidden submenu focus |
| Chrome / Windows desktop | JAWS | Pending | Dialog and menu announcement quality |
| Safari / macOS | VoiceOver + keyboard | Pending | Drawer naming, modal boundary, focus return, submenu state announcements |
| Safari / iPhone | VoiceOver + touch rotor | Pending | Drawer reachability, submenu disclosure, page scroll lock, close control |
| Chrome / Android | TalkBack + touch | Pending | Drawer focus, expanded state, touch target size, scrollable drawer |
| Touch laptop / Windows | Touch + keyboard | Pending | First tap opens dropdown, second tap navigation behavior, no hover trapping |
| 320px phone viewport | Browser zoom / narrow width | Pending | No horizontal overflow, drawer scroll, CTA visibility, safe-area padding |
| 200% browser zoom | Keyboard | Pending | Text reflow and usable drawer width |

## Recommended live test script

1. Load the homepage at desktop width and use only Tab and Shift+Tab. Confirm the focus order reaches the menu trigger, dropdown links, and calls to action in a logical order.
2. Focus `What's On`, press Enter, and confirm the submenu opens, the trigger announces expanded, and focus lands on `Events`.
3. Press Escape and confirm focus returns to the `What's On` trigger.
4. Open `More`, tab through News, Gallery, and Contact, then leave the menu and confirm it closes.
5. At a mobile breakpoint, open the drawer with the menu button. Confirm focus moves to Close, the page behind it is not reachable by Tab, and Escape restores focus to the opener.
6. Open `What's On` and `More` in the drawer. Confirm screen readers announce expanded/collapsed state and the submenu links are reachable only while expanded.
7. Test the mobile parent labels and their adjacent disclosure buttons independently. Confirm that the parent navigates and the disclosure expands without navigation.
8. Repeat with NVDA/Firefox, Narrator/Edge, VoiceOver/Safari, and TalkBack/Chrome.
9. Run Lighthouse Accessibility and axe DevTools on the rendered page after the preview server is reachable. Record the score and any color-contrast or landmark findings.

## Performance note

The active public CSS bundles are now served in minified form. The four active source files total **203,149 bytes**; the minified equivalents total **164,806 bytes**, saving **38,343 bytes (18.9%)** before HTTP compression. Readable source stylesheets remain in place for maintenance, while the header uses cache-busted `.min.css` files.

## Conclusion

The navigation is substantially improved at the markup and interaction-source level. Mobile overview links and disclosure controls are now independent, and the desktop menubar implements the requested roving-arrow-key model. It should not yet be called fully browser- or screen-reader-verified because the local preview endpoint was unavailable during this audit. The remaining step is live testing with the browser and screen-reader matrix listed above.

## Follow-up audit: contrast, reflow, and live preview

### Contrast spot checks

The following source-token combinations were calculated against WCAG 2.x contrast thresholds:

| Combination | Ratio | Result |
|---|---:|---|
| White on `#0a0a0a` | 19.80:1 | AAA for normal text |
| Gold `#fbc457` on `#0a0a0a` | 12.38:1 | AAA for normal text |
| Grey `#6b6b6b` on white | 5.33:1 | AA for normal text |
| Blue `#003da5` on white | 9.50:1 | AAA for normal text |
| `#444444` on white | 9.74:1 | AAA for normal text |
| Approx. 68% white blended over `#0a0a0a` | 8.92:1 | AAA for normal text |

These are token-level spot checks, not a complete rendered-page contrast audit. Semi-transparent overlays, image-backed hero states, browser antialiasing, and every inherited state still require live inspection.

### Reflow review

Source rules provide `overflow-x: hidden`, bounded logo sizing, safe-area-aware container padding, a scrollable mobile drawer, `width: min(420px, 92vw)`, and responsive grid constraints. These are positive indicators for 320 CSS-pixel reflow and 200% zoom, but the final determination still requires rendered viewport testing.

### Navigation code review

Two further robustness improvements were applied: hidden submenu links are excluded from the mobile focus loop, and the active desktop page receives the roving `tabindex="0"`. The embedded JavaScript passes Node syntax validation. The mobile parent-link/disclosure split and desktop Arrow/Home/End behavior remain structurally valid.

### Live preview attempt

The requested `http://127.0.0.1:8000/index.php` endpoint was started through the local PHP executable and reported a startup message, but no listening socket was observable and both browser navigation attempts timed out. Apache configuration syntax was also valid, but no HTTP listener was active on the configured ports. No Lighthouse score is reported because the page was not reachable.
