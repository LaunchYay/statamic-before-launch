<?php

namespace LaunchYay\BeforeLaunch;

use Statamic\Facades\Asset;
use Statamic\Facades\AssetContainer;
use Statamic\Facades\Entry;
use Statamic\Facades\Form;
use Statamic\Facades\GlobalSet;
use Statamic\Facades\Nav;
use Statamic\Facades\Site;
use Statamic\Facades\User;
use Statamic\Statamic;

/**
 * Reads content, menus, forms and settings. It changes nothing and asks nothing of any other server.
 */
class Checks
{
    const MEND = 'mend';

    const LOOK = 'look';

    const OK = 'ok';

    const SHOWN = 10;

    const CONTENT = 'content';

    const SERVER = 'server';

    private string $part = self::CONTENT;

    /** @var array<int, array{part: string, level: string, check: string, found: string, mend: string, where: array, more: int}> */
    private array $found = [];

    /** @var array<string, array<int, array{title: string, url: ?string, note: string}>> */
    private array $places = [];

    /** @var array<string, ?string> what is wrong with an entry that is linked to, by its id */
    private array $targets = [];

    public function run(): array
    {
        $this->found = $this->places = $this->targets = [];
        $this->part = self::CONTENT;
        $this->homePages();
        $this->content();
        $this->menus();
        $this->sayPlaces();
        $this->forms();
        $this->pictures();
        $this->people();
        $this->part = self::SERVER;
        $this->settings();
        $this->mail();

        $order = [self::MEND => 0, self::LOOK => 1, self::OK => 2];
        usort($this->found, fn ($a, $b) => [$a['part'], $order[$a['level']]] <=> [$b['part'], $order[$b['level']]]);

        return $this->found;
    }

    private function say(string $level, string $check, string $found, string $mend = '', array $where = []): void
    {
        $part = $this->part;
        $this->found[] = compact('part', 'level', 'check', 'found', 'mend') + [
            'where' => array_slice($where, 0, self::SHOWN),
            'more' => max(0, count($where) - self::SHOWN),
        ];
    }

    private function settings(): void
    {
        config('app.debug')
            ? $this->say(self::MEND, 'Debug mode', 'on, so an error shows visitors your code and settings', 'APP_DEBUG=false')
            : $this->say(self::OK, 'Debug mode', 'off');

        foreach (Site::all() as $site) {
            $url = (string) $site->absoluteUrl();
            $name = Site::all()->count() > 1 ? 'Address of '.$site->name() : 'Site address';
            if ($this->isTestHost((string) parse_url($url, PHP_URL_HOST))) {
                $this->say(self::MEND, $name, $url.'. Feeds, sitemaps and mails are made from it', 'APP_URL, and url in resources/sites.yaml');
            } elseif (parse_url($url, PHP_URL_SCHEME) === 'http') {
                $this->say(self::MEND, $name, $url.', without https', 'APP_URL, and url in resources/sites.yaml');
            } else {
                $this->say(self::OK, $name, $url);
            }
        }

        if (Statamic::pro() && ! config('statamic.system.license_key')) {
            $this->say(self::MEND, 'Licence', 'Pro is on without a licence key, and a public address needs one', 'STATAMIC_LICENSE_KEY');
        }

        if (! config('statamic.static_caching.strategy')) {
            $this->say(self::LOOK, 'Static caching', 'off, so every visit builds the page again. Fine for a quiet site', 'STATAMIC_STATIC_CACHING_STRATEGY');
        }

        if (! glob(resource_path('views/errors/404.*'))) {
            $this->say(self::LOOK, 'Missing pages', 'no 404 page of your own, so a wrong link ends on a bare one', 'resources/views/errors/404.antlers.html');
        }
    }

    private function homePages(): void
    {
        $own = collect(app('router')->getRoutes()->getRoutes())
            ->contains(fn ($r) => $r->uri() === '/' && in_array('GET', $r->methods(), true));
        foreach (Site::all() as $site) {
            $home = Entry::findByUri('/', $site->handle());
            if (! $home && ! $own) {
                $this->say(self::MEND, 'Home page', 'none for '.$site->name(), 'An entry at /, or a route in routes/web.php');
            } elseif ($home && $home->status() !== 'published') {
                $this->say(self::MEND, 'Home page', $home->status().', so visitors get a 404', '', [$this->place($home)]);
            }
        }
    }

