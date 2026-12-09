# Fake Legal

A Joomla Sample Data plugin that creates fictional legal and informational documents for demonstration sites.

The plugin deliberately uses obviously fake organisation details and clearly labels all generated documents as fictional sample content. It is not a legal document generator.

## Features

- Select the legal documents to generate in the plugin configuration.
- Create one Joomla article for each selected document.
- Place generated articles in a dedicated **Legal Documents** category.
- Create a **Legal** menu containing one Single Article menu item for each generated article.
- Create and publish a Menu module for the Legal menu in the `footer` position.
- Identify plugin-created records using Joomla's `note` fields so they can be safely managed during regeneration.

## Installation

Install the extension ZIP through **System → Install → Extensions**. Enable **Sample Data - Fake Legal** in the Sample Data plugin group, select the documents in its options, then use the Sample Data module to apply the sample data.

All generated content is fictional and intended exclusively for demonstration and testing. It must not be used as real legal documentation.

## Making a release

Releases are built and published automatically by GitHub Actions when a version tag is pushed. The workflow creates the installable `plg_sampledata_fakelegal.zip` from the contents of `plg_sampledata_fakelegal/` and attaches it to a GitHub Release. Joomla's update manifest points to the ZIP attached to the latest release.

To publish a release:

1. Update the version number in `plg_sampledata_fakelegal/fakelegal.xml`, `update.xml` and `plg_sampledata_fakelegal/changelog.xml`. Make sure all three version numbers match.
2. Add a new `<changelog>` entry at the top of `changelog.xml`, including the release date, a short description and the changes in that release. Keep previous entries so the file remains a history of releases.
3. Commit and push those changes to `main`.
4. Create and push a tag matching the version, prefixed with `v`.
5. Check the **Actions** tab on GitHub to confirm that the release workflow completed.

Do not create the GitHub Release or upload the ZIP manually; pushing the version tag triggers the release workflow.
