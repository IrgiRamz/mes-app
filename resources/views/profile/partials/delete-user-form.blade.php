<x-card title="Hapus Akun">
    <p class="text-muted">Akun yang dihapus tidak dapat dikembalikan.</p>
    <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#delete-account">Hapus Akun</button>
</x-card>
<x-modal id="delete-account" title="Hapus Akun" :show="$errors->userDeletion->isNotEmpty()">
    <form method="POST" action="{{ route('profile.destroy') }}">
        @csrf
        @method('DELETE')
        <div class="modal-body">
            <x-form.input name="password" id="delete_password" type="password" label="Masukkan password untuk konfirmasi" bag="userDeletion" />
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-danger">Hapus Akun</button>
        </div>
    </form>
</x-modal>
