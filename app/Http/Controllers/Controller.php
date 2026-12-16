<?php

namespace App\Http\Controllers;

use App\Models\Pelatihan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

abstract class Controller
{
    public const PELATIHAN_TABS = [
        'overview',
        'kurikulum',
        'jadwal',
        'laporan',
        'barang',
        'siswa',
    ];

    public static function normalizePelatihanTab(?string $tab): ?string
    {
        if ($tab === 'penilaian') {
            return 'siswa';
        }

        return is_string($tab) && in_array($tab, self::PELATIHAN_TABS, true) ? $tab : null;
    }

    public static function resolvePelatihanTab(Request $request, string $defaultTab = 'overview'): string
    {
        $requestedTab = self::normalizePelatihanTab(is_string($request->input('tab')) ? $request->input('tab') : null);
        if ($requestedTab !== null) {
            return $requestedTab;
        }

        $referer = (string) $request->headers->get('referer', '');
        if ($referer !== '') {
            $queryString = (string) parse_url($referer, PHP_URL_QUERY);
            if ($queryString !== '') {
                parse_str($queryString, $queryParams);
                $refererTab = self::normalizePelatihanTab(is_string($queryParams['tab'] ?? null) ? $queryParams['tab'] : null);
                if ($refererTab !== null) {
                    return $refererTab;
                }
            }
        }

        return self::normalizePelatihanTab($defaultTab) ?? 'overview';
    }

    protected function pelatihanTabUrl(Pelatihan $pelatihan, string $tab = 'overview'): string
    {
        $safeTab = self::normalizePelatihanTab($tab) ?? 'overview';

        return route('pelatihans.show', ['pelatihan' => $pelatihan, 'tab' => $safeTab]);
    }

    protected function redirectToPelatihanTab(Pelatihan $pelatihan, Request $request, string $defaultTab = 'overview'): RedirectResponse
    {
        return redirect()->to($this->pelatihanTabUrl($pelatihan, self::resolvePelatihanTab($request, $defaultTab)));
    }

    protected function withValidationRedirect(string $redirectUrl, callable $callback): mixed
    {
        try {
            return $callback();
        } catch (ValidationException $e) {
            $e->redirectTo($redirectUrl);

            throw $e;
        }
    }

    protected function escapeLike(string $value): string
    {
        return addcslashes($value, '\\%_');
    }
}
