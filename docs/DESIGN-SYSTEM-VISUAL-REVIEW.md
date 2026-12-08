# M02-01 visual review record

**Status: provisional.** Independent visual review and explicit owner approval are pending under [issue #6](https://github.com/zckyachmd/laravel-web-starter-kit/issues/6). Do not freeze regression images until approval is recorded.

## Audit and proposed refinements

| Finding from the preliminary preview | Severity | Candidate change and evidence |
|---|---|---|
| Equal heading emphasis and repeated panels hid the main task. | Major | Workspace title and profile section establish the reading order. One form surface groups related fields. Dividers separate the reference specimens below it. |
| Field rhythm weakened the relationship between labels, values and help. | Major | Related fields share alignment and control radius. Helper and validation copy stay under the relevant control. The select exposes a visible value, chevron, option check and active outline. |
| Enabled controls blended into their container. | Major | Boundary and focus tokens have separate roles from decorative rules. The applicable sampled minima exceed 3:1. See the computed browser evidence. [Verification](DESIGN-SYSTEM.md#browser-evidence) |
| Mobile had the same panel hierarchy as desktop with little adaptation. | Major | Appearance spans the narrow header, and density and accent pair below it. Fields flow in reading order, actions wrap and the select opens upward when space below is limited. |
| The specimen's reset action is physically separated from the select. | Minor, review open | The specimen explains which value is submitted and keeps the actions in reading order. Reviewers should check if the reset location is clear at narrow widths. |

Candidate direction and reusable relationships are in [DESIGN.md](../DESIGN.md). The governance approach adapts the reference project's component contracts, checks and extension triage to Blade. [Reference](https://nayaramarques.com/design-system)

## Review specimens

Preliminary captures are the originals from commit `401c9ef`. The controlled comparison captures are from `eaba268`. The select state and long-list captures include the follow-up scroll and alignment fix in this PR. Both use Chromium 158.0.8127.91 on macOS. Image heights may exceed the viewport for full-page captures.

| Capture | Review settings |
|---|---|
| [Preliminary light](screenshots/preliminary/design-system-light.png) → [candidate light](screenshots/design-system-light.png) | 1440 CSS px, English. Candidate system resolving light, comfortable, zinc. Preliminary light used blue. |
| [Preliminary dark](screenshots/preliminary/design-system-dark.png) → [candidate dark](screenshots/design-system-dark.png) | 1440 CSS px, English. Candidate dark, compact, violet. |
| [Preliminary mobile](screenshots/preliminary/design-system-mobile.png) → [candidate 320px](screenshots/design-system-mobile-320.png) | 320 CSS px, English. Candidate dark, compact, violet. |
| [Mobile](screenshots/design-system-mobile.png) and [Indonesian specimen](screenshots/design-system-indonesian.png) | 390 CSS px. Indonesian capture uses system resolving light, comfortable, zinc. |
| [Focus](screenshots/design-system-focus.png), [open](screenshots/design-system-select-open.png), [selected](screenshots/design-system-select-selected.png), [validation](screenshots/design-system-select-validation.png), [disabled](screenshots/design-system-disabled.png) | 1440 CSS px. Inspect visible focus, selected option indicator, field description and disabled treatment. |
| [Mobile open](screenshots/design-system-mobile-select-open.png), [selected](screenshots/design-system-mobile-select-selected.png), [collision](screenshots/design-system-mobile-select-collision.png) | 390 CSS px. Collision capture uses a 500 CSS px tall viewport with dark, compact and violet. |

### Long-list follow-up

The owner's [select feedback on PR #35](https://github.com/zckyachmd/laravel-web-starter-kit/pull/35) identified a broken local interaction. In Chromium 158 and WebKit 27.2, a 1440px light comfortable specimen with 40 options opened with the 39th option active and a scroll offset of zero. The highlight and selected indicator were clipped because the opening path set `aria-activedescendant` without scrolling the option into its list viewport.

The reusable select now sizes the popup before revealing the active option. Keyboard navigation scrolls the listbox itself. The popup reserves space for its border, and the trigger centers its text and chevron. The same regression checked inside an overflow-hidden parent at desktop and mobile widths. [Reproduction command](DESIGN-SYSTEM.md#reproduce-the-long-list-select-regression)

| Width | Light comfortable | Dark compact |
|---|---|---|
| 1440px | [Open](screenshots/long-select/select-long-1440-light.png) | [Open](screenshots/long-select/select-long-1440-dark.png) |
| 390px | [Open](screenshots/long-select/select-long-390-light.png) | [Open](screenshots/long-select/select-long-390-dark.png) |

### Controlled comparisons

All four captures use English at 1440×1000 CSS px and reduced motion. Each alternative changes one preference from the reference.

| Reference | Theme only | Density only | Accent only |
|---|---|---|---|
| [Light, comfortable, zinc](screenshots/comparison/reference.png) | [Dark](screenshots/comparison/dark.png) | [Compact](screenshots/comparison/compact.png) | [Blue](screenshots/comparison/blue.png) |

### Computed typography

Chromium at 1428 CSS px reported native macOS `.SF NS` glyphs with no custom font download. The computed stack starts with `ui-sans-serif, system-ui, -apple-system`.

| Role | Size | Weight | Line height | Tracking |
|---|---:|---:|---:|---:|
| Display | 36px | 650 | 40.32px | −1.44px |
| Title | 24px | 630 | 29.28px | −0.84px |
| Body and input | 14px | 400 | 21.7px | Normal |
| Label | 13px | 550 | 18.2px | Normal |
| Field error | 13px | 400 | 18.85px | Normal |

## Requirement and gate status

| Issue criterion | Evidence or remaining work |
|---|---|
| VD-001 | Proposed type, spacing, surfaces, density and control anatomy in DESIGN.md. |
| VD-002 | Computed desktop specimen metrics above. Remaining type roles and cross-platform fallback need review. |
| VD-003, VD-005 | Before/after findings and live primitives show grouping and state anatomy. Independent optical review pending. |
| VD-004 | Computed theme and accent coverage, plus controlled screenshots above. |
| VD-006 | Chromium and WebKit measured 32 viewport, density and language combinations each, including 320/375/390/430px and widths through 2560px. Browser zoom, physical touch and Firefox/assistive-technology verification remain open. |
| VD-007 | Local-only settings composition, bilingual rendering and state captures above. The controlled reference keeps content, width and remaining preferences fixed. |
| VD-008 | Implementation audit recorded above. Independent findings, severity and disposition remain pending. |
| VD-009 | Owner approval and approved regression captures remain pending. |

For independent review, run `npm --prefix api run build` and the local Laravel preview at `/__dev/design-system`. Use `APP_LOCALE=id` before starting the server to render the full Indonesian page. Resize through the widths in the implementation guide. Check the document width against the viewport in both density settings. Open the workspace type with End, commit the last enabled choice with Enter, submit and check the resulting `?category=two`. Disable scripting and repeat with the native select. Hold language, viewport and content fixed when comparing themes, accents and density. Review keyboard and touch affordances, legibility, rhythm and task clarity in the rendered page. Record findings, their disposition, the reviewed revision and the owner's explicit decision here. Freeze captures only after that decision and independent review.


## Second candidate: compact composition and shared controls

The earlier captures remain historical; they do not certify this candidate. In the 1440px light reference the workspace submitter sat in a single field column, leaving reset in a different part of the page. At 390px the two actions were separated by unrelated inputs, and the checked switch thumb met the track edge.

- Related profile fields now align as a pair. Notes and notifications are grouped separately from the workspace type selector. Reset and submit share one footer and one native form owner; the demo-only fields still do not submit. The category help and the switch description are associated with their controls.
- The specimen uses a narrower measure, shorter section spacing and a single location for each status badge. The primitive section remains a reference, not a second settings feature.
- Shared controls now use quieter, still distinct interactive boundaries. Disabled controls use readable muted foregrounds on muted surfaces rather than reducing opacity across both text and background. Switch thumb travel derives from the track and thumb dimensions so both ends retain equal insets. Multiline actions can grow without reducing target size or clipping text.
- Direct sRGB token-pair calculation gives 3.06:1 for the light enabled boundary against the examined secondary/hover surface and 3.94:1 for its dark counterpart. These samples do not replace computed browser measurements, independent review or owner approval.

Browser evidence must come from the actual Laravel preview in the revised commit. Prior screenshots are not baselines. Device touch, true browser zoom and assistive-technology checks remain explicit review items unless independently demonstrated.

### Rendered candidate evidence, 2026-12-04

Review revision [`274fcb2`](https://github.com/zckyachmd/laravel-web-starter-kit/commit/274fcb28fd5ed34243ce63bc12a8098cf766fce5), [run 44](https://github.com/zckyachmd/laravel-web-starter-kit/actions/runs/47233546486), and the [provisional capture bundle](https://github.com/zckyachmd/laravel-web-starter-kit/actions/runs/47233546486/artifacts/15787511900) (seven-day retention). Actual Linux Chromium captures include 1440px desktop EN, 320/390px ID and the open select; default light/comfortable/zinc and dark/compact/violet presets resolve from system appearance. The intermediate capture at `e41acc2` exposed a split English density label under the Linux font stack. The revision widened the preferences area and shortened local labels; I inspected the new desktop and mobile renders and the preference controls align on one line in the desktop capture.

Chromium 159, Firefox 159 and WebKit 27.2 each passed 20 combinations (320/375/390/430/1440 CSS px, both languages and both presets), including keyboard selection, associated reset/submit, and native no-JS GET. Chromium and WebKit also passed all eight combined long-list cases with disabled/re-enable checks. MySQL suite: 25 tests, 226 assertions. Governance: 20/20 contracts. Vite reported about 9.65 kB CSS and 4.04 kB total JS gzip. No device-touch or assistive-technology claim.

The first true Chromium zoom run reached a reported scale of `3.9999999999999996` and stopped at a strict floating-point equality before reflow checks. The zoom-only retry uses a bounded numeric tolerance and still checks real device pixel ratio, overflow and keyboard selection. The [zoom-only retry at `53450a2`](https://github.com/zckyachmd/laravel-web-starter-kit/actions/runs/47234278267) passed. At real Chromium 400% zoom, inner/client/scroll widths were all 320 CSS px, with no horizontal page overflow; the keyboard could still open and commit a category. The PR-only evidence steps were removed after capture, restoring the prior routine CI workflow. To recheck the real zoom with the local previews and Playwright Chromium installed, run `DESIGN_ZOOM_ONLY=1 node tests/browser/design-system/design-system-preview.cjs`. Independent review, physical touch, assistive technology and explicit owner approval remain open.


## Focused workspace-flow candidate

The provisional direction keeps neutral surfaces and existing control tokens. On the local specimen, the user's task now precedes the showcase controls: select a workspace type, reset to the native default if needed, or apply the demo selection and see the resulting preview confirmation. It never writes workspace settings. Appearance, density and accent have a separate disclosure below the main task. Profile fields, validation, disabled select and notification switch remain as reusable primitive examples under the reference section. This is not a new production settings page or dashboard.

The required native placeholder remains the form's first value for fallback and validation. In the enhanced listbox it may receive keyboard focus, but it is not announced or drawn as a committed selection. A legitimate empty option in an optional select still participates in selection normally. Committed option styling remains distinct from keyboard focus.

### Actual renders and review notes

Source revision [`77b0b07`](https://github.com/zckyachmd/laravel-web-starter-kit/commit/77b0b074e8f60242527bb22172573108c177d34e), verified in [CI run 47](https://github.com/zckyachmd/laravel-web-starter-kit/actions/runs/47236883204). The checked-in specimens are **provisional**, not golden images. All are from actual Blade renders in Linux Chromium 159.0.8154.6 with reduced motion. The [earlier matched bundle](https://github.com/zckyachmd/laravel-web-starter-kit/actions/runs/47233546486/artifacts/15787511900) and [new complete bundle](https://github.com/zckyachmd/laravel-web-starter-kit/actions/runs/47236883204/artifacts/15788528717) have seven-day artifact retention. Representative new captures are retained here:

| Specimen | Matched settings | Observed result |
|---|---|---|
| [Desktop default](screenshots/candidate-workspace-flow/en-1440-light.png) | 1440×1000, EN, system → light, comfortable, zinc | The workspace decision and actions are grouped before preview tools; the form no longer implies that unrelated demo fields will be submitted. |
| [Desktop confirmation](screenshots/candidate-workspace-flow/en-1440-light-applied.png) | 1440×1000, EN, system → light, comfortable, zinc | Applying a valid choice shows the selected example and says nothing was saved. |
| [Small mobile](screenshots/candidate-workspace-flow/id-320-dark.png) | 320×820, ID, system → dark, compact, violet | Both actions appear together in the main task before the preferences disclosure and reference, rather than below unrelated sample inputs. |
| [Mobile select open](screenshots/candidate-workspace-flow/id-390-dark-open.png) | 390×820, ID, system → dark, compact, violet | The focused empty placeholder has an outline but no selected check. Long-list captures in the bundle show the separate committed-selection state. |

The implementation audit addresses the previous optical hierarchy and mobile ordering findings without changing shared colors or borders. The reference remains a specimen collection intentionally below the main task. Do not approve the neutral visual contract based on this self-review alone.

### Verification and acceptance

- Chromium, Firefox and WebKit each passed 20 responsive combinations covering both languages and presets at 320/375/390/430/1440 px. The suite checks no horizontal overflow, closed preview controls, required placeholder vs committed indicator, optional empty selection, keyboard operation, reset, preview confirmation and native no-JS submission. Eight additional Chromium/WebKit cases cover 40-option lists and native/fieldset disabled transitions.
- Actual Chromium browser zoom at 400% reported 320/320/320 CSS px (inner/client/scroll) and retained keyboard selection. CI MySQL: 25 tests / 228 assertions. Governance: 20/20 contracts. Vite reported about 9.70 kB CSS and 4.07 kB total JS gzip, including dynamic chunks.
- CI evidence ran in the existing quality job and the temporary steps were removed afterwards. Browser checks are not claimed as physical-device touch or screen reader testing. Independent visual review, physical touch and assistive-technology checks or their explicit disposition, and owner approval are still open. Do not rebaseline or merge until those gates are resolved.



## Surface palette candidate

Neutral and Sand are provisional palette inputs, not accepted branding. Both separate canvas, panel and overlay in light and dark. Sand changes the surface tone without changing primary action or status colors. The dev-only **Surface palette** picker demonstrates customization and fallback; production Appearance and saved account preferences remain in #8/#12. Verification requires matched renders at the same mode, viewport and accent, and documented browser contrast, keyboard and fallback behavior.


### Approved shape direction

The owner approved 12px controls, 16px select overlays and 20px outer panels as the next visual direction, not the baseline. A list option follows the overlay radius minus the list inset. Switches and badges retain their existing shapes. The reference is [Apple’s design system guidance](https://developer.apple.com/videos/play/wwdc2025/356/) on visually related corners, not native controls, translucent materials, or new motion. Browser assertions cover the computed radii of the panel, control, action, opened dropdown and option without changing focus behavior or target size.

The palette and shape evidence remain provisional until the combined revision is rendered and the review gates are met.


### Browser runner retry

The [palette-only run](https://github.com/zckyachmd/laravel-web-starter-kit/actions/runs/47240254897) passed 25 PHPUnit tests / 228 assertions, but its browser step timed out while installing host OS packages on the runner. No browser test had started. The bounded retry pins the temporary quality runner to Ubuntu 24.04, captures through preinstalled Chrome before attempting OS dependency setup, and keeps the Firefox/WebKit and real-zoom checks visible as separate steps. This does not waive any browser checks or accept the baseline.


The [first retry](https://github.com/zckyachmd/laravel-web-starter-kit/actions/runs/47242844340) built the assets but stopped at the unrelated benchmark preflight diagnostic assertion: the exit code was correct and the server reported its address was in use, but the expected bind-specific summary did not always appear before exit. The retry now permits the temporary screenshot check to run after a successful asset build even if an unrelated check fails. The failing quality test remains a failure; no backend or benchmark code was changed here.


### Verified palette/radius checkpoint and typography follow-up

The [Blade evidence run](https://github.com/zckyachmd/laravel-web-starter-kit/actions/runs/47244378235) rendered the approved palette and shape direction at `a0f10ea`. [Neutral Light](screenshots/candidate-palette-radius/palette-neutral-light.png), [Sand Light](screenshots/candidate-palette-radius/palette-sand-light.png), [Neutral Dark](screenshots/candidate-palette-radius/palette-neutral-dark.png), and [Sand Dark](screenshots/candidate-palette-radius/palette-sand-dark.png) are unchanged, provisional Chrome captures (1440px desktop EN light, 390px mobile ID dark). Among sampled pairs, the lowest body text / canvas ratio was 13.49:1, helper / panel 6.54:1, enabled control border 3.53:1, active option outline / overlay 12.51:1. These are measured samples, not a blanket accessibility certification.

Chrome and Firefox each passed twenty responsive combinations, computed radius, the palette cases and native no-JS submission. Chromium's real 400% zoom and the targeted long-list cases on Chromium/WebKit also passed. The overall job still failed: the unrelated benchmark diagnostic assertion reproduced, and the WebKit palette test read the button color immediately after the key changed, before the displayed accent was verified. This follow-up waits for the exact computed Amber color rather than accepting the key or a transient color as evidence. No benchmark code or CI pass condition was changed.

The owner accepted the palette/radius direction shown, with typography and spacing still to address. The type/spacing follow-up uses a platform system font, role-based sizing in rem, predictable field/action/group/section spacing, and adds 200% text scaling checks at 390px alongside existing browser zoom. The tested web values are not Apple native sizing requirements. The baseline remains provisional until the new renders and review gates are met.


In [typography run 54](https://github.com/zckyachmd/laravel-web-starter-kit/actions/runs/47245962568), Chrome passed the 20 responsive combinations, native no-JS submission and 200% text-only reflow. Chromium real 400% zoom also passed. Firefox and WebKit reached their 200% checks after completing the palette and layout assertions; the test harness read 16px rather than the requested test-only scale, so those text-only checks were not accepted. The retry serves scaling through a same-origin test stylesheet and waits for the actual computed 32px root size before checking content and interaction. Runtime CSS and CSP remain unchanged by the test correction.


### Verified typography/spacing checkpoint

[Run 55 at `95288e6`](https://github.com/zckyachmd/laravel-web-starter-kit/actions/runs/47246705623) ran the browser matrix on real Blade output. Chrome 158.0.8127.88, Firefox 159 and WebKit 27.2 each passed 20 responsive combinations and native no-JS submission. All three passed the same-origin 200% text-only fixture at a 390 CSS px viewport (root 32 CSS px, client/scroll width 390 CSS px) and retained keyboard option selection. Chromium also passed real 400% zoom/reflow (inner/client/scroll width 320 CSS px). The browser checks verified the font stack, title/body/label/help/value sizes, semantic spacing, radii, palette/appearance switching, and contrast samples. The 40-option/disabled-state suite was checked separately in Chromium and WebKit.

[Desktop light](screenshots/candidate-type-spacing/palette-neutral-light.png), [mobile dark](screenshots/candidate-type-spacing/palette-neutral-dark.png), and [mobile text at 200%](screenshots/candidate-type-spacing/palette-text-200-id.png) are provisional Chrome renders of the same application source at [`f7cbef7`](https://github.com/zckyachmd/laravel-web-starter-kit/commit/f7cbef7e709c092c37fcd0a9adf1b5623f600666) ([capture bundle](https://github.com/zckyachmd/laravel-web-starter-kit/actions/runs/47245962568/artifacts/15792089703)). The subsequent source change was a test fixture and documentation, not application styling. The 200% preview uses a test stylesheet, not an operating-system or physical-device test.

The overall CI job remained red because the unrelated benchmark preflight unit test at line 169 expected a bind-specific summary; 24 PHPUnit tests passed, one failed. The temporary browser steps are removed again to restore exactly the original routine CI. No quality gate was waived. Physical touch, screen-reader and independent review gates remain open.

### Font-family exploration

The system-font implementation above is a technical checkpoint, not the final visual recommendation. Compare the same Indonesian interface, discrete text roles, long labels and tabular figures with [Plus Jakarta Sans](https://github.com/tokotype/PlusJakartaSans) and [Geist](https://vercel.com/font). Prefer exploring one variable family rather than stacking decorative fonts. The proof of concept recommends Plus Jakarta Sans for its visual character; no font was added to the application. Evaluate a licensed, self-hosted, subset WOFF2 with a platform fallback, measured transfer and layout shift, long EN/ID labels, ambiguous characters and numeric alignment before approval. Keep preview/production loads and approval separate and retain the browser gates.


### Owner-selected typeface candidate

The owner selected Plus Jakarta Sans as the primary typeface on the condition that the established layout, spacing and hierarchy are preserved. The implementation uses one self-hosted 37,348-byte upright variable WOFF2 with the system font as a fallback. The asset provenance and OFL were recorded in Git history. The two surface palettes, shape hierarchy, text roles, and spacing insets remain unchanged. Font fetching is same-origin and uses swap with no remote provider request.

This is font-direction approval, not the mature visual baseline. Evidence must include loaded and prevented/delayed font scenarios, measured layout shift where supported, the browser matrix, and actual matched Blade renders. Check the existing audit/test gates and record any limitation instead of claiming the design is accepted.

## Plus Jakarta Sans candidate (2026-12-04)

The owner chose Plus Jakarta Sans as the primary typeface direction, conditional on preserving the layout rhythm and hierarchy. This does not freeze the baseline. The change uses one self-hosted 37,348-byte variable WOFF2 (weights 200–800) with the existing system fallback and `font-display: swap`; no external font request. Font source, subset and license are documented with the asset. Type sizes, control heights, spacing tokens, radii, and palettes are unchanged from the previous candidate.

- Preview captures: [desktop Neutral / light](screenshots/candidate-plus-jakarta/palette-neutral-light.png), [Indonesian mobile / light](screenshots/candidate-plus-jakarta/palette-font-loaded-id.png), [mobile Sand / dark](screenshots/candidate-plus-jakarta/palette-sand-dark.png). These are review images, not frozen snapshots.
- [Instrumented browser run](https://github.com/zckyachmd/laravel-web-starter-kit/actions/runs/47248302026): Chromium, Firefox and WebKit each passed 20 responsive combinations and native no-JS submission. At a 390px viewport the 200% text-size fixture on all three engines produced no horizontal overflow; actual Chromium browser zoom at 400% produced a 320px CSS viewport with no horizontal overflow. The fixture is not actual text-only browser zoom.
- All three engines rendered the fallback before a delayed font loaded and made one local font request. With the font blocked in Chromium, the mobile specimen remained usable by keyboard. Chromium measured 0.0075 cumulative layout shift in the delayed-font fixture; metric unavailable in the other engines. The 20 primitive contracts passed. The instrumented run's full PHP suite separately failed on the existing benchmark port diagnostic assertion on its Ubuntu 24.04 runner. Normal CI is restored, with no changes to that test.
- Real-device touch, screen reader review, and final baseline approval are not claimed here.

## shadcn swatch alignment and Warm White candidate (2026-12-04)

The owner requested [shadcn/ui Colors](https://ui.shadcn.com/colors) plus the typography, layout and component references without shadcn runtime. The intermediate `739df51` Slate/Stone candidate passed [normal CI](https://github.com/zckyachmd/laravel-web-starter-kit/actions/runs/47250489347) (25 tests / 228 assertions, 20 primitive contracts) and the [browser matrix](https://github.com/zckyachmd/laravel-web-starter-kit/actions/runs/47250514278). Its direct Stone alternative appeared too brown to the owner and is superseded. It is not a baseline or recommendation.

The alternate preview is now **Warm White / Putih hangat**. Two light surfaces blend a small amount of Amber-50 into neutral/off-white swatches; the dark surfaces are predominantly neutral with restrained Stone and neutral text/boundaries. The internal key remains `sand`, so an existing local preview preference still resolves. Neutral/Slate, independent accents/statuses, Plus Jakarta Sans, radii, and native form behavior are unchanged. See the canonical [gap analysis and role mapping](DESIGN-SYSTEM.md#shadcn-reference-mapping). Re-render matched palettes and verify contrast before review, keeping all captures provisional.

### Warm White review captures

Candidate revision [`70d05e3`](https://github.com/zckyachmd/laravel-web-starter-kit/commit/70d05e3629e9d136692fc6e9b5f8bb5ca7a65232), [normal CI](https://github.com/zckyachmd/laravel-web-starter-kit/actions/runs/47251489766), and [isolated browser evidence / full capture bundle](https://github.com/zckyachmd/laravel-web-starter-kit/actions/runs/47251519301). The two representative Chromium screenshots use real Blade on the same workflow and are for review, not regression goldens:

- [Light, desktop EN, 1440px](screenshots/candidate-warm-white/Warm-White-Light-Desktop.png): Warm White, Comfortable, Zinc. Canvas and panel have a restrained ivory tint; popovers remain white.
- [Dark, mobile ID, 390px](screenshots/candidate-warm-white/Warm-White-Dark-Mobile.png): Warm White, Comfortable, Zinc. Canvas, panel and popover stay close to neutral gray without a brown foreground or control boundary.

The older Stone screenshots are historical. Independent review, physical-device and assistive-technology checks or disposition, and baseline acceptance remain open. No theme editor or account persistence was added.

## Acceptance checkpoint

The owner accepted the Warm White comparison and asked to proceed with verification. This is the visual-direction decision, not a final baseline freeze. See [the independent/device/AT handoff](DESIGN-SYSTEM-BASELINE-HANDOFF.md).

On the reviewed UI revision `7c2b114`, the [Chromium accessibility acceptance job](https://github.com/zckyachmd/laravel-web-starter-kit/actions/runs/47252277479) passed four touch-emulation and accessibility-tree cases at 320/390 CSS px, light/dark, both locales, Warm White/Compact/Zinc. The workspace select, reset and apply targets measured at least 44×44 CSS px. The fixture checked the combobox name and help, required/expanded state, accessible error association, disabled option, tap-to-select, reset, submitted value, and no horizontal overflow. It does not claim actual screen-reader output, hardware touch, or an independent optical review. [Benchmark diagnostic flake #41](https://github.com/zckyachmd/laravel-web-starter-kit/issues/41) is tracked separately without changing the backend test or accepting a red CI result.

## Google Fonts delivery

The owner chose Google Fonts for Plus Jakarta Sans. The admin layout and catalog now load it through the same Blade head partial; there is no separate local WOFF2 or external CSS import inside the application bundle. Google Chrome loaded one stylesheet and the font on each of the Dashboard and catalog previews. The browser suite also blocks the Google stylesheet to check the system fallback. Earlier self-hosted timing measurements are historical; cross-browser verification remains separate.

## Interaction and press feedback review

Review scope: `74ec6fd` introduced the checked-box marker, moved reusable select JS to `resources/js/components`, and switched the font provider. The button polish addresses the owner's reported jolt and keeps those decisions. Consulted project skills: Interaction Design (states/feedback), Impeccable (Operate, critique/polish), Emil Design Engineering, Review Animations, Animate (whether movement is justified), Modern Web Guidance's official-source fallback, and Code Review (standards/spec). The first-touch skills and before-reuse checks now live in AGENTS.md. This is a self-review, not independent acceptance.

- **Keep:** the checkbox marker is centered without moving content and yields to native appearance in forced colors; the select file move retained conditional loading and behavior.
- **Press contract:** immediate inset edge, stronger underline for links, native activation, a distinct focus ring and no position or size change. Forced colors keeps the system focus outline and uses the existing border with a dashed press cue. Reduced motion still shows the state without movement. Do not add bounce, ripple or haptics to frequent admin actions.
- **External font observation:** [Chromium 158 run](https://github.com/zckyachmd/laravel-web-starter-kit/actions/runs/47258640010) loaded 27,348 bytes of font responses at the narrow specimen and measured 0.00747 layout shift in the tested delayed-font fixture. Its blocked-font fallback and 20 responsive combinations passed. The focused press fixture separately exposed indistinguishable forced-color border colors, leading to the dashed non-color cue. The previous self-hosted measurements are historical. Live external-provider verification in Firefox/WebKit, a stylesheet-outage case, and a documented replacement transfer budget remain open; a CSS @import adds a stylesheet dependency to the render path.
- **Remaining review:** choose and test the select's Tab commit behavior separately. Physical phone and actual VoiceOver tests plus independent review remain requirements before baseline freeze.

## Final interaction decisions

The owner accepted the visual result, reported the independent review as accepted and Safari Mac VoiceOver as passing. Mobile layout was checked in browser DevTools. The owner explicitly deferred physical handset touch; no physical test is claimed. See the [baseline handoff](DESIGN-SYSTEM-BASELINE-HANDOFF.md) and carry the handset test into #27. The selected behavior is **dismiss without commit**: keyboard Tab moves normal focus away, clears the highlighted option and leaves the existing value; an outside click/tap dismisses the same way. Keep explicit activation to choose an option. This revision adds regression coverage and documentation only, preserving the reviewed UI and runtime.

### M02-03 follow-up: shell, overflow, and frontend ownership (2026-12-05)

The rendered Blade preview was checked in Google Chrome on macOS. Dashboard geometry, desktop/mobile switcher, and Recent Workspaces were measured at 320×568, 390×844, 740×260, 768×900, 1024×768, 1280×800, and 1440×1000, using English/Light and Indonesian/Dark. Mobile widths used Chrome device emulation, not physical touch. The switcher returned to one aligned row after removing the cascade conflict; the logo and footer position remained stable. Recent Workspaces now fits its card without an internal horizontal scrollbar, and the visible Actions heading clears the card edge. The small catalog aligns the search help icon and primary filters. The Shell suite asserts the switcher geometry and checks the table scroll region in addition to page overflow.

The inline appearance include restores saved dark mode on both local previews even with CSS and external JavaScript blocked. The admin layout, Workspace fixtures, and component catalog have separate entrypoints; ownership and naming are documented in [Frontend ownership](FRONTEND-STRUCTURE.md). No new frontend package was added. This records the Chromium candidate, not a cross-browser, physical-device, screen-reader, or pixel-perfect baseline sign-off.

### M02-03 cross-browser acceptance follow-up (issue #8)

On the merged dashboard candidate, WebKit moved focus to the enclosing scroll container during clicks on a nested date trigger and a row-detail action. Its compatibility mouse events also moved focus to the drawer during a tap on a workspace option. In all three cases the old handler dismissed the popup before the click could activate. The shared anchored-panel focus handler now continues to dismiss on genuine keyboard focus departure and preserves in-panel pointer and compatibility mouse presses. The shell regression suite checks calendar opening and Escape focus return, reopening a row menu after focus leaves, navigating its detail action, and tapping the workspace switcher in narrow and short drawers.

WebKit also removed the drawer from the dialog top layer before the exit transition. Engines without CSS overlay transitions now run the clip-path exit before closing the native dialog. Reduced motion still closes immediately; the regression suite samples opening and closing from the activating event and asserts no lateral movement or document overflow.

Run the built application against real local Blade routes with the optional Playwright package. Set `DESIGN_SHELL_BROWSER` to `chromium`, `firefox`, or `webkit`, `DESIGN_PREVIEW_EN` to the English development catalog URL, and optionally `DESIGN_SCREENSHOT_DIR` to an existing output directory. Chromium remains the default. Firefox uses narrow CSS viewports and emulated touch rather than Playwright's unsupported `isMobile` option. These checks do not replace physical-device or screen-reader testing.
