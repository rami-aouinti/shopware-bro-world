# Release compile hotfix

The isolated production drill for 889a4e0 found an orphaned empty media-query opening at the end of account.scss. Removed that opening. Added static brace balance across storefront SCSS and mandatory theme refresh, assignment and actual active theme compilation before asset upload on both main and staging CI. The earlier frontend build alone did not compile the assigned custom theme. Browser preparation no longer repeats assignment. Full CI is required to identify any remaining compiler errors. Do not bypass the production drill or manually write drill-ok.
