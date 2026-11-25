---
name: bulk-test-coverage
description: Strategy for adding broad test coverage across many files at once (e.g. a test for every contract). Use when asked to write a large batch of tests rather than a single targeted one.
---

### Plan before writing large batches of tests

When asked to add broad test coverage (e.g. "a test for every contract"), first plan which tests are needed, then write/run them incrementally (one file or contract at a time, in parallel via forks where useful) instead of one undifferentiated pass — this produced better results than writing everything at once in a codebase this contract-heavy.
