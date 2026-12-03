# UI files

Edit page markup in this folder. Each view is a PHP template because it prints live system data with escaped PHP expressions and includes form values, links, and conditional states. Keep database queries, validation, and booking logic in the root controller files.

Shared customer-facing styles are in `styles.css`. Page-specific CSS extracted from embedded `<style>` blocks lives in the matching root `*-ui.css` file (admin, port staff, boarding scanner, and management reports).

The page controllers include their matching view from this folder. Forms continue to submit to the same PHP endpoints.
