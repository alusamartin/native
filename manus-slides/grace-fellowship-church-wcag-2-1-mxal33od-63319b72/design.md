## Design Concept
This deck serves as an upward-facing executive report for a church leadership team, delivering a technical WCAG 2.1 accessibility review. It adopts a highly structured, data-dense posture focused on clear verdicts and auditable validation states. The visual foundation borrows from Apple's accessibility documentation for its uncompromising whitespace and contrast discipline, merged with The Economist's information density for matrix and list layouts. The color story avoids the cliché of generic tech-blue, opting instead for a steady, conservative palette directly answering the brand request: a deep charcoal/navy acts as the primary anchor, sitting on a calm, cool-gray background that forces crisp white content surfaces forward, punctuated by a warm gold accent for wayfinding and focus states. To ensure maximum legibility and strict WCAG compliance, the typography uses the Modern sans set featuring Inter, providing a clean, engineered, and highly readable voice.

## Visual Language
- **Imagery**: No photography or generated imagery is used; the deck relies entirely on native shapes, typographic hierarchies, and structured diagrams to convey navigation states and audit boundaries, directly honoring the request for no decorative imagery.
- **Containers**: Card-based architecture. All content sits on white panels. Corner radius: 0px for a crisp, pragmatic reporting register. Edge treatment: none. Framed images: none.
- **Icons**: Solid, high-contrast glyphs used strictly for WCAG compliance indicators (pass/fail/pending) and UI state markers (focus traps, disclosures); no purely decorative icons.
- **Dataviz**: High-contrast, flat tables for checklists. Deep charcoal/navy for header rows, white cells for data, with warm gold applied only to highlight "action-needed" gaps or pending live states.
- **Motif**: A 4px warm gold horizontal rule at the top edge of the primary white content card on every slide, providing a consistent anchor and visual rhythm.

## Layout Directives
- **Global**: 48px margins. Strict left-alignment for all body text to meet WCAG reading guidelines. Motif positioned at the top boundary of the main content area.
- **Cover**: Title, subtitle, and one meta line centered in the upper third; no body text, cards, or page numbers. 
- **Table of Contents**: None.
- **Section Dividers**: None.
- **Closing**: None.

| id | pattern | image layout | cutouts | density |
|---|---|---|---|---|
| cover | centered text block | none | none | low |
| why_it_matters | native flow diagram | none | none | medium |
| navigation_fixes | 6-item native structural grid | none | none | high |
| shared_components | 5-item native list | none | none | medium |
| live_regions | 4-item native process diagram | none | none | medium |
| checklist | 4-column native comparison matrix | none | none | high |
| next_steps | 6-item native next-step table | none | none | high |

## Design Tokens
| token | hex | usage |
|---|---|---|
| primary | #16222D | deck base anchor, cover background, major headings, table headers |
| body-text | #1A2128 | primary reading text, data labels, bullet points |
| secondary-text | #4D5B6B | subtitles, meta lines, caption text, secondary table data |
| background | #F0F2F5 | global page background providing contrast for white surfaces |
| surface | #FFFFFF | all content cards, diagram backgrounds, and table bodies |
| accent | #D4A017 | focus states, highlight metrics, action-needed markers, motif rule |
| accent-text | #8A680F | accent for text under 24 px (added by the slides add-on: accent is 2.11:1 on background) |
| divider | #E1E5EA | table borders, structural lines within diagrams |

| role | family | size (px) | color | applies_to |
|---|---|---|---|---|
| display | Inter | 64–88 | surface | cover titles |
| heading | Inter | 36–44 | primary | page titles |
| body | Inter | 22–28 | body-text | paragraphs, lists, diagram labels |
| data | Inter | 22–28 | body-text | table cells, matrix data |
| caption | Inter | 14–18 | secondary-text | metadata, source notes, page numbers |

## Guardrails
- **Forbidden**: Do not use rounded corners on any shape, card, or container.
- **Forbidden**: Do not introduce any gradient fills; keep all backgrounds and surfaces solid for maximum contrast.
- **Forbidden**: Do not use any photography, illustrations, or generated scenes; rely entirely on typography and native shapes.
- **Forbidden**: Do not center-align body text or lists; maintain strict left alignment for WCAG readability compliance.

## Color contrast
Checked by the slides add-on against the Colors table (WCAG contrast: text under 24 px — under 19 px at font-weight 700+ — needs 4.5:1; larger text and meaningful graphics need 3:1).
Text under 24 px uses only colors whose row says "any text" or the listed smaller-text variant (the -text rows added to the Colors table); card titles, subheads and labels under 24 px count as smaller text unless their font-weight is 700+. Keep the original accent hex for fills, lines, charts and large numerals. Text on a card, tag or icon tile filled with one of these colors uses the token its row gives "as a fill" — never another accent.

| token | hex | lowest contrast on the deck's backgrounds | text use |
|---|---|---|---|
| primary | #16222D | 14.39:1 on background | any text; as a fill, text on it: surface (16.14:1) |
| body-text | #1A2128 | 14.49:1 on background | any text |
| secondary-text | #4D5B6B | 6.19:1 on background | any text |
| accent | #D4A017 | 2.11:1 on background | graphics and fills only; use #8A680F (accent-text) for any text; as a fill, text on it: body-text (6.84:1) |
