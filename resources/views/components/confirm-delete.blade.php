{{-- Form tersembunyi, dikirim oleh tombol .btn-delete setelah dikonfirmasi lewat SweetAlert2. --}}
<form id="delete-form" method="POST" hidden>
    @csrf
    @method('DELETE')
</form>
