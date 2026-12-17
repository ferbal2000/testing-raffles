## ADDED Requirements

### Requirement: Admin raffle index distinguishes draw preparation from a saved result

The admin raffle index MUST show the draw action only on closed raffle rows. The label MUST be **Preparar sorteo** when the raffle has no saved draw and **Ver resultado del sorteo** when it has one. Both labels MUST link to the existing authenticated GET draw page for that raffle. The index MUST NOT disclose winner contact details or draw audit evidence.

#### Scenario: A closed raffle has no saved draw

- **GIVEN** a closed raffle has no saved draw
- **WHEN** an authenticated admin opens the raffle index
- **THEN** its row shows **Preparar sorteo** linking to the existing draw page for that raffle

#### Scenario: A closed raffle has a saved draw

- **GIVEN** a closed raffle has a saved draw
- **WHEN** an authenticated admin opens the raffle index
- **THEN** its row shows **Ver resultado del sorteo** linking to the existing draw page for that raffle
- **AND** the index shows neither winner contact details nor draw audit evidence

#### Scenario: A raffle is not closed

- **GIVEN** the index includes a draft raffle and a published raffle
- **WHEN** an authenticated admin opens the raffle index
- **THEN** neither row shows a draw action
