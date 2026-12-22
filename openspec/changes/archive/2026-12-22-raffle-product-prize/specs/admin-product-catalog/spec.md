## MODIFIED Requirements

### Requirement: Deferred product scope and unchanged boundaries

Product management MUST NOT add deletion, direct public catalog routes, bundles, stock, fulfillment, payments, checkout, cash redemption or currency conversion. Catalog writes MUST NOT modify existing raffle prizes, registrations, draws or winners. The separate raffle-product-prize capability MAY copy product data and an optional image into a frozen published prize without exposing private catalog access. Existing host, guard, session and route boundaries MUST remain protected.

#### Scenario: Public product exposure is not introduced

- GIVEN the public host or a public identity
- WHEN the system is inspected after this change
- THEN no public product catalog, detail, or image route exists
- AND only explicitly published frozen raffle prize data may be displayed outside administration

#### Scenario: Raffle and winner behavior remains unchanged

- GIVEN persisted raffles, registrations, or draw results exist
- WHEN an admin lists, creates, or edits products
- THEN raffle lifecycle, registration, draw, and winner data and behavior remain unchanged
- AND product form submissions do not create or modify raffle-product associations

#### Scenario: Existing admin routes remain intact after shared registration changes

- GIVEN product routes have been added to the admin route registration
- WHEN existing admin routes such as home, raffle list, raffle create, raffle edit, registration, or draw pages are exercised
- THEN they remain registered and behave as before
- AND guest requests to existing admin routes retain the existing admin authentication behavior
