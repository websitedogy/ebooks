<?php

namespace App\Services;

class AdSenseService
{
    private const SELLER_ID = 'f08c47fec0942fa0';

    public function publisherId(): ?string
    {
        $publisherId = trim((string) config('adsense.publisher_id', ''));
        if (str_starts_with($publisherId, 'ca-pub-')) {
            $publisherId = substr($publisherId, 3);
        }

        return preg_match('/^pub-\d{16}$/', $publisherId) === 1 ? $publisherId : null;
    }

    public function clientId(): ?string
    {
        $publisherId = $this->publisherId();

        return $publisherId === null ? null : 'ca-'.$publisherId;
    }

    public function publicConfig(): array
    {
        $publisherId = $this->publisherId();
        $enabled = (bool) config('adsense.enabled') && $publisherId !== null;
        $autoAdsEnabled = $enabled && (bool) config('adsense.auto_ads_enabled');
        $slots = [];

        foreach ((array) config('adsense.slots', []) as $placement => $slotId) {
            $normalizedSlot = trim((string) $slotId);
            if (preg_match('/^\d{1,20}$/', $normalizedSlot) === 1) {
                $slots[$placement] = $normalizedSlot;
            }
        }

        return [
            'enabled' => $enabled,
            'publisher_id' => $publisherId,
            'client_id' => $this->clientId(),
            'auto_ads_enabled' => $autoAdsEnabled,
            'manual_ads_enabled' => $enabled && ! $autoAdsEnabled,
            'script_enabled' => $enabled && ($autoAdsEnabled || $slots !== []),
            'slots' => $slots,
        ];
    }

    public function adsTxt(): string
    {
        $publisherId = $this->publisherId();
        if ($publisherId === null) {
            return "# Set ADSENSE_PUBLISHER_ID to your real Google publisher ID before serving ads.\n";
        }

        return sprintf("google.com, %s, DIRECT, %s\n", $publisherId, self::SELLER_ID);
    }
}
