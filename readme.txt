=== Family Archive ===
Tags: genealogy, family history, archive, photos, private
Stable tag: 0.6.0-rc1
Requires at least: 6.2
Requires PHP: 8.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A private family archive for genealogy, photographs, documents, stories,
albums, and contributions.

== Description ==

Family Archive turns WordPress into a private digital family archive.

It combines person profiles and genealogy with photographs, photo
albums, archive material, stories, identification requests, and
contributions from authenticated family members.

Family Archive includes dedicated permissions for family members and
administrators and uses protected routes for private media.

Family Archive includes its own native genealogy storage, GEDCOM import,
person navigation, and family tree. No external genealogy plugin is
required for these features.


The plugin includes English source strings and a bundled Swedish
translation.

= Privacy and private media =

Private Family Archive media is stored below the WordPress uploads
directory in `jfa-private`.

Files are served through permission-checked Family Archive routes.

Family Archive also checks whether the underlying private directory can
be accessed directly from the web and warns administrators if protection
is missing or cannot be verified.

Server-level protection of the private directory is required.

= Contributions =

Authenticated users with permission to contribute can submit material
for administrative review.

A contribution currently supports up to 10 files, with a maximum of
100 MB per file and 150 MB in total.

== Installation ==

1. Install and activate Family Archive.
2. Open the Family Archive settings in WordPress administration.
3. Configure the archive name and URL slugs as required.
4. Verify that private storage is protected before uploading sensitive material.
5. Add family users and assign the Family Archive Member role where appropriate.
6. Open People & Genealogy to preview and import a GEDCOM file if genealogy data is needed.
7. Begin adding photographs, documents, stories, and other archive material.

== Frequently Asked Questions ==

= Is Family Archive a replacement for a full genealogy application? =

No. Family Archive is primarily a private digital family archive.
Genealogy provides structure and navigation for the people represented
in the archive.

= Does Family Archive make uploaded family material public? =

Private media is served through permission-checked routes. Family
Archive also checks for direct web access to its private storage
directory and warns administrators if protection cannot be verified.

= Which genealogy system is supported? =

Family Archive includes its own native genealogy storage and imports
genealogy through GEDCOM.

GEDCOM is used as an import bridge rather than as Family Archive's
primary data model. The importer has been tested with real GEDCOM exports from multiple
genealogy applications and services, including MacFamilyTree,
MyHeritage, Ancestry, and Gramps.


= Is Family Archive translated? =

Yes. Source strings are English and a Swedish translation is bundled.

== Changelog ==

= 0.6.0-rc1 =

* Added first-install onboarding and archive profile configuration.
* Added Neutral, Classic, and Modern design presets.
* Added improved photo and document management and ingest workflows.
* Added searchable person selection across administration workflows.
* Distinguished people pictured in photographs from people who are contextually related.
* Added optional source, provenance, creator, institution, rights, and digitization metadata.
* Improved PDF and multi-part document handling, including direct PDF downloads and complete ZIP downloads.
* Added support for private storage outside the public web root.
* Improved contribution review and canonical publication workflows.
* Improved archive, person, genealogy, and installer reliability.
* Completed and polished the Swedish translation catalogue and translation metadata.

= 0.5.0 =

* Added native genealogy event storage and GEDCOM import of birth, death, and marriage events.
* Added persistent GEDCOM identity handling to preserve people across XREF changes where stable source identities are available.
* Added protection against conflicting persistent identities during reimport.
* Added persistent exclusions so deliberately removed imported people are not recreated automatically on later imports from the same source.
* Added controlled removal of people from the archive, including cleanup of genealogy relationships and native events.
* Expanded GEDCOM compatibility testing with real exports from MacFamilyTree, MyHeritage, Ancestry, and Gramps.
* Added direct administrator-generated passwords for family accounts instead of temporary password-link workflows.
* Improved private-storage portability, diagnostics, and protection checks.
* Updated Swedish translation for the 0.5 interface and administration flows.
* Continued removal of legacy external genealogy dependencies in favor of Family Archive native genealogy storage.

= 0.4.0-rc1 =

* Development version preparing the first public release.
