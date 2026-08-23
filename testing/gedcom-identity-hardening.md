# GEDCOM Identity Hardening Tests

## Persistent identity mismatch protection

Status: PASS

Verified:

- Existing source links cannot silently change persistent identity.
- GEDCOM planner detects persistent identity mismatch.
- GEDCOM writer rejects identity conflicts.
- Database remains unchanged after rejected identity changes.


## Persistent exclusion lifecycle

Status: PASS

Verified:

- Removed source identities create import exclusions.
- Exclusions survive GEDCOM XREF changes.
- Same persistent identity is blocked during later imports.
- Database remains unchanged after blocked re-import.


## Test environment

Tested with:

- MyHeritage GEDCOM
- GEDCOM 5.5.1
- `_UID` persistent identity
- Changed GEDCOM XREF with unchanged persistent identity


## Result

GEDCOM imports now preserve identity independently from temporary GEDCOM XREF values.
