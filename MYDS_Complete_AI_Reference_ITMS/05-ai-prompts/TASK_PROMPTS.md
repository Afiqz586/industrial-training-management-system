# Reusable prompts for AI coding assistants

## A. Audit an existing page
Read `AI_PROJECT_RULES.md` and relevant MYDS reference files. Inspect the existing ITMS PHP/HTML/CSS/JS page without editing. Report its current structure, UX issues, relevant MYDS sources, accessibility gaps, responsive gaps and functionality that must be preserved. Separate official guidance from your own recommendations.

## B. Implement one component
Follow `AI_PROJECT_RULES.md`. Inspect the actual code first. Update only [COMPONENT/PAGE]. Use MYDS as visual/UX reference and PHP/HTML/CSS/JS for implementation. Preserve backend logic, route contracts, permissions and all existing actions. Cite the MYDS pages used. Test desktop/tablet/mobile and keyboard states. Report changed files and tests.

## C. Review a table
Compare the current table with `02-components/TABLES_AND_DATA_TABLES.md` and the official MYDS Table/Data Table docs. Review header hierarchy, cell alignment, sorting, long content, actions, empty state, filters, pagination, responsive behaviour and keyboard accessibility. Do not assume a particular header fill colour is mandated unless official evidence confirms it.

## D. Global design consistency audit
Audit shared header, sidebar, page titles, buttons, forms, cards, tables, alerts, badges and spacing across ITMS. Do not edit yet. Produce a prioritized report with source links and identify shared CSS/components that could improve consistency without rewriting the application.

## E. Implement audit findings
Implement only the approved findings from the audit. Preserve all application behaviour and security controls. Use the smallest coherent changes and provide a file-by-file summary.
