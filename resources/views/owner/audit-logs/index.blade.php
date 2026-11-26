@extends('layouts.owner')

@section('title', 'Riwayat Aktivitas Sistem — Owner')

@section('content')
<section class="owner-dashboard-page owner-audit-page" aria-labelledby="ownerAuditTitle">
    <nav class="workspace-breadcrumb" aria-label="Breadcrumb">
        <a href="{{ route('owner.dashboard') }}">Owner</a>
        <span aria-hidden="true">/</span>
        <span>Riwayat Aktivitas</span>
    </nav>

    <header class="owner-dashboard-header">
        <div>
            <p class="owner-recap-eyebrow">OWNER / AUDIT TRAIL</p>
            <h1 id="ownerAuditTitle">Riwayat aktivitas sistem</h1>
            <p>Catatan transparan setiap aksi penting pada produk, periode PO, verifikasi pembayaran, perubahan status pesanan, dan pembatalan.</p>
        </div>
        <div class="owner-dashboard-header-actions">
            <span class="audit-total-pill">
                <i class="bi bi-shield-check" aria-hidden="true"></i>
                {{ number_format($logs->total(), 0, ',', '.') }} catatan tercatat
            </span>
        </div>
    </header>

    <section class="owner-dashboard-panel owner-audit-filter-panel" aria-label="Filter riwayat aktivitas">
        <form action="{{ route('owner.audit-logs.index') }}" method="GET" class="owner-audit-filter-form">
            <div class="owner-audit-filter-search">
                <label for="auditSearch">Cari aktivitas</label>
                <input type="search" id="auditSearch" name="search" class="form-control" value="{{ request('search') }}" placeholder="Nama pengguna, event, entitas, atau IP..." maxlength="100">
            </div>
            <div>
                <label for="auditEvent">Jenis aksi</label>
                <select id="auditEvent" name="event" class="form-select">
                    <option value="">Semua aksi</option>
                    @foreach($eventTypes as $eventType)
                        <option value="{{ $eventType }}" {{ request('event') === $eventType ? 'selected' : '' }}>{{ $eventType }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="auditActor">Pelaku (Aktor)</label>
                <select id="auditActor" name="actor_id" class="form-select">
                    <option value="">Semua pengguna</option>
                    @foreach($actors as $actor)
                        <option value="{{ $actor->id }}" {{ (string) request('actor_id') === (string) $actor->id ? 'selected' : '' }}>
                            {{ $actor->name }} ({{ ucfirst($actor->role) }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="owner-audit-filter-actions">
                <button type="submit" class="btn btn-dark">Terapkan</button>
                @if(request('search') || request('event') || request('actor_id'))
                    <a href="{{ route('owner.audit-logs.index') }}" class="btn btn-outline-secondary">Reset</a>
                @endif
            </div>
        </form>
    </section>

    <section class="owner-dashboard-panel p-0 overflow-hidden" aria-label="Tabel catatan audit">
        <div class="table-responsive">
            <table class="table align-middle mb-0 owner-audit-table">
                <thead>
                    <tr>
                        <th scope="col">Waktu (WIB)</th>
                        <th scope="col">Pelaku</th>
                        <th scope="col">Aksi</th>
                        <th scope="col">Entitas</th>
                        <th scope="col">Detail Perubahan</th>
                        <th scope="col">Alamat IP</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                        <tr>
                            <td class="text-nowrap">
                                <strong class="d-block">{{ $log->created_at?->copy()->timezone('Asia/Jakarta')->format('d M Y') ?? '—' }}</strong>
                                <small class="text-muted">{{ $log->created_at?->copy()->timezone('Asia/Jakarta')->format('H:i:s') ?? '' }} WIB</small>
                            </td>
                            <td>
                                @if($log->actor)
                                    <strong class="d-block">{{ $log->actor->name }}</strong>
                                    <span class="audit-role-chip">{{ ucfirst($log->actor->role) }}</span>
                                @else
                                    <span class="text-muted">Sistem</span>
                                @endif
                            </td>
                            <td>
                                <span class="audit-event-badge">{{ $log->eventLabel() }}</span>
                                <code class="d-block small text-muted mt-1">{{ $log->event }}</code>
                            </td>
                            <td class="text-nowrap">
                                <span class="fw-semibold">{{ $log->subjectShortName() }}</span>
                                @if($log->subject_id)
                                    <span class="text-muted">#{{ $log->subject_id }}</span>
                                @endif
                            </td>
                            <td>
                                @if($log->before_state || $log->after_state)
                                    <details class="audit-diff-details">
                                        <summary>Lihat payload data</summary>
                                        <div class="audit-diff-grid">
                                            @if($log->before_state)
                                                <div>
                                                    <span class="audit-diff-label">Sebelum</span>
                                                    <pre class="audit-diff-pre">{{ json_encode($log->before_state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                                </div>
                                            @endif
                                            @if($log->after_state)
                                                <div>
                                                    <span class="audit-diff-label">Sesudah</span>
                                                    <pre class="audit-diff-pre">{{ json_encode($log->after_state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                                </div>
                                            @endif
                                        </div>
                                    </details>
                                @else
                                    <span class="text-muted small">—</span>
                                @endif
                            </td>
                            <td class="text-nowrap small text-muted">{{ $log->ip_address ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                <i class="bi bi-shield-check d-block fs-3 mb-2" aria-hidden="true"></i>
                                Belum ada catatan aktivitas yang sesuai dengan filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    @if($logs->hasPages())
        <nav aria-label="Navigasi halaman riwayat aktivitas">
            {{ $logs->links() }}
        </nav>
    @endif
</section>
@endsection
