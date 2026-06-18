# Open Collective MyBB

Integrate your [Open Collective](https://opencollective.com) collective into a MyBB 1.8 forum. Display collective stats, backers, fundraising progress, a contribute button, and automatically sync supporters to a MyBB usergroup.

## Features

- **Collective Banner** — display your collective name, logo, description, and fundraising progress on the forum index, forum display pages, and portal.
- **Contribute Button** — prominent button linking to your collective's Open Collective donation page. Toggleable via settings.
- **Progress Bar** — configurable fundraising goal with a visual progress bar.
- **Backers Wall** — show top backers with avatars and contribution amounts.
- **Sidebar Widget** — compact display for forum listing pages.
- **Group Sync** — automatically add backers (matched by email) to a supporters usergroup, with optional removal of lapsed supporters.
- **Scheduled Task** — run group sync on a cron via MyBB's task system.
- **Caching** — API responses are cached with configurable TTLs to minimize requests.
- **Admin Dashboard** — settings page in the Admin CP with API status indicator, manual sync, and cache clearing.

## Requirements

- MyBB 1.8.x
- PHP 7.4+ (compatible with PHP 8.0, 8.1, 8.2, 8.3)
- cURL extension (preferred) or `allow_url_fopen` enabled
- An [Open Collective](https://opencollective.com) collective slug

## Installation

1. Copy the `inc/` and `admin/` directories into your MyBB root, merging with existing folders.
2. In the MyBB Admin Control Panel, go to **Configuration > Plugins**.
3. Find "Open Collective" and click **Install & Activate**.
4. Go to **Configuration > Open Collective** and enter your collective slug.
5. Optionally configure the supporters usergroup, cache TTLs, and display options.

## Configuration

Settings are organized into three groups:

### API Settings
- **Collective Slug** — your collective identifier on Open Collective (e.g., `mybb`)
- **Personal Token** — optional API token for authenticated requests (higher rate limits)
- **Stats Cache TTL** — how long collective stats are cached (default: 3600 seconds / 1 hour)
- **Backers Cache TTL** — how long backer data is cached (default: 21600 seconds / 6 hours)

### Display Settings
- **Show on Index / Forum Display / Portal** — toggle visibility on each page
- **Show Contribute Button** — display a button linking to your Open Collective donation page
- **Max Backers** — maximum number of backers to show in the widget
- **Goal Amount & Currency** — target fundraising goal and currency code
- **Show Avatars / Contribution Amounts** — toggle backer details

### Group Sync Settings
- **Supporters Usergroup** — the MyBB usergroup to assign backers to
- **Sync on Pageview** — run a lightweight sync check on every page load
- **Remove Lapsed Supporters** — remove users from the group if they stop being backers

## Verifying Releases

Each GitHub release includes three assets:

| File | Purpose |
|------|---------|
| `open-collective-mybb-vX.X.X.zip` | The plugin ready to extract into your MyBB root |
| `SHA256SUMS` | Checksums of every file inside the zip |
| `SHA256SUMS.asc` | GPG detached signature of `SHA256SUMS` |

Releases are signed with a dedicated signing subkey of the author's primary key. Import the public key manually:

```bash
curl -sS https://hisoka.lol/hisoka.asc | gpg --import
```

Or from the keyserver:

```bash
gpg --keyserver keys.openpgp.org --recv-keys 5A7950BE81CB15DEA8FE70737EC7AA7073B32B60
```

To verify a release:

```bash
# 1. Import the author's key (one-time)
curl -sS https://hisoka.lol/hisoka.asc | gpg --import

# 2. Verify the checksum file was signed by hisoka
gpg --verify SHA256SUMS.asc SHA256SUMS

# 3. Verify the zip contents match the checksums
sha256sum -c SHA256SUMS
```

If step 2 shows `Good signature` and step 3 prints no errors, the release is authentic and intact.

## API

This plugin queries the Open Collective GraphQL API v2 at `https://api.opencollective.com/graphql/v2`. No API key is required for public collective data, but a personal token can be provided in settings for higher rate limits. The API fetches up to 500 backers per request.

## License

This project is licensed under the Mozilla Public License 2.0. See [LICENSE](LICENSE) for details.
