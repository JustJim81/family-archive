# Family Archive Project Overview

## Vision

Family Archive is a self-hosted platform for preserving family history.

The goal is to keep photographs, documents, stories and memories connected to the people behind them.

Family Archive is designed for families who want their own private archive where relatives can explore shared history through people, relationships and historical material.

## Design philosophy

Family Archive is not intended to replace dedicated genealogy platforms.

Genealogy provides context and navigation, while the archive itself focuses on the material that tells the story of a family:

- photographs
- documents
- stories
- memories
- historical records

The family tree helps users discover archive material connected to people.

## Core concepts

Family Archive combines:

- archive content management
- person profiles
- genealogy context
- protected private media
- contributions from family members

## Architecture

Family Archive includes its own native genealogy foundation:

- people
- families
- relationships
- life events
- genealogy provider architecture

GEDCOM is used as an import bridge rather than as the primary data model.

The native data layer allows Family Archive to remain independent from external genealogy plugins.

## GEDCOM support

Family Archive includes an independent GEDCOM import pipeline.

Current foundation includes:

- GEDCOM 5.5.1 support
- source-aware imports
- persistent identity handling
- duplicate identity protection
- regression testing

Tested sources include:

- Gramps
- MyHeritage
- Ancestry-compatible GEDCOM files

## Security and privacy

Family Archive is designed for private family archives.

Important principles:

- archive content should not be publicly exposed
- private media is stored separately from normal WordPress media
- access is controlled through authenticated archive routes

Server-level security configuration remains an important part of deployment.

## Current status

Current stable release:

**Family Archive 0.5.0**

Version 0.5.0 represents the transition from a genealogy-plugin prototype into an independent family archive platform.

## Roadmap

Future development areas include:

- improved frontend design
- better mobile experience
- additional archive workflows
- improved document handling
- more import compatibility
- OCR and document assistance
- photo analysis assistance

## Demo

A public demonstration installation:

https://demo.jonssonmfl.com

## Repository

Source code:

https://codeberg.org/Jimmi/family-archive

Mirror:

https://github.com/JustJim81/family-archive

