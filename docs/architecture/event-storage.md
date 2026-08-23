# Event Storage Architecture

## Purpose

Family Archive uses life events as structured historical
context around people and families.

Events provide the foundation for:

- person timelines
- automatic life overviews
- GEDCOM import
- future archive features

Family Archive is not intended to replace genealogy software.
Events provide context for the family archive, not a complete
genealogy research database.

---

## Relationship to Timeline

The existing person timeline combines:

- genealogy information
- photographs
- archive material
- stories

Life events extend the timeline with structured genealogy data.

Example:
1887
Birth
Växjö

1912
Marriage
Växjö domkyrka

1935
Photograph
Family farm

1945
Death
Alvesta

---

## Event Ownership

Events belong to the genealogy data model.

They are separate from archive content.

Examples:

Genealogy event:
Marriage
Date: 1912-06-22
Place: Växjö

Archive material:
Wedding photograph
Letter
Family story



Archive objects remain managed by native JFA features.


---


## Storage Model


Events are stored as structured genealogy data.


Initial model:



Event

id
event_type
person reference
family reference
date
place
description
source reference
created timestamp
updated timestamp


An event belongs to either:


- a person
- a family


or both where appropriate.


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


## Design Principles


- One generic event model.
- Avoid separate tables for each event type.
- Keep genealogy data separate from archive material.
- Preserve imported facts without creating duplicate identities.
- Allow future manual family events.


---


## Future Extensions


Possible future uses:


- richer timelines
- source references
- AI-assisted summaries
- family history generation
- manually added life events
