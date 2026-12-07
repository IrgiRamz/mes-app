// Setiap <table data-datatable> otomatis menjadi DataTable (cari, urut, halaman).
document.querySelectorAll('table[data-datatable]').forEach((table) => {
    new DataTable(table, {
        pageLength: 10,
        order: [[0, table.dataset.sort || 'asc']],
        language: {
            search: 'Cari:',
            lengthMenu: 'Tampilkan _MENU_ data',
            info: 'Menampilkan _START_ - _END_ dari _TOTAL_ data',
            infoEmpty: 'Tidak ada data',
            infoFiltered: '(disaring dari _MAX_ data)',
            emptyTable: 'Belum ada data.',
            zeroRecords: 'Data tidak ditemukan.',
        },
    });
});
