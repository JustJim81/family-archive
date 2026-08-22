# GEDCOM Compatibility Report

## Source

Name:

System:

GEDCOM version:

Dialect:

Date tested:


## Reader

Status:

Notes:


## Normalizer

Status:

People detected:

Families detected:

Notes:


## Import planner

Status:

Create:

Update:

Skip:

Conflict:


## Re-import

Status:

Notes:


## Identity handling

Persistent identity:

XREF changes tested:

Result:


## Overall

PASS / FAIL


## MyHeritage import lifecycle test

Status: PASS


Verified:

- First import creates new JFA persons.
- Second import with changed GEDCOM XREF updates existing identities.
- No duplicate persons are created.
- Source links remain stable after re-import.
- Persistent identities survive XREF changes.


Test files:

- `docs/testing/gedcom-samples/myheritage/basic-v1.ged`
- `docs/testing/gedcom-samples/myheritage/basic-xref-renumbered.ged`


Test flow:

1. Import original GEDCOM.
2. Count created persons and source links.
3. Import same genealogy with changed XREF identifiers.
4. Verify that person count and source links remain unchanged.


Result:

PASS
