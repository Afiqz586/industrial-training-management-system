# Buttons and links

**Official reference:** Developer component docs and Storybook; HTML/CSS transitionary button guide: https://design.digital.gov.my/en/docs/develop/ta-button

## Intent
Buttons trigger actions; links navigate. Do not style every link as a button or use a button for navigation unless the interaction pattern explicitly requires it.

## ITMS mapping
- Primary action: one clear high-priority action per relevant context (e.g. Save, Submit).
- Secondary action: supporting action (e.g. Cancel, Back).
- Destructive action: Delete/Reject; use danger treatment and confirmation where appropriate.
- Link: navigation to detail pages, downloads or related resources.

## States to implement
Default, hover, focus-visible, active/pressed, disabled and loading where applicable. Keep text labels clear. Icon-only buttons need accessible names and adequate target size.

Do not invent exact MYDS variant names or sizes; verify the live Button API/Storybook. For PHP, use `<button type="submit">`, `<button type="button">` or `<a href>` as semantically appropriate.
