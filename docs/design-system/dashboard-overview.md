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

Keep DOM and keyboard order aligned with the anatomy above. The catalog stacks the main summary and next step below `48rem` and uses a 2:1 grid from `48rem`, with the shared group gap. The main summary stays first in both layouts. When there is no next step, use a single column; do not keep an empty track. Let long EN/ID labels wrap without hiding actions or causing horizontal page scroll. Use native links for navigation and keep focus visible. Do not rely on icons or color alone to identify a next step.

Review the initial empty state in the real app with React and Blade rollback. For the full composition, verify 320/390, 768 and 1440 px, EN/ID, light/dark, 200% zoom, keyboard order, and missing optional slots. For native Chrome zoom, set Page zoom to 200% in a disposable profile and record the resulting CSS viewport and device pixel ratio. Report a narrowed viewport as a reflow approximation, not browser zoom. Review the populated specimen separately from the live empty state; a fixture or a passing test does not approve a production data design.

## Verified baseline (#59)

On main `3e8cd89`, the live Dashboard and the local catalog each passed 16 Chrome Mac combinations (320/390/768/1440 CSS px × EN/ID × light/dark). Native 200% Chrome zoom used a 720 CSS px viewport (DPR 2); EN/light and ID/dark were checked across the live and catalog runs. Keyboard focus and action targets of at least 44 CSS px were checked; the live Help shortcut was also tested with emulated touch. A limited-role account could reach Help but not Users, and the catalog routes returned 404 in production mode.

The measured lowest text contrast for the catalog heading/body/labels/links was 6.92:1 in light and 12.00:1 in dark. These are measurements for the specimen's flat text surfaces, not a site-wide accessibility claim. The catalog presents the count and period as text and links to the five matching fixture records; it does not need a chart to convey these values. No fixture reaches the production Dashboard and no chart is added there.

The owner reviewed the actual Dashboard in [#111](https://github.com/zckyachmd/laravel-web-starter-kit/pull/111), the catalog in [#112](https://github.com/zckyachmd/laravel-web-starter-kit/pull/112), and its navigation in [#113](https://github.com/zckyachmd/laravel-web-starter-kit/pull/113). Captures used the running app on Mac, not an Actions job. Physical handset, Safari and VoiceOver were not part of this follow-up; a production KPI is deferred until a consuming module has suitable, authorized data.
