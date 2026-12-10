# Theme customizer

Use the BroWorldTheme configuration in Shopware Administration and save/compile the assigned sales-channel theme.

| Setting | Values |
|---|---|
| Header layout | 1 centered (default), 2 classic, 3 stacked |
| Product card | 1 framed (default), 2 minimal, 3 soft |
| Heading style | 1 editorial, 2 modern |
| Button radius | 0–32 px |
| Maximum width | 960–1920 px |

Colors remain independently editable. Numeric controls are intentionally used for compatibility with the existing number field; invalid layout values use default styles. These are configuration options, not automatic logo palette extraction or named preset management. Existing sales-channel overrides may persist. Verify all layout combinations and mobile behavior after theme compilation; no runtime validation performed in this commit.
