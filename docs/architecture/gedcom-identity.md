# GEDCOM Identity Handling

## Purpose

Family Archive separates temporary GEDCOM identifiers from
persistent person identity.

GEDCOM exports often contain internal XREF identifiers such as:

- `@I1@`
- `@I25@`
- `@I1042@`

These identifiers are considered temporary import references.
A changed XREF must not automatically create a new person in
Family Archive.

---

## Identity priority

Family Archive uses the following identity strategy:

1. GEDCOM persistent identifiers (`_UID`) when available.
2. Other persistent identifiers when explicitly supported.
3. GEDCOM XREF as a source-local fallback identifier.

---

## Persistent identity

Persistent identity is stored separately from the temporary
GEDCOM XREF value.

Example:

GEDCOM XREF:

`@I80@`

Persistent identity:

`681B93B38AB1A568E025E5A60AF7F10E`

If a later GEDCOM export contains:

`@I999@`

but keeps the same persistent identity, Family Archive
recognizes the person as the same individual.

---

## XREF handling

XREF values are treated as import references only.

A changed XREF must not:

- create duplicate persons
- create duplicate source links
- break existing exclusions

---

## Conflict handling

If an existing source identity has a different persistent
identity than the imported data, the import is rejected
instead of silently changing identity.

This protects against accidental person merging.

---

## Verified sources

Currently verified:

- MyHeritage GEDCOM 5.5.1
- `_UID` persistent identity
- XREF renumbering compatibility
