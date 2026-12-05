# WCAG 2.1 Accessibility Checklist
## Grace Fellowship Church navigation, mobile drawer, and shared components

**Review scope:** shared PHP templates, navigation, mobile drawer, footer, page banner, sidebar, alert helper, and active CSS/JavaScript source.

**Target:** WCAG 2.1 Level AA. This is a source review plus static validation, not a formal conformance claim. Live browser, screen-reader, zoom/reflow, and automated audit results remain pending because the local endpoint at `http://127.0.0.1:8000/index.php` has not been reachable during this task.

### Status key

- **Pass — source verified:** the implementation or a reliable source safeguard was found.
- **Partial — live pending:** source support exists, but runtime behavior needs browser/AT verification or depends on content not statically known.
- **Fail — action needed:** a concrete gap was found.
- **N/A — not applicable:** the criterion is not exercised by the reviewed navigation/components.

## Perceivable

| SC | Requirement | Status | Evidence / next action |
|---|---|---|---|
| 1.1.1 Non-text Content | Meaningful images have text alternatives; decorative images are ignored. | **Partial — live pending** | Navigation icons and breadcrumb home icon are decorative/hidden; the header logo is intentionally empty-alt next to visible text; shared content images and card alternatives still need a content-by-content review. |
| 1.2.1 Audio-only and Video-only (Prerecorded) | Alternatives for prerecorded media. | **N/A** | Not exercised by the reviewed navigation/drawer components. |
| 1.2.2 Captions (Prerecorded) | Captions for prerecorded synchronized media. | **Partial — live pending** | The navigation links to sermons/watch-live content, but media pages were not audited here. Review every embedded or uploaded video. |
| 1.2.3 Audio Description or Media Alternative (Prerecorded) | Audio description or equivalent alternative. | **Partial — live pending** | Media pages not included in this component audit. |
| 1.2.4 Captions (Live) | Captions for live synchronized media. | **Partial — live pending** | Watch Live destination not tested. |
| 1.2.5 Audio Description (Prerecorded) | Audio description for prerecorded video. | **Partial — live pending** | Media pages not included in this component audit. |
| 1.3.1 Info and Relationships | Structure and relationships are programmatically determinable. | **Pass — source verified** | Desktop menubar roles, mobile navigation landmark, labelled mobile dialog, breadcrumb navigation landmark, ordered breadcrumb list, current-page state, form label, and heading structure are present. |
| 1.3.2 Meaningful Sequence | Reading/focus order preserves meaning. | **Pass — source verified** | Drawer DOM order follows the visible header, navigation, and CTA order; separate mobile parent links precede their disclosure buttons/submenus. |
| 1.3.3 Sensory Characteristics | Instructions do not rely only on shape, location, or sensory characteristics. | **Pass — source verified** | Navigation uses text labels and explicit controls, not colour or position alone. |
| 1.3.4 Orientation | Content is not restricted to one display orientation. | **Partial — live pending** | Responsive CSS does not intentionally lock orientation; verify drawer, sticky CTA, and dropdowns in portrait and landscape. |
| 1.3.5 Identify Input Purpose | Common personal-data inputs expose an appropriate purpose. | **Partial — live pending** | Newsletter email has an explicit label and `type="email"`; add/verify `autocomplete="email"` if the form is intended to collect a personal email address. |
| 1.4.1 Use of Color | Colour is not the sole means of conveying information. | **Pass — source verified** | Active/open states also use text, borders, and disclosure state; links remain text-labelled. Live visual verification remains advisable. |
| 1.4.2 Audio Control | User can pause/stop or control audio that plays automatically. | **N/A** | No autoplay audio control was found in the reviewed shared components. |
| 1.4.3 Contrast (Minimum) | Text has at least 4.5:1, or 3:1 for large text. | **Pass — source verified** | Recorded spot checks: white/#0a0a0a 19.80:1, gold/#0a0a0a 12.38:1, grey/#fff 5.33:1, blue/#fff 9.50:1, #444/#fff 9.74:1. Recheck dynamic/admin-authored colours. |
| 1.4.4 Resize Text | Text works at 200% resize without loss of content/function. | **Partial — live pending** | Relative sizing and responsive safeguards exist; verify at 200% in a real browser, especially the desktop menu and drawer CTA stack. |
| 1.4.5 Images of Text | Text is not presented as an image unless essential. | **Pass — source verified** | Branding SVG is the only expected image-text exception; navigation labels are HTML text. |
| 1.4.10 Reflow | Content works at 320 CSS px without two-dimensional scrolling. | **Partial — live pending** | Source safeguards include `overflow-x:hidden`, bounded logo sizing, scrollable drawer, safe-area padding, and `width:min(420px,92vw)`; browser verification is still required. |
| 1.4.11 Non-text Contrast | UI components and meaningful graphics have at least 3:1 contrast. | **Partial — live pending** | Focus rings, borders, drawer controls, and icons have source styling; inspect rendered states against every background. |
| 1.4.12 Text Spacing | User-applied text-spacing overrides do not break content/function. | **Partial — live pending** | No dedicated text-spacing test has run. Verify navigation, CTA buttons, and footer form with WCAG spacing overrides. |
| 1.4.13 Content on Hover or Focus | Additional hover/focus content is dismissible, hoverable, and persistent. | **Partial — live pending** | Desktop dropdowns are keyboard/pointer controlled; verify hover persistence, Escape dismissal, and focus movement in a browser. |

