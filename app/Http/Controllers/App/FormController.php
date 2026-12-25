<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Contact;
use App\Notifications\NewContact;
use App\Services\AdminNotifier;
use App\Support\Locales;
use App\Support\Site;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Ön yüz formları: POST /form/contact (bilgi formu) ve /form/service (servis talebi, iki dosya eki).
 * Gelenler Admin > Formlar'da listelenir; yöneticilere bildirim gider. Yanıt JSON'dur (site.js).
 */
class FormController extends Controller
{
    public const KINDS = ['contact', 'service'];

    public function submit(Request $request, string $kind)
    {
        abort_unless(in_array($kind, self::KINDS, true), 404);

        // Gizli "website" alanı dolu geldiyse bottur: başarılı görünür, hiçbir şey kaydedilmez.
        if (trim((string) $request->input('website', '')) !== '') {
            return response()->json(['ok' => true]);
        }

        $key = 'form:'.$kind.':'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return response()->json(['ok' => false, 'message' => __('Çok fazla deneme yaptınız. Lütfen biraz sonra tekrar deneyin.')], 429);
        }
        RateLimiter::hit($key, 600);

        $rules = [
            'ad' => 'required|string|max:150',
            'telefon' => 'required|string|max:40',
            'eposta' => 'required|email|max:150',
            'mesaj' => 'required|string|max:5000',
            'kvkk' => 'accepted',
            'firma' => 'nullable|string|max:150',
            'sehir' => 'nullable|string|max:100',
            'seri' => 'nullable|string|max:100',
            'sayfa' => 'nullable|string|max:250',
        ];
        if ($kind === 'service') {
            $rules['ek1'] = 'nullable|file|mimes:pdf,jpg,jpeg,png|max:3072';
            $rules['ek2'] = 'nullable|file|mimes:pdf,jpg,jpeg,png|max:3072';
        }
        $data = $request->validate($rules, [], [
            'ad' => __('Ad Soyad'), 'telefon' => __('Telefon'), 'eposta' => __('E-posta'), 'mesaj' => __('Mesaj'),
            'kvkk' => __('KVKK Aydınlatma Metni'), 'firma' => __('Firma adı'), 'sehir' => __('Şehir'), 'seri' => __('Makine seri no'),
            'ek1' => __('Ek 1'), 'ek2' => __('Ek 2'),
        ]);

        // "urun" bilgi formunda çoklu (urun[]), serviste tek değerdir.
        $products = collect(Arr::wrap($request->input('urun')))
            ->filter(fn ($v) => is_string($v) && trim($v) !== '')
            ->map(fn ($v) => Str::limit(trim($v), 150, ''))
            ->values()->all();

        // Ekler herkese açık depoya değil özel depoya yazılır; yalnızca panelden indirilir.
        $files = [];
        foreach (['ek1', 'ek2'] as $field) {
            if ($kind === 'service' && $request->hasFile($field)) {
                $file = $request->file($field);
                $files[$field] = [
                    'path' => $file->storeAs('form-uploads', now()->format('Ymd-His').'-'.Str::random(6).'.'.strtolower($file->getClientOriginalExtension()), 'local'),
                    'name' => Str::limit((string) $file->getClientOriginalName(), 120, ''),
                ];
            }
        }

        $lang = Locales::current();
        $contact = new Contact;
        $contact->form_source = $kind;
        $contact->full_name = $data['ad'];
        $contact->email = $data['eposta'];
        $contact->phone_number = $data['telefon'];
        $contact->company = $data['firma'] ?? null;
        $contact->subject = $products ? Str::limit(implode(', ', $products), 120, '') : null;
        $contact->message = $data['mesaj'];
        $contact->language_code = $lang;
        $contact->url = Str::limit((string) ($data['sayfa'] ?? url()->previous()), 250, '');
        $contact->ip = $request->ip();
        $contact->meta = array_filter([
            'products' => $products ? implode(', ', $products) : null,
            'city' => $data['sehir'] ?? null,
            'serial' => $data['seri'] ?? null,
            'files' => $files ?: null,
            'kvkk' => 'Onaylandı ('.now(Site::TIMEZONE)->format('d.m.Y H:i').')',
            'language' => Locales::isBase($lang) ? null : Locales::adminName($lang),
            'referrer' => $request->headers->get('referer'),
        ], fn ($v) => $v !== null && $v !== '' && $v !== []);
        $contact->save();

        try {
            AdminNotifier::send(new NewContact($contact));
        } catch (\Throwable $e) {
            // Bildirim gitmese de talep kaydedildi; ziyaretçiye hata gösterilmez.
            Log::warning('Form bildirimi gönderilemedi', ['contact_id' => $contact->id, 'error' => $e->getMessage()]);
        }

        return response()->json(['ok' => true, 'message' => __('Teşekkürler, talebiniz alındı. En kısa sürede sizi arayacağız.')]);
    }
}
