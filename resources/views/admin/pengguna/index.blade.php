@extends('layouts.admin')

@section('title', 'Manajemen Pengguna - Admin')

@php
    // Preserve the active filters, but reset pagination on tab switches.
    $filterQuery = request()->only(['search', 'status', 'activity_date']);
    $listQuery = array_merge($filterQuery, ['tab' => $tab]);
    if (request()->filled('page')) {
        $listQuery['page'] = request('page');
    }

    // Only the staff tab can request a create form. Reopen it on validation
    // errors from account creation so the admin can correct the submitted data.
    $showCreate = $tab === 'petugas' && (
        request()->boolean('create')
        || $errors->hasAny(['name', 'email', 'phone', 'password', 'password_confirmation'])
    );

    $tabs = [
        'wisatawan' => ['label' => 'Wisatawan', 'count' => $jumlahWisatawan],
        'petugas' => ['label' => 'Petugas', 'count' => $jumlahPetugas],
    ];
    $hasFilters = request()->filled('search') || request()->filled('status') || request()->filled('activity_date');
@endphp

@push('styles')
<style>
    .um-page {
        --um-green: #064631;
        --um-ink: #173D30;
        --um-muted: #74877B;
        --um-border: #DCE5DE;
        --um-light: #E9F0EB;
        max-width: 1500px; margin-inline: auto; color: var(--um-ink);
    }
    .um-header {
        display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center;
        gap: 12px; padding-bottom: 12px; margin-bottom: 14px; border-bottom: 1px solid #D4DED7;
    }
    .um-kicker {
        margin: 0 0 5px; font-size: 10px; font-weight: 700; text-transform: uppercase;
        letter-spacing: .15em; color: #668977;
    }
    .um-header h1 { font-size: 23px; line-height: 1.3; font-weight: 500; margin: 0; }
    .um-subtitle { margin: 7px 0 0; color: var(--um-muted); font-size: 11px; }
    .um-panel { background: #fff; border: 1px solid var(--um-border); border-radius: 0; box-shadow: none; }
    .um-btn {
        display: inline-flex; align-items: center; justify-content: center; gap: 5px;
        text-decoration: none; cursor: pointer; min-height: 32px; padding: 6px 11px;
        border: 1px solid #CBD9CF; border-radius: 0; background: white; color: #355D47;
        font-size: 11px; line-height: 1.3; font-weight: 600; white-space: nowrap;
    }
    .um-btn:hover { background: #EAF2EC; }
    .um-btn-primary { background: var(--um-green); color: white; border-color: var(--um-green); }
    .um-btn-primary:hover { background: #237052; border-color: #237052; }
    .um-btn-small { min-height: 25px; padding: 4px 7px; font-size: 10px; font-weight: 500; }
    .um-btn-warn { border-color: #E0CDAF; color: #95682B; }
    .um-btn-warn:hover { background: #FFF7EA; }
    .um-alert { margin-bottom: 12px; padding: 10px 14px; font-size: 12px; border: 1px solid #CDE5D2; background: #F0F8F1; color: #287044; }
    .um-alert-error { border-color: #E9C9C9; background: #FFF3F3; color: #9A3535; }
    .um-alert ul { margin: 4px 0 0; padding-left: 18px; list-style: disc; }
    .um-create, .um-filter { margin-bottom: 13px; padding: 14px; }
    .um-create-head {
        display:flex; align-items: flex-start; justify-content: space-between; gap: 12px;
        padding-bottom: 10px; margin-bottom: 13px; border-bottom: 1px solid #E2E9E4;
    }
    .um-create-head h2 { margin: 0; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: .05em; }
    .um-create-head p { margin: 4px 0 0; color: var(--um-muted); font-size: 10px; }
    .um-form-grid { display:grid; grid-template-columns: minmax(0, 1fr); gap: 12px; }
    .um-field { min-width: 0; }
    .um-label { display: block; margin: 0 0 5px; font-size: 10px; font-weight: 600; color: #526D5E; }
    .um-input {
        display: block; height: 34px; width: 100%; box-sizing: border-box; min-width: 0;
        padding: 6px 10px; border: 1px solid #D4DED7; border-radius: 0;
        background: #fff; color: #405A4D; font-size: 11px;
    }
    .um-input::placeholder { color: #85938B; }
    .um-page :is(a, button, input, select):focus-visible, .um-dialog :is(button, select):focus-visible {
        outline: 2px solid #6D9C7B; outline-offset: 2px;
    }
    .um-input:focus { border-color: #6D9C7B; }
    .um-create-actions { display:flex; align-items:center; flex-wrap:wrap; gap: 7px; margin-top: 14px; }
    .um-search { display: flex; }
    .um-search .um-input { border-right: 0; }
    .um-search-btn { flex: 0 0 34px; padding: 0; height: 34px; border-color: #D4DED7; }
    .um-search-btn svg { width: 15px; height: 15px; }
    .um-filter-reset { margin-top: 8px; display: flex; justify-content: flex-end; }
    .um-reset { font-size: 10px; color: #355D47; text-decoration: underline; }
    .um-tabs { display: flex; gap: 8px; align-items: end; border-bottom: 1px solid #DCE5DE; margin-bottom: 10px; }
    .um-tab {
        display: inline-flex; align-items: center; gap: 5px; padding: 10px 14px 8px;
        border-bottom: 2px solid transparent; margin-bottom: -1px;
        color: #829188; font-weight: 500; font-size: 11px; text-decoration: none;
    }
    .um-tab:hover { background: #E9F0EB; color: #315B46; }
    .um-tab-active { color: var(--um-green); border-bottom-color: #315B46; font-weight: 700; }
    .um-count { color: #718078; background: #E9F0EB; font-size: 9px; line-height: 1.2; padding: 2px 5px; }
    .um-table-wrap { overflow-x: auto; }
    .um-table { width: 100%; min-width: 790px; border-collapse: collapse; table-layout: auto; text-align:left; }
    .um-table th, .um-table td { border: 1px solid #E2E9E4; padding: 10px 11px; vertical-align: middle; }
    .um-table th { background: #E9F0EB; color: #415C4D; font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; white-space: nowrap; }
    .um-table td { color: #405A4D; font-size: 11px; line-height: 1.4; overflow-wrap: anywhere; }
    .um-table td:first-child { font-weight: 600; color: #173D30; }
    .um-table tbody tr:hover { background: #F8FAF8; }
    .um-status { display:inline-block; padding: 4px 7px; font-size: 10px; font-weight: 600; white-space: nowrap; }
    .um-status-active { color: #287044; background: #E0F1E5; }
    .um-status-inactive { color: #718076; background: #F0F2F0; }
    .um-actions { display:flex; gap: 5px; align-items:center; white-space: nowrap; }
    .um-actions form { margin: 0; }
    .um-empty { text-align: center; padding: 30px 12px !important; color: #819187 !important; font-weight: 400 !important; }
    .um-pagination { padding: 10px 13px; border-top: 1px solid #E2E9E4; }
    .um-dialog {
        position: fixed; inset: 0; margin: auto; width: min(400px, calc(100% - 32px));
        max-width: 100%; padding: 19px; background: white; color: #173D30;
        border: 1px solid #CBD9CF; border-radius: 0; box-sizing: border-box;
    }
    .um-dialog::backdrop { background: rgba(11,55,45,.45); }
    .um-dialog h2 { font-size: 16px; font-weight: 600; margin: 0 0 8px; }
    .um-dialog p { font-size: 12px; margin: 0 0 16px; color: #74877B; overflow-wrap: anywhere; }
    @media (min-width: 768px) {
        .um-form-grid { grid-template-columns: repeat(3, minmax(0,1fr)); }
    }
    @media (max-width: 480px) {
        .um-header h1 { font-size: 20px; }
        .um-tab { padding-inline: 10px; }
    }
</style>
@endpush

@section('content')
<div class="um-page">

    {{-- HEADER: Tambah Pengguna is only available on the Petugas tab. --}}
    <header class="um-header">
        <div>
            <p class="um-kicker">Administrasi Kebun Raya Mangrove</p>
            <h1>Manajemen Pengguna</h1>
            <p class="um-subtitle">Kelola akun wisatawan dan petugas.</p>
        </div>

        @if ($tab === 'petugas')
            <a href="{{ route('admin.pengguna.index', array_merge($listQuery, ['create' => 1])) }}"
               class="um-btn um-btn-primary"
               @if($showCreate) aria-current="true" @endif>
                + Tambah Pengguna
            </a>
        @endif
    </header>

    {{-- FEEDBACK --}}
    @if (session('success'))
        <div class="um-alert" role="status">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="um-alert um-alert-error" role="alert">{{ session('error') }}</div>
    @endif
    @if ($errors->any())
        <div class="um-alert um-alert-error" role="alert">
            <strong>Periksa kembali input:</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- FORM CREATE: not rendered until the staff-only button is clicked. --}}
    @if ($showCreate)
        <section class="um-panel um-create" aria-labelledby="staff-create-heading">
            <div class="um-create-head">
                <div>
                    <h2 id="staff-create-heading">Tambah Akun Petugas</h2>
                    <p>Buat akun baru khusus petugas Kebun Raya Mangrove.</p>
                </div>
                <a href="{{ route('admin.pengguna.index', $listQuery) }}" class="um-reset">Tutup</a>
            </div>
            <form id="staff-create-form" action="{{ route('admin.pengguna.store') }}" method="POST">
                @csrf
                <div class="um-form-grid">
                    <div class="um-field">
                        <label class="um-label" for="staff-name">Nama Lengkap *</label>
                        <input class="um-input" type="text" id="staff-name" name="name"
                               value="{{ old('name') }}" maxlength="255" required placeholder="Nama petugas" autocomplete="off">
                    </div>
                    <div class="um-field">
                        <label class="um-label" for="staff-email">Email *</label>
                        <input class="um-input" type="email" id="staff-email" name="email"
                               value="{{ old('email') }}" maxlength="255" required placeholder="petugas@email.com" autocomplete="off">
                    </div>
                    <div class="um-field">
                        <label class="um-label" for="staff-phone">Nomor Telepon</label>
                        <input class="um-input" type="tel" id="staff-phone" name="phone"
                               value="{{ old('phone') }}" maxlength="20" placeholder="08xxxxxxxxxx" autocomplete="off">
                    </div>
                    <div class="um-field">
                        <label class="um-label" for="staff-password">Password *</label>
                        <input class="um-input" type="password" id="staff-password" name="password"
                               required minlength="8" placeholder="Minimal 8 karakter" autocomplete="new-password">
                    </div>
                    <div class="um-field">
                        <label class="um-label" for="staff-password-confirmation">Konfirmasi Password *</label>
                        <input class="um-input" type="password" id="staff-password-confirmation"
                               name="password_confirmation" required minlength="8" placeholder="Ulangi password" autocomplete="new-password">
                    </div>
                    <div class="um-field">
                        <label class="um-label" for="staff-role-display">Role</label>
                        {{-- Display only; the controller sets role='petugas' regardless of request data. --}}
                        <input class="um-input" type="text" id="staff-role-display" value="Petugas" readonly>
                    </div>
                </div>
                <div class="um-create-actions">
                    <button type="submit" class="um-btn um-btn-primary">Simpan Pengguna</button>
                    <a href="{{ route('admin.pengguna.index', $listQuery) }}" class="um-btn">Batal</a>
                </div>
            </form>
        </section>
    @endif

    {{-- FILTER --}}
    <div class="um-panel um-filter">
        <form id="user-filter-form" method="GET" action="{{ route('admin.pengguna.index') }}">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <div class="um-form-grid">
                <div class="um-field">
                    <label for="filter-search" class="um-label">Cari Pengguna</label>
                    <div class="um-search">
                        <input class="um-input" id="filter-search" type="search" name="search"
                               value="{{ request('search') }}" placeholder="Nama / email / no. telepon">
                        <button type="submit" class="um-btn um-search-btn" aria-label="Cari pengguna">
                            <x-admin-icon name="search" />
                        </button>
                    </div>
                </div>

                <div class="um-field">
                    <label for="filter-status" class="um-label">Status</label>
                    <select class="um-input" id="filter-status" name="status" data-auto-filter>
                        <option value="">Semua</option>
                        <option value="1" @selected((string) request('status') === '1')>Aktif</option>
                        <option value="0" @selected((string) request('status') === '0')>Nonaktif</option>
                    </select>
                </div>

                <div class="um-field">
                    <label for="filter-activity" class="um-label">Aktivitas Terakhir</label>
                    <input class="um-input" id="filter-activity" type="date" name="activity_date"
                           value="{{ request('activity_date') }}" data-auto-filter>
                </div>
            </div>

            @if ($hasFilters)
                <div class="um-filter-reset">
                    <a class="um-reset" href="{{ route('admin.pengguna.index', ['tab' => $tab]) }}">Reset filter</a>
                </div>
            @endif

            <noscript>
                <div class="um-create-actions">
                    <button type="submit" class="um-btn um-btn-primary">Terapkan Filter</button>
                </div>
            </noscript>
        </form>
    </div>

    {{-- TAB NAVIGATION --}}
    <nav class="um-tabs" aria-label="Jenis pengguna">
        @foreach ($tabs as $value => $option)
            <a href="{{ route('admin.pengguna.index', array_merge($filterQuery, ['tab' => $value])) }}"
               class="um-tab {{ $tab === $value ? 'um-tab-active' : '' }}"
               @if ($tab === $value) aria-current="page" @endif>
                {{ $option['label'] }}
                <span class="um-count">{{ $option['count'] }}</span>
            </a>
        @endforeach
    </nav>

    {{-- TABLE --}}
    <section class="um-panel" aria-label="Daftar Pengguna">
        <div class="um-table-wrap">
            <table class="um-table">
                <thead>
                    <tr>
                        <th scope="col">Nama</th>
                        <th scope="col">Email</th>
                        <th scope="col">No. Telepon</th>
                        <th scope="col">Role</th>
                        <th scope="col">Status</th>
                        <th scope="col">Aktivitas Terakhir</th>
                        <th scope="col">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($pengguna as $user)
                        <tr>
                            <td>{{ $user->name }}</td>
                            <td>{{ $user->email }}</td>
                            <td>{{ $user->phone ?? '—' }}</td>
                            <td>{{ ucfirst($user->role) }}</td>
                            <td>
                                <span class="um-status {{ $user->is_active ? 'um-status-active' : 'um-status-inactive' }}">
                                    {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td>
                                @if ($user->last_activity)
                                    {{ date('d M Y', $user->last_activity) }}
                                @else
                                    <span title="Belum ada aktivitas">—</span>
                                @endif
                            </td>
                            <td>
                                <div class="um-actions">
                                    <a href="{{ route('admin.pengguna.show', $user->id) }}" class="um-btn um-btn-small">Lihat</a>

                                    @if ($user->role !== 'admin')
                                        <button type="button" class="um-btn um-btn-small"
                                                data-edit-role
                                                data-action="{{ route('admin.pengguna.update-role', $user->id) }}"
                                                data-current-role="{{ $user->role }}"
                                                data-user-name="{{ $user->name }}">
                                            Edit Role
                                        </button>

                                        <form action="{{ route('admin.pengguna.update-status', $user->id) }}"
                                              method="POST"
                                              onsubmit="return confirm('Apakah Anda yakin ingin {{ $user->is_active ? 'menonaktifkan' : 'mengaktifkan' }} akun ini?')">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="um-btn um-btn-small {{ $user->is_active ? 'um-btn-warn' : '' }}">
                                                {{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="um-empty">Tidak ada pengguna {{ $tab }} yang sesuai dengan filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($pengguna->hasPages())
            <div class="um-pagination">{{ $pengguna->links() }}</div>
        @endif
    </section>

    {{-- Single role editor, only opened by the relevant row's Edit Role button. --}}
    <dialog class="um-dialog" id="edit-role-dialog" aria-labelledby="edit-role-heading">
        <h2 id="edit-role-heading">Edit Role</h2>
        <p id="edit-role-user"></p>
        <form id="edit-role-form" method="POST">
            @csrf
            @method('PATCH')
            <label for="edit-role-select" class="um-label">Role Pengguna</label>
            <select class="um-input" name="role" id="edit-role-select" required>
                <option value="wisatawan">Wisatawan</option>
                <option value="petugas">Petugas</option>
            </select>
            <div class="um-create-actions">
                <button type="submit" class="um-btn um-btn-primary">Simpan Perubahan</button>
                <button type="button" id="cancel-edit-role" class="um-btn">Batal</button>
            </div>
        </form>
    </dialog>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const filterForm = document.getElementById('user-filter-form');
    filterForm.querySelectorAll('[data-auto-filter]').forEach(input => {
        input.addEventListener('change', () => filterForm.requestSubmit());
    });

    const roleDialog = document.getElementById('edit-role-dialog');
    const roleForm = document.getElementById('edit-role-form');
    const roleSelect = document.getElementById('edit-role-select');
    const originalRole = { value: null };

    document.querySelectorAll('[data-edit-role]').forEach(button => {
        button.addEventListener('click', () => {
            roleForm.action = button.dataset.action;
            originalRole.value = button.dataset.currentRole;
            roleSelect.value = originalRole.value;
            document.getElementById('edit-role-user').textContent = button.dataset.userName;
            roleDialog.showModal();
        });
    });

    document.getElementById('cancel-edit-role').addEventListener('click', () => roleDialog.close());

    roleForm.addEventListener('submit', event => {
        if (roleSelect.value === originalRole.value) {
            event.preventDefault();
            roleDialog.close();
            return;
        }
        if (!window.confirm('Apakah Anda yakin ingin mengubah role pengguna ini?')) {
            event.preventDefault();
        }
    });
});
</script>
@endpush
