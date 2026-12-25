@extends('layouts/layoutMaster')
@section('title', 'Bülten aboneleri')
@section('content')
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <div>
      <h4 class="mb-0">Bülten aboneleri</h4>
      <small class="text-muted">Footer'daki "Bültenimize abone olun" formundan gelen adresler.</small>
    </div>
    <a href="{{ route('subscribers.export.csv') }}" class="btn btn-outline-primary"><i class="ti ti-download me-1"></i>CSV indir</a>
  </div>
  <form method="GET" class="card card-body py-3 mb-3">
    <div class="d-flex gap-2"><input type="search" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="E-postada ara…"><button class="btn btn-sm btn-primary">Ara</button></div>
  </form>
  <div class="card">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead><tr><th>E-posta</th><th>Kayıt tarihi</th><th class="text-end">İşlem</th></tr></thead>
        <tbody>
          @forelse ($subscribers as $subscriber)
            <tr>
              <td><a href="mailto:{{ $subscriber->email }}">{{ $subscriber->email }}</a></td>
              <td class="text-muted small">{{ $subscriber->created_at?->setTimezone(\App\Support\Site::TIMEZONE)->format('d.m.Y H:i') }}</td>
              <td class="text-end">
                <form method="POST" action="{{ route('subscribers.destroy', $subscriber) }}" class="d-inline" onsubmit="return confirm('Abone silinsin mi?')">
                  @csrf @method('DELETE')
                  <button class="btn btn-sm btn-icon btn-text-danger" title="Sil"><i class="ti ti-trash"></i></button>
                </form>
              </td>
            </tr>
          @empty
            <tr><td colspan="3" class="text-center text-muted py-5">Henüz abone yok.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
  <div class="mt-3">{{ $subscribers->links() }}</div>
@endsection
