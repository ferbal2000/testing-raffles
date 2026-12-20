# responsive-page-layout Specification

## Purpose

Defines the shared page width and gutters for the public and admin sites, with room for admin tables and readable forms inside the same layout.

## Requirements

### Requirement: Shared page width and gutters
The public raffle catalog and detail, authenticated admin pages, and admin sign-in SHALL use an uncapped page shell. The desktop breakpoint is `64rem` (Tailwind `lg`, equivalent to 1024 CSS pixels with a 16 CSS pixel browser default font size). The shell's content area SHALL leave 20 CSS pixels on each side below the breakpoint and 40 CSS pixels on each side at or above it.

#### Scenario: Narrow public and admin pages
- **GIVEN** a visitor opens an in-scope page in the appropriate signed-in or signed-out state
- **WHEN** the page is viewed below the desktop breakpoint
- **THEN** the shell's content area uses the available viewport width minus exactly 20 CSS pixels on each side

#### Scenario: Desktop public and admin pages
- **GIVEN** a visitor opens an in-scope page in the appropriate signed-in or signed-out state
- **WHEN** the page is viewed at or above the desktop breakpoint, including on a viewport wider than the former maximum
- **THEN** the shell's content area uses the available viewport width minus exactly 40 CSS pixels on each side, with no global maximum width

### Requirement: Admin table width and overflow
The admin raffle and registration tables SHALL use the available width of their content panels on desktop. When either table is wider than its panel on a narrow viewport, users SHALL be able to scroll the table horizontally inside its own container without widening the page or clipping access to columns.

#### Scenario: Populated admin tables on desktop
- **GIVEN** the raffle list and a raffle's registration list each contain rows
- **WHEN** an admin views either list on a wide desktop viewport
- **THEN** the list panel uses the shell's available width and the table fills the panel's usable width rather than stopping at a fixed page-width cap

#### Scenario: Wide admin tables on narrow screens
- **GIVEN** the raffle list or a raffle's registration list contains columns wider than the available panel space
- **WHEN** an admin views that list on a narrow viewport and scrolls its table horizontally
- **THEN** the table's far columns are reachable within its own scroll container while the document itself has no horizontal overflow

### Requirement: Readable form width
Admin sign-in, raffle create and edit, and the public registration form SHALL maintain a readable maximum width within the uncapped shell and fit the available width on narrow screens. The maximum SHALL constrain the form area, not the page shell.

#### Scenario: Sign-in, raffle editing, and public registration at different widths
- **GIVEN** a visitor or admin opens an in-scope form using its existing access and visibility rules
- **WHEN** the viewport is wide enough to reach the form area's maximum width
- **THEN** the form area stays at that maximum as the page grows wider

#### Scenario: Forms fit narrow screens
- **GIVEN** an in-scope form is visible under its existing access and visibility rules
- **WHEN** the available width is narrower than the form area's maximum
- **THEN** the form area and its controls fit within the page without causing horizontal scrolling

### Requirement: Layout-only compatibility
The width changes SHALL leave existing routes, permissions, content, visibility, navigation, and raffle, registration, and sign-in behavior unchanged. The separate public-page link is not part of this capability; the width changes SHALL NOT add, remove, or change it.

#### Scenario: Existing page interactions remain intact
- **GIVEN** the shared responsive layout is applied
- **WHEN** a visitor or admin follows existing links, loads pages in their usual access state, or uses existing forms and table actions
- **THEN** link and route destinations, access and visibility decisions, and interaction results remain the same as before the width change
