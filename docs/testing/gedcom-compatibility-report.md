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


# Ancestry.com Family Trees

## Source

Name:

Ancestry real export

System:

Ancestry.com Family Trees

GEDCOM version:

5.5.1

Date tested:

2026-08-23


## Reader

Status:

PASS

Notes:

Real Ancestry export accepted by GEDCOM reader.


## Normalizer

Status:

PASS

Verified:

- Persons extracted
- Families extracted
- Ancestry structure normalized correctly


## Identity handling

Persistent identity:

No `_UID` identifiers exported.

Source-local GEDCOM identifiers used.


## Import lifecycle

Status:

PASS

Verified:

- First import creates baseline.
- Second export with one added person updates existing import source.
- Existing persons are reused.
- One new person is added.
- No duplicate source links created.


## Overall

PASS


# Gramps 6.0.8

## Source

Name:

Gramps test export

System:

Gramps

GEDCOM version:

5.5.1

Date tested:

2026-08-23


## Reader

Status:

PASS

Notes:

Gramps GEDCOM export accepted by reader.


## Normalizer

Status:

PASS

Verified:

- Persons extracted
- Families extracted
- Notes, sources and events detected


## Identity handling

Persistent identity:

No `_UID` identifiers exported.

Source-local GEDCOM identifiers used.


## Import lifecycle

Status:

PASS

Verified:

- First import creates baseline.
- Second export with two added persons updates same import source.
- Existing persons are reused.
- Two new persons are added.
- No duplicate source links created.


## Overall

PASS
