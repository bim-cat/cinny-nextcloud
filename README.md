# BC Chat for Nextcloud

BC Chat is the Matrix client [Cinny](https://github.com/cinnyapp/cinny) as a Nextcloud app, similar to what [Element for Nextcloud](https://github.com/gary-kim/riotchat) does for Element. It contains only the client; you need an account on a Matrix homeserver.

Not affiliated with or endorsed by the Cinny project.

## Features

- BC Chat in the Nextcloud navigation, including encrypted chats and calls
- Links to rooms: the address bar follows the location inside of Cinny
- Admin settings (*Administration settings → BC Chat*): homeservers, featured communities, single sign-on, or a custom `config.json`
- Single sign-on: leaves Nextcloud for the login page and returns afterwards
- Logging out of Nextcloud removes the Matrix session from the browser. Users need their recovery key or another device to read encrypted messages after the next login.

## Building

Requires Node.js 22.18 or 24, git and bash.

```sh
npm ci
npm run build:cinny   # builds the Cinny version pinned in cinny.json
npm run build         # builds the Nextcloud part
npm run package       # creates build/cinny.tar.gz
```

Extract the archive into an apps directory of Nextcloud and run `occ app:enable cinny`.

To update Cinny, change `version` and `commit` in `cinny.json` and build again. The name BC Chat is set by `patches/branding.patch` and the logo by the files in `branding/`. The patch may have to be adapted to the new version.

The app id is `cinny`, so the URL is `/apps/cinny` and `occ` commands use this name.

## Requirements on the server

- Nextcloud 32 to 35, served over HTTPS (browsers require it for encryption and calls)
- URLs starting with `/index.php/` have to reach PHP, which is the case with the web server configurations from the Nextcloud documentation
- With single sign-on, the homeserver may ask users to confirm the redirect to your Nextcloud, unless it is on its allow list (`sso.client_whitelist` in Synapse)

## Security

Cinny is served from the same origin as Nextcloud, like Element in Element for Nextcloud. A vulnerability in Cinny could therefore affect the Nextcloud session of the user, so keep the app up to date.

## License

AGPL-3.0-or-later. Cinny is licensed under AGPL-3.0-only.
