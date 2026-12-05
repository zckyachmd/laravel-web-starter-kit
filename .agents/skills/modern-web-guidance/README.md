# Modern Web Guidance (project skill)

- Upstream: [GoogleChrome/modern-web-guidance](https://github.com/GoogleChrome/modern-web-guidance), source revision [`9eb7c28`](https://github.com/GoogleChrome/modern-web-guidance/commit/9eb7c2884b645e85d6da1731fcaa96f5146f01a6).
- The upstream skill entry point is copied unchanged. The [Apache-2.0 license](LICENSE) is included. The CLI retrieves guides on demand; the full guide corpus is not vendored.
- This is a development aid, not an application dependency or a CI step. The first CLI use requires Node.js 22+ and permitted outbound registry access. Use generic capability queries without project data. If the CLI is unavailable, read the relevant [official guide at the pinned revision](https://github.com/GoogleChrome/modern-web-guidance/tree/9eb7c2884b645e85d6da1731fcaa96f5146f01a6/skills/modern-web-guidance/guides) and note the fallback rather than claiming a CLI run.
- Treat the guidance as input for platform choices, accessibility and fallbacks. The repository's browser matrix, accepted Blade/Tailwind stack, design contracts and review gates still apply. Review upstream changes before updating the copied entry point.
