# Event Data Model

## Purpose

Family Archive stores life events as structured genealogy data.

Events provide the foundation for:

- person timelines
- automatic life overviews
- GEDCOM import
- future archive features

Events are not intended to replace dedicated genealogy software.
They provide historical context for the family archive.

---

## Relationship to Existing Models

Family Archive separates:

- genealogy structure
- archive material
- manually written stories

Genealogy events are stored separately from:

- photos
- documents
- stories

Archive content remains managed by native JFA features.

---

## Event Ownership

An event may belong to:

- a person
- a family

Examples:

Person event:

Person:
Karl August Jonsson

Type:
Birth

Date:
1887-03-14

Place:
Växjö


Family event:

Family:
Karl August Jonsson + Anna Andersson

Type:
Marriage

Date:
1912-06-22

Place:
Växjö domkyrka

---

## Proposed Database Model

Table:

wp_jfa_events

Fields:

- id
- event_type
- person_post_id
- family_id
- event_date
- event_place
- description
- source_provider
- source_tree_id
- source_event_id
- source_key
- source_active
- source_raw
- created_at
- updated_at

---

## Identity Handling

Events follow the same principles as other imported genealogy data.

Imported identity is tracked through:

- source provider
- source tree
- source event identifier
- source key

GEDCOM identifiers are import references only.

They are not permanent JFA identities.

---

## Imported vs Curated Data

Imported:

Marriage
1912-06-22
Växjö
Source: GEDCOM import

Curated:

Family note:
They married in the old church before moving to Alvesta.

Import updates must not overwrite manually maintained information.

---

## Initial Event Types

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

## Timeline Integration

The existing JFA person timeline should use events as one source of timeline items.

Future timeline:

1887
Birth

1912
Marriage

1935
Photograph

1942
Letter

1945
Death

The timeline combines:

- genealogy events
- photographs
- documents
- stories

---

## Design Principles

- Use one generic event model.
- Support both person and family events.
- Preserve imported source information.
- Avoid replacing genealogy software functionality.
- Keep archive material separate from genealogy facts.
- Allow future manual events.

---

## Future Extensions

Possible future uses:

- event administration
- richer timelines
- source references
- AI-assisted life summaries
- family history generation
