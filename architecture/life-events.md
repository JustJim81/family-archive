# Life Events

## Purpose

Family Archive uses life events as context around people
and families.

Events support the family archive timeline by combining
genealogy information with photos, documents and stories.

Family Archive is not intended to replace genealogy software.
Events provide context, not a complete genealogy research model.

---

## Timeline integration

The existing person timeline combines:

- genealogy information
- photos
- archive material

Life events extend this timeline with additional historical
context.

---

## Event model

An event may belong to:

- a person
- a family

Event fields:

- type
- date
- place
- description
- person reference
- family reference
- source reference

---

## Initial event types

GEDCOM mappings:

| GEDCOM | Event |
|---|---|
| BIRT | Birth |
| BAPM | Baptism |
| MARR | Marriage |
| DEAT | Death |
| BURI | Burial |
| RESI | Residence / Migration |

---

## Design principles

- Use one generic event model.
- Avoid separate tables for each event type.
- Keep genealogy structure separate from archive material.
- Allow future events added by family members.

---

## Future examples

A person timeline may contain:

- Birth
- Marriage
- Migration
- Photograph
- Letter
- Document
- Family story
