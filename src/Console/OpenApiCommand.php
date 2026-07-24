<?php

namespace LaraBoom\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use LaraBoom\OpenApi\OpenApiExporter;

final class OpenApiCommand extends Command
{
    protected $signature = 'openapi
        {--out= : Write to file (yaml/json by extension)}
        {--json : Emit JSON instead of YAML}
        {--title=LaraBoom : API title}
        {--api-version=0.1.0 : API version}';

    protected $description = 'Generate OpenAPI 3 from Resources, #[Check], and Paths';

    public function handle(OpenApiExporter $exporter): int
    {
        $title = (string) $this->option('title');
        $version = (string) $this->option('api-version');
        $asJson = (bool) $this->option('json');
        $out = $this->option('out');

        if (is_string($out) && $out !== '') {
            $asJson = $asJson || str_ends_with(strtolower($out), '.json');
        }

        $payload = $asJson
            ? json_encode($exporter->document($title, $version), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n"
            : $exporter->yaml($title, $version);

        if (is_string($out) && $out !== '') {
            File::ensureDirectoryExists(dirname($out));
            File::put($out, $payload);
            $this->info("Wrote OpenAPI to {$out}");

            return self::SUCCESS;
        }

        $this->output->write($payload);

        return self::SUCCESS;
    }
}
