# Material design adaptation — phase 1

Reference: `material-dashboard/scss` on main at 2cc31afc5ee28dda189294b141739e59bb97e345. Entry point identifies Vuetify Material Dashboard 2 PRO v3.0.0, Copyright 2022 Creative Tim. The supplied styles are Vuetify-oriented; Shopware uses native Twig/Bootstrap. Selected variable values are extracted into namespaced Sass tokens (no global vendor import), adapted to existing native component selectors. Retain the copyright notice; confirm applicable commercial license before distribution. The original source remains on main and is not compiled or copied wholesale.

| Reference | Adaptation |
|---|---|
| `_variables.scss` | radius, elevation, typography, spacing, control tokens |
| `_buttons.scss` | subtle elevation on commerce CTA, no hover scaling |
| `_card.scss` | native product, account, auth, checkout panels |
| `_forms.scss`, `_select.scss` | native control spacing, accessible focus |
| `_pagination.scss` | active-page elevation and outlined links |
| `_table.scss` | compact native table headings |
| `_drawer.scss` | active account navigation treatment |

No imports of Vuetify selectors, Nucleo fonts, vendor calendars/editors, global utility generators, or pink palette. No extra font dependency. Existing merchant primary colors retained. Next phase: rebuild homepage commercial composition, then catalogue and header using these tokens. No production changes. Full SCSS build and browser review remain required.
