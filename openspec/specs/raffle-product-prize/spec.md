# raffle-product-prize Specification

## Purpose

Associate one catalog product with a raffle, require prizes for new raffle publication, preserve legacy raffles, and freeze prize text and optional image for safe public display without exposing reference prices or private catalog access.

## Requirements

### Requirement: Draft prize selection

The system SHALL allow an authenticated admin to select or clear one existing catalog product on a draft raffle. An omitted product field on edit SHALL preserve the selection. Invalid selections SHALL reject the whole edit. Non-draft prize edits SHALL be rejected without changing existing title/date editing behavior when the prize field is omitted.

#### Scenario: Admin selects and changes a draft prize

- GIVEN a draft raffle and two catalog products
- WHEN an admin selects either product or clears selection
- THEN the draft stores exactly that selection without creating a frozen prize

#### Scenario: Non-draft prize change is rejected

- GIVEN a published or closed raffle
- WHEN a request includes prize selection
- THEN validation rejects the request without modifying the raffle or frozen prize

### Requirement: Required prize and legacy compatibility

The system SHALL allow new drafts without prizes but SHALL reject their publication until a product is selected. Raffles existing before the migration SHALL retain their previous prize-optional lifecycle, including after ordinary edits. New records SHALL default to requiring prizes; the request SHALL NOT override that requirement.

#### Scenario: New draft cannot publish without a prize

- GIVEN a new draft created through the admin interface without a product
- WHEN an admin attempts publication
- THEN the draft remains unchanged and feedback explains the missing prize

#### Scenario: Legacy draft remains publishable

- GIVEN a draft that existed before this feature
- WHEN an admin publishes it without a product
- THEN publication succeeds with unchanged participation behavior and no prize snapshot

### Requirement: Frozen publication snapshot

Publication SHALL lock fresh raffle and selected product state and atomically persist one immutable raffle-owned copy of product name, optional description, exact USD reference price and optional image bytes. Later catalog edits or image replacement SHALL NOT change this copy. Image read/validation failure SHALL leave the raffle and snapshot counts unchanged. The single-winner draw and participation rules SHALL remain unchanged.

#### Scenario: Catalog edits do not change the published prize

- GIVEN a raffle published with a product and optional image
- WHEN an admin changes that product and replaces its image
- THEN the raffle retains the originally published text, reference price and image bytes

#### Scenario: Publication fails safely when image is unavailable

- GIVEN a selected product with an unavailable or invalid stored image
- WHEN publication is attempted
- THEN feedback is shown and neither publication nor snapshot is committed

### Requirement: Public prize detail and controlled image access

The existing published-only public raffle detail SHALL render frozen name, description and optional image as safe content, without reference price or product storage paths. A raffle-scoped image route SHALL return only that published raffle's frozen supported image with nosniff and no-store headers. Draft, closed, missing and imageless requests SHALL return 404. Existing admin-only product access and winner privacy SHALL remain unchanged.

#### Scenario: Visitor reads the frozen prize

- GIVEN a published raffle with a frozen prize
- WHEN a visitor opens its public detail and image
- THEN frozen text and image are visible but the price and private catalog paths are absent

#### Scenario: Non-public or imageless raffle does not disclose image

- GIVEN a draft, closed, missing or imageless raffle
- WHEN a visitor requests its prize image
- THEN the response is 404 without private product access
