# Tasks: Private Winner Contact Details

Implement the [draw-control delta](specs/draw-control/spec.md) using the boundaries in the [design](design.md).

## 1. Deliver and verify the private result

- [x] 1.1 Start with the HTTP feature tests in `AdminRaffleDrawTest.php`: require the recorded winner's name and email beside the original audit evidence, verify that a later status change does not change whose contact is shown, and assert that non-winner contact is absent. Extend the preview, unauthorized, and public-host cases to assert no contact disclosure while retaining their existing status and state assertions. Run the file with `bin/test` before implementation and observe the expected failures for missing contact details; the existing boundaries must still pass.
- [x] 1.2 Read the recorded registration's contact details only on the saved admin result path and render them as escaped text with Spanish labels. Leave the draw write path, audit evidence, preview, and routing unchanged. Rerun the feature file and the full `bin/test` suite to verify the result and existing behavior, then run `openspec validate admin-draw-winner-contact --strict`.

## Workflow follow-up

- Archive the change after implementation verification, following the repository's SDD workflow.
