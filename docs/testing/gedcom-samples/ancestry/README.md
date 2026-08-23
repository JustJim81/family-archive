# Ancestry GEDCOM Test

## Source

Real GEDCOM export from:

- Ancestry.com Family Trees
- GEDCOM 5.5.1
- UTF-8

The test data is a small private family tree export
used only for compatibility verification.

Private genealogy data is not stored in the public repository.

---

## Verified

- GEDCOM reader accepts the export.
- Normalizer extracts persons and families.
- Ancestry XREF identifiers are handled as source-local identity.
- Existing persons are reused during re-import.
- New persons are added without creating duplicates.

---

## Identity handling

Ancestry exports tested did not contain `_UID`
persistent identifiers.

Family Archive therefore uses the import source context
and GEDCOM source person identifiers for this workflow.

---

## Lifecycle test

Scenario:

1. Import original Ancestry export.
2. Modify the tree in Ancestry.
3. Export GEDCOM again.
4. Import updated GEDCOM using the same source.
5. Verify that existing identities remain stable.

Result:

PASS
