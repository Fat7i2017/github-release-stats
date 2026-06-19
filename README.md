# GitHub Release Stats

GitHub Release Stats is an open-source WordPress plugin for showing live GitHub repository stars, release asset download totals, latest release versions, and latest release dates anywhere on a WordPress site using shortcodes.

Built by Abdallah Aboelmagd  
Website: https://abdallahaboelmagd.com

## Why this plugin exists

This project started as a utility for the PullFrame Labs page, where project numbers needed to stay current without manually updating the website. The goal was simple: make GitHub project stats easy to reuse in WordPress, then turn the solution into a generic public plugin that works for any public GitHub repository.

## What the plugin does

- Fetches repository stars from the GitHub REST API
- Sums release asset downloads across public releases
- Supports asset filtering by extension or keyword
- Shows the latest release version
- Shows the latest release date in relative or formatted form
- Uses WordPress transients for cached API polling
- Falls back to cached values or `0` if GitHub fails

## Key features

- Generic support for any public GitHub repository
- Lightweight plain PHP plugin with no build step
- Shortcodes for individual values or a combined stats block
- Optional GitHub API token to reduce rate-limit issues
- Admin tools for cache clearing and connection testing
- Public-ready documentation and GPL-compatible licensing

## Installation

1. Download `github-release-stats-v0.1.0.zip` from the GitHub release or repository.
2. In WordPress admin, go to `Plugins -> Add New -> Upload Plugin`.
3. Upload the ZIP file and activate the plugin.
4. Go to `Settings -> GitHub Release Stats`.
5. Optionally add a GitHub API token.
6. Add any of the shortcodes below to posts, pages, widgets, or template content.

## Shortcodes

### Stars

```text
[github_repo_stars owner="Fat7i2017" repo="pullframe-releases"]
```

Outputs only a formatted number such as `42`.

### Release downloads

```text
[github_release_downloads owner="Fat7i2017" repo="pullframe-releases" assets=".dmg,.exe,.zip"]
```

Outputs only a formatted number such as `1,248`.

### Latest release version

```text
[github_latest_release owner="Fat7i2017" repo="pullframe-releases"]
```

Outputs the latest release tag or name such as `v1.2.3`.

### Latest release date

```text
[github_latest_release_date owner="Fat7i2017" repo="pullframe-releases" format="relative"]
```

Outputs values such as `2 hours ago`, `1 day ago`, or `3 weeks ago`.

You can also pass a normal date format:

```text
[github_latest_release_date owner="Fat7i2017" repo="pullframe-releases" format="F j, Y"]
```

### Combined project stats

```text
[github_project_stats owner="Fat7i2017" repo="pullframe-releases" assets=".dmg,.exe,.zip"]
```

Outputs a simple HTML block containing downloads, stars, latest version, and latest release date.

## PullFrame example

These shortcodes work for the PullFrame releases repository:

```text
[github_release_downloads owner="Fat7i2017" repo="pullframe-releases" assets=".dmg,.exe,.zip"]
[github_repo_stars owner="Fat7i2017" repo="pullframe-releases"]
[github_latest_release owner="Fat7i2017" repo="pullframe-releases"]
[github_latest_release_date owner="Fat7i2017" repo="pullframe-releases" format="relative"]
```

## Asset filtering

The `assets` attribute accepts comma-separated extensions or keywords, such as:

```text
.dmg,.exe,.zip,.pkg,.msi,.deb,.rpm,.AppImage,mac,windows
```

If no filter is provided, all release assets are counted.

## Cache behavior

- Default cache duration is `1800` seconds, which is 30 minutes
- You can change the default in `Settings -> GitHub Release Stats`
- You can override cache duration per shortcode:

```text
[github_release_downloads owner="Fat7i2017" repo="pullframe-releases" assets=".dmg,.exe,.zip" cache="3600"]
```

- If the GitHub API fails, the plugin shows cached values when available
- If no cached value exists yet, the plugin safely returns `0`
- The plugin never shows raw API errors to public visitors

## GitHub token

- A GitHub API token is optional
- It can help avoid rate limits on higher-traffic sites
- The token is stored in WordPress options and used only in server-side `wp_remote_get` requests
- The token is never exposed on the frontend

## Support

- Email: me@fat7i2017.com
- GitHub Issues: https://github.com/Fat7i2017/github-release-stats/issues

For bugs, feature requests, or support, users can open a GitHub issue or email `me@fat7i2017.com`.

## Contribution notes

Contributions are welcome. Please read [CONTRIBUTING.md](./CONTRIBUTING.md) before opening a pull request. Useful contributions include:

- Bug fixes
- Documentation improvements
- UX polish for the admin page
- Better test coverage in WordPress environments
- Thoughtful feature proposals that keep the plugin lightweight

## Known limitation

GitHub does not provide instant webhooks for every release asset download, so release download counts are refreshed using cached API polling rather than real-time push events.

## Open source license

This project is licensed under the GPL-2.0-or-later license. See [LICENSE](./LICENSE).

## Author

Built by Abdallah Aboelmagd  
Website: https://abdallahaboelmagd.com  
GitHub: https://github.com/Fat7i2017
