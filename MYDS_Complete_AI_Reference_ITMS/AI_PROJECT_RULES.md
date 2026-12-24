# AI Project Rules — ITMS uses MYDS as design reference

You are assisting with ITMS, an existing PHP-based Industrial Training Management System.

## Non-negotiable technology constraints
- Keep the current PHP, HTML, CSS and JavaScript architecture and established libraries.
- Do not convert to React, Next.js, Vue or TypeScript.
- Do not install `@govtechmy/myds-react` or `@govtechmy/myds-style` unless the user explicitly changes the architecture.
- Do not introduce a new CSS framework or build system unless already present or approved.
- Inspect the actual repository before editing. Identify shared layouts, routes, stylesheets, scripts, role checks and backend logic.

## MYDS design requirements
Use official MYDS as the primary visual/UX reference:
- foundations: colour roles/tokens, typography, spacing, grid, radius, shadow, icons and motion;
- component patterns: buttons, links, labels, inputs, selects, checkboxes, radios, alerts, dialogs, tags/pills, cards, navigation, breadcrumbs, tabs, tables/data tables, pagination and summary lists;
- patterns: forms, login, dashboards, data-heavy administrative pages, record summaries and responsive layouts;
- accessibility: keyboard support, visible focus, semantic structure, contrast and clear feedback.

Do not invent official MYDS rules. Verify exact values and component states against `SOURCE_INDEX.md`. If not verifiable, identify the choice as a local implementation approximation.

## PHP implementation rules
- Render server-side content through the existing PHP templates.
- Use semantic HTML and native controls where suitable.
- Translate visual patterns into project CSS; React props/JSX are not applicable.
- Use semantic CSS custom properties mapped to verified MYDS values.
- Use the project's established escaping helper. For plain text, a typical safe pattern is `htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8')`.
- Preserve CSRF protection, server-side validation, authentication, authorization and permission checks.
- Never place untrusted data into raw HTML or JavaScript without context-appropriate escaping.

## Preserve existing ITMS behaviour
Do not change database schema, SQL queries, business rules, routes, permissions, role checks, form names, POST/GET contracts or existing actions unless explicitly requested. Keep create/read/update/delete, search, filters, sorting, pagination, exports and status transitions working.

## Mandatory workflow
1. Inspect the relevant files and understand the current UI and behaviour.
2. Identify the matching MYDS foundation/component/pattern and official source.
3. List what must remain functionally unchanged.
4. Implement the smallest coherent change in PHP/HTML/CSS/JS.
5. Test PHP syntax and relevant interactions where possible.
6. Review desktop/tablet/mobile, keyboard navigation, visible focus, labels, error/empty/loading states and contrast.
7. Report changed files, source references, tests, limitations and any non-MYDS approximation.

## Avoid
- claiming “MYDS certified” or “fully MYDS compliant” without formal assessment;
- assuming every table header must be a specific colour;
- copying a Storybook screenshot while ignoring responsive states and accessibility;
- decorative gradients, excessive shadows, oversized rounded cards or arbitrary colour choices that conflict with the documented design language;
- redesigning unrelated screens when the request is limited to one page/component.

Goal: a consistent, restrained, accessible administrative interface for ITMS that is recognisably informed by MYDS while retaining the existing PHP application.
