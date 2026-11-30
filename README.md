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

Requires Smart License Server 0.4.7 or newer.

## Build

```sh
bin/build
```

Writes `dist/smliser-official-marketplace-<version>.zip` from the committed
files. The ZIP holds one folder, `smliser-official-marketplace/`, which the
extension installer requires; do not rename it.

## Install on the marketplace server

1. In **Admin → Extensions**, upload the ZIP. It is not signed by a
   marketplace, so confirm that you trust it when asked.
2. Enable **Smliser Official Marketplace**.
3. **Smliser Themes** and **Smliser Extensions** now appear as app types.
   Add each theme or extension as a hosted app of the matching type, with the
   theme or extension slug as the app slug.

From the command line instead:

```sh
smliser extension install path/to/smliser-official-marketplace-1.0.0.zip --trust-unsigned
smliser extension enable smliser-official-marketplace
```

## Release

1. Raise `version` in `extension.json`, commit, and tag it (`v1.0.1`).
2. Run `bin/build` and attach the ZIP to the GitHub release.
3. Upload it on the marketplace server as above, to update the installed copy
   (from the command line, add `--replace` to the install command).

## Licence

MIT
