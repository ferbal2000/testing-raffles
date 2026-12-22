# admin-section-navigation Specification

## Purpose

Provide temporary, accessible navigation between the existing authenticated admin dashboard, raffle list and product catalog while preserving public and login screens until the dedicated UX/UI design stage.

## Requirements

### Requirement: Provisional authenticated admin section navigation

Authenticated admin HTML pages SHALL expose fixed upper-right navigation to the existing Dashboard, Sorteos and Productos destinations. The navigation MUST remain keyboard accessible, identify the current section and leave page content and existing actions usable at narrow widths. Its appearance is provisional until the UX/UI stage.

#### Scenario: Navigate existing sections
- **GIVEN** an authenticated administrator on any existing admin HTML screen
- **WHEN** the screen is rendered
- **THEN** a labelled navigation landmark contains Dashboard, Sorteos and Productos links to admin.home, admin.raffles.index and admin.products.index
- **AND** the current section is identified with aria-current="page"
- **AND** navigation remains fixed at the top right while scrolling without covering page content

#### Scenario: Preserve public and login surfaces
- **GIVEN** a public page or the admin login screen
- **WHEN** the screen is rendered
- **THEN** the admin section navigation is absent
- **AND** its existing layout and behavior remain unchanged

#### Scenario: Do not invent a prize listing
- **GIVEN** no independent prize-list screen exists
- **WHEN** admin navigation is rendered
- **THEN** it contains no Premios link
- **AND** product, prize and raffle relationships are unchanged
