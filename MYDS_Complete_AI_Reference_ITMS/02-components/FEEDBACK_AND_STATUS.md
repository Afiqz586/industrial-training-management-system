# Feedback, alerts, tags and status

Verify exact MYDS component APIs/variants in current docs and Storybook.

## Use cases
- Alert/callout: important persistent information or form-level feedback.
- Toast: brief confirmation for non-critical actions; do not make it the only way errors are communicated.
- Pill/tag: compact status or category label.
- Dialog/alert dialog: confirmation or decision requiring attention.

## ITMS status examples
Pending, Approved, Rejected, Ongoing, Completed, Returned for Correction. These are ITMS domain values, not MYDS-defined statuses.

## Rules
- Always include readable status text; colour alone is insufficient.
- Use semantic success/warning/danger/neutral roles consistently.
- Explain what happened and what the user can do next.
- Destructive actions need clear wording and appropriate confirmation.
- Dialogs need focus management, keyboard operation and a clear cancel/close route.
