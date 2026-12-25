<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\Translation;
use App\Support\DatabaseTranslationLoader;
use App\Support\Locales;
use App\Support\TranslationKeys;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/**
 * Dil Metinleri: sitenin sabit arayüz metinleri (buton, form, menü başlıkları…). Anahtar, şablondaki Türkçe metindir
 * (__('Bilgi Alın')); her dil için karşılığı buradan yazılır. Temel dilde de değer girilirse Türkçe metin değişir.
 */
class AdminTranslationController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('update', Setting::class);

        $codes = Locales::all();
        $keys = TranslationKeys::all();
        $values = Translation::query()->whereIn('language_code', $codes)->get()
            ->groupBy('key')->map(fn ($rows) => $rows->pluck('value', 'language_code')->all());

        $search = mb_strtolower(trim((string) $request->input('search', '')));
        $filter = (string) $request->input('filter', '');
        $rows = collect($keys)->map(fn ($key) => ['key' => $key, 'values' => $values[$key] ?? []])
            ->filter(function ($row) use ($search, $filter, $codes) {
                if ($search !== '' && ! str_contains(mb_strtolower($row['key'].' '.implode(' ', $row['values'])), $search)) {
                    return false;
                }
                if ($filter === 'missing') {
                    foreach ($codes as $code) {
                        if ($code !== Locales::base() && trim((string) ($row['values'][$code] ?? '')) === '') {
                            return true;
                        }
                    }

                    return false;
                }

                return true;
            })->values();

        $page = max(1, (int) $request->input('page', 1));
        $per = 50;
        $paginator = new LengthAwarePaginator($rows->forPage($page, $per)->values(), $rows->count(), $per, $page, [
            'path' => route('translations.index'),
            'query' => $request->only(['search', 'filter']),
        ]);

        return view('admin.translations.index', ['rows' => $paginator, 'codes' => $codes, 'total' => count($keys)]);
    }

    public function update(Request $request)
    {
        $this->authorize('update', Setting::class);
        $codes = Locales::all();
        $rows = (array) $request->input('rows', []);

        // Form, anahtarın sonundaki boşluğu kırpar ("Görsel "): gerçek anahtar listeden bulunur.
        $spaced = collect(TranslationKeys::all())->filter(fn ($key) => $key !== trim($key))->keyBy(fn ($key) => trim($key));

        DB::transaction(function () use ($rows, $codes, $spaced) {
            foreach ($rows as $row) {
                $key = (string) ($row['key'] ?? '');
                $key = $spaced[$key] ?? $key;
                if ($key === '' || mb_strlen($key) > 500) {
                    continue;
                }
                foreach ($codes as $code) {
                    if (! array_key_exists($code, (array) ($row['values'] ?? []))) {
                        continue;
                    }
                    $value = trim((string) $row['values'][$code]);
                    if ($value === '') {
                        Translation::query()->where('key', $key)->where('language_code', $code)->delete();
                    } else {
                        Translation::query()->updateOrCreate(['key' => $key, 'language_code' => $code], ['value' => DatabaseTranslationLoader::withTrailingSpace($key, $value), 'group' => 'site']);
                    }
                }
            }
        });
        DatabaseTranslationLoader::flush();

        return back()->with('success', 'Dil metinleri kaydedildi.');
    }

    /** Şablonlardaki yeni metinleri listeye alır (anahtar listesi önbelleğini yeniler). */
    public function scan()
    {
        $this->authorize('update', Setting::class);
        $found = count(TranslationKeys::all(true));

        return back()->with('success', $found.' metin bulundu.');
    }
}
