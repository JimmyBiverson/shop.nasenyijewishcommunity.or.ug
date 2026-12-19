<?php

namespace App\Services;

use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StoreDeliveryOptions
{
    public function __construct(private StoreSettings $settings) {}

    /**
     * @return list<array{id: string, area: string, country_code: string, currency: string, fee: string}>
     */
    public function zones(): array
    {
        $stored = $this->settings->all()['store.delivery.zones'] ?? '[]';
        $zones = json_decode($stored, true);

        return is_array($zones) ? array_values(array_filter($zones, fn (mixed $zone): bool => $this->isZone($zone))) : [];
    }

    /**
     * @return list<array{id: string, area: string, country_code: string, currency: string, fee: string}>
     */
    public function zonesForCurrency(string $currency): array
    {
        return array_values(array_filter(
            $this->zones(),
            fn (array $zone): bool => $zone['currency'] === strtoupper($currency),
        ));
    }

    /**
     * @return array{id: string, area: string, country_code: string, currency: string, fee: string}|null
     */
    public function findZone(string $id, string $currency): ?array
    {
        foreach ($this->zonesForCurrency($currency) as $zone) {
            if ($zone['id'] === $id) {
                return $zone;
            }
        }

        return null;
    }

    public function fulfillmentTerms(): string
    {
        return $this->settings->all()['store.delivery.terms'] ?? '';
    }

    public function zonesAsText(): string
    {
        return collect($this->zones())
            ->map(fn (array $zone): string => implode(' | ', [
                $zone['area'],
                $zone['country_code'],
                $zone['currency'],
                $zone['fee'],
            ]))
            ->implode("\n");
    }

    public function isConfigured(): bool
    {
        return $this->zones() !== [] && filled($this->fulfillmentTerms());
    }

    public function save(string $zoneLines, string $terms): void
    {
        $zones = [];
        $errors = [];
        $seen = [];

        foreach (preg_split('/\R/', trim($zoneLines)) ?: [] as $lineNumber => $line) {
            if (trim($line) === '') {
                continue;
            }

            $parts = array_map('trim', explode('|', $line));

            if (count($parts) !== 4) {
                $errors[] = 'Line '.($lineNumber + 1).' must use: Area | Country code | Currency | Fee.';

                continue;
            }

            [$area, $countryCode, $currency, $fee] = $parts;
            $countryCode = strtoupper($countryCode);
            $currency = strtoupper($currency);

            if (
                $area === ''
                || mb_strlen($area) > 80
                || preg_match('/\A[A-Z]{2}\z/', $countryCode) !== 1
                || preg_match('/\A[A-Z]{3}\z/', $currency) !== 1
                || preg_match('/\A\d{1,9}(?:\.\d{1,2})?\z/', $fee) !== 1
            ) {
                $errors[] = 'Line '.($lineNumber + 1).' has an invalid area, ISO country/currency code, or non-negative fee.';

                continue;
            }

            $id = Str::slug($area).'-'.strtolower($countryCode).'-'.strtolower($currency);

            if (isset($seen[$id])) {
                $errors[] = 'Each area/country/currency combination must be unique.';

                continue;
            }

            $seen[$id] = true;
            [$whole, $fraction] = array_pad(explode('.', $fee, 2), 2, '0');

            $zones[] = [
                'id' => $id,
                'area' => $area,
                'country_code' => $countryCode,
                'currency' => $currency,
                'fee' => $whole.'.'.str_pad($fraction, 2, '0'),
            ];
        }

        if ($errors !== []) {
            throw ValidationException::withMessages(['delivery_zones' => $errors]);
        }

        $this->settings->putMany([
            'store.delivery.zones' => json_encode($zones, JSON_THROW_ON_ERROR),
            'store.delivery.terms' => trim($terms),
        ]);
    }

    /**
     * @phpstan-assert-if-true array{id: string, area: string, country_code: string, currency: string, fee: string} $zone
     */
    private function isZone(mixed $zone): bool
    {
        return is_array($zone)
            && is_string($zone['id'] ?? null)
            && is_string($zone['area'] ?? null)
            && is_string($zone['country_code'] ?? null)
            && is_string($zone['currency'] ?? null)
            && is_string($zone['fee'] ?? null);
    }
}
