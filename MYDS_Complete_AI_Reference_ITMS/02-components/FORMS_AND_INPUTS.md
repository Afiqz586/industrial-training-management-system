# Forms and input components

**Official reference:** MYDS developer component navigation and Storybook. Verify each component's current docs/API.

## Components to map
Label, text input, password input, textarea, select, checkbox, radio, date picker/date field, file upload, validation/error feedback.

## Form rules for ITMS
- Every control has a visible, programmatically associated label.
- Group related controls with fieldset/legend where appropriate.
- Show required/optional status clearly; do not rely on placeholder text as the label.
- Place hint and error text near the relevant control and connect via `aria-describedby`.
- Preserve entered values after server validation errors.
- Validate on the server; client validation is supplementary.
- Make file type, size and required supporting documents clear.
- Use native HTML controls where suitable; custom date pickers must be keyboard and screen-reader accessible.

## ITMS use cases
Student profile, internship placement, supervisor assignment, company details, internship dates, logbook entries, document uploads, password reset and approval forms.
