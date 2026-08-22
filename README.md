# Family Archive

Family Archive is a self-hosted WordPress plugin for building a private
digital family archive.

It brings genealogy, photographs, photo albums, archive material,
stories, and contributions from family members together in one
authenticated archive.

## Status

Family Archive is currently under development.

Current release candidate:

    0.4.0-rc1

Current development branch:

    0.5.0-dev

The first public release is being prepared and has not yet been declared
stable. The main branch may contain development changes newer than the
current release candidate.

## Features

- Private family archive behind WordPress authentication
- Family member role with dedicated archive permissions
- Person profiles linked to genealogy data
- Family tree and person navigation
- Photographs linked to people
- Photo albums
- Archive material and multi-page documents
- Stories connected to people
- Photo identification requests
- Review and moderation workflows
- Contributions from authenticated family members
- Protected private media delivery
- Configurable archive name and URL slugs
- Swedish translation included
- Provider-based genealogy integration

## Genealogy

Family Archive includes its own native genealogy storage and provider.

People, names, families, family memberships, and parent-child
relationships can be imported from GEDCOM and used by the Family Archive
person profiles and family tree without an external genealogy plugin.

GEDCOM is treated as an import bridge rather than as Family Archive's
primary data model. A dry-run preview is available before import, and
reimport uses stable source identities instead of heuristic person
matching.

The current importer has been tested end-to-end with a real
MacFamilyTree GEDCOM 5.5.1 export.

See [JFA GEDCOM subset](docs/JFA-GEDCOM-SUBSET.md) for the current import
contract, supported data, limitations, and reimport behaviour.


## Private media

Family Archive stores its private media below:

    wp-content/uploads/jfa-private/

Files are delivered through permission-checked Family Archive routes
instead of normal public WordPress attachment URLs.

The plugin also checks whether the underlying private directory can be
accessed directly from the web. Administrators are warned if protection
cannot be verified or if direct access is detected.

Server-level protection is still required. Do not store sensitive family
material while Family Archive reports that private storage is exposed or
cannot be verified.

## Contributions

Authenticated users with the Family Archive contribution capability can
submit material for review.

A single contribution currently supports:

- Up to 10 files
- Up to 100 MB per individual file
- Up to 150 MB in total

Supported contribution formats include common photographs, PDF and
office documents, and selected video formats.

## Languages

Source strings are written in English.

The plugin currently includes a Swedish (`sv_SE`) translation.

Translation files are stored in:

    languages/

## Requirements

Family Archive requires WordPress 6.2 or later and PHP 8.0 or later.

No external genealogy plugin is required for Family Archive's native
genealogy storage, GEDCOM import, person navigation, or family tree.

PHP ZIP support is required for downloading complete archive items as
ZIP files.

## Development

The public project is maintained by Jimmi:

    https://codeberg.org/Jimmi

Project repository: https://codeberg.org/Jimmi/family-archive

## License

Family Archive is free software licensed under the GNU General Public
License version 2 or, at your option, any later version.

SPDX-License-Identifier: GPL-2.0-or-later
