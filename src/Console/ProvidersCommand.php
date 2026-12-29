<?php

namespace SocialLogin\Console;

use Illuminate\Console\Command;
use SocialLogin\Config\ProviderRepository;

class ProvidersCommand extends Command
{
    protected $signature = 'social-login:providers {--json : Print the list as JSON}';

    protected $description = 'List the enabled providers and what they can do';

    public function handle(ProviderRepository $repository): int
    {
        $providers = [];

        foreach ($repository->enabled() as $key => $config) {
            $providers[] = [
                'provider' => $key,
                'label' => $config->label(),
                'email' => $config->endpoint('userinfo_url') !== null,
                'phone' => $config->supportsPhone(),
                'pkce' => $config->usesPkce(),
                'form_post' => $config->responseMode() === 'form_post',
            ];
        }

        if ($this->option('json')) {
            $this->line(json_encode($providers, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

            return self::SUCCESS;
        }

        if ($providers === []) {
            $this->warn('No provider is enabled in ' . $repository->path() . '.');

            return self::SUCCESS;
        }

        $this->table(['Provider', 'Label', 'Email', 'Phone', 'PKCE', 'Callback'], array_map(
            fn (array $row) => [$row['provider'], $row['label'], $row['email'] ? 'yes' : 'no', $row['phone'] ? 'maybe' : 'no', $row['pkce'] ? 'yes' : 'no', $row['form_post'] ? 'POST' : 'GET'],
            $providers,
        ));

        return self::SUCCESS;
    }
}
