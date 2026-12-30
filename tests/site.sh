#!/bin/bash
# Fills a new Statamic site ($1) with one mistake of each kind. PHP and PLEASE can be set from outside.
set -e
cd "$1"
P=content/collections/pages
page() { printf -- "---\nid: %s\nblueprint: page\ntitle: '%s'\n%s\n---\n%s\n" "$2" "$3" "$4" "$5" > "$P/$1.md"; }
page about  11111111-0000-4000-8000-000000000001 'About us' 'updated_at: 1700000000' 'Read our [prices](statamic://entry::11111111-0000-4000-8000-000000000002) and [terms](statamic://entry::99999999-0000-4000-8000-000000000009). {{ 7*7 }} <b>bold</b>'
page prices 11111111-0000-4000-8000-000000000002 'Prices' 'published: false' 'Later.'
page news   11111111-0000-4000-8000-000000000003 'News' '' 'Lorem ipsum dolor sit amet. See http://localhost:8000/draft and https://staging.acme.com/x.'
page news-2 11111111-0000-4000-8000-000000000004 'News' '' 'Our own words. ![](statamic://asset::assets::gone.jpg) and https://example.com.au/fine https://dev.to/fine https://test.io/fine'
page fine   11111111-0000-4000-8000-000000000005 'Fine' '' 'Links to [about](statamic://entry::11111111-0000-4000-8000-000000000001).'
mkdir -p content/navigation content/trees/navigation resources/forms resources/blueprints/forms public/assets users
printf "title: Main\ncollections:\n  - pages\n" > content/navigation/main.yaml
printf "tree:\n  -\n    id: a1\n    entry: 11111111-0000-4000-8000-000000000001\n  -\n    id: a2\n    entry: 11111111-0000-4000-8000-000000000002\n    title: Our prices\n  -\n    id: a3\n    title: Shop\n    url: 'http://shop.test'\n" > content/trees/navigation/main.yaml
printf "title: 'Contact {{ 7*7 }}'\nhoneypot: winnie\nstore: false\n" > resources/forms/contact.yaml
printf "title: Order\nhoneypot: winnie\nemail:\n  -\n    to: orders@example.com\n    subject: Order\n" > resources/forms/order.yaml
printf "title: Ask\nhoneypot: winnie\n" > resources/forms/ask.yaml
printf 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==' | base64 -d > public/assets/dot.png
printf "super: true\nname: Admin\npassword: secret-for-the-test\n" > users/admin@example.com.yaml
