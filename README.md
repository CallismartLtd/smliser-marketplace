# Smliser Official Marketplace

A [Smart License Server](https://github.com/CallismartLtd/smliser) extension
that adds the two app types the official marketplace hosts:

| App type | Label | Packages must be signed |
|---|---|---|
| `smliser-theme` | Smliser Themes | yes |
| `smliser-extension` | Smliser Extensions | yes |

Install it only on the official marketplace server. Smart License Server
installations install themes and extensions from that server and accept a
package only when it is signed with the marketplace key whose public half is
built into Smart License Server (`HostingAttestation::MARKETPLACE_PUBLIC_KEY`),
so the server's `.env` must hold the matching private key in
`SMLISER_ATTESTATION_SIGNING_KEY` (see **Tools → Signing Key**).

Requires Smart License Server 0.5.0 or newer.

## Licensing and updates

The extension is itself sold on the marketplace, as the hosted app
`smliser-extension/smliser-official-marketplace`, so only a licensed server
can download it. It manages its license and updates with
[`callismart/smliser-update-client`](https://github.com/CallismartLtd/smliser-update-client):

```sh
smliser marketplace license <service-id> <license-key>   # activate on this site
smliser marketplace status                               # license status and download access
smliser marketplace update --check                       # is a newer version out?
smliser marketplace update                               # download, verify and install it
smliser marketplace remove                               # stop using the license here
```

The license is activated for the site's own address (`SMLISER_APP_URL`).
Its credentials and the download token are kept in the site settings.
Downloads are installed only when signed with the marketplace key Smart
License Server pins, the same check every installation makes.

The update client comes from Composer and is bundled in `vendor/` of the
release ZIP; the app already provides `callismart/http`, so the build
leaves it out. Smart License Server versions after 0.6.0 load `vendor/` themselves
(see "Libraries" in the app's `docs/extensions.md`); on older versions the
extension loads `vendor/autoload.php`.

## Hosting it on the marketplace

The extension adds the `smliser-extension` app type that it is sold under, so
on a fresh marketplace server:

1. Install and enable the extension from its ZIP (see below).
2. Add a hosted app of the type **Smliser Extensions** with the slug
   `smliser-official-marketplace` and the name **Smliser Official
   Marketplace**, upload the same ZIP, and make it a paid app with licenses.
3. Issue a license for the server itself and activate it with
   `smliser marketplace license`.

The type and slug are fixed in the code (`MarketplaceLicense`); the update
check looks for exactly that app.

## Build

```sh
bin/build
```

Writes `dist/smliser-official-marketplace-<version>.zip` from the committed
files, with the Composer packages of `composer.lock` (no dev packages) in
`vendor/`. Needs Composer. The ZIP holds one folder,
`smliser-official-marketplace/`, which the extension installer requires; do
not rename it.

## Install on the marketplace server

1. In **Admin → Extensions**, upload the ZIP. It is not signed by a
   marketplace, so confirm that you trust it when asked.
2. Enable **Smliser Official Marketplace**.
3. **Smliser Themes** and **Smliser Extensions** now appear as app types.
   Add each theme or extension as a hosted app of the matching type, with the
   theme or extension slug as the app slug.

From the command line instead:

```sh
smliser extension install path/to/smliser-official-marketplace-1.0.1.zip --trust-unsigned
smliser extension enable smliser-official-marketplace
```

## Release

1. Raise `version` in `extension.json` and merge it to `main`.
2. Publish a GitHub release with a new tag `v<version>` on `main`. The
   Release package workflow builds the ZIP and attaches it to the release.
   Use that ZIP: GitHub's "Source code" downloads cannot be installed.
3. Upload it as a new version of the hosted app
   `smliser-extension/smliser-official-marketplace`.
4. On the marketplace server, run `smliser marketplace update`.

## Licence

MIT
