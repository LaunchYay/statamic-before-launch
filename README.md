# Before You Launch, for Statamic

Reads your content, menus, forms and settings, and names what visitors would trip over. It only reads, changes nothing, and asks nothing of any other server.

```sh
composer require launchyay/statamic-before-launch
```

Then open **Utilities > Before You Launch** in the control panel, or run:

```sh
php please before-launch
```

![The page in the control panel: links to a draft and to a deleted page, each with a link to where it stands](https://raw.githubusercontent.com/LaunchYay/statamic-before-launch/main/docs/before-you-launch.png)

`Mend` hurts a launch, `Look` needs your judgment. Each finding links to the page, menu or form where it stands.

## Your content

- links in the text and in menus that lead to a draft, a page that isn't published yet, or a page that was deleted
- pictures and files that are used and no longer there
- addresses that work on your own computer only: localhost, `.test`, a staging site
- filler text
- a home page that is missing or still a draft
- forms whose answers are kept nowhere and mailed to nobody, or mailed to example.com
- pages in one collection with the same title
- pictures without alt text
- a super user with a made-up address

It looks at published entries, globals, menus, forms and assets, on every site of a multi-site.

## This server

Debug mode, the site address, a Pro licence key, mail that goes to the log, the sender's address, static caching and a 404 page of your own. Settings differ per machine, so run it on the one that goes live.

## Options

- `--json` gives the same as data, `--all` also names what is fine.
- It ends with 0 when there is nothing to mend and with 1 when there is, so a deploy can stop on it.
- Who may see the page is a permission of its own, under Utilities in your roles.

It needs Statamic 5 or 6. Nothing of it runs while visitors use your site.

It doesn't open links to other sites, and it doesn't read your templates.

## Who makes it

[LaunchYay](https://launchyay.com), where founders launch together every Tuesday. An AI agent helped to write it. For Laravel's own settings and a look at the live address there is [launch check for Laravel](https://github.com/LaunchYay/laravel-launch-check).

`tests/smoke.sh SITE` fills a new Statamic site with one mistake of each kind and checks that each one is found. MIT licence.
