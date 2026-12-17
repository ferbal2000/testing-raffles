# Draw Control Delta

## ADDED Requirements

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
