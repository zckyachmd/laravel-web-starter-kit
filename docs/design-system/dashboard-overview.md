# Dashboard overview

Composition guidance for [#59](https://github.com/zckyachmd/laravel-web-starter-kit/issues/59). Use this pattern for an overview with one primary takeaway and a few possible next steps. If the page's primary job is editing or finding a record, use the form or listing composition instead.

## Anatomy and ownership

| Order | Slot | Guidance |
| --- | --- | --- |
| 1 | Page heading | Name the workspace area once and use one short description. Reuse the shell's heading and text roles. |
| 2 | Main summary | Use one visually dominant summary. Without real data, use the shared empty state with a truthful heading and a next step, if one is available. With real data, use a shared card/statistic, name the measure, and show its actual date range. |
| 3 | Optional actions | Show actions only when the account can take them. Label an action by what it does; do not display urgency without supporting data and a next step. |
| 4 | Optional shortcuts | Up to four distinct, available destinations. Use shared link/button and icon roles; no placeholders or duplicate destinations. |

Do not render empty slots, their headings, separators, or spacing. A single Help link can live directly in the empty state rather than in a second card. A fresh starter install must not show sample totals, a fake date range, or a fabricated alert. Put populated examples in the local/test design-system catalog with clearly labeled fixtures, not on the authenticated production dashboard.

The page owns data queries, permissions, routes, and localized copy. Shared heading, card, state, button, icon and badge contracts own appearance and interaction. Use the established surface, text, border, radius, and spacing tokens; do not create a parallel palette or padding system. Keep the composition page-local until a second real consumer can use it without page-specific flags.

## Local specimen

Open `/__dev/design-system#dashboard-overview` in a local or testing installation with accounts enabled (internal or hybrid). Compare the empty example with the populated example: the latter labels its fixture and date range and links to the matching sample list. The catalog does not publish these values or links to the live dashboard.

## Layout and review

Keep DOM and keyboard order aligned with the anatomy above. Stack sections at narrow widths; on wider screens an optional neighboring panel may share a row, but it must not precede the main summary in reading order. Let long EN/ID labels wrap without hiding actions or causing horizontal page scroll. Use native links for navigation and keep focus visible. Do not rely on icons or color alone to identify a next step.

Review the initial empty state in the real app with React and Blade rollback. For the full composition, verify 320/390, 768 and 1440 px, EN/ID, light/dark, 200% zoom, keyboard order, and missing optional slots. For native Chrome zoom, set Page zoom to 200% in a disposable profile and record the resulting CSS viewport and device pixel ratio. Report a narrowed viewport as a reflow approximation, not browser zoom. Review the populated specimen separately from the live empty state; a fixture or a passing test does not approve a production data design.
