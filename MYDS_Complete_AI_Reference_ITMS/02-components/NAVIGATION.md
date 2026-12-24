# Navigation: navbar, sidebar, breadcrumbs and tabs

Verify exact MYDS component names and variants in the live component library and Storybook.

## ITMS application shell
- Provide a consistent global navigation structure.
- Clearly identify the current section/page.
- Use descriptive labels rather than icon-only navigation where possible.
- Breadcrumbs should reflect the actual hierarchy and use semantic navigation markup.
- On mobile, ensure collapsed navigation can be opened, closed and operated by keyboard.
- Do not let fixed headers/sidebars obscure focused elements or page content.
- Tabs are for switching related views within the same context, not for unrelated site navigation.

## PHP mapping
Use `<header>`, `<nav aria-label="...">`, lists and real links. Use buttons for menu toggles and expose expanded/collapsed state via `aria-expanded`.
