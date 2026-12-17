# Design: Private Winner Contact Details

## Context

The existing admin draw `GET` serves two states: a preview if no draw exists, and a read-only result if one does. The persisted draw references the winner by registration ID; a composite foreign key ties the winning registration to the same raffle. See [the proposal](proposal.md) for scope and [the draw-control delta](specs/draw-control/spec.md) for observable behavior.

## Goals / Non-Goals

- Keep contact lookup and rendering local to the saved-result path, after the existing admin and closed-raffle checks.
- Keep the execute action, draw record, audit evidence, route definitions, and registration moderation unchanged.

## Decisions

1. **Read the recorded registration only on the saved-result path.** Look up the registration using the raffle ID and the persisted `winner_registration_id`; read only the name and email needed by the result. Do not filter on current participation status or query the eligible set. A draw-time contact snapshot would duplicate personal data, and using the eligibility query would make the result depend on later moderation.
2. **Render escaped text in the existing Blade result.** Pass the two display values to the saved-result branch and use the existing Spanish admin translations for labels. Do not add contact fields to a shared serializer, preview payload, or public view. A separate registration link or endpoint would add navigation and another access boundary without helping this use case.
3. **Pin the disclosure boundary with HTTP tests.** Use distinct winner and non-winner fixtures and change the winner’s status after recording the draw. Extend the existing preview, unauthorized, and public-host tests to check contact text is absent; retain their status, redirect, and audit assertions. No changes to host configuration or middleware are needed.

## Risks / Trade-offs

- **Contact details could leak into a shared payload** → Keep the lookup and output in the private saved-result branch; assert absence for the preview and existing out-of-boundary responses.
- **Contact details reflect the registration at read time** → This is intentional; the draw permanently identifies the winning registration, not a copy of its contact fields.

## Migration Plan

No migration or backfill. Existing draw records already reference the winning registration and can use the same read path. Reverting the presentation and lookup requires no data changes.
