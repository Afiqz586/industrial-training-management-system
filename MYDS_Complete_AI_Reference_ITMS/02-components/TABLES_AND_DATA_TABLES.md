# Tables and Data Tables

**Official references:**
- Design Table: https://design.digital.gov.my/en/docs/design/table
- Developer Data Table: https://design.digital.gov.my/en/docs/develop/data-table

## Design Table concepts
MYDS table guidance describes column headers, expandable columns, tooltips, sorting controls, text cells and action-button cells. Text cells are left-aligned by default in the documented anatomy.

## Developer Data Table
The developer docs describe `data` (array of row objects) and `columns` (column definitions) as key inputs. Documented features include expandable columns, nested rows, pinned columns and column footers. This is React API documentation only; do not copy its JSX/API into PHP.

## ITMS PHP implementation
Use semantic `<table>`, `<caption>`, `<thead>`, `<tbody>`, `<th scope="col">` and appropriate row headers. Keep data and action columns visually distinct. Provide:
- search and filter labels;
- sort state and direction where sorting exists;
- pagination and current-page indication;
- empty, loading and error states;
- long-value handling without hiding essential information;
- responsive strategy for narrow screens;
- keyboard-operable row actions.

## Header colour decision
MYDS Table anatomy does not by itself establish one mandatory header fill colour. Choose based on documented colour tokens and official examples. Do not state “MYDS requires grey/blue header” unless a current official source explicitly says so.
