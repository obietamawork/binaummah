<?php include __DIR__ . '/header.php'; ?>

<!-- Main Content -->
<main class="container mx-auto px-4 py-8 max-w-4xl">
    <!-- Page Header -->
    <div class="bg-white rounded-xl border border-gray-200 p-8 mb-8">
        <div class="text-center mb-2">
            <h1 class="text-3xl font-bold text-gray-900 mb-2">Kebijakan Pengembalian Dana</h1>
            <p class="text-gray-600 text-sm">Platform Donasi Bina Ummah</p>
        </div>

        <div class="bg-orange-50 border-l-4 border-orange-400 p-4 rounded-r-lg">
            <div class="flex">
                <div class="flex-shrink-0">
                    <i class="fas fa-info-circle text-orange-400"></i>
                </div>
                <div class="ml-3">
                    <p class="text-sm text-orange-700">
                        <strong>Catatan Penting:</strong> Donasi bersifat sukarela dan pada dasarnya tidak dapat diminta kembali. Kebijakan ini berlaku untuk kondisi tertentu demi menjaga kepercayaan publik.
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- Content -->
    <div class="bg-white rounded-lg shadow-sm">
        <div class="p-8">
            <!-- Section 1: Prinsip Umum -->
            <section class="mb-8">
                <h2 class="text-2xl font-bold text-gray-900 mb-4 flex items-center">
                    <span class="bg-blue-500 text-white rounded-full w-8 h-8 flex items-center justify-center text-sm font-bold mr-3">1</span>
                    Prinsip Umum
                </h2>
                <div class="bg-blue-50 p-6 rounded-lg border-l-4 border-blue-400">
                    <p class="text-gray-700 leading-relaxed">
                        Donasi yang diberikan kepada Bina Ummah bersifat <strong>sukarela</strong> dan pada dasarnya <strong>tidak dapat diminta kembali</strong>.
                        Namun, demi menjaga kepercayaan publik, Bina Ummah menyediakan mekanisme pengembalian dana pada kondisi tertentu.
                    </p>
                </div>
            </section>

            <!-- Section 2: Kondisi Pengembalian -->
            <section class="mb-8">
                <h2 class="text-2xl font-bold text-gray-900 mb-4 flex items-center">
                    <span class="bg-blue-500 text-white rounded-full w-8 h-8 flex items-center justify-center text-sm font-bold mr-3">2</span>
                    Kondisi Pengembalian Dana
                </h2>
                <div class="space-y-4">
                    <p class="text-gray-700 mb-4 font-medium">Pengembalian dana hanya dapat diproses apabila:</p>

                    <div class="grid md:grid-cols-1 gap-4">
                        <div class="bg-red-50 border-l-4 border-red-400 p-4 rounded-r-lg">
                            <div class="flex items-start">
                                <i class="fas fa-bug text-red-500 mt-1 mr-3"></i>
                                <div>
                                    <h3 class="font-semibold text-red-900 mb-2">Kesalahan Sistem</h3>
                                    <p class="text-red-800 text-sm">Terjadi kesalahan sistem pada proses transaksi (contoh: donasi terpotong ganda)</p>
                                </div>
                            </div>
                        </div>

                        <div class="bg-yellow-50 border-l-4 border-yellow-400 p-4 rounded-r-lg">
                            <div class="flex items-start">
                                <i class="fas fa-times-circle text-yellow-500 mt-1 mr-3"></i>
                                <div>
                                    <h3 class="font-semibold text-yellow-900 mb-2">Program Dibatalkan</h3>
                                    <p class="text-yellow-800 text-sm">Program donasi dibatalkan oleh Bina Ummah</p>
                                </div>
                            </div>
                        </div>

                        <div class="bg-orange-50 border-l-4 border-orange-400 p-4 rounded-r-lg">
                            <div class="flex items-start">
                                <i class="fas fa-exclamation-triangle text-orange-500 mt-1 mr-3"></i>
                                <div>
                                    <h3 class="font-semibold text-orange-900 mb-2">Kesalahan Administratif</h3>
                                    <p class="text-orange-800 text-sm">Terjadi kesalahan administratif yang terbukti berasal dari pihak Bina Ummah</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Section 3: Prosedur -->
            <section class="mb-8">
                <h2 class="text-2xl font-bold text-gray-900 mb-4 flex items-center">
                    <span class="bg-blue-500 text-white rounded-full w-8 h-8 flex items-center justify-center text-sm font-bold mr-3">3</span>
                    Prosedur Pengajuan
                </h2>

                <div class="space-y-6">
                    <!-- Timeline -->
                    <div class="bg-gradient-to-r from-blue-50 to-indigo-50 p-6 rounded-lg">
                        <h3 class="font-semibold text-gray-900 mb-4 flex items-center">
                            <i class="fas fa-clock text-blue-600 mr-2"></i>Timeline Pengajuan
                        </h3>
                        <div class="flex items-center space-x-4 text-sm">
                            <div class="flex flex-col items-center">
                                <div class="w-10 h-10 bg-blue-600 text-white rounded-full flex items-center justify-center font-bold">1</div>
                                <p class="text-center mt-2 text-gray-700">Pengajuan<br><span class="font-semibold text-blue-600">≤ 7 hari</span></p>
                            </div>
                            <div class="flex-1 h-1 bg-blue-300"></div>
                            <div class="flex flex-col items-center">
                                <div class="w-10 h-10 bg-blue-600 text-white rounded-full flex items-center justify-center font-bold">2</div>
                                <p class="text-center mt-2 text-gray-700">Verifikasi<br><span class="font-semibold text-blue-600">5 hari kerja</span></p>
                            </div>
                            <div class="flex-1 h-1 bg-blue-300"></div>
                            <div class="flex flex-col items-center">
                                <div class="w-10 h-10 bg-green-600 text-white rounded-full flex items-center justify-center font-bold">3</div>
                                <p class="text-center mt-2 text-gray-700">Pengembalian<br><span class="font-semibold text-green-600">≤ 14 hari</span></p>
                            </div>
                        </div>
                    </div>

                    <!-- Requirements -->
                    <div class="bg-gray-50 p-6 rounded-lg">
                        <h3 class="font-semibold text-gray-900 mb-4 flex items-center">
                            <i class="fas fa-clipboard-list text-gray-600 mr-2"></i>Dokumen yang Diperlukan
                        </h3>
                        <div class="grid md:grid-cols-3 gap-4">
                            <div class="bg-white p-4 rounded-lg border border-gray-200">
                                <div class="flex items-center mb-3">
                                    <i class="fas fa-receipt text-green-500 mr-2"></i>
                                    <h4 class="font-medium text-gray-900">Bukti Transaksi</h4>
                                </div>
                                <p class="text-sm text-gray-600">Screenshot atau bukti pembayaran yang valid</p>
                            </div>

                            <div class="bg-white p-4 rounded-lg border border-gray-200">
                                <div class="flex items-center mb-3">
                                    <i class="fas fa-id-card text-blue-500 mr-2"></i>
                                    <h4 class="font-medium text-gray-900">Identitas Donatur</h4>
                                </div>
                                <p class="text-sm text-gray-600">KTP atau identitas resmi lainnya</p>
                            </div>

                            <div class="bg-white p-4 rounded-lg border border-gray-200">
                                <div class="flex items-center mb-3">
                                    <i class="fas fa-comment-alt text-orange-500 mr-2"></i>
                                    <h4 class="font-medium text-gray-900">Alasan Permohonan</h4>
                                </div>
                                <p class="text-sm text-gray-600">Penjelasan detail dan jelas</p>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Section 4: Biaya Administrasi -->
            <section class="mb-8">
                <h2 class="text-2xl font-bold text-gray-900 mb-4 flex items-center">
                    <span class="bg-blue-500 text-white rounded-full w-8 h-8 flex items-center justify-center text-sm font-bold mr-3">4</span>
                    Biaya Administrasi
                </h2>
                <div class="bg-yellow-50 border-l-4 border-yellow-400 p-6 rounded-r-lg">
                    <div class="space-y-3">
                        <div class="flex items-start">
                            <i class="fas fa-calculator text-yellow-600 mt-1 mr-3"></i>
                            <div>
                                <h3 class="font-semibold text-yellow-900 mb-2">Pemotongan Biaya Pihak Ketiga</h3>
                                <p class="text-yellow-800 text-sm">
                                    Apabila terdapat biaya administrasi dari pihak ketiga (bank, payment gateway, transfer internasional),
                                    maka jumlah tersebut akan dipotong dari total dana yang dikembalikan.
                                </p>
                            </div>
                        </div>
                        <div class="flex items-start">
                            <i class="fas fa-shield-alt text-yellow-600 mt-1 mr-3"></i>
                            <div>
                                <h3 class="font-semibold text-yellow-900 mb-2">Batasan Tanggung Jawab</h3>
                                <p class="text-yellow-800 text-sm">
                                    Bina Ummah tidak berkewajiban menanggung biaya tambahan di luar nominal donasi yang diterima.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Section 5: Kontak -->
            <section class="mb-8">
                <h2 class="text-2xl font-bold text-gray-900 mb-4 flex items-center">
                    <span class="bg-blue-500 text-white rounded-full w-8 h-8 flex items-center justify-center text-sm font-bold mr-3">5</span>
                    Kontak Resmi
                </h2>
                <div class="bg-green-50 p-6 rounded-lg">
                    <p class="text-gray-700 mb-4">Untuk pertanyaan atau pengajuan terkait kebijakan ini, Donatur dapat menghubungi:</p>
                    <div class="grid md:grid-cols-3 gap-4">
                        <a href="mailto:info@binaummah.com" class="bg-white p-4 rounded-lg border border-green-200 hover:shadow-md transition duration-300 text-center">
                            <i class="fas fa-envelope text-2xl text-blue-600 mb-2"></i>
                            <h3 class="font-semibold text-gray-900">Email</h3>
                            <p class="text-sm text-gray-600">info@binaummah.com</p>
                        </a>

                        <a href="https://wa.me/6281227669277" class="bg-white p-4 rounded-lg border border-green-200 hover:shadow-md transition duration-300 text-center">
                            <i class="fab fa-whatsapp text-2xl text-green-600 mb-2"></i>
                            <h3 class="font-semibold text-gray-900">WhatsApp</h3>
                            <p class="text-sm text-gray-600">081227669277</p>
                        </a>

                        <a href="<?= base_url() ?>" class="bg-white p-4 rounded-lg border border-green-200 hover:shadow-md transition duration-300 text-center">
                            <i class="fas fa-globe text-2xl text-green-600 mb-2"></i>
                            <h3 class="font-semibold text-gray-900">Website</h3>
                            <p class="text-sm text-gray-600">binaummah.com</p>
                        </a>
                    </div>
                </div>
            </section>
        </div>
    </div>

    <!-- FAQ Section -->
    <div class="bg-white rounded-lg shadow-sm p-8 mt-8">
        <h2 class="text-2xl font-bold text-gray-900 mb-6 text-center">
            <i class="fas fa-question-circle text-blue-600 mr-2"></i>
            Pertanyaan Umum
        </h2>
        <div class="space-y-4">
            <div class="border border-gray-200 rounded-lg p-4">
                <button class="w-full text-left font-semibold text-gray-900 flex items-center justify-between" data-action="toggle-faq" data-faq-index="1">
                    <span>Berapa lama proses pengembalian dana?</span>
                    <i class="fas fa-chevron-down text-gray-400" id="icon-1"></i>
                </button>
                <div id="answer-1" class="hidden mt-3 text-gray-600 text-sm">
                    Total proses maksimal 21 hari kerja (7 hari pengajuan + 5 hari verifikasi + 14 hari pengembalian).
                </div>
            </div>

            <div class="border border-gray-200 rounded-lg p-4">
                <button class="w-full text-left font-semibold text-gray-900 flex items-center justify-between" data-action="toggle-faq" data-faq-index="2">
                    <span>Apakah semua donasi bisa dikembalikan?</span>
                    <i class="fas fa-chevron-down text-gray-400" id="icon-2"></i>
                </button>
                <div id="answer-2" class="hidden mt-3 text-gray-600 text-sm">
                    Tidak. Pengembalian hanya untuk kondisi tertentu seperti kesalahan sistem, program dibatalkan, atau kesalahan administratif dari Bina Ummah.
                </div>
            </div>

            <div class="border border-gray-200 rounded-lg p-4">
                <button class="w-full text-left font-semibold text-gray-900 flex items-center justify-between" data-action="toggle-faq" data-faq-index="3">
                    <span>Apakah ada biaya untuk pengembalian dana?</span>
                    <i class="fas fa-chevron-down text-gray-400" id="icon-3"></i>
                </button>
                <div id="answer-3" class="hidden mt-3 text-gray-600 text-sm">
                    Biaya administrasi dari pihak ketiga (bank, payment gateway) akan dipotong dari dana yang dikembalikan.
                </div>
            </div>
        </div>
    </div>
</main>

<script>
    function toggleFAQ(id) {
        const answer = document.getElementById(`answer-${id}`);
        const icon = document.getElementById(`icon-${id}`);

        if (answer.classList.contains('hidden')) {
            answer.classList.remove('hidden');
            icon.classList.remove('fa-chevron-down');
            icon.classList.add('fa-chevron-up');
        } else {
            answer.classList.add('hidden');
            icon.classList.remove('fa-chevron-up');
            icon.classList.add('fa-chevron-down');
        }
    }
</script>

<?php include __DIR__ . '/footer.php'; ?>