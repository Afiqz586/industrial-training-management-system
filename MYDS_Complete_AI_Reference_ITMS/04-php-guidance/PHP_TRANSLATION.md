# PHP/HTML translation guide

MYDS developer docs describe a React component library. This ITMS implementation uses PHP-rendered HTML and project CSS to reproduce relevant design and interaction guidance; it is not a direct use of the React components.

## Project inspection before changes
Locate existing layout includes, CSS entry points, JavaScript, routes, form handlers, role checks and reusable partials. Extend these rather than creating duplicate systems.

## Semantic mapping
- Button: `<button>` for actions, `<a>` for navigation.
- Input: native input with associated label and described hint/error.
- Table: semantic table structure with caption and scoped headers.
- Summary list: `<dl><dt><dd>`.
- Navigation: `<nav>` with labelled links and current-page state.
- Dialog: use native `<dialog>` only if project/browser support and accessible behaviour are correctly implemented; otherwise use a tested accessible pattern.

## Safe output
Use existing project helper. Typical plain-text escape:
```php
function e($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
```
Escaping depends on output context; HTML text, attributes, URLs and JavaScript contexts are not interchangeable.

## Form security
Keep server-side validation, CSRF tokens, authentication, authorization and permission checks. Preserve names/method/action expected by backend handlers. Client validation never replaces server validation.

## CSS architecture
Use semantic custom properties mapped to verified MYDS tokens. Avoid scattering raw hex values. Scope component styles to avoid breaking unrelated pages. Do not introduce a framework without approval.

## Sample table
```php
<table>
  <caption>Industrial training records</caption>
  <thead>
    <tr>
      <th scope="col">Student number</th>
      <th scope="col">Name</th>
      <th scope="col">Status</th>
    </tr>
  </thead>
  <tbody>
    <?php foreach ($rows as $row): ?>
      <tr>
        <td><?= e($row['student_number']) ?></td>
        <td><?= e($row['name']) ?></td>
        <td><?= e($row['status']) ?></td>
      </tr>
    <?php endforeach; ?>
  </tbody>
</table>
```
Adapt fields and helper to the real ITMS code. Do not replace existing queries with this illustrative snippet.