## Operable

| SC | Requirement | Status | Evidence / next action |
|---|---|---|---|
| 2.1.1 Keyboard | All functions work from a keyboard. | **Pass — source verified** | Desktop menubar supports Tab, Arrow Left/Right, Arrow Up/Down, Home/End, and Escape; mobile drawer supports Tab, Escape, focus trap, and focus return. Run browser keyboard regression. |
| 2.1.2 No Keyboard Trap | Focus can leave every component using standard keys. | **Pass — source verified** | Drawer trap is bounded to the open dialog and Escape closes it/restores focus. Verify with real keyboard interaction. |
| 2.1.4 Character Key Shortcuts | Single-character shortcuts can be turned off/remapped. | **N/A** | No single-character shortcut feature was found. |
| 2.2.1 Timing Adjustable | Time limits can be adjusted. | **N/A** | No time limit is present in the reviewed components. |
| 2.2.2 Pause, Stop, Hide | Moving/blinking/auto-updating content is controllable. | **Partial — live pending** | Reduced-motion CSS is present; verify any scroll progress, carousel, live-feed, or third-party content separately. |
| 2.3.1 Three Flashes or Below Threshold | No harmful flashing. | **N/A** | No flashing content was found in the reviewed source. |
| 2.4.1 Bypass Blocks | A mechanism bypasses repeated blocks. | **Pass — source verified** | Skip-link styling and target are present; verify it is first in the page tab order and lands on the main content. |
| 2.4.2 Page Titled | Pages have descriptive titles. | **Partial — live pending** | Shared header is present, but title correctness is page/content dependent and needs a route-by-route check. |
| 2.4.3 Focus Order | Focus order is logical and preserves operation. | **Pass — source verified** | Roving desktop tabindex and mobile drawer focus management are implemented; verify generated menu order and hidden-submenu exclusion. |
| 2.4.4 Link Purpose (In Context) | Link purpose is determinable. | **Partial — action needed** | Main navigation and social links are named. Footer service-time entries still use `href="#"`; replace them with non-links or real destinations. Alert helper also emits a placeholder `href="#"` for `$escapedCode`; define its real destination or render plain text. |
| 2.4.5 Multiple Ways | More than one way to locate pages. | **Pass — source verified** | Global navigation, footer quick links, breadcrumbs, and page-specific links provide multiple routes. |
| 2.4.6 Headings and Labels | Headings/labels describe topic or purpose. | **Pass — source verified** | Mobile dialog, mobile navigation, breadcrumb, newsletter field, social links, and dismiss controls have labels. Review CMS-authored headings for content quality. |
| 2.4.7 Focus Visible | Keyboard focus indicator is visible. | **Pass — source verified** | Shared focus-visible rules and control focus styling are present; confirm contrast and visibility in every theme state. |
| 2.5.1 Pointer Gestures | Multipoint/path gestures have a simple alternative. | **N/A** | No required multipoint or path gesture was found. |
| 2.5.2 Pointer Cancellation | Down-event actions can be cancelled or are safe. | **Partial — live pending** | Navigation uses links/buttons and normal click activation; verify touch/pointer behavior for dropdown opening and drawer close. |
| 2.5.3 Label in Name | Accessible name contains visible label text. | **Pass — source verified** | Visible menu labels match accessible names; icon-only close/back-to-top controls use descriptive labels. |
| 2.5.4 Motion Actuation | Motion-triggered functionality has a non-motion alternative. | **N/A** | No motion-triggered function was found. |
| 2.5.5 Target Size (Enhanced, AAA) | Pointer targets are at least 44×44 CSS px where applicable. | **Partial — live pending** | Mobile touch-target and drawer spacing rules were added; verify rendered dimensions. This is a WCAG AAA criterion, not part of the AA target. |

## Understandable

