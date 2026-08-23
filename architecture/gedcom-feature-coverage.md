# GEDCOM Feature Coverage

## Purpose

This document describes which GEDCOM features are supported
by Family Archive import.

Family Archive is not intended to replace dedicated genealogy
software such as Gramps, Disgen, Ancestry or MyHeritage.

GEDCOM import provides genealogy structure that gives context
to the family archive.

The archive itself (photos, documents, stories and contributions)
is managed by Family Archive native functionality.

---

# Supported GEDCOM Features

## Persons

| Feature | Status | Notes |
|---|---|---|
| Name | PASS | |
| Given name | PASS | |
| Surname | PASS | |
| Alternative names | PASS | |
| Sex | PASS | |
| Birth event | PASS | |
| Death event | PASS | |
| Birth place | PASS | |
| Death place | PASS | |

---

## Families and Relations

| Feature | Status | Notes |
|---|---|---|
| Family records | PASS | |
| Husband | PASS | |
| Wife | PASS | |
| Children | PASS | |
| Multiple families | TEST NEEDED | |

---

## Life Events

Family Archive supports events as genealogy context.

Priority events:

| Feature | Status | Notes |
|---|---|---|
| Birth | PASS | |
| Baptism | TEST NEEDED | |
| Marriage | TEST NEEDED | |
| Death | PASS | |
| Burial | TEST NEEDED | |
| Migration | TEST NEEDED | |
| Other events | TEST NEEDED | |

---

## Sources

Family Archive does not aim to implement a full genealogy
citation system.

The goal is simple provenance:
"Where does this information come from?"

| Feature | Status | Notes |
|---|---|---|
| Source records | FUTURE | Simple source model planned |
| Source references | FUTURE | |

---

## Notes

Internal genealogy notes are not automatically imported.

Many notes in genealogy programs contain:
- research questions
- uncertain hypotheses
- temporary comments

These are not considered archive material.

| Feature | Status | Notes |
|---|---|---|
| Research notes | NOT IMPORTED | |
| Archive stories | NATIVE JFA FEATURE | |

---

## Media

GEDCOM media references are intentionally not imported.

Reasons:

- Many GEDCOM files contain local file paths.
- References often break when moved between systems.
- Family Archive has its own media and document system.

| Feature | Status | Notes |
|---|---|---|
| GEDCOM media references | NOT IMPORTED | |
| Images and documents | NATIVE JFA FEATURE | |

---

## Identity Handling

| Feature | Status | Notes |
|---|---|---|
| GEDCOM XREF handling | PASS | |
| Persistent UID | PASS | |
| Re-import stability | PASS | |

---

# Verified Export Sources

| Source | Version | Status |
|---|---|---|
| MyHeritage | GEDCOM 5.5.1 | PASS |
| Ancestry.com Family Trees | GEDCOM 5.5.1 | PASS |
| Gramps | 6.0.8 / GEDCOM 5.5.1 | PASS |

---

# Future Work

- Generic event import writer
- Simple source references
- Additional genealogy software exports
- Disgen compatibility testing
