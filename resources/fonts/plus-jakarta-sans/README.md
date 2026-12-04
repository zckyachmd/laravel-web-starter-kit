# Plus Jakarta Sans

One upright variable WOFF2 file, self-hosted. The font is by Tokotype and distributed under the included [SIL Open Font License](OFL.txt).

- Source: [Google Fonts distribution of Tokotype’s Plus Jakarta Sans](https://github.com/google/fonts/tree/main/ofl/plusjakartasans), upright TTF Git blob `0cb13a998ed525ba226d911b10d6c4c4f923a961`. See [Tokotype’s upstream repository](https://github.com/tokotype/PlusJakartaSans).
- Local changes: Latin/Latin Extended-A and punctuation subset, then WOFF2 conversion. The upright `wght` axis (200–800) and `tnum` feature are retained. EN/ID core Latin glyphs are covered; unsupported characters use the platform fallback. No italic file or external fetch is added.
- Exact WOFF2 asset: 37,348 bytes; SHA-256 `8445fba3c0450d0603473b3f0519f10967cf21660abcecede11ddb42ceab2c3e`.

To reproduce the subset from the pinned upright TTF with FontTools 4.61.1 and a Brotli encoder:

```sh
pyftsubset 'PlusJakartaSans[wght].ttf' \
  --unicodes='U+0020-007E,U+00A0-017F,U+2000-206F,U+20AC,U+2212' \
  --layout-features='*' --flavor=woff2 \
  --output-file=PlusJakartaSans-Latin.woff2
```

Encoding bytes can differ by Brotli implementation. Verify the shipped bytes, font coverage, license, axis, font size budget and actual preview before changing the asset.