| SC | Requirement | Status | Evidence / next action |
|---|---|---|---|
| 3.1.1 Language of Page | Page language is identified. | **Partial — live pending** | Verify the root `<html lang>` value on a rendered page and ensure it matches the content language. |
| 3.1.2 Language of Parts | Changes in language are identified. | **N/A** | No multilingual spans were identified in the reviewed components. |
| 3.2.1 On Focus | Focus does not unexpectedly trigger a context change. | **Pass — source verified** | Focus and keyboard navigation only move/prepare controls; opening is tied to activation/pointer handling. |
| 3.2.2 On Input | Input does not unexpectedly trigger a context change. | **Pass — source verified** | Newsletter input does not navigate on input; submit is explicit. |
| 3.2.3 Consistent Navigation | Repeated navigation is consistent. | **Pass — source verified** | Shared header/footer templates provide consistent navigation and grouping across pages. |
| 3.2.4 Consistent Identification | Components with the same function are identified consistently. | **Pass — source verified** | Close, menu, CTA, social, and back-to-top controls use consistent labels/classes in shared templates. |
| 3.3.1 Error Identification | Input errors are identified in text. | **Partial — live pending** | Newsletter validation messages exist in the footer; verify association with the field, focus/error handling, and server-side error output. |
| 3.3.2 Labels or Instructions | Inputs have labels or instructions. | **Pass — source verified** | Newsletter email now has a programmatic label; required state remains present. Review all page-specific forms separately. |
| 3.3.3 Error Suggestion | Error corrections are suggested where known. | **Partial — live pending** | Newsletter feedback is generic; verify whether a useful correction such as “Enter a valid email address” is exposed to the user. |
| 3.3.4 Error Prevention (Legal, Financial, Data) | Review/confirmation for relevant submissions. | **Partial — live pending** | Giving and other data-submission pages were not audited in this navigation review; inspect before claiming site-wide AA. |

## Robust

| SC | Requirement | Status | Evidence / next action |
|---|---|---|---|
| 4.1.1 Parsing | Markup is well-formed and not duplicated in ways that break assistive tech. | **Partial — live pending** | PHP syntax checks pass for shared files and rendered relationships were inspected; validate rendered HTML with a browser/HTML checker. |
| 4.1.2 Name, Role, Value | Custom controls expose correct name, role, state, and value. | **Pass — source verified** | Desktop menu roles/states, mobile dialog labels, disclosure `aria-expanded`/`hidden`, labelled buttons, breadcrumb state, and iframe title are present. Live AT verification remains required. |
| 4.1.3 Status Messages | Status updates are exposed without moving focus. | **Partial — action/live pending** | Shared alert output is present and dismissible, but alerts are not consistently marked with `role="status"`/`role="alert"`; add appropriate live-region semantics after confirming how messages are injected. |

## Remaining shared-component review

### Fixed during this review

- `includes/page-banner.php`: added a labelled `Breadcrumb` navigation landmark, `aria-current="page"`, and `aria-hidden="true"` for the home icon and slash separators.
- `includes/footer.php`: added an explicit label and ID for the newsletter email input; changed the mobile quick-action container to a labelled `<nav>` landmark.
- `includes/side-bar.php`: added a descriptive `title` to the Facebook iframe.
- `includes/connect.php`: removed `aria-hidden="true"` from alert dismiss buttons and added the accessible name `Dismiss message`.

### Still recommended

1. Replace footer service-time `href="#"` anchors with plain text or real service-detail links. Placeholder links create misleading focus targets and fail link-purpose expectations.
2. Review the alert helper’s `$escapedCode` output. It currently emits an `href="#"` regardless of whether the code is a real destination. Use a real URL when applicable, otherwise render the code as text.
3. Add a real live-region strategy to server/client alerts (`role="alert"` for urgent errors or `role="status"` for non-urgent confirmations), ensuring duplicate announcements are avoided.
4. Add `autocomplete="email"` to the newsletter field if the form is intended to collect a user’s email address.
5. Verify all sidebar/card images, CMS-authored images, and media embeds for meaningful alt text, captions, titles, and keyboard access.
6. Run the pending browser matrix: Chromium/Edge, Firefox, and Safari or an equivalent WebKit environment; keyboard-only; 200% zoom; 320 CSS px reflow; Windows High Contrast/forced-colours where available; and NVDA/VoiceOver or another screen reader.

## Validation completed

- PHP syntax checks previously passed for `includes/nav.php`, `includes/header.php`, and `includes/footer.php`; rerun for all edited PHP files after this checkpoint.
- Embedded navigation JavaScript passed Node syntax checking.
- CSS contrast spot checks and source reflow review are recorded in `docs/navigation-accessibility-audit.md`.
- Local live preview and Lighthouse/axe execution remain unavailable because the local HTTP endpoint did not expose a reachable listener. No live score is claimed.
