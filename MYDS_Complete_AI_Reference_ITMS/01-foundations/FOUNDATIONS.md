# MYDS foundations — overview

## Colour
MYDS separates primitive colours from theme colour tokens. Primitive palettes include white, gray, primary, danger, success and warning. Theme tokens describe semantic roles for backgrounds (`bg-`), text (`txt-`), outlines (`otl-`) and focus rings (`fr-`) and can vary between light/dark themes.

Use semantic roles rather than raw colour decoration. Gray is used broadly for headings, text, backgrounds, placeholders, descriptions, dividers and outlines. Primary is used for selected links, tabs, primary buttons and emphasis. Danger, success and warning communicate corresponding states.

MYDS notes that products not using default primary blue as their main brand colour may consider a separate palette. Apply ITMS-approved branding without losing semantic roles or contrast. Exact token names and values must be copied from the current official documentation/source, not guessed.

## Typography
MYDS identifies Poppins for headings/page headers/important text and Inter for paragraphs/descriptions/general body text. Its typography page defines heading and body scales with weights and line heights. Use the live table for exact sizes and distinguish normal page headings from rich-text article headings.

## Spacing
The documented spacing scale includes 4, 8, 12, 16, 20, 24, 32, 40, 48 and 64 px. Examples: 8 px for gaps in button groups/fields/labels; 24 px between subsections/cards; 32 px between main sections.

## Grid
Consult MYDS 12-8-4 responsive grid guidance. Define desktop/tablet/mobile column behaviour; do not merely shrink desktop layouts.

## Radius
The documented scale includes XS 4px, S 6px, M 8px, L 12px, XL 14px and Full 9999px. Examples: small button 6px, button/CTA/context menu 8px, content card 12px. Confirm current page before applying.

## Shadow
MYDS describes None, Button, Card and Context Menu elevations. Shadows are restrained hierarchy cues, not decoration. Use exact documented CSS values from the current source.

## Icons
MYDS icon guidance uses a 20x20 base grid and 1.5px stroke at that size. Common sizes include 16px small buttons, 20px medium buttons, 24px large buttons, and 32/42px alert dialogs. Keep icons consistent and give icon-only controls accessible names.

## Motion
Motion should be simple, harmonious and functional. Documented types include instant, linear, ease-out and custom ease-out-back. Durations include short 200ms, medium 400ms and long 600ms. Respect reduced-motion preferences and do not animate without a user benefit.

## Theme
MYDS supports light and dark themes and says light mode must be supported by default. ITMS should establish a complete light theme first; add dark mode only if required and ensure every semantic token has a valid dark counterpart.
