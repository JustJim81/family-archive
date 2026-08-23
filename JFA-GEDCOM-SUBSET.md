# JFA GEDCOM subset

Family Archive uses GEDCOM as an import bridge between a genealogy
program and the archive.

GEDCOM is not the primary data model of Family Archive. Imported
genealogy is converted into JFA-owned people, names, families, family
memberships, and parent-child relationships.

This document describes the GEDCOM data that the current importer uses,
what is retained only as source information, what is not yet persisted,
and how reimport works.

## Design principles

The importer follows these rules:

- A genealogy program remains the appropriate place for maintaining a
  complete research tree.
- Family Archive imports the subset needed for archive navigation and
  family context.
- Source data is not silently reinterpreted when its meaning is
  uncertain.
- Source-specific roles such as `HUSB` and `WIFE` do not become
  canonical JFA gender or parent roles.
- Reimport uses stable source identities, not heuristic matching by
  name, date, or place.
- Unknown or custom GEDCOM tags do not by themselves make a file
  invalid.

## GEDCOM versions and sources

The reader currently recognizes the following GEDCOM version families:

- 5.5
- 5.5.1
- 5.5.5
- 7.x
- unknown versions

The parser is deliberately tolerant and keeps the generic GEDCOM record
tree separate from source-specific compatibility handling.

Current dialect detection includes:

- Ancestry
- Gramps
- MacFamilyTree
- generic/unknown GEDCOM

Current end-to-end import testing includes a real MacFamilyTree 8.1.4
GEDCOM 5.5.1 export.

An Ancestry GEDCOM 5.5 export has also been exercised through the
read-only reader, normalizer, and import planner.

Recognition of a GEDCOM version does not mean that every construct in
that version is imported into the JFA native model.

## Person records

JFA currently uses `INDI` records as stable source persons.

### Stable identity

The GEDCOM xref, for example:

    @I1249472@

is combined with the JFA import-source UUID.

This means that `@I1@` in two different GEDCOM sources represents two
different source identities.

JFA does not automatically match people by:

- name
- birth date
- death date
- place
- apparent family similarity

This is intentional.

### Names

JFA imports all `NAME` records found on a person.

The normalizer can use both classic GEDCOM slash-name syntax and
structured name children such as:

- `GIVN`
- `SURN`
- `TYPE`

Each imported name receives its own stable JFA native name UUID.

Where GEDCOM does not provide a separate name xref, JFA uses a stable
source-person slot identity such as:

    name:0
    name:1

Known name classifications are normalized into JFA name types where
possible.

For example, a MacFamilyTree:

    TYPE married

is stored as a JFA imported name with type `married`.

Unrecognized source classifications do not become genealogical truth
automatically. The original source classification is retained
separately.

Curated JFA names remain separate from imported source names.

### Birth and death

JFA currently imports the following events from a person:

- `BIRT`
  - `DATE`
  - `PLAC`
- `DEAT`
  - `DATE`
  - `PLAC`

Dates are stored as source expressions rather than being forced into a
strict calendar date.

This preserves values whose precision or interpretation may be
uncertain.

### Living status

Absence of `DEAT` does not mean that a person is assumed to be living.

Living status therefore supports three states internally:

- true
- false
- unknown

An unknown imported value does not overwrite an already known curated
value.

### Sex

`SEX` is read and retained as source information by the normalizer.

It is not used to determine family roles or parent positions.

A surprising or inconsistent source value is therefore not
automatically "corrected" by JFA.

### Family references

JFA reads:

- `FAMC`
- `FAMS`

`FAMC` can also contain relationship metadata such as `PEDI`.

## Family records

JFA currently imports `FAM` records as native JFA families.

The GEDCOM family xref, for example:

    @F14@

is combined with the import-source UUID to form the stable external
family identity.

### Partners

The importer reads:

- `HUSB`
- `WIFE`

These values identify members of the GEDCOM family.

The source roles `husband` and `wife` are retained as source metadata,
but the canonical JFA model stores neutral partner membership.

Internally the provider exposes neutral structural positions:

- `parent_1`
- `parent_2`

These positions do not assert sex or gender.

### Children

The importer reads:

- `CHIL`

