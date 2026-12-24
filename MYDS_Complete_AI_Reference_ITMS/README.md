# MYDS Complete AI Reference Pack — ITMS (PHP)

This pack is a comprehensive working reference for using the Malaysian Government Design System (MYDS) to guide the visual design and UX of ITMS.

**Technology rule:** ITMS remains PHP + HTML + CSS + JavaScript. MYDS is used as the design reference. Do not migrate the project to React or assume the React component library can be dropped directly into PHP.

**Source-of-truth rule:** This pack is a structured guide and index, not a complete offline copy of every MYDS Storybook page, source file, Figma asset or component API. The live official MYDS site and `govtechmy/myds` repository remain authoritative. Exact current values, props, variants and component behaviour must be verified there.

## Start here
1. Read `AI_PROJECT_RULES.md`.
2. Read `01-foundations/FOUNDATIONS.md`.
3. Use the matching file under `02-components/` or `03-patterns/`.
4. For PHP translation, read `04-php-guidance/PHP_TRANSLATION.md`.
5. Use `05-ai-prompts/TASK_PROMPTS.md` for repeatable prompts.
6. Verify current source pages in `SOURCE_INDEX.md`.

## Contents
- `AI_PROJECT_RULES.md` — instructions for coding assistants.
- `SOURCE_INDEX.md` — official links and coverage map.
- `01-foundations/` — colour, typography, spacing, grid, radius, shadow, icon, motion, theme.
- `02-components/` — buttons, links, forms, tables/data tables, navigation, cards, feedback, overlays, tags, pagination, summary lists, file/date controls.
- `03-patterns/` — dashboard, admin lists, record details, login, forms and responsive shell patterns.
- `04-php-guidance/` — PHP/HTML translation, safe output, CSS architecture and QA.
- `05-ai-prompts/` — prompts for UI audits and implementation.
- `CHANGELOG_AND_VERIFICATION.md` — update and verification procedure.

## Accuracy labels
- **Officially documented:** directly summarized from linked MYDS pages.
- **Implementation translation:** suggested PHP/HTML equivalent; not an official MYDS PHP component.
- **Needs live verification:** exact APIs, current variants, token values or details not fully reproduced here.

Do not describe a custom PHP component as an official MYDS component. Use “MYDS-informed” or “aligned with selected MYDS guidance” unless a proper conformance assessment has been completed.
