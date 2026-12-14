@extends('adminlte::page')

@section('title', 'Manajemen Pengguna')

@section('content_header')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h1 class="h4 mb-0 fw-semibold">Manajemen Pengguna Sistem</h1>
            <small class="text-muted">Kelola akun <strong>Admin / Kurikulum</strong> dan <strong>Kepala Sekolah</strong>. Untuk tenaga pendidik, kelola melalui menu <a href="{{ route('admin.teachers.index') }}">Data Guru</a>.</small>
        </div>
        <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#createUserModal">
            <i class="bi bi-person-plus me-1"></i> Tambah Pengguna
        </button>
    </div>
@stop

@section('content')
    @include('partials.alerts')

    <div class="card card-outline card-primary shadow-sm">
        <div class="card-header">
            <form method="GET" class="row g-2 align-items-center">
                <div class="col-md-4">
                    <input type="text" name="q" class="form-control form-control-sm" placeholder="Cari nama, NIP, atau email..." value="{{ $search }}">
                </div>
                <div class="col-6 col-md-3">
                    <select name="role" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">Semua Peran (Admin & Kepsek)</option>
                        @foreach ($roles as $role)
                            <option value="{{ $role->value }}" @selected($roleFilter === $role->value)>{{ $role->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-3">
                    <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">Semua Status</option>
                        <option value="active" @selected($statusFilter === 'active')>Aktif</option>
                        <option value="inactive" @selected($statusFilter === 'inactive')>Nonaktif</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-1">
                    <button type="submit" class="btn btn-sm btn-primary flex-fill"><i class="bi bi-search me-1"></i> Filter</button>
                    <a href="{{ route('admin.users.index') }}" class="btn btn-sm btn-outline-secondary" title="Reset Filter"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
        <div class="bulk-action-bar d-none d-flex flex-wrap align-items-center justify-content-between gap-2" data-bulk-bar="users">
            <div class="d-flex align-items-center gap-2 small fw-semibold">
                <i class="bi bi-check2-square"></i>
                <span><strong data-bulk-count="users">0</strong> pengguna dipilih</span>
                <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" data-bulk-clear="users">
                    <i class="bi bi-x-lg me-1"></i> Batal Pilih
                </button>
            </div>
            <form action="{{ route('admin.users.bulk-action') }}" method="POST" data-bulk-form="users" class="d-flex flex-wrap align-items-center gap-2">
                @csrf
                <input type="hidden" name="action" value="">
                <button type="submit" class="btn btn-sm btn-success" data-bulk-trigger="users" data-bulk-action="activate" data-bulk-confirm="Aktifkan :count akun pengguna terpilih?">
                    <i class="bi bi-check-circle me-1"></i> Aktifkan
                </button>
                <button type="submit" class="btn btn-sm btn-secondary" data-bulk-trigger="users" data-bulk-action="deactivate" data-bulk-confirm="Nonaktifkan :count akun pengguna terpilih?">
                    <i class="bi bi-slash-circle me-1"></i> Nonaktifkan
                </button>
                <button type="submit" class="btn btn-sm btn-danger" data-bulk-trigger="users" data-bulk-action="delete" data-bulk-confirm="Hapus permanen :count akun pengguna terpilih?">
                    <i class="bi bi-trash me-1"></i> Hapus Terpilih
                </button>
            </form>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width: 38px;" class="text-center">
                                <input type="checkbox" class="form-check-input" data-bulk-all="users" title="Pilih semua pengguna (selain akun Anda)">
                            </th>
                            <th style="width: 48px;" class="text-center">No</th>
                            <th>Nama & NIP</th>
                            <th>Email Login</th>
                            <th>No. WhatsApp</th>
                            <th>Peran</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($users as $user)
                            <tr>
                                <td class="text-center">
                                    @if (auth()->id() !== $user->id)
                                        <input type="checkbox" class="form-check-input" data-bulk-item="users" value="{{ $user->id }}">
                                    @else
                                        <i class="bi bi-person-lock text-muted small" title="Akun Anda sendiri"></i>
                                    @endif
                                </td>
                                <td class="text-center text-muted small">{{ ($users->firstItem() ?? 1) + $loop->index }}</td>
                                <td>
                                    <div class="fw-semibold">
                                        {{ $user->name }}
                                        @if (auth()->id() === $user->id)
                                            <span class="badge badge-neutral ms-1">Anda</span>
                                        @endif
                                    </div>
                                    <small class="text-muted">NIP: {{ $user->nip ?? '-' }}</small>
                                </td>
                                <td>{{ $user->email }}</td>
                                <td class="font-monospace small">{{ $user->phone ?? '-' }}</td>
                                <td><span class="badge {{ $user->role->badgeClass() }}">{{ $user->role->label() }}</span></td>
                                <td>
                                    <span class="badge {{ $user->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">
                                        {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="text-end text-nowrap">
                                    <button type="button"
                                        class="btn btn-sm btn-outline-warning"
                                        data-bs-toggle="modal"
                                        data-bs-target="#editManagedUserModal"
                                        data-action="{{ route('admin.users.update', $user) }}"
                                        data-name="{{ $user->name }}"
                                        data-nip="{{ $user->nip ?? '' }}"
                                        data-phone="{{ $user->phone ?? '' }}"
                                        data-email="{{ $user->email }}"
                                        data-role="{{ $user->role->value }}"
                                        data-active="{{ $user->is_active ? '1' : '0' }}"
                                        title="Edit Pengguna">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    @if (auth()->id() !== $user->id)
                                        <form action="{{ route('admin.users.destroy', $user) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus akun pengguna ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus Pengguna"><i class="bi bi-trash"></i></button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center text-muted py-4">Belum ada data pengguna sesuai filter.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="small text-muted">
                @if ($users->total() > 0)
                    Menampilkan <strong>{{ $users->firstItem() }}</strong>–<strong>{{ $users->lastItem() }}</strong> dari <strong>{{ $users->total() }}</strong> pengguna
                @else
                    Menampilkan 0 pengguna
                @endif
            </div>
            @if ($users->hasPages())
                <div>{{ $users->links() }}</div>
            @endif
        </div>
    </div>

    {{-- Reusable Edit Managed User Modal --}}
    <div class="modal fade" id="editManagedUserModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form id="editManagedUserForm" method="POST" class="modal-content shadow">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title fw-semibold"><i class="bi bi-pencil-square me-2 text-warning"></i>Edit Akun Pengguna</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nama Lengkap + Gelar <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="editManagedName" class="form-control" required>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">NIP</label>
                            <input type="text" name="nip" id="editManagedNip" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">No. WhatsApp</label>
                            <input type="text" name="phone" id="editManagedPhone" class="form-control">
                        </div>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-7">
                            <label class="form-label fw-semibold">Email Login <span class="text-danger">*</span></label>
                            <input type="email" name="email" id="editManagedEmail" class="form-control" required>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label fw-semibold">Peran <span class="text-danger">*</span></label>
                            <select name="role" id="editManagedRole" class="form-select" required>
                                @foreach ($roles as $role)
                                    <option value="{{ $role->value }}">{{ $role->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Password Baru (Opsional)</label>
                        <input type="password" name="password" id="editManagedPassword" class="form-control" placeholder="Kosongkan jika tidak diubah">
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="editManagedActive">
                        <label class="form-check-label" for="editManagedActive">Akun Aktif</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal fade" id="createUserModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form action="{{ route('admin.users.store') }}" method="POST" class="modal-content shadow">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-semibold"><i class="bi bi-person-plus me-2 text-primary"></i>Tambah Akun Pengguna (Admin / Kepsek)</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nama Lengkap + Gelar <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">NIP</label>
                            <input type="text" name="nip" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">No. WhatsApp</label>
                            <input type="text" name="phone" class="form-control" placeholder="0812xxxx / 62812xxxx">
                        </div>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-7">
                            <label class="form-label fw-semibold">Email Login <span class="text-danger">*</span></label>
                            <input type="email" name="email" class="form-control" required>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label fw-semibold">Peran <span class="text-danger">*</span></label>
                            <select name="role" class="form-select" required>
                                @foreach ($roles as $role)
                                    <option value="{{ $role->value }}">{{ $role->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Kata Sandi <span class="text-danger">*</span></label>
                        <input type="password" name="password" class="form-control" minlength="6" required>
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="createManagedActive" checked>
                        <label class="form-check-label" for="createManagedActive">Akun Aktif</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Simpan Pengguna</button>
                </div>
            </form>
        </div>
    </div>
@stop

@section('js')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const editModal = document.getElementById('editManagedUserModal');
    if (!editModal) return;

    editModal.addEventListener('show.bs.modal', function (event) {
        const btn = event.relatedTarget;
        if (!btn) return;

        document.getElementById('editManagedUserForm').action = btn.dataset.action;
        document.getElementById('editManagedName').value = btn.dataset.name || '';
        document.getElementById('editManagedNip').value = btn.dataset.nip || '';
        document.getElementById('editManagedPhone').value = btn.dataset.phone || '';
        document.getElementById('editManagedEmail').value = btn.dataset.email || '';
        document.getElementById('editManagedRole').value = btn.dataset.role || 'admin';
        document.getElementById('editManagedPassword').value = '';
        document.getElementById('editManagedActive').checked = btn.dataset.active === '1';
    });
});
</script>
@stop
