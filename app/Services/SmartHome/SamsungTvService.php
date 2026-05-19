<?php

namespace App\Services\SmartHome;

use RuntimeException;

class SamsungTvService
{
    public function isEnabled(): bool
    {
        return (bool) config('omnia.smart_home.samsung_tv.enabled', false);
    }

    public function config(): array
    {
        return config('omnia.smart_home.samsung_tv', []);
    }

    public function getHost(): ?string
    {
        return config('omnia.smart_home.samsung_tv.host');
    }

    public function getMac(): ?string
    {
        return config('omnia.smart_home.samsung_tv.mac');
    }

    public function getPort(): int
    {
        return (int) config('omnia.smart_home.samsung_tv.port', 8001);
    }

    public function getAppId(string $app): ?string
    {
        return data_get(
            config('omnia.smart_home.samsung_tv.apps', []),
            mb_strtolower($app)
        );
    }

    public function ensureEnabled(): void
    {
        if (! $this->isEnabled()) {
            throw new RuntimeException('Samsung TV non abilitata. Imposta SAMSUNG_TV_ENABLED=true nel file .env quando sei pronto.');
        }

        if (! $this->getHost()) {
            throw new RuntimeException('Host Samsung TV mancante. Configura SAMSUNG_TV_HOST nel file .env.');
        }
    }

    public function buildCommandPayload(string $command, array $payload = []): array
    {
        return [
            'provider' => 'samsung_tv',
            'enabled' => $this->isEnabled(),
            'host' => $this->getHost(),
            'port' => $this->getPort(),
            'command' => $command,
            'payload' => $payload,
        ];
    }

    public function powerOnPayload(): array
    {
        return $this->buildCommandPayload('power_on', [
            'method' => 'wake_on_lan',
            'mac' => $this->getMac(),
        ]);
    }

    public function powerOffPayload(): array
    {
        return $this->buildCommandPayload('power_off', [
            'key' => 'KEY_POWER',
        ]);
    }

    public function volumeUpPayload(): array
    {
        return $this->buildCommandPayload('volume_up', [
            'key' => 'KEY_VOLUP',
        ]);
    }

    public function volumeDownPayload(): array
    {
        return $this->buildCommandPayload('volume_down', [
            'key' => 'KEY_VOLDOWN',
        ]);
    }

    public function mutePayload(): array
    {
        return $this->buildCommandPayload('mute', [
            'key' => 'KEY_MUTE',
        ]);
    }

    public function channelUpPayload(): array
    {
        return $this->buildCommandPayload('channel_up', [
            'key' => 'KEY_CHUP',
        ]);
    }

    public function channelDownPayload(): array
    {
        return $this->buildCommandPayload('channel_down', [
            'key' => 'KEY_CHDOWN',
        ]);
    }

    public function goToChannelPayload(string $channel): array
    {
        return $this->buildCommandPayload('go_to_channel', [
            'channel' => $channel,
            'keys' => array_merge(
                array_map(fn (string $digit) => 'KEY_' . $digit, str_split($channel)),
                ['KEY_ENTER']
            ),
        ]);
    }

    public function openAppPayload(string $app): array
    {
        $app = mb_strtolower($app);
        $appId = $this->getAppId($app);

        return $this->buildCommandPayload('open_app', [
            'app' => $app,
            'app_id' => $appId,
        ]);
    }
}