

## Shared site-header separation
- The shared .app-header uses one subtle neutral bottom edge and soft black shadow from public/css/components.css on all authenticated pages, including the create-post page. There is no composer-only header override.


## Composer desktop layout refinement
- The create-post page uses a centered 50vw desktop width capped at 54rem, with full-width mobile behavior and extra top spacing below the shared header.
- The publish icon uses --color-primary to match the gallery add icon; the button surface remains soft orange.
