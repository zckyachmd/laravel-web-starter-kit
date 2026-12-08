# M02-01 baseline handoff

**Status: acceptance decisions recorded; baseline not frozen.** The owner accepted the visual result, reports that independent review and Safari Mac VoiceOver passed, and agreed to defer physical handset touch. The final regression run and the merge/freeze decision are separate. Review against [PR #35](https://github.com/zckyachmd/laravel-web-starter-kit/pull/35) and [issue #6](https://github.com/zckyachmd/laravel-web-starter-kit/issues/6).

## What to review

- **Design contract:** [DESIGN.md](../DESIGN.md#foundations) for typography, frame, spacing, corner hierarchy and controls. [Implementation guide](DESIGN-SYSTEM.md#shadcn-reference-mapping) maps Slate and Warm White swatches to semantic roles and names deliberate differences from shadcn. Keep Plus Jakarta Sans, form behavior and palette/accents independent.
- **Matched specimens:** [Light / desktop](screenshots/candidate-warm-white/Warm-White-Light-Desktop.png) and [dark / mobile](screenshots/candidate-warm-white/Warm-White-Dark-Mobile.png), both Comfortable and Zinc. The [capture run](https://github.com/zckyachmd/laravel-web-starter-kit/actions/runs/47251519301) also records Compact, both languages, narrow widths, dropdown states and long-copy controls. The historical direct Stone captures are not current evidence.
- **Candidate checklist:** a second reviewer should compare the **same** content in light/dark, inspect label–control–help spacing, primary action clarity, error/disabled/selected/focus distinction, long EN/ID labels without clipping, and touch affordance at 320–430px. Record the reviewed SHA, observation, severity, fix or disposition. Use [the previous independent review](https://github.com/zckyachmd/laravel-web-starter-kit/pull/35#pullrequestreview-6170331431) as a checklist, not sign-off on the new revision.

## Verified automation

[Acceptance run](https://github.com/zckyachmd/laravel-web-starter-kit/actions/runs/47252277479) passed four real-render Chromium cases with touch emulation: EN 320 light, ID 320 dark, ID 390 light, EN 390 dark. It verified 44×44 CSS px minimum targets for the workspace select/reset/apply, accessible names and references, error and required/selected state, and native submission. Run `node tests/browser/design-system/design-system-accessibility.cjs` with the existing Playwright and EN/ID server setup. The fixture is intentionally browser-only and is not a screen-reader or device test.

Keep the regular quality gate. [Benchmark diagnostic flake #41](https://github.com/zckyachmd/laravel-web-starter-kit/issues/41) is separate and was not waived.

## Accepted select and device dispositions

- **Select:** Tab moves focus and dismisses the popup without committing the highlighted option. Outside click/tap dismisses the same way. Enter/Space or explicitly choosing an option commits. The Tab behavior deliberately avoids saving a choice the user only previewed. The browser fixture covers preserved value and cleared highlight.
- **Devices:** the owner checked mobile layout in browser DevTools and agreed to **defer physical handset touch** during #6 acceptance. Do not label touch emulation a hardware pass. Safari Mac VoiceOver was separately reported as passing; it is not iOS VoiceOver evidence. Carry the physical checklist below into [the follow-up design audit (#27)](https://github.com/zckyachmd/laravel-web-starter-kit/issues/27).

## Device and assistive technology check

Run the real local preview on a dev checkout with sample data; use the existing [browser reproduction instructions](DESIGN-SYSTEM.md#browser-evidence). Verify `/__dev/design-system` with Light/Dark and Warm White. Do not expose the dev route publicly or run destructive application actions.

1. **Physical touch, Safari on iPhone or the project's representative handset:** tap Apply without a choice, inspect that the required-field message is visible and the select remains usable, then open the list, commit the last enabled option, reset, and reselect/apply. Verify no page-level horizontal drag and that tapping another entry does not accidentally select a disabled option.
2. **Actual screen reader:** on Safari with VoiceOver, tab or swipe through workspace type, select options, then Apply. Listen for the label, help, required/expanded state, selected value, and the required message after submitting empty. After a valid choice, hear the updated value and preview confirmation. Focus the invalid email specimen and verify the error text is conveyed. [Apple VoiceOver setup](https://support.apple.com/en-gb/guide/voiceover/vo2682/mac).
3. **Record:** revision, device/OS, browser/AT versions, locale, theme, width, pass/fail at each step and concrete failure text. Automated keyboard, touch emulation and accessibility-tree checks are not a substitute for either physical gate.

## Freeze rule

Keep the PR open and the images provisional until the current revision has independent visual review, real-device and AT evidence or an explicitly recorded disposition, passing applicable checks, and explicit owner sign-off of the complete baseline. Freeze matched references with versioned viewport, locale, theme, density, accent, browser and source SHA. Do not merge or close issue #6 to get a green baseline. Production Appearance, persistence and composites remain in #8, #12 and #7.
