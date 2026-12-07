    <footer class="bg-gray-900 text-white py-12">
        <div class="container mx-auto px-4">
            <?php
                // Siapkan variabel sosial dan logo dari $pengaturan jika tersedia
                $pengaturan = isset($pengaturan) && is_array($pengaturan) ? $pengaturan : [];
                $val = function($arr, $key, $default = '') { return isset($arr[$key]) && is_string($arr[$key]) && trim($arr[$key]) !== '' ? trim($arr[$key]) : $default; };

                $url_wa = $val($pengaturan, 'nomor_whatsapp');
                // Normalisasi WhatsApp (angka saja)
                $url_wa = $url_wa !== '' ? 'https://wa.me/' . preg_replace('/[^0-9]/', '', $url_wa) : '';
                $url_ig = $val($pengaturan, 'url_instagram');
                $url_fb = $val($pengaturan, 'url_facebook');
                $url_yt = $val($pengaturan, 'url_youtube');

                // Fallback ke default jika kosong
                $url_wa = $url_wa !== '' ? $url_wa : 'https://wa.me/6281227669277';
                $url_ig = $url_ig !== '' ? $url_ig : 'https://www.instagram.com/bmtbinaaummah/';
                $url_fb = $url_fb !== '' ? $url_fb : 'https://www.facebook.com/bmtbinaummah';
                $url_yt = $url_yt !== '' ? $url_yt : 'https://www.youtube.com/@binaummahchannel117';

                // Builder URL aman untuk logo
                $buildUrl = function($u) {
                    if (!is_string($u) || $u === '') return '';
                    if (preg_match('/^https?:\/\//i', $u)) return $u;
                    return base_url(ltrim($u, '/'));
                };

                // Jika $logos tidak ada/invalid/atau URL-nya kosong, inisialisasi dari $pengaturan (DB bisa simpan filename saja, path relatif, atau URL penuh)
                $needBuildLogos = (!isset($logos) || !is_array($logos) || count($logos) === 0);
                if (!$needBuildLogos) {
                    $l0 = $logos[0]['url'] ?? '';
                    $l1 = $logos[1]['url'] ?? '';
                    $needBuildLogos = ($l0 === '' || $l1 === '');
                }
                if ($needBuildLogos) {
                    $logoUtama = $val($pengaturan, 'logo_utama');
                    $logoMitra = $val($pengaturan, 'logo_partner');
                    $mkPath = function($filename) use ($buildUrl) {
                        if (!is_string($filename) || trim($filename) === '') return '';
                        $filename = trim($filename);
                        // Jika URL penuh, pakai apa adanya
                        if (preg_match('/^https?:\/\//i', $filename)) {
                            return $filename;
                        }
                        // Normalisasi backslash Windows ke slash
                        $normalized = str_replace('\\', '/', $filename);
                        // Jika mengandung segmen assets/uploads/logo/<file>
                        if (preg_match('#assets/uploads/logo/?([^/]+\.[A-Za-z0-9]{2,5})$#', $normalized, $m)) {
                            $u = asset_url('uploads/logo/' . $m[1]);
                            if (!is_string($u) || trim($u) === '') {
                                // Fallback ke path relatif jika helper bermasalah
                                $u = 'assets/uploads/logo/' . $m[1];
                            }
                            return $u;
                        }
                        // Ambil hanya nama file untuk menghindari duplikasi path
                        $basename = basename($normalized);
                        // Jika nilai yang diberikan adalah folder kosong atau tidak valid, abaikan
                        if ($basename === '' || $basename === '.' || $basename === '..') return '';
                        $u = asset_url('uploads/logo/' . ltrim($basename, '/'));
                        if (!is_string($u) || trim($u) === '') {
                            // Fallback relatif
                            $u = 'assets/uploads/logo/' . ltrim($basename, '/');
                        }
                        return $u;
                    };
                    $logos = [
                        ['url' => $mkPath($logoUtama), 'name' => 'Logo Utama'],
                        ['url' => $mkPath($logoMitra), 'name' => 'Logo Mitra'],
                    ];
                    // Perbaikan tambahan: jika masih kosong, paksa konstruksi manual berbasis basename
                    if (($logos[0]['url'] ?? '') === '' && is_string($logoUtama) && $logoUtama !== '') {
                        $logos[0]['url'] = asset_url('uploads/logo/' . basename(str_replace('\\','/',$logoUtama)));
                        if (!is_string($logos[0]['url']) || trim($logos[0]['url']) === '') {
                            $logos[0]['url'] = 'assets/uploads/logo/' . basename(str_replace('\\','/',$logoUtama));
                        }
                    }
                    if (($logos[1]['url'] ?? '') === '' && is_string($logoMitra) && $logoMitra !== '') {
                        $logos[1]['url'] = asset_url('uploads/logo/' . basename(str_replace('\\','/',$logoMitra)));
                        if (!is_string($logos[1]['url']) || trim($logos[1]['url']) === '') {
                            $logos[1]['url'] = 'assets/uploads/logo/' . basename(str_replace('\\','/',$logoMitra));
                        }
                    }
                }
            ?>
            <div class="mb-6 text-center">
                <h3 class="text-2xl font-bold mb-4">BINA UMMAH</h3>
                <p class="text-gray-300 leading-relaxed mb-4 max-w-3xl mx-auto">
                    binaummah.com adalah platform donasi online yang dikelola dan diberdayakan oleh Baitul Maal Bina Ummah sebagai Mitra Pengelola Zakat Dompet Dhuafa dan Nazhir Badan Wakaf Indonesia.
                </p>
                <div class="flex items-center justify-center gap-3">
                    <a href="<?= htmlspecialchars($url_wa, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" aria-label="WhatsApp" title="WhatsApp" class="inline-flex w-10 h-10 items-center justify-center rounded-full bg-green-600 hover:bg-green-700 text-white transition shadow">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893A11.821 11.821 0 0020.885 3.106"/></svg>
                    </a>
                    <a href="<?= htmlspecialchars($url_ig, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" aria-label="Instagram" title="Instagram" class="inline-flex w-10 h-10 items-center justify-center rounded-full bg-gradient-to-r from-pink-500 to-purple-600 hover:from-pink-600 hover:to-purple-700 text-white transition shadow">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/></svg>
                    </a>
                    <a href="<?= htmlspecialchars($url_fb, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" aria-label="Facebook" title="Facebook" class="inline-flex w-10 h-10 items-center justify-center rounded-full bg-blue-600 hover:bg-blue-700 text-white transition shadow">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
                    </a>
                    <a href="<?= htmlspecialchars($url_yt, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" aria-label="YouTube" title="YouTube" class="inline-flex w-10 h-10 items-center justify-center rounded-full bg-red-600 hover:bg-red-700 text-white transition shadow">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/></svg>
                    </a>
                </div>

                <!-- Legal Links - Added below social media -->
                <div class="mt-4 pt-4 border-t border-gray-700">
                    <div class="flex flex-wrap justify-center gap-4 text-sm">
                        <a href="<?= base_url('syarat-ketentuan') ?>" class="text-gray-300 hover:text-white transition-colors duration-200">
                            <i class="fas fa-file-contract mr-1"></i>Syarat & Ketentuan
                        </a>
                        <span class="text-gray-500">|</span>
                        <a href="<?= base_url('kebijakan-pengembalian') ?>" class="text-gray-300 hover:text-white transition-colors duration-200">
                            <i class="fas fa-undo-alt mr-1"></i>Kebijakan Pengembalian
                        </a>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-4 gap-8 mb-8 items-stretch">

                <div class="bg-gray-800 p-4 rounded-lg h-full">
                    <h4 class="font-semibold text-primary-300 mb-3">Informasi Lembaga</h4>
                    <div class="space-y-2 text-sm text-gray-300">
                        <div>
                            <span class="font-medium">Nama Lengkap:</span><br>
                            <span class="text-gray-400">Baitul Maal wat Tamwil Bina Ummah</span>
                        </div>
                        <div>
                            <span class="font-medium">SK Kemenkuham:</span><br>
                            <span class="text-gray-400">AHU-0001008.AH.01.38</span>
                        </div>
                        <div>
                            <span class="font-medium">Akta Pendirian:</span><br>
                            <span class="text-gray-400">151/BH/KWK.12/IV/1997</span><br>
                            <span class="text-gray-400">Tanggal 19 April 1997</span>
                        </div>
                    </div>
                </div>

                <div class="bg-gray-800 p-4 rounded-lg h-full">
                    <h4 class="font-semibold text-primary-300 mb-3">Sertifikasi & Mitra</h4>
                    <div class="space-y-2 text-sm text-gray-300">
                        <div>
                            <span class="font-medium">Nazhir Badan Wakaf Indonesia:</span><br>
                            <span class="text-gray-400">No. Pendaftaran: 3.3.00014</span>
                        </div>
                        <div>
                            <span class="font-medium">Mitra Pengelola Zakat:</span><br>
                            <span class="text-gray-400">Dompet Dhuafa</span><br>
                            <span class="text-gray-400">No. Reg. 117/MPZ-DDJ/Nov/2018</span>
                            
                        </div>
                    </div>
                </div>

                <div class="bg-gray-800 p-4 rounded-lg h-full">
                    <?php
                        // Expecting $logos as array of up to 2 items: [ ['url' => '...', 'name' => '...'], ... ]
                        $logos = isset($logos) && is_array($logos) ? $logos : $logos; // sudah diinisialisasi dari $pengaturan di atas bila kosong
                        // Normalize to 2 slots
                        for ($i = 0; $i < 2; $i++) {
                            if (!isset($logos[$i])) { $logos[$i] = ['url' => '', 'name' => '']; }
                        }
                        $logo = $logos[0]; $src = $logo['url']; $alt = trim($logo['name'] ?? 'Logo Utama');
                    ?>
                    <div class="rounded-lg h-24 sm:h-28 md:h-32 flex items-center justify-center border border-gray-700 bg-gray-900/40">
                        <?php if ($src !== ''): ?>
                            <img src="<?= htmlspecialchars($src, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($alt, ENT_QUOTES, 'UTF-8') ?>" class="max-h-full max-w-full object-contain p-2" loading="lazy">
                        <?php else: ?>
                            <div class="flex flex-col items-center text-gray-400">
                                <svg class="w-8 h-8 mb-1" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 19V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2zM7 7h10v6l-3-3-4 5-3-2-2 3V7z"/></svg>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="bg-gray-800 p-4 rounded-lg h-full">
                    <?php $logo = $logos[1]; $src = $logo['url']; $alt = trim($logo['name'] ?? 'Logo Mitra'); ?>
                    <div class="rounded-lg h-24 sm:h-28 md:h-32 flex items-center justify-center border border-gray-700 bg-gray-900/40">
                        <?php if ($src !== ''): ?>
                            <img src="<?= htmlspecialchars($src, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($alt, ENT_QUOTES, 'UTF-8') ?>" class="max-h-full max-w-full object-contain p-2" loading="lazy">
                        <?php else: ?>
                            <div class="flex flex-col items-center text-gray-400">
                                <svg class="w-8 h-8 mb-1" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 19V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2zM7 7h10v6l-3-3-4 5-3-2-2 3V7z"/></svg>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

            </div>



            <div class="border-t border-gray-800 pt-8">
                <div class="flex flex-col md:flex-row justify-between items-center space-y-4 md:space-y-0">
                    <div class="text-center md:text-left">
                        <p class="text-gray-400 text-sm">© 2025 BINA UMMAH. Semua hak dilindungi.</p>
                        <p class="text-gray-500 text-xs mt-1">Platform donasi online yang aman dan terpercaya</p>
                    </div>

                    <div class="flex items-center space-x-6">
                        <a href="<?= base_url('tentang') ?>" class="text-gray-400 hover:text-white transition-colors text-sm">Tentang Kami</a>
                        <a href="<?= base_url('dokumentasi') ?>" class="text-gray-400 hover:text-white transition-colors text-sm">Dokumentasi</a>
                        <a href="<?= base_url('donasi') ?>" class="text-gray-400 hover:text-white transition-colors text-sm">Donasi</a>
                    </div>
                </div>
            </div>
        </div>
    </footer>

