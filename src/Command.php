<?php

namespace LaunchYay\BeforeLaunch;

use Illuminate\Console\Command as Base;
use Statamic\Console\RunsInPlease;

class Command extends Base
{
    use RunsInPlease;

    protected $signature = 'statamic:before-launch {--json : The same as data} {--all : Also name what is fine}';

    protected $description = 'Names what visitors would trip over on this site. It only reads';

    public function handle(Checks $checks): int
    {
        $found = collect($checks->run())->filter(fn ($f) => $this->option('all') || $f['level'] !== Checks::OK)->values();
        $mend = $found->where('level', Checks::MEND)->count();

        if ($this->option('json')) {
            $this->output->write(json_encode($found, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n", false, \Symfony\Component\Console\Output\OutputInterface::OUTPUT_RAW);

            return $mend ? self::FAILURE : self::SUCCESS;
        }

        $this->newLine();
        $part = null;
        foreach ($found as $f) {
            if ($part !== $f['part']) {
                $part = $f['part'];
                $this->line($part === Checks::CONTENT ? '  Your content' : '  This server. Settings differ per machine: run it on the one that goes live');
                $this->newLine();
            }
            $colour = ['mend' => 'red', 'look' => 'yellow', 'ok' => 'green'][$f['level']];
            $this->line("  <fg={$colour};options=bold>".strtoupper($f['level']).'</> '.$this->plain($f['check'].': '.$f['found']));
            foreach ($f['where'] as $w) {
                $this->line('       '.$this->plain($w['title'].($w['note'] !== '' ? ': '.$w['note'] : '')));
            }
            if ($f['more']) {
                $this->line("       and {$f['more']} more");
            }
            if ($f['mend'] !== '') {
                $this->line('       <fg=gray>'.$this->plain($f['mend']).'</>');
            }
        }
        $this->newLine();
        $this->line($mend ? "  {$mend} to mend before you launch." : '  Nothing to mend.');

        return $mend ? self::FAILURE : self::SUCCESS;
    }

    private function plain(string $text): string
    {
        return \Symfony\Component\Console\Formatter\OutputFormatter::escape($text);
    }
}
