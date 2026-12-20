## ADDED Requirements

### Requirement: Admin raffle index links published raffles to their public detail

The admin raffle index SHALL show a “Ver página pública” link on each published raffle row regardless of registration state. Each link SHALL target the existing public detail page for that same raffle using the configured public origin, including its port when specified. The admin raffle index SHALL NOT show this link for draft or closed raffles.

#### Scenario: Published raffle rows link to the same raffle on the public origin

- **WHEN** an authenticated admin opens the raffle list
- **THEN** each published raffle row shows “Ver página pública”, whether registrations are open, closed, or have never opened
- **AND** the link targets that raffle’s public detail page on the configured public origin, including its configured port

#### Scenario: Non-public raffle rows do not expose the link

- **WHEN** an authenticated admin sees draft or closed raffles in the list
- **THEN** those rows do not show “Ver página pública”
