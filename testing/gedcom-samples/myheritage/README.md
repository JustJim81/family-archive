# MyHeritage GEDCOM Test

## Scenario

Tests that a GEDCOM export keeps the same persistent identity
when XREF identifiers change.

## Files

- basic-v1.ged
- basic-xref-renumbered.ged

## Verified

- Reader accepts both files
- Normalizer extracts both persons
- Persistent identities remain unchanged
- XREF changes do not create new identities

## Result

PASS