    /** Every published entry, and the globals, each word of them. */
    private function content(): void
    {
        $titles = [];
        foreach (Entry::query()->get() as $entry) {
            if ($entry->status() !== 'published') {
                continue;
            }
            $place = $this->place($entry);
            $this->read($entry->data()->all(), $place);
            if ($entry->url() && ! $entry->hasOrigin() && ($title = trim((string) $entry->value('title'))) !== '') {
                $titles[$entry->collectionHandle().'|'.$entry->locale().'|'.mb_strtolower($title)][] = $place;
            }
        }
        foreach ($titles as $same) {
            if (count($same) > 1) {
                $this->places['same'][] = ['note' => count($same).' pages in one collection'] + $same[0];
            }
        }
        foreach (GlobalSet::all() as $set) {
            foreach ($set->localizations() as $values) {
                $this->read($values->data()->all(), ['title' => 'Global '.$set->title(), 'url' => $values->editUrl(), 'note' => '']);
            }
        }
    }

    private function menus(): void
    {
        foreach (Nav::all() as $nav) {
            foreach ($nav->trees() as $tree) {
                foreach ($tree->flattenedPages() as $page) {
                    $place = ['title' => 'Menu '.$nav->title(), 'url' => $nav->showUrl(), 'note' => ''];
                    $label = $page->hasCustomTitle() ? (string) $page->title() : '';
                    if ($id = $page->reference()) {
                        if ($wrong = $this->wrongWith($id)) {
                            $this->places['links'][] = ['note' => trim($label.' leads to '.$wrong)] + $place;
                        }
                    } elseif (is_string($url = $page->url()) && $this->isTestHost((string) parse_url($url, PHP_URL_HOST))) {
                        $this->places['test'][] = ['note' => $url] + $place;
                    }
                }
            }
        }
    }

    private function read(array $data, array $place): void
    {
        $seen = [];
        array_walk_recursive($data, function ($value) use ($place, &$seen) {
            if (! is_string($value) || $value === '') {
                return;
            }
            if (! isset($seen['filler']) && preg_match('/\b(lorem ipsum|dolor sit amet)\b/i', $value)) {
                $seen['filler'] = true;
                $this->places['filler'][] = ['note' => $this->piece($value)] + $place;
            }
            preg_match_all('#https?://([a-z0-9.-]+)[^\s"\'<>)\]]*#i', $value, $m, PREG_SET_ORDER);
            foreach ($m as [$url, $host]) {
                $url = rtrim($url, '.,;:!?');
                if ($this->isTestHost($host) && ! isset($seen[$url])) {
                    $seen[$url] = true;
                    $this->places['test'][] = ['note' => $url] + $place;
                }
            }
            preg_match_all('#(?:^|statamic://)entry::([A-Za-z0-9_-]+)#', $value, $m);
            foreach ($m[1] as $id) {
                if (! isset($seen[$id]) && ($wrong = $this->wrongWith($id))) {
                    $seen[$id] = true;
                    $this->places['links'][] = ['note' => 'leads to '.$wrong] + $place;
                }
            }
            preg_match_all('#(?:^|statamic://)asset::([^\s"\'<>)\]?\#]+)#', $value, $m);
            foreach ($m[1] as $id) {
                if (! isset($seen[$id]) && ! Asset::find(rawurldecode($id))) {
                    $seen[$id] = true;
                    $this->places['files'][] = ['note' => rawurldecode($id)] + $place;
                }
            }
        });
    }

    private function sayPlaces(): void
    {
        $say = [
            'links' => [self::MEND, 'Links to pages', 'lead where a visitor gets a 404'],
            'files' => [self::MEND, 'Files', 'are used and are not there'],
            'test' => [self::MEND, 'Test addresses', 'stand in your content. They work on your own computer only'],
            'filler' => [self::MEND, 'Filler text', 'is still there'],
            'same' => [self::LOOK, 'Same title', 'on more than one page, so nobody can tell them apart in search results'],
        ];
        foreach ($say as $key => [$level, $check, $words]) {
            $where = $this->places[$key] ?? [];
            $where ? $this->say($level, $check, $words, '', $where) : $this->say(self::OK, $check, 'none found');
        }
    }

