## 1. Pin the admin list behavior

- [x] 1.1 Add an admin HTTP test covering the two closed row labels and their existing per-raffle destinations, no draw action for draft or published rows, and no winner contact or draw audit evidence on the list. Preserve existing registration count and closure coverage. Observe the expected RED before implementation.

## 2. Implement and verify

- [x] 2.1 Project saved draw existence in the existing admin index query and use it for the two Spanish action labels. Update the README walkthrough without changing the draw page or route.
- [x] 2.2 Run the focused draw tests and the full `bin/test` suite. Verify the index remains an existence-only query with no draw query per row, and run strict OpenSpec validation and a diff check.
