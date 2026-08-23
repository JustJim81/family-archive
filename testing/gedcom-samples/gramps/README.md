# Gramps GEDCOM Test

## Source

Real GEDCOM export from:

- Gramps 6.0.8
- GEDCOM 5.5.1

The test data is a small manually created family tree
used only for compatibility verification.

Private genealogy data is not stored in the public repository.

---

## Verified

- GEDCOM reader accepts the export.
- Normalizer extracts persons and families.
- Gramps GEDCOM structure is supported.
- Notes, sources, places and events are accepted.
- Existing persons are reused during re-import.
- New persons are added without creating duplicates.

---

## Identity handling

The tested Gramps export did not contain `_UID`
persistent identifiers.

Family Archive therefore uses the import source context
and GEDCOM source person identifiers for this workflow.

---

## Lifecycle test

Scenario:

1. Create a Gramps family tree.
2. Export GEDCOM.
3. Import into Family Archive.
4. Add new persons in Gramps.
5. Export GEDCOM again.
6. Import updated GEDCOM using the same source.
7. Verify that existing identities remain stable.

Result:

PASS
