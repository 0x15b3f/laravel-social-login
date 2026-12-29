<?php

namespace SocialLogin\Console;

use Illuminate\Console\Command;
use SocialLogin\Config\ProviderRepository;
use SocialLogin\Data\ProviderConfig;

class CheckCommand extends Command
{
    protected $signature = 'social-login:check';

    protected $description = 'Check every provider in the JSON file and print its callback URL';

    public function handle(ProviderRepository $repository): int
    {
        $rows = [];
        $broken = 0;

        foreach ($repository->all() as $key => $config) {
            $issue = $config->enabled() ? $this->issue($config) : null;
            $broken += $issue === null ? 0 : 1;

            $rows[] = [
                $key,
                $config->enabled() ? 'yes' : 'no',
                ! $config->enabled() ? '-' : ($issue ?? 'ok'),
                $config->enabled() ? $this->callback($key, $config) : '-',
                $this->note($key),
            ];
        }

        $this->table(['Provider', 'Enabled', 'Credentials', 'Callback URL', 'Notes'], $rows);

        if ($broken > 0) {
            $this->error($broken . ' enabled provider(s) still need credentials.');

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    private function issue(ProviderConfig $config): ?string
    {
        if ($config->clientId() === null) {
            return 'client_id is empty';
        }

        if ($config->clientSecretJwt() !== null) {
            $path = $config->clientSecretJwt()['key_path'] ?? null;

            return is_string($path) && is_file($path) ? null : 'key_path is not a file';
        }

        if ($config->tokenAuth() !== 'none' && $config->clientSecret() === null) {
            return 'client_secret is empty';
        }

        return null;
    }

    private function callback(string $key, ProviderConfig $config): string
    {
        return $config->redirectUri() ?? url('auth/' . $key . '/callback');
    }

    private function note(string $key): string
    {
        return match ($key) {
            'linkedin' => 'needs the "Sign In with LinkedIn using OpenID Connect" product',
            'apple' => 'the name arrives only on the first login',
            'microsoft' => 'mobilePhone is often empty',
            default => '',
        };
    }
}
