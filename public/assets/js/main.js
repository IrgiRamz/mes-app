(function () {
    const html = document.documentElement;
    const hamburger = document.getElementById('topnav-hamburger-icon');
    const overlay = document.querySelector('.vertical-overlay');

    const fitSidebar = () => {
        const width = window.innerWidth;
        html.setAttribute('data-sidebar-size', width > 767 && width < 1025 ? 'sm' : 'lg');
        if (width > 767) document.body.classList.remove('vertical-sidebar-enable');
    };

    if (hamburger) {
        fitSidebar();
        window.addEventListener('resize', fitSidebar);
        hamburger.addEventListener('click', () => {
            if (window.innerWidth <= 767) {
                html.setAttribute('data-sidebar-size', 'lg');
                document.body.classList.toggle('vertical-sidebar-enable');
            } else {
                html.setAttribute('data-sidebar-size', html.getAttribute('data-sidebar-size') === 'lg' ? 'sm' : 'lg');
            }
        });
        overlay?.addEventListener('click', () => document.body.classList.remove('vertical-sidebar-enable'));
    }

    // Dark mode: ganti tema, simpan pilihan, sesuaikan ikon bulan/matahari.
    const themeToggle = document.getElementById('theme-toggle');
    const updateThemeIcon = () => {
        const dark = html.getAttribute('data-bs-theme') === 'dark';
        themeToggle.querySelector('i').className = (dark ? 'ri-sun-line' : 'ri-moon-line') + ' fs-22';
    };

    if (themeToggle) {
        updateThemeIcon();
        themeToggle.addEventListener('click', () => {
            const theme = html.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
            html.setAttribute('data-bs-theme', theme);
            localStorage.setItem('theme', theme);
            updateThemeIcon();
        });
    }

    document.querySelectorAll('.password-addon').forEach((button) => button.addEventListener('click', () => {
        const input = button.parentElement.querySelector('input');
        input.type = input.type === 'password' ? 'text' : 'password';
    }));

    // Popup sukses/gagal setelah tambah, ubah, atau hapus.
    document.querySelectorAll('[data-flash]').forEach((flash) => {
        const success = flash.dataset.flash === 'success';
        Swal.fire({
            icon: flash.dataset.flash,
            title: success ? 'Berhasil' : 'Gagal',
            text: flash.dataset.message,
            timer: success ? 2000 : undefined,
            showConfirmButton: !success,
        });
    });

    // Konfirmasi hapus. Dipasang di document supaya jalan juga di halaman 2 dst. DataTables.
    document.addEventListener('click', (event) => {
        const button = event.target.closest('.btn-delete');
        if (!button) return;

        Swal.fire({
            icon: 'warning',
            title: 'Apakah yakin ingin menghapus data?',
            text: `Data "${button.dataset.name}" yang dihapus tidak akan kembali.`,
            showCancelButton: true,
            confirmButtonText: 'Ya, hapus',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#f06548',
        }).then((result) => {
            if (result.isConfirmed) {
                const form = document.getElementById('delete-form');
                form.action = button.dataset.action;
                form.submit();
            }
        });
    });

    // Konfirmasi sebelum keluar.
    document.getElementById('logout-form')?.addEventListener('submit', (event) => {
        event.preventDefault();
        const form = event.target;

        Swal.fire({
            icon: 'question',
            title: 'Yakin ingin keluar?',
            text: 'Anda harus login lagi untuk masuk.',
            showCancelButton: true,
            confirmButtonText: 'Ya, keluar',
            cancelButtonText: 'Batal',
        }).then((result) => {
            if (result.isConfirmed) form.submit();
        });
    });

    // Modal yang harus terbuka kembali setelah validasi gagal.
    document.querySelectorAll('.modal[data-show]').forEach((el) => new bootstrap.Modal(el).show());
})();
