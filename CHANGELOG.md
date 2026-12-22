# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.3.1](https://github.com/jandaroscher/cividash/compare/v1.3.0...v1.3.1) (2026-12-22)


### Bug Fixes

* **deps:** update league/commonmark and phpseclib/phpseclib for security advisories ([#198](https://github.com/jandaroscher/cividash/issues/198)) ([19f900a](https://github.com/jandaroscher/cividash/commit/19f900a1615d6934d1e15ceee97a1fd465015dea))
* take the initial language from the URL instead of the last visit ([#192](https://github.com/jandaroscher/cividash/issues/192)) ([4a274be](https://github.com/jandaroscher/cividash/commit/4a274beddae40b52d2db95c654d2f854949d4bc6))
* **transfer:** pack a file the library copied only once ([#195](https://github.com/jandaroscher/cividash/issues/195)) ([7ecc7dd](https://github.com/jandaroscher/cividash/commit/7ecc7dd20682cedf385556cfd14945a1244465d8)), refs [#194](https://github.com/jandaroscher/cividash/issues/194)
* **transfer:** treat a failed checksum read as a different file ([#196](https://github.com/jandaroscher/cividash/issues/196)) ([f8f3926](https://github.com/jandaroscher/cividash/commit/f8f3926ded7a1c14092241eeee0d4470ccec375b))

## [1.3.0](https://github.com/jandaroscher/cividash/compare/v1.2.1...v1.3.0) (2026-12-17)


### Features

* **admin:** filter users by two-factor set-up and reset it from the edit page ([#159](https://github.com/jandaroscher/cividash/issues/159)) ([2642037](https://github.com/jandaroscher/cividash/commit/2642037ae3e8855a7232af02b8cbcbb2009297ed))
* **admin:** offer lead and small text in the rich text editor ([#123](https://github.com/jandaroscher/cividash/issues/123)) ([fd9a22a](https://github.com/jandaroscher/cividash/commit/fd9a22ac379cc8d0d96037f1cd5404f1ec89de3a))
* **admin:** upgrade the admin panel to Filament 5 ([#116](https://github.com/jandaroscher/cividash/issues/116)) ([9d38803](https://github.com/jandaroscher/cividash/commit/9d388032ce834315450c784e5fbeea829242c7e9))
* **api:** expose everything the page shell carries through the public API ([#153](https://github.com/jandaroscher/cividash/issues/153)) ([f91eac0](https://github.com/jandaroscher/cividash/commit/f91eac0808ea0f27813b3de52ab4fd8a7678e5a4))
* **auth:** lock password login after repeated failures ([#179](https://github.com/jandaroscher/cividash/issues/179)) ([2c84732](https://github.com/jandaroscher/cividash/commit/2c847323896dbd76a55b8c9e97d28ea3ab9df1c1))
* **auth:** two-factor authentication for admin password logins ([#125](https://github.com/jandaroscher/cividash/issues/125)) ([fe64f65](https://github.com/jandaroscher/cividash/commit/fe64f650846640b7b4eb802d1fd551da0484a8c2))
* **embed:** redirect embed links of a replaced legacy dashboard ([#148](https://github.com/jandaroscher/cividash/issues/148)) ([b8361a4](https://github.com/jandaroscher/cividash/commit/b8361a448f93289bff5905f54833a0917356e053))
* **export:** add Excel and XML export formats ([#111](https://github.com/jandaroscher/cividash/issues/111)) ([e2930a7](https://github.com/jandaroscher/cividash/commit/e2930a7f40403a649edda287d1da55d514706cd2))
* **frontend:** render public pages on the server when a renderer is configured ([#185](https://github.com/jandaroscher/cividash/issues/185)) ([7e786c7](https://github.com/jandaroscher/cividash/commit/7e786c78131f7982c60e605eea02da398ae51cd9))
* **media:** add central media library ([#126](https://github.com/jandaroscher/cividash/issues/126)) ([59f3edc](https://github.com/jandaroscher/cividash/commit/59f3edc817c6d417575f1173f13e12aa929ad2b6))
* **media:** keep alt text per language and polish the media library ([#132](https://github.com/jandaroscher/cividash/issues/132)) ([4f441b4](https://github.com/jandaroscher/cividash/commit/4f441b4e2955285d638b2501dccedd2a04d5ed44))
* **media:** manage folders in the media library and fix list, search and file names ([#158](https://github.com/jandaroscher/cividash/issues/158)) ([a5ede0d](https://github.com/jandaroscher/cividash/commit/a5ede0d84415367e0e0f6b26b1be78e9cd83fbb0))
* **media:** organise the media library in folders ([#136](https://github.com/jandaroscher/cividash/issues/136)) ([019ae58](https://github.com/jandaroscher/cividash/commit/019ae5824c86d80c6d0fb09e1138d9521dc15dad))
* **media:** translate all image texts and upload with one button or by drop ([#168](https://github.com/jandaroscher/cividash/issues/168)) ([9330f78](https://github.com/jandaroscher/cividash/commit/9330f787de3c1ac1d55d09913e5f4004d2d9b06f))
* **pages:** show an optional cover image in the downloads block ([#184](https://github.com/jandaroscher/cividash/issues/184)) ([89f662d](https://github.com/jandaroscher/cividash/commit/89f662decf8cf262da21b4a18e68187dd4707c6b))
* require PHP 8.4 (image, standalone installs, CI) ([#106](https://github.com/jandaroscher/cividash/issues/106)) ([59c7fd3](https://github.com/jandaroscher/cividash/commit/59c7fd35c477b86b1d90c727d69373fbca5ce75e))
* **seo:** add sitemap, dataset structured data and figure-based meta descriptions ([#151](https://github.com/jandaroscher/cividash/issues/151)) ([fc53bb7](https://github.com/jandaroscher/cividash/commit/fc53bb7459a5922d5d8ed69e2b92c1cef712d210))
* **seo:** let each dashboard allow search engines and answer unknown URLs with 404 ([#149](https://github.com/jandaroscher/cividash/issues/149)) ([915fa0c](https://github.com/jandaroscher/cividash/commit/915fa0cc27bd60c8261b34d3c361e58e625fe9f3))
* **sharing:** apply the final design to the tile preview image ([#119](https://github.com/jandaroscher/cividash/issues/119)) ([3e8d018](https://github.com/jandaroscher/cividash/commit/3e8d018e1bc29c23c3c5888139727c1bb7aa51eb))
* **sharing:** share single tiles with a generated preview image ([#110](https://github.com/jandaroscher/cividash/issues/110)) ([c381732](https://github.com/jandaroscher/cividash/commit/c381732dd5bc9ffc5130dea055d3eed37fa4e815))
* **sharing:** show the logo in tile previews and give the values more room ([#164](https://github.com/jandaroscher/cividash/issues/164)) ([30e4c2a](https://github.com/jandaroscher/cividash/commit/30e4c2a8c61ce6331ed9dcbd5ef2f78d6605933e))
* **site:** show an unavailable page while a dashboard is switched off ([#140](https://github.com/jandaroscher/cividash/issues/140)) ([e4b8489](https://github.com/jandaroscher/cividash/commit/e4b84892005b3ea5e5442a92d48b8053497ec400))
* **tile-page:** apply the approved tile page layout ([#174](https://github.com/jandaroscher/cividash/issues/174)) ([1f14687](https://github.com/jandaroscher/cividash/commit/1f146874f2d4ad138ced02a91f97d7dde7950cf5))
* **tile-page:** show the tile and keep the page to the content width ([#169](https://github.com/jandaroscher/cividash/issues/169)) ([ee7c172](https://github.com/jandaroscher/cividash/commit/ee7c172f7b0c641aa6b8c7ea356d40b2062436c6))
* **tracking:** optional cookieless Matomo visitor statistics per dashboard ([#121](https://github.com/jandaroscher/cividash/issues/121)) ([8e86988](https://github.com/jandaroscher/cividash/commit/8e86988ade725ee0f0802290e75ae2e84968030c))
* **transfer:** move a complete dashboard between installations as a package ([#177](https://github.com/jandaroscher/cividash/issues/177)) ([46b6980](https://github.com/jandaroscher/cividash/commit/46b6980d91a4413d7804c91fe7c4b143f60b0338))


### Bug Fixes

* accessibility and loading performance of public pages ([#115](https://github.com/jandaroscher/cividash/issues/115)) ([d916c18](https://github.com/jandaroscher/cividash/commit/d916c188cd7fffca9f512a2ec866aaeb260ac1d9))
* **admin:** keep label and URL of page menu items ([#144](https://github.com/jandaroscher/cividash/issues/144)) ([a1ecedf](https://github.com/jandaroscher/cividash/commit/a1ecedf6277b9495a5a1c3ec2bc6adf59a050ed0))
* **admin:** name the slug field in its uniqueness error ([#173](https://github.com/jandaroscher/cividash/issues/173)) ([74d3530](https://github.com/jandaroscher/cividash/commit/74d353093debeb4adc855c453646565957c5d7f0))
* **admin:** repair admin flows broken by the Filament 5 upgrade ([#124](https://github.com/jandaroscher/cividash/issues/124)) ([645cace](https://github.com/jandaroscher/cividash/commit/645cacecd577fbf983dca6332c559245cfffaa49))
* **admin:** show switched-on toggles in the brand red ([#152](https://github.com/jandaroscher/cividash/issues/152)) ([ab70c94](https://github.com/jandaroscher/cividash/commit/ab70c94dbb277a7e78261cb159d6ded5a164cbe2))
* **admin:** translate import history labels ([#146](https://github.com/jandaroscher/cividash/issues/146)) ([5e00f71](https://github.com/jandaroscher/cividash/commit/5e00f7139f183feb3403d0b0f257e9dea6a5bb59))
* **api:** raise public API rate limit and show an error when tiles fail to load ([#135](https://github.com/jandaroscher/cividash/issues/135)) ([313a4bd](https://github.com/jandaroscher/cividash/commit/313a4bd0edf4c65e6001e41884d5c2b82104834b))
* **auth:** send PKCE with the Keycloak admin login ([#128](https://github.com/jandaroscher/cividash/issues/128)) ([8aea177](https://github.com/jandaroscher/cividash/commit/8aea1770b2e4922df25694777984200e2b94c024))
* break long words in titles and explain where the page title appears ([#122](https://github.com/jandaroscher/cividash/issues/122)) ([39cdc6b](https://github.com/jandaroscher/cividash/commit/39cdc6bf27a7bfe44befb7e09f3afd492255a0ca))
* **deps:** update awcodes/filament-curator to 5.6.9 ([#176](https://github.com/jandaroscher/cividash/issues/176)) ([44c9d82](https://github.com/jandaroscher/cividash/commit/44c9d8253c69036922ba68ed5857bbaba50ed16d))
* **deps:** update Filament to 5.12.4 for new security advisories ([#141](https://github.com/jandaroscher/cividash/issues/141)) ([4b14859](https://github.com/jandaroscher/cividash/commit/4b14859fba92fe25d26bdd91d2b0e4f9ccca19fc))
* **deps:** update league/csv to 9.29.1 ([#114](https://github.com/jandaroscher/cividash/issues/114)) ([2542ea4](https://github.com/jandaroscher/cividash/commit/2542ea486ef5f5cf9af6b75fe47e5b21276b059b))
* **deps:** update symfony packages for new security advisories ([#120](https://github.com/jandaroscher/cividash/issues/120)) ([38c8111](https://github.com/jandaroscher/cividash/commit/38c8111de59edf37ae3f1fba2040f1ef4f498396))
* **deps:** update Symfony, Guzzle and nette/php-generator for new security advisories ([#190](https://github.com/jandaroscher/cividash/issues/190)) ([1d57c09](https://github.com/jandaroscher/cividash/commit/1d57c09cd4fed792fe25b580ddfc2f1467e3927d))
* **deps:** update web-auth/webauthn-lib to 5.3.17 ([#112](https://github.com/jandaroscher/cividash/issues/112)) ([eb99303](https://github.com/jandaroscher/cividash/commit/eb993033fbfca7baf398a775bd66968f9120ca2f))
* **deps:** update WebAuthn libraries for new security advisories ([#150](https://github.com/jandaroscher/cividash/issues/150)) ([1b09aed](https://github.com/jandaroscher/cividash/commit/1b09aed06d6cb6fa2758febcadb576f7e52009a6))
* **frontend:** align the export dialog and keyboard focus with the dashboard ([#161](https://github.com/jandaroscher/cividash/issues/161)) ([f99f7b2](https://github.com/jandaroscher/cividash/commit/f99f7b29aff3d38d0b963a3cf3e5b09f1a8cfc8a))
* **frontend:** align tooltips with their trigger and keep tile height stable ([#156](https://github.com/jandaroscher/cividash/issues/156)) ([f070aff](https://github.com/jandaroscher/cividash/commit/f070aff200990846e59af36a11659d497fd09c4e))
* **frontend:** tidy the tile overlay header on phones and in the embed view ([#160](https://github.com/jandaroscher/cividash/issues/160)) ([e92ac6e](https://github.com/jandaroscher/cividash/commit/e92ac6eeb83c903e10f34f0aeea042dfe17dea86))
* **header:** open external navigation links instead of appending them ([#163](https://github.com/jandaroscher/cividash/issues/163)) ([e18f594](https://github.com/jandaroscher/cividash/commit/e18f594b9f734896cc6cc7f47063bf31decde6cd))
* **media:** list media folders on MySQL ([#155](https://github.com/jandaroscher/cividash/issues/155)) ([76bbbf0](https://github.com/jandaroscher/cividash/commit/76bbbf09f93c7cbdfb9750d71c292d8c7be5f146))
* **media:** sort by the name each file shows ([#172](https://github.com/jandaroscher/cividash/issues/172)) ([58d6b89](https://github.com/jandaroscher/cividash/commit/58d6b89d65818ac0e338e4b272225378c9d5f275))
* **media:** sort selects, folder path and tidy columns in the list view; dates follow the admin language ([#187](https://github.com/jandaroscher/cividash/issues/187)) ([af77f61](https://github.com/jandaroscher/cividash/commit/af77f61e54a17a9c71429679aac1b43b473acc57))
* **media:** store uploads in buckets that reject public ACLs ([#162](https://github.com/jandaroscher/cividash/issues/162)) ([ae7afea](https://github.com/jandaroscher/cividash/commit/ae7afea0e15e460802b9b295ad3c6bdcd631bc2f))
* **nginx:** support hashed Livewire routes ([#147](https://github.com/jandaroscher/cividash/issues/147)) ([c79a9a0](https://github.com/jandaroscher/cividash/commit/c79a9a0d8b3302365bd2770e9180cfa9b613acf8))
* **pages:** allow intro text sections without heading or text ([#182](https://github.com/jandaroscher/cividash/issues/182)) ([5e4aed7](https://github.com/jandaroscher/cividash/commit/5e4aed7d1431ca876a33f295b4d5bc9b638680db))
* **seeding:** import overlay images, credits, footnotes and units like the legacy dashboard shows them ([#181](https://github.com/jandaroscher/cividash/issues/181)) ([a878f7f](https://github.com/jandaroscher/cividash/commit/a878f7f628664ea3b7758bb028518e0cce740d22))
* **seeding:** trim legacy metric keys so their values are found ([#178](https://github.com/jandaroscher/cividash/issues/178)) ([6972508](https://github.com/jandaroscher/cividash/commit/69725082dc10bf6ddb3c6e10a99b3288263206a1))
* **seo:** keep mirror hosts unindexed and serve tiles whose slug has a slash ([#186](https://github.com/jandaroscher/cividash/issues/186)) ([2c2fd61](https://github.com/jandaroscher/cividash/commit/2c2fd618b84c3d380d7726f2aeeefed21cae147b))
* **seo:** link dataset downloads by slug so an id cannot resolve to another tile ([#154](https://github.com/jandaroscher/cividash/issues/154)) ([b72695f](https://github.com/jandaroscher/cividash/commit/b72695fa7b5ebc3abf25fb0f38692420bc9a2321))
* **sharing:** draw SVG logos in tile preview images ([#175](https://github.com/jandaroscher/cividash/issues/175)) ([5775580](https://github.com/jandaroscher/cividash/commit/577558081d3606d4ab1e26aa60709941e91be8f2))
* **sharing:** version shared tile links by their preview image ([#183](https://github.com/jandaroscher/cividash/issues/183)) ([2816160](https://github.com/jandaroscher/cividash/commit/281616040ddbc4c0efdade1b1bf65c865df46a5a))
* **tile-page:** left-align the period slider and trend in the data column ([#170](https://github.com/jandaroscher/cividash/issues/170)) ([377f3d9](https://github.com/jandaroscher/cividash/commit/377f3d960910ff5a5f06cbbe9520ad24d4593e9f))
* **tile-page:** restore the centered period slider and trend ([#171](https://github.com/jandaroscher/cividash/issues/171)) ([ae04a83](https://github.com/jandaroscher/cividash/commit/ae04a835aff26b8a54ef48c66ad05c502fe7e490))
* **tiles:** keep tile slugs free of slashes and unique per tenant and language ([#167](https://github.com/jandaroscher/cividash/issues/167)) ([b319f5f](https://github.com/jandaroscher/cividash/commit/b319f5f3068d19515a1b0c17c0a0b2401f18fa6f))
* **tiles:** play Lottie animations again ([#157](https://github.com/jandaroscher/cividash/issues/157)) ([ec81cd6](https://github.com/jandaroscher/cividash/commit/ec81cd64f3488bf109821839c4bf9b0212894e05))


### Performance Improvements

* serve content images in fitting sizes ([#117](https://github.com/jandaroscher/cividash/issues/117)) ([912471c](https://github.com/jandaroscher/cividash/commit/912471cc1462d62f521adbc57908ef9069681966))


### Documentation

* **deployment:** add hardware requirements for standalone installs ([#107](https://github.com/jandaroscher/cividash/issues/107)) ([2a82e4f](https://github.com/jandaroscher/cividash/commit/2a82e4faf1a9777854d1e17474d330fc1eb20fe5))
* describe the login lock in the admin, developer and user guides ([#180](https://github.com/jandaroscher/cividash/issues/180)) ([0ed5c58](https://github.com/jandaroscher/cividash/commit/0ed5c583dd45bbc422a0242aeb7274d3710b8ec6))
* **user-guide:** retake admin screenshots for the Filament 5 admin ([#145](https://github.com/jandaroscher/cividash/issues/145)) ([55ef8cc](https://github.com/jandaroscher/cividash/commit/55ef8ccc13d6ffdf4bb215f6969bd02d4d20761e))

## [1.2.1](https://github.com/jandaroscher/cividash/compare/v1.2.0...v1.2.1) (2026-11-23)


### Bug Fixes

* **docker:** update PHP runtime to 8.2.36 ([#103](https://github.com/jandaroscher/cividash/issues/103)) ([e741bbc](https://github.com/jandaroscher/cividash/commit/e741bbc670cd4c93ec4c370758f5ea9fafad8563))


### Documentation

* **readme:** link the user guide in German and English consistently ([#99](https://github.com/jandaroscher/cividash/issues/99)) ([7c9cc4a](https://github.com/jandaroscher/cividash/commit/7c9cc4aa27c06911887ddd17cdad5d82eee61cba))

## [1.2.0](https://github.com/jandaroscher/cividash/compare/v1.1.3...v1.2.0) (2026-11-17)


### Features

* **admin:** show a fixed developed-in line below the overview ([#98](https://github.com/jandaroscher/cividash/issues/98)) ([f7f72c6](https://github.com/jandaroscher/cividash/commit/f7f72c6d62e891a17e2e67ae3f4da5e63ad5e46e))
* **admin:** show overview stats as figures and drop the contact card ([#96](https://github.com/jandaroscher/cividash/issues/96)) ([1bd09ac](https://github.com/jandaroscher/cividash/commit/1bd09acbcf62c4dc103f103b51f6647e4f8510db))
* **opencode:** sync metadata, name the city as contact ([#92](https://github.com/jandaroscher/cividash/issues/92)) ([4cc3897](https://github.com/jandaroscher/cividash/commit/4cc38976c7741c9981f3bba62bd1a5c676fe7b19))


### Bug Fixes

* **deps:** bump phpseclib to 4.0.3 for PKSA-h7cz-q7zq-mdkt ([#95](https://github.com/jandaroscher/cividash/issues/95)) ([e7c7357](https://github.com/jandaroscher/cividash/commit/e7c735751462b90e68f5f9fd1d91c9bc7e817080))
* **integration:** include /v1 in the NGSI-LD base URL for CORE ([#94](https://github.com/jandaroscher/cividash/issues/94)) ([80125d7](https://github.com/jandaroscher/cividash/commit/80125d732085c4173dae04527cc59eb3495e46a0))


### Documentation

* **civitas:** align the CORE test broker and the E2E domain specs ([#86](https://github.com/jandaroscher/cividash/issues/86)) ([3bb9feb](https://github.com/jandaroscher/cividash/commit/3bb9febbaf43c529d5cea19b6f2d45c5b5b6f265))
* **e2e:** drop the stale DDEV requirement from spec headers ([#91](https://github.com/jandaroscher/cividash/issues/91)) ([fe159e6](https://github.com/jandaroscher/cividash/commit/fe159e600ef53528390a14842c20fa92060804ca))
* **media:** name 1.1.2 as the last release with prefixed S3 keys ([#83](https://github.com/jandaroscher/cividash/issues/83)) ([f86a09c](https://github.com/jandaroscher/cividash/commit/f86a09cd6225ea379b495f04b4b92ba6d500a9ef))
* **readme:** point administrations to the admin panel and user guide ([#93](https://github.com/jandaroscher/cividash/issues/93)) ([b8d5d15](https://github.com/jandaroscher/cividash/commit/b8d5d15881edd94d9f854acf4eaca27a3818e8ba))
* **user-guide:** retake the admin overview screenshots with demo data ([#97](https://github.com/jandaroscher/cividash/issues/97)) ([66b7a4b](https://github.com/jandaroscher/cividash/commit/66b7a4b3dea3e6543d825dcf09e247d348ba1914))

## [1.1.3](https://github.com/jandaroscher/cividash/compare/v1.1.2...v1.1.3) (2026-11-10)


### Bug Fixes

* **export:** make the JSON export re-importable as an upload bundle ([#80](https://github.com/jandaroscher/cividash/issues/80)) ([f493707](https://github.com/jandaroscher/cividash/commit/f493707adf971696459d70ed83d036862778e2c9))
* **media:** serve S3 media through the app so the bucket can stay private ([#82](https://github.com/jandaroscher/cividash/issues/82)) ([3dfe8f6](https://github.com/jandaroscher/cividash/commit/3dfe8f6e8e67e142c7786632d1e65881a52f9caa))

## [1.1.2](https://github.com/jandaroscher/cividash/compare/v1.1.1...v1.1.2) (2026-11-09)


### Features

* **blocks:** add title, alt text and copyright to every content image ([#46](https://github.com/jandaroscher/cividash/issues/46)) ([dc70b71](https://github.com/jandaroscher/cividash/commit/dc70b710094ec63e5ebe269f4bc278a8fc842990))


### Bug Fixes

* **admin:** accessible table toggles and https asset URLs behind proxies ([#75](https://github.com/jandaroscher/cividash/issues/75)) ([c96380d](https://github.com/jandaroscher/cividash/commit/c96380d174811ed63c24093460ed4cb189dc0eca))
* **seeders:** cite TDDDG, DDG and MStV in sample legal pages ([#40](https://github.com/jandaroscher/cividash/issues/40)) ([35751e9](https://github.com/jandaroscher/cividash/commit/35751e9734b382ab82c5784218709a2145da3fb5))


### Documentation

* add operator and developer guides and architecture overview ([#79](https://github.com/jandaroscher/cividash/issues/79)) ([96f8e8d](https://github.com/jandaroscher/cividash/commit/96f8e8df8dc83ffd8de456dbfd75cfcc5e1921b4))
* **user-guide:** retake screenshots and document image metadata ([#78](https://github.com/jandaroscher/cividash/issues/78)) ([5bf01c9](https://github.com/jandaroscher/cividash/commit/5bf01c910bbba61c643d20f4bf6c95dd55c9a557))

## [1.1.1](https://github.com/jandaroscher/cividash/compare/v1.1.0...v1.1.1) (2026-11-06)


### Bug Fixes

* **admin:** serve the Inter font locally instead of from Bunny Fonts ([#70](https://github.com/jandaroscher/cividash/issues/70)) ([d3cfe83](https://github.com/jandaroscher/cividash/commit/d3cfe83763b54e28e304ab4395c2b09cffb83712))
* **ci:** keep the tag checkout full in the release images workflow ([#65](https://github.com/jandaroscher/cividash/issues/65)) ([c28e315](https://github.com/jandaroscher/cividash/commit/c28e315ecd0a587d52fe59beb5658f1aba217539))
* **deps:** resolve Composer dependencies for PHP 8.2 ([#67](https://github.com/jandaroscher/cividash/issues/67)) ([0b7e42e](https://github.com/jandaroscher/cividash/commit/0b7e42e386091cd113af69bdab452a2c78d76d80))
* **deps:** update Symfony components for the November security release ([#71](https://github.com/jandaroscher/cividash/issues/71)) ([5b5a1e1](https://github.com/jandaroscher/cividash/commit/5b5a1e1befb3a9809ce04febe0fd103f7fbebf70))
* **privacy:** no session or personal data for anonymous visitors ([#72](https://github.com/jandaroscher/cividash/issues/72)) ([05e87e0](https://github.com/jandaroscher/cividash/commit/05e87e00770849cefac3266d5e13bf35d334292f))

## [1.1.0](https://github.com/jandaroscher/cividash/compare/v1.0.1...v1.1.0) (2026-11-04)


### Features

* **api-keys:** give new API keys a default expiry date ([#43](https://github.com/jandaroscher/cividash/issues/43)) ([03baf7b](https://github.com/jandaroscher/cividash/commit/03baf7b2741fc3f416490b1de1c1c696f2164eea))
* **api:** serve all API routes under /api/v1 ([#21](https://github.com/jandaroscher/cividash/issues/21)) ([3b1b1aa](https://github.com/jandaroscher/cividash/commit/3b1b1aa80be147d9133f259702b1faf7ceb9488d))
* **auth:** allow switching off the password login while SSO is enabled ([#44](https://github.com/jandaroscher/cividash/issues/44)) ([c0859d8](https://github.com/jandaroscher/cividash/commit/c0859d84f48a66d846114836bd8a9708abd580b7))
* **tiles:** embed tiles on third-party websites ([#29](https://github.com/jandaroscher/cividash/issues/29)) ([2449504](https://github.com/jandaroscher/cividash/commit/2449504acd9cc2365118a86b5cc7d880e3da515d))


### Bug Fixes

* **auth:** drop the remember-me cookie after Keycloak SSO login ([#42](https://github.com/jandaroscher/cividash/issues/42)) ([55cfcb7](https://github.com/jandaroscher/cividash/commit/55cfcb779a3bbf0716d4c013f3430deb0e57207c))
* create an empty start page for new tenants ([#39](https://github.com/jandaroscher/cividash/issues/39)) ([52d0f5e](https://github.com/jandaroscher/cividash/commit/52d0f5ef250ec1061cd692889808fb0dcaeb8e6f))
* **deps:** update league/commonmark, dompurify and source-map-js ([#26](https://github.com/jandaroscher/cividash/issues/26)) ([4891337](https://github.com/jandaroscher/cividash/commit/489133789786ec255647926b478f354d20de8afc))
* **deps:** update symfony/mime to 7.4.22 for CVE-2026-45070 ([#54](https://github.com/jandaroscher/cividash/issues/54)) ([d35d208](https://github.com/jandaroscher/cividash/commit/d35d2082a16ff99e86b0b6b906485db7fb15f557))
* **docker:** pin the runtime image to PHP 8.2.35 ([#38](https://github.com/jandaroscher/cividash/issues/38)) ([7edda72](https://github.com/jandaroscher/cividash/commit/7edda725d0bcc071cd7d8fae7a9b5e91fe30a42d))
* **embed:** align tile buttons and match the embed panel to content styles ([#30](https://github.com/jandaroscher/cividash/issues/30)) ([d86cf5d](https://github.com/jandaroscher/cividash/commit/d86cf5dbbb060777414365b22c6ff90d00669bd7))
* **frontend:** show zero indicator values as 0 ([#47](https://github.com/jandaroscher/cividash/issues/47)) ([65cdb76](https://github.com/jandaroscher/cividash/commit/65cdb765113f5df4d17f7f0389a9b13b5e77c635))
* load tile animations reliably in the embed view ([#31](https://github.com/jandaroscher/cividash/issues/31)) ([85ab986](https://github.com/jandaroscher/cividash/commit/85ab9865d85f317b3b39f2c5a369803b28113544))
* **theme:** use inverse text token in Demo City tile card ([#25](https://github.com/jandaroscher/cividash/issues/25)) ([8506207](https://github.com/jandaroscher/cividash/commit/8506207c851ae21b42bce744576b904547233e72))


### Documentation

* **architecture:** describe password and optional SSO login for the admin UI ([#28](https://github.com/jandaroscher/cividash/issues/28)) ([065c1ce](https://github.com/jandaroscher/cividash/commit/065c1cecbc987d5142663c6c51c6a7ce16345337))
* GitHub as canonical repository, security headers, drop Apache basic-auth leftovers ([#37](https://github.com/jandaroscher/cividash/issues/37)) ([382b23d](https://github.com/jandaroscher/cividash/commit/382b23d723a06fab81f12c046b9637c26c1ecb61))
* record the 1.0.1 release on main ([#59](https://github.com/jandaroscher/cividash/issues/59)) ([45d1735](https://github.com/jandaroscher/cividash/commit/45d173568ba20c3c71c8fbdabb29f411ea22984b))
* show the CiviDash logo in the README ([#17](https://github.com/jandaroscher/cividash/issues/17)) ([e5d41eb](https://github.com/jandaroscher/cividash/commit/e5d41eb94c8fca95e0f65445969d3bbc51d5593d))

## 1.0.1 (2026-10-21)

### Security

* Pin the production runtime image to PHP 8.2.35, which fixes CVE-2026-109618 and CVE-2026-109619.

## 1.0.0 (2026-09-23)

### ⚠ Breaking Changes

* The application database engine switches from MariaDB to PostgreSQL 16. Existing MariaDB deployments cannot be upgraded in place and must be recreated against PostgreSQL.

### Features

**Dashboard & Tiles**
* KPI tiles with time series, category-group filtering, and full-text search across tiles
* Deep-linkable tile detail overlays with focus trap and jump marks to page sections
* Contextual in-app help system
* Configurable time granularity per tile
* Scroll-to-top button, download block, and tile hint field on tile background pages
* JSON and CSV export of dashboard data with shareable links carrying Open Graph preview metadata

**CMS & Content Management**
* Filament-based admin panel with a Fabricator page builder, including hero, text-image, slider, section, FAQ, and download content blocks
* Page and tile administration with SEO metadata, dynamic navigation, drag-and-drop ordering of tiles, categories, and category groups
* Bulk import of tiles, metrics, and categories from JSON bundles, plus a period-based bulk data management page for cross-tile updates
* User management and API key management for the admin panel
* Theme management: per-theme settings and component overrides, theme bundle import/export, and a configurable font scheme per theme

**Multi-Tenancy**
* Multi-dashboard support via tenant-scoped Filament panels, with subdomain-based tenant pre-selection and tenant-scoped settings
* Nightly demo data reset for public demo dashboards

**CIVITAS/CORE Integration**
* Integration with CIVITAS/CORE: read and write-back of dashboard indicators as NGSI-LD data, including bulk write-back of tiles

**Single Sign-On**
* Keycloak SSO login for the CIVITAS demo stack

**Deployment**
* Production Docker images (`cividash-app`, `cividash-web`) and a smoke-test compose stack for self-hosted deployment, including upload size limits for media and bundle imports

### Bug Fixes

**Dashboard & Tiles**
* Keep the tile grid at a consistent width and tile size across breakpoints
* Fix search on pinned pages, icon fallback, empty accordion, and FAQ rendering on tile pages
* Render category filter groups as a column grid instead of a grey bar
* Include indicator labels in tile search, and keep tile subheader sentences intact on stray periods
* Enforce locale- and parent-aware slug uniqueness for pages, and skip slug validation for the fixed landing-page slug

**Deployment**
* Fix production Docker images to work reliably on Kubernetes and against fresh databases, including DNS resolution, nginx upstream, and rootless container fixes

**Security & Privacy**
* Sanitize uploaded SVG icons and logos, and the download content block
* Enforce the admin role for session-authenticated admin API requests, and verify the Keycloak email before account linking
* Enforce the admin-API ability on the tenant user API and drop legacy tenant fallbacks
* Remove third-party font and avatar requests from the frontend; self-host fonts instead (privacy)
* Return a proper 401 JSON response for unauthenticated API requests without a JSON Accept header
* Update vulnerable development dependencies (js-yaml, brace-expansion) to patched versions

### Documentation

* CIVITAS/CORE architecture, data flow, and NGSI-LD data model documentation
* Deployment overview, Docker reference, and DDEV guide for standalone CiviDash
* CMS user guide, in German and English
* Description of the AI-assisted development workflow
* Description of the retained root page after the demo-city data reset
* Statement that CiviDash ships without tracking

## Pre-release history

Entries below predate the switch to Conventional Commits and release-please
(release preparation). From the 1.0.0 release onward, this file is maintained
automatically from commit messages.

### Added

- KPI tiles with time series
- Filtering by category groups
- Full-text search
- Multilingual content (German/English)
- Multi-dashboard / multi-tenancy
- Filament admin with page builder
- Data import (JSON bundles) and export (JSON/CSV)
- CIVITAS/CORE integration
- Theme management with per-theme settings and component overrides
- Theme bundle import/export
- Configurable font scheme per theme
- Upload size limits for media and bundle imports

### Changed

- Database migrations up to September 2026 are squashed into schema dumps (`database/schema/*.sql` for MariaDB, MySQL, PostgreSQL and SQLite). Fresh installations load the dump, existing installations are unaffected. Settings migrations stay as files because they carry default values.
- Stop tracking generated Filament CSS/JS assets in git; they are published via
  `filament:assets` (already wired into `composer.json`'s `post-autoload-dump` and the
  production Docker image), so every install/deploy regenerates them automatically