    private function forms(): void
    {
        foreach (Form::all() as $form) {
            $where = [['title' => $form->title(), 'url' => $form->showUrl(), 'note' => '']];
            $mails = collect($form->email());
            $elsewhere = method_exists($form, 'connections') && collect($form->connections())->isNotEmpty();
            if ($mails->isEmpty() && ! $elsewhere) {
                $form->store()
                    ? $this->say(self::LOOK, 'Form', 'answers are kept, and nobody gets a mail about them', '', $where)
                    : $this->say(self::MEND, 'Form', 'answers are kept nowhere and mailed to nobody', '', $where);
            }
            foreach ($mails as $mail) {
                foreach (['to', 'from', 'reply_to', 'cc', 'bcc'] as $field) {
                    $address = (string) ($mail[$field] ?? '');
                    if (preg_match('/@([a-z0-9-]+\.)*example\.(com|org|net)\b/i', $address)) {
                        $this->say(self::MEND, 'Form', "mail {$field}: {$address}", '', $where);
                    }
                }
            }
        }
    }

    private function mail(): void
    {
        $mailer = (string) config('mail.default');
        $transport = (string) config("mail.mailers.{$mailer}.transport", $mailer);
        if (in_array($transport, ['log', 'array'], true)) {
            $this->say(self::MEND, 'Mail', "goes to '{$transport}', so no form and no new password ever reaches anybody", 'MAIL_MAILER');
        }
        $from = (string) config('mail.from.address');
        if ($from === '' || preg_match('/@([a-z0-9-]+\.)*example\.(com|org|net)$/i', $from)) {
            $this->say(self::MEND, 'Mail sender', $from === '' ? 'none' : $from, 'MAIL_FROM_ADDRESS');
        }
    }

    private function pictures(): void
    {
        $all = 0;
        $bare = [];
        foreach (AssetContainer::all() as $container) {
            foreach ($container->assets() as $asset) {
                if (! $asset->isImage()) {
                    continue;
                }
                $all++;
                if (trim((string) $asset->get('alt')) === '') {
                    $bare[] = ['title' => $asset->path(), 'url' => $asset->editUrl(), 'note' => ''];
                }
            }
        }
        if ($bare) {
            $this->say(self::LOOK, 'Pictures', count($bare)." of {$all} without alt text. Right for decoration, wrong for a picture that says something", '', $bare);
        }
    }

    private function people(): void
    {
        $where = User::all()
            ->filter(fn ($user) => $user->isSuper() && preg_match('/@([a-z0-9-]+\.)*example\.(com|org|net)$|@(test|localhost)$/i', (string) $user->email()))
            ->map(fn ($user) => ['title' => (string) $user->email(), 'url' => $user->editUrl(), 'note' => ''])->values()->all();
        if ($where) {
            $this->say(self::MEND, 'Super users', 'with a made-up address, so a new password never reaches them', '', $where);
        }
    }

    private function wrongWith(string $id): ?string
    {
        if (! array_key_exists($id, $this->targets)) {
            $entry = Entry::find($id);
            $this->targets[$id] = match (true) {
                ! $entry => 'a page that was deleted',
                $entry->status() !== 'published' => "'".$entry->value('title')."', which is ".['draft' => 'a draft', 'scheduled' => 'not published yet', 'expired' => 'past its end date'][$entry->status()],
                default => null,
            };
        }

        return $this->targets[$id];
    }

    private function place($entry): array
    {
        $title = trim((string) $entry->value('title')) ?: (string) ($entry->slug() ?: $entry->id());

        return ['title' => $title, 'url' => $entry->editUrl(), 'note' => ''];
    }

    private function piece(string $text): string
    {
        $text = trim((string) preg_replace('/\s+/', ' ', strip_tags($text)));
        $at = max(0, (int) mb_stripos($text, 'lorem ipsum') - 20);

        return mb_strimwidth(mb_substr($text, $at), 0, 70, '...');
    }

    private function isTestHost(string $host): bool
    {
        return (bool) preg_match('/^(localhost|127\.\d+\.\d+\.\d+|staging[.-].+\..+|.+\.(local|test|localhost|invalid|example)|example\.(com|org|net))$/i', $host);
    }
}
