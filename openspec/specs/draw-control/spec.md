# Draw Control Specification

## Purpose

Define how an authenticated administrator confirms one final draw for a closed raffle and views its recorded winner and audit evidence. Eligibility is captured at execution, and draw results are not published to the public site.

## Requirements

### Requirement: A draw is a separate administrator action

The system MUST permit only an authenticated administrator to execute a draw, and only for a raffle whose committed status is `closed`. Executing a draw MUST require explicit confirmation. Before confirmation, the admin surface MUST display the counts of eligible and excluded registrations. Closing registrations or closing the raffle MUST NOT execute the draw.

#### Scenario: An administrator can preview a closed raffle

- GIVEN an authenticated administrator opens the draw preview for a closed raffle that has not been drawn
- WHEN the preview is displayed
- THEN it shows the current eligible and excluded registration counts
- AND it does not select or store a winner

#### Scenario: Closing registration alone does not enable a draw

- GIVEN a raffle is still `published` and its registration window is closed
- WHEN an authenticated administrator attempts to execute a draw
- THEN the system rejects the request
- AND it creates no draw result or draw evidence

#### Scenario: Overall closure does not select a winner

- GIVEN an authenticated administrator closes a published raffle
- WHEN closure succeeds
- THEN the raffle is closed without a draw result or draw evidence

### Requirement: Eligibility is fixed at execution

For a successful draw, the system MUST freeze the IDs of exactly the registrations for that raffle whose committed status is `active` at execution. Registrations marked for review (`flagged`) or cancelled (`cancelled`) MUST be excluded. A preview MUST NOT freeze eligibility. Registration status changes after a successful draw MUST NOT change the recorded eligible set or winner.

#### Scenario: Only active registrations participate

- GIVEN a closed raffle has five active, two flagged, and one cancelled registration
- WHEN an administrator confirms the draw and those statuses remain unchanged
- THEN the recorded eligible set contains exactly the five active registrations
- AND the winner is one of those five

#### Scenario: Moderation after closure can affect eligibility before the draw

- GIVEN a closed raffle has a flagged registration and has not been drawn
- WHEN the registration is restored to active before the draw executes
- THEN the recorded eligible set includes that registration

#### Scenario: Later moderation does not rewrite the result

- GIVEN a draw has recorded its eligible set and winner
- WHEN a registration changes status afterward
- THEN the recorded eligible IDs and winner remain unchanged

### Requirement: A draw selects one winner with equal probability

Each eligible registration MUST have one equal chance of selection. A successful draw MUST select exactly one winner from the frozen eligible set. A draw with no eligible registrations MUST NOT create a result or draw evidence.

#### Scenario: No eligible registrations

- GIVEN a closed raffle has no active registrations
- WHEN an administrator attempts to execute the draw
- THEN the system reports that there are no eligible registrations
- AND no draw result or draw evidence is stored

#### Scenario: One eligible registration

- GIVEN a closed raffle has exactly one active registration
- WHEN an administrator confirms the draw
- THEN that registration is recorded as the winner

### Requirement: A raffle has at most one final draw result

The system MUST persist the winner, the executing administrator, the execution time, and the eligible registration IDs as one atomic outcome. A failed write MUST NOT leave a partial result or partial evidence. If a result already exists, a subsequent request MUST return the existing result instead of selecting another winner or replacing the original evidence. Concurrent requests for the same raffle MUST NOT produce multiple results.

#### Scenario: A request is repeated

- GIVEN a raffle has a persisted draw result
- WHEN an authenticated administrator repeats the draw request
- THEN the system returns the original winner
- AND the original administrator, execution time, and eligible set remain unchanged

#### Scenario: Administrators confirm concurrently

- GIVEN a closed raffle has eligible registrations and no draw result
- WHEN two valid administrator requests for that raffle execute concurrently and complete successfully
- THEN exactly one result with its evidence is stored
- AND both requests return the same recorded winner

#### Scenario: Persistence fails

- GIVEN an administrator confirms a valid draw
- WHEN persistence of the result or its evidence fails before commit
- THEN neither a winner nor partial draw evidence is stored
- AND no successful draw result is returned

### Requirement: Draw results are visible only to administrators

The system MUST restrict access to the winner and draw evidence to authenticated administrators. The draw MUST NOT publish a public result. The draw record MUST NOT duplicate participant names or email addresses; it MUST identify the eligible registrations and winner by reference.

#### Scenario: A public visitor or unauthenticated caller requests draw access

- GIVEN the caller is not authenticated as an administrator
- WHEN the caller attempts to execute a draw or view a persisted result
- THEN the system denies the operation without disclosing the result or eligible set
- AND no draw state changes

### Requirement: The saved admin draw result displays the recorded winner's contact details

The saved result MUST show an authenticated administrator the name and email from the recorded winning registration alongside the existing audit evidence. It MUST NOT show other entrants' contact details or duplicate the winner's contact details in the draw record. The draw preview MUST NOT show participant contact details. Requests outside the authorized admin surface MUST NOT disclose the winner's contact details.

#### Scenario: An administrator reopens the saved result

- **GIVEN** a closed raffle has a saved result and registrations other than the recorded winner
- **WHEN** an authenticated administrator opens the saved draw result
- **THEN** it shows the recorded winner's name and email alongside the unchanged audit evidence
- **AND** it does not show other entrants' names or email addresses

#### Scenario: The winning registration changes status after the draw

- **GIVEN** a draw has recorded a winner and the winning registration's status has since changed
- **WHEN** an authenticated administrator reopens the saved draw result
- **THEN** it still shows the name and email of the recorded winner
- **AND** the original winner and audit evidence remain unchanged

#### Scenario: The preview shows no participant contact details

- **GIVEN** a closed raffle has registrations but no saved draw result
- **WHEN** an authenticated administrator opens the draw preview
- **THEN** the preview shows the existing eligibility counts without displaying any participant's name or email

#### Scenario: A caller outside the authorized admin surface cannot read the winner's contact details

- **GIVEN** a closed raffle has a saved draw result
- **WHEN** a caller requests the draw without an authenticated administrator identity or from the public host
- **THEN** the response does not disclose the winner's name or email
