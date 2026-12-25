<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Contact;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Response as ResponseFacade;

class AdminContactController extends Controller
{
  protected $redirectTo = '/admin/contacts';

  public function index()
  {
    $this->authorize('view', Contact::class);

    // Süzgeç: ?form=service (form kaynağı: contact | service)
    $form = trim((string) request('form', ''));
    $contacts = Contact::query()
      ->when($form !== '', fn ($q) => $q->where('form_source', $form))
      ->orderBy('created_at', 'desc')
      ->get();
    $filter = $form !== '' ? (new Contact(['form_source' => $form]))->form_source_label : null;

    return view('admin.contacts.list')->with(['contacts' => $contacts, 'filter' => $filter]);
  }

  public function show(Contact $contact)
  {
    $this->authorize('view', $contact);
    if ($contact->read_at === null) {
      $contact->forceFill(['read_at' => now()])->saveQuietly(); // ilk açılışta okundu işaretlenir
    }

    return view('admin.contacts.show')->with('contact', $contact);
  }

  /** Servis talebine eklenen dosyayı indirir (özel depoda durur; yalnızca panelden). */
  public function file(Contact $contact, string $field)
  {
    $this->authorize('view', Contact::class);
    $file = $contact->attachments()[$field] ?? null;
    $path = (string) ($file['path'] ?? '');
    abort_unless($path !== '' && str_starts_with($path, 'form-uploads/') && \Illuminate\Support\Facades\Storage::disk('local')->exists($path), 404);

    return \Illuminate\Support\Facades\Storage::disk('local')->download($path, (string) ($file['name'] ?? basename($path)));
  }

  public function destroy(Contact $contact)
  {
    $this->authorize('delete', $contact);
    $contact->delete();

    return redirect($this->redirectTo)->with('success', __('admin.ContactDeleted'));
  }

  public function exportCsv()
  {
    $this->authorize('view', Contact::class);

    $contacts = Contact::orderBy('created_at', 'desc')->get();

    $filename = 'contacts_export_' . date('Y-m-d_His') . '.csv';

    $headers = [
      'Content-Type' => 'text/csv; charset=UTF-8',
      'Content-Disposition' => 'attachment; filename="' . $filename . '"',
      'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
      'Expires' => '0',
      'Pragma' => 'public',
    ];

    $callback = function () use ($contacts) {
      $file = fopen('php://output', 'w');

      fprintf($file, chr(0xef) . chr(0xbb) . chr(0xbf));

      $cleanData = function ($data) {
        if (is_null($data)) {
          return '';
        }
        $data = (string) $data;
        $data = strip_tags($data);
        $data = str_replace(["\r\n", "\r", "\n"], ' ', $data);
        $data = preg_replace('/\s+/', ' ', $data);
        $data = trim($data);

        // "=", "@" gibi başlayan değerleri Excel formül sayar; ziyaretçinin yazdığı metin formül olarak çalışmasın (telefon hariç).
        return preg_match('/^[=+\-@]/', $data) && ! preg_match('/^\+?[\d\s().\/-]+$/', $data) ? "'".$data : $data;
      };

      $headerRow = [
        'ID',
        __('admin.FullName'),
        __('admin.Email'),
        __('admin.Phone'),
        __('admin.ContactFormSourceLabel'),
        'Konu',
        'Firma',
        'Dil',
        'Sayfa',
        __('admin.Message'),
        __('admin.IP'),
        __('admin.DateSubmitted'),
        'Created At',
      ];
      fputcsv($file, $headerRow, ',', '"');

      foreach ($contacts as $contact) {
        $row = [
          (string) $contact->id,
          $cleanData($contact->full_name),
          $cleanData($contact->email),
          $cleanData($contact->phone_number ?? ''),
          $cleanData($contact->form_source_label),
          $cleanData($contact->subject ?? ''),
          $cleanData($contact->company ?? ''),
          $cleanData($contact->language_code ?? ''),
          $cleanData($contact->url ?? ''),
          $cleanData($contact->message),
          $cleanData($contact->ip ?? ''),
          $contact->created_at->setTimezone(\App\Support\Site::TIMEZONE)->format('d/m/Y H:i'),
          $contact->created_at->setTimezone(\App\Support\Site::TIMEZONE)->toDateTimeString(),
        ];
        fputcsv($file, $row, ',', '"');
      }

      fclose($file);
    };

    return ResponseFacade::stream($callback, 200, $headers);
  }
}