A child becomes a native family member with role `child`.

JFA also creates explicit native parent-child relationship rows between
the child and the known partners in that family.

## Parent-child relationship types

JFA has its own normalized relationship vocabulary:

- `unknown`
- `biological`
- `adoptive`
- `foster`
- `step`
- `other`

Source-specific relationship metadata is translated into this
vocabulary where the meaning is sufficiently clear.

Examples currently exercised by the importer include:

- `PEDI birth` -> `biological`
- Ancestry `_FREL Natural` -> `biological`
- Ancestry `_MREL Natural` -> `biological`
- Ancestry adopted metadata -> `adoptive`
- Ancestry step metadata -> `step`

The original source value is retained separately.

A manually curated JFA relationship type takes precedence over a later
imported relationship classification.

## Data parsed but not currently persisted as native genealogy

The generic reader and normalizer understand more information than the
current native writer stores.

Examples include:

- `ALIA`
- family `MARR` events
- source sex as a canonical JFA person field
- arbitrary custom tags
- events other than the currently supported birth and death subset

Such data may remain available in parsed/source representations for
traceability, but it is not currently promoted into JFA's canonical
native genealogy model.

The presence of an unknown custom tag does not by itself cause the
import to fail.

## Custom and vendor-specific tags

GEDCOM exporters commonly add tags beginning with `_`.

JFA's parser is designed to tolerate these tags.

Known vendor-specific relationship fields may be interpreted by the
compatibility/normalization layer when their semantics are understood.

Unknown fields are not guessed into JFA fields.

## Preview

The WordPress administration interface performs a dry-run before a
write import.

The preview reports, among other things:

- people in the file
- people to create
- people to update
- identity conflicts
- names
- families
- family memberships
- parent-child relationships
- warnings
- errors

A preview does not write genealogical objects.

The uploaded GEDCOM file is staged only temporarily and is not added to
the WordPress Media Library.

## Import sources

A logical GEDCOM source has its own permanent JFA import-source UUID.

Examples of separate logical sources could be:

- one MacFamilyTree tree
- one Ancestry tree
- another unrelated GEDCOM tree

Selecting an existing source in the administration interface means
"this file is a new export of the same logical genealogy source."

Selecting "New import source" means that the file represents a distinct
source namespace.

This distinction is important because GEDCOM xrefs are only stable
within their own source.

## Reimport

A full reimport uses the same import-source UUID and the GEDCOM xrefs to
find previously imported objects.

For an unchanged source:

- existing people are updated rather than duplicated
- existing imported names retain their native name UUIDs
- families retain their native family UUIDs
- family memberships retain their native member UUIDs
- parent-child relationships retain their native relationship UUIDs

JFA does not use fuzzy identity matching during this process.

### Records removed from the source

Before a full reimport, imported rows belonging to that exact logical
source are marked inactive.

Objects that still exist in the new file are activated again by their
upsert operations.

Objects that have disappeared from the new source therefore remain
available for history and traceability but are inactive for that source.

They are not automatically deleted.

This applies to source-linked:

- people
- imported names
- families
- family memberships
- parent-child relationships

### Multiple sources

A JFA person can have more than one external source link.

The current GEDCOM person writer deliberately refuses to perform an
automatic scalar merge when an existing person already has another
active source and no explicit merge policy exists.

This prevents one source from silently overwriting another.

## Transactions and failure handling

The writing phase runs inside a database transaction on supported
InnoDB tables.

The transaction includes the native genealogy writes and the successful
import-run record.

If an error occurs during the write pipeline, the genealogy changes are
rolled back.

A failed import may still receive a small failed-run record after the
rollback so the failure can be diagnosed without committing partial
genealogy.

## Current validated import pipeline

The implemented pipeline is:

    GEDCOM file
        |
        v
    generic reader
        |
        v
    normalizer / compatibility layer
        |
        v
    dry-run planner
        |
        v
    transactional importer
        |
        +--> JFA people
        +--> JFA names
        +--> JFA families
        +--> JFA family memberships
        +--> JFA parent-child relationships
        +--> stable source links
        +--> import-run history
        |
        v
    native genealogy provider
        |
        v
    person profiles and Family Archive family tree
