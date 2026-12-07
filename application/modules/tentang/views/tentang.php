<?php include __DIR__ . '/../../../views/public/header.php'; ?>
<?php
    // Siapkan variabel dari $pengaturan jika tersedia
    $pengaturan = isset($pengaturan) && is_array($pengaturan) ? $pengaturan : [];
    $val = function($arr, $key, $default = '') { return isset($arr[$key]) && is_string($arr[$key]) && trim($arr[$key]) !== '' ? trim($arr[$key]) : $default; };

    $alamat = $val($pengaturan, 'alamat_lengkap', 'Jl. JAE Sumantoro No. 24, Sidoluhur, Godean, Sleman, Yogyakarta');
    $maps_url = $val($pengaturan, 'url_google_maps', 'https://maps.app.goo.gl/7gbe6ow6RnE4iU2u6');
    // Tentukan URL untuk iframe Google Maps (gunakan embed jika diberikan, jika tidak pakai default embed)
    $default_embed = 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3952.564!2d110.293323!3d-7.768611!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2e7a599bbab8c2c1%3A0x2305c2023b9b5a0e!2sJl.%20JAE%20Sumantoro%20No.24%2C%20Sidoluhur%2C%20Godean%2C%20Sleman%20Regency%2C%20Special%20Region%20of%20Yogyakarta!5e0!3m2!1sen!2sid!4v1642584651234!5m2!1sen!2sid';
    $gmaps_embed = $default_embed;
    if ($maps_url !== '' && preg_match('/^https?:\\/\\/www\\.google\\.com\\/maps/i', $maps_url)) {
        $gmaps_embed = $maps_url;
    }

    $url_ig = $val($pengaturan, 'url_instagram', 'https://www.instagram.com/bmtbinaummah/');
    $url_fb = $val($pengaturan, 'url_facebook', 'https://www.facebook.com/bmtbinaummah');
    $url_yt = $val($pengaturan, 'url_youtube', 'https://www.youtube.com/@binaummahchannel117');
    $wa_number = $val($pengaturan, 'nomor_whatsapp');
    $url_wa = $wa_number !== '' ? 'https://wa.me/' . preg_replace('/[^0-9]/', '', $wa_number) : 'https://wa.me/628127669277';
?>

    <header class="bg-gradient-to-r from-green-600 to-green-500 text-white py-8 sm:py-10 lg:py-12 relative overflow-hidden">
        <div class="absolute inset-0 bg-black opacity-10"></div>
        <div class="container mx-auto px-4 text-center relative z-10">
            <h1 class="text-xl sm:text-3xl lg:text-4xl xl:text-5xl font-bold mb-3 sm:mb-4">Tentang Kami</h1>
        </div>
        <div class="absolute -top-10 -right-10 w-20 h-20 sm:w-32 sm:h-32 lg:w-40 lg:h-40 bg-white opacity-10 rounded-full"></div>
        <div class="absolute -bottom-10 -left-10 w-16 h-16 sm:w-24 sm:h-24 lg:w-32 lg:h-32 bg-white opacity-10 rounded-full"></div>
    </header>

    <div class="container mx-auto px-4 py-8 sm:py-12">
        <section class="bg-white shadow-xl rounded-2xl p-4 sm:p-6 lg:p-8 mb-8 lg:mb-12">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 lg:gap-8">
                <div class="bg-gradient-to-br from-green-50 to-green-100 p-3.5 sm:p-6 rounded-xl border border-green-200 transform hover:scale-[1.02] transition-all duration-300">
                    <div class="w-12 h-12 sm:w-16 sm:h-16 bg-green-500 rounded-full flex items-center justify-center mb-3 sm:mb-4 mx-auto">
                        <svg class="w-6 h-6 sm:w-8 sm:h-8 text-white" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M10 12a2 2 0 100-4 2 2 0 000 4z"/>
                            <path fill-rule="evenodd" d="M.458 10C1.732 5.943 5.522 3 10 3s8.268 2.943 9.542 7c-1.274 4.057-5.064 7-9.542 7S1.732 14.057.458 10zM14 10a4 4 0 11-8 0 4 4 0 018 0z" clip-rule="evenodd"/>
                        </svg>
                    </div>
                    <h2 class="text-lg sm:text-2xl font-bold mb-2.5 sm:mb-4 text-center text-green-600">Visi</h2>
                    <p class="text-sm sm:text-base text-gray-700 text-center leading-relaxed">Menjadi lembaga amil zakat dan pemberdayaan umat yang profesional, amanah, dan berdaya guna dalam mewujudkan masyarakat sejahtera dan berkeadilan sosial.</p>
                </div>
                <div class="bg-gradient-to-br from-green-50 to-green-100 p-3.5 sm:p-6 rounded-xl border border-green-200 transform hover:scale-[1.02] transition-all duration-300">
                    <div class="w-12 h-12 sm:w-16 sm:h-16 bg-green-500 rounded-full flex items-center justify-center mb-3 sm:mb-4 mx-auto">
                        <svg class="w-6 h-6 sm:w-8 sm:h-8 text-white" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M6 2a1 1 0 00-1 1v1H4a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V6a2 2 0 00-2-2h-1V3a1 1 0 10-2 0v1H7V3a1 1 0 00-1-1zm0 5a1 1 0 000 2h8a1 1 0 100-2H6z" clip-rule="evenodd"/>
                        </svg>
                    </div>
                    <h2 class="text-lg sm:text-2xl font-bold mb-2.5 sm:mb-4 text-center text-green-600">Misi</h2>
                    <ul class="space-y-1.5 sm:space-y-3 text-sm sm:text-base text-gray-700">
                        <li class="flex items-start">
                            <svg class="w-4 h-4 sm:w-5 sm:h-5 text-green-500 mr-2 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                            </svg>
                            <span>Mengelola dana zakat, infaq, sedekah, dan wakaf secara amanah, transparan, dan profesional sesuai prinsip syariah</span>
                        </li>
                        <li class="flex items-start">
                            <svg class="w-4 h-4 sm:w-5 sm:h-5 text-green-500 mr-2 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                            </svg>
                            <span>Menyalurkan dana keumatan secara tepat sasaran untuk memenuhi kebutuhan dasar dan meningkatkan kualitas hidup mustahik</span>
                        </li>
                        <li class="flex items-start">
                            <svg class="w-4 h-4 sm:w-5 sm:h-5 text-green-500 mr-2 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                            </svg>
                            <span>Mendorong kemandirian ekonomi mustahik melalui program pemberdayaan berbasis potensi lokal</span>
                        </li>
                        <li class="flex items-start">
                            <svg class="w-4 h-4 sm:w-5 sm:h-5 text-green-500 mr-2 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                            </svg>
                            <span>Meningkatkan kesadaran dan partisipasi masyarakat dalam berzakat, berinfaq, bersedekah, dan berwakaf secara berkelanjutan</span>
                        </li>
                        <li class="flex items-start">
                            <svg class="w-4 h-4 sm:w-5 sm:h-5 text-green-500 mr-2 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                            </svg>
                            <span>Mewujudkan sistem manajemen kelembagaan yang akuntabel, transparan, dan terukur untuk menjamin keberlanjutan program</span>
                        </li>
                    </ul>
                </div>
            </div>
        </section>

        <section class="bg-white shadow-xl rounded-2xl p-4 sm:p-6 lg:p-8 mb-8 lg:mb-12">
            <div class="text-center mb-6 lg:mb-8">
                <h2 class="text-2xl sm:text-3xl lg:text-4xl font-bold text-green-600 mb-3 sm:mb-4">Profil Lembaga</h2>
                <p class="text-sm sm:text-base lg:text-lg text-gray-600 max-w-3xl mx-auto leading-relaxed">binaummah.com adalah platform donasi online yang dikelola dan diberdayakan oleh Baitul Maal Bina Ummah sebagai Mitra Pengelola Zakat Dompet Dhuafa dan Nazhir Badan Wakaf Indonesia.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-6">
                <div class="bg-gradient-to-br from-green-50 to-green-100 p-4 sm:p-6 rounded-xl border border-green-200 transform hover:scale-[1.02] transition-all duration-300">
                    <div class="w-10 h-10 sm:w-12 sm:h-12 bg-green-500 rounded-lg flex items-center justify-center mb-3 sm:mb-4 mx-auto">
                        <svg class="w-5 h-5 sm:w-6 sm:h-6 text-white" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M4 4a2 2 0 012-2h8a2 2 0 012 2v12a2 2 0 01-2 2H6a2 2 0 01-2-2V4zm3 1h6v4H7V5zm8 8v2a1 1 0 01-1 1H6a1 1 0 01-1-1v-2h10z" clip-rule="evenodd"/>
                        </svg>
                    </div>
                    <h3 class="text-base sm:text-lg font-bold text-green-600 mb-2 sm:mb-3 text-center">Identitas</h3>
                    <div class="space-y-1 sm:space-y-2 text-xs sm:text-sm text-gray-700 text-center">
                        <p><strong>Nama Lengkap:</strong></p>
                        <p>Baitul Maal wat Tamwil Bina Ummah</p>
                        <p><strong>Akta Pendirian:</strong></p>
                        <p>151/BH/KWK.12/IV/1997</p>
                        <p>Tanggal 19 April 1997</p>
                    </div>
                </div>
                <div class="bg-gradient-to-br from-green-50 to-green-100 p-4 sm:p-6 rounded-xl border border-green-200 transform hover:scale-[1.02] transition-all duration-300">
                    <div class="w-10 h-10 sm:w-12 sm:h-12 bg-green-500 rounded-lg flex items-center justify-center mb-3 sm:mb-4 mx-auto">
                        <svg class="w-5 h-5 sm:w-6 sm:h-6 text-white" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 2L3 7v11a1 1 0 001 1h3v-8h6v8h3a1 1 0 001-1V7l-7-5zM6 18v-6h8v6H6z" clip-rule="evenodd"/>
                        </svg>
                    </div>
                    <h3 class="text-base sm:text-lg font-bold text-green-600 mb-2 sm:mb-3 text-center">Legalitas</h3>
                    <div class="space-y-1 sm:space-y-2 text-xs sm:text-sm text-gray-700 text-center">
                        <p><strong>SK Kemenkuham:</strong></p>
                        <p>AHU-0001008.AH.01.38</p>
                        <p><strong>Mitra Pengelola Zakat:</strong></p>
                        <p>Dompet Dhuafa</p>
                        <p>No. Reg. 117/MPZ-DDJ/Nov/2018</p>
                    </div>
                </div>
                <div class="bg-gradient-to-br from-green-50 to-green-100 p-4 sm:p-6 rounded-xl border border-green-200 transform hover:scale-[1.02] transition-all duration-300">
                    <div class="w-10 h-10 sm:w-12 sm:h-12 bg-green-500 rounded-lg flex items-center justify-center mb-3 sm:mb-4 mx-auto">
                        <svg class="w-5 h-5 sm:w-6 sm:h-6 text-white" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M6.267 3.455a3.066 3.066 0 001.745-.723 3.066 3.066 0 013.976 0 3.066 3.066 0 001.745.723 3.066 3.066 0 012.812 2.812c.051.643.304 1.254.723 1.745a3.066 3.066 0 010 3.976 3.066 3.066 0 00-.723 1.745 3.066 3.066 0 01-2.812 2.812 3.066 3.066 0 00-1.745.723 3.066 3.066 0 01-3.976 0 3.066 3.066 0 00-1.745-.723 3.066 3.066 0 01-2.812-2.812 3.066 3.066 0 00-.723-1.745 3.066 3.066 0 010-3.976 3.066 3.066 0 00.723-1.745 3.066 3.066 0 012.812-2.812zm7.44 5.252a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                        </svg>
                    </div>
                    <h3 class="text-base sm:text-lg font-bold text-green-600 mb-2 sm:mb-3 text-center">Status Resmi</h3>
                    <div class="space-y-1 sm:space-y-2 text-xs sm:text-sm text-gray-700 text-center">
                        <p><strong>Nazhir Badan Wakaf Indonesia</strong></p>
                        <p>No. Pendaftaran: 3.3.00014</p>
                        <div class="mt-2 sm:mt-3">
                            <span class="bg-green-500 text-white px-2 sm:px-3 py-1 rounded-full text-xs font-semibold">Terdaftar Resmi</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="bg-white shadow-xl rounded-2xl p-4 sm:p-6 lg:p-8">
            <div class="text-center mb-6 lg:mb-8">
                <h2 class="text-2xl sm:text-3xl lg:text-4xl font-bold text-green-600 mb-3 sm:mb-4">Lokasi & Kontak</h2>
                <p class="text-sm sm:text-base lg:text-lg text-gray-600">Kunjungi kami atau hubungi untuk informasi lebih lanjut</p>
            </div>

            <div class="space-y-6 lg:space-y-8">
                <div class="bg-gradient-to-br from-green-50 to-green-100 p-4 sm:p-6 rounded-xl border border-green-200 transform hover:scale-[1.01] transition-all duration-300">
                    <div class="flex items-center mb-3 sm:mb-4">
                        <div class="w-10 h-10 sm:w-12 sm:h-12 bg-green-500 rounded-lg flex items-center justify-center mr-3 sm:mr-4">
                            <svg class="w-5 h-5 sm:w-6 sm:h-6 text-white" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M5.05 4.05a7 7 0 119.9 9.9L10 18.9l-4.95-4.95a7 7 0 010-9.9zM10 11a2 2 0 100-4 2 2 0 000 4z" clip-rule="evenodd"/>
                            </svg>
                        </div>
                        <h3 class="text-lg sm:text-xl font-bold text-green-600">Alamat Kantor</h3>
                    </div>
                    <p class="text-sm sm:text-base text-gray-700 leading-relaxed mb-3 sm:mb-4"><?= htmlspecialchars($alamat, ENT_QUOTES, 'UTF-8') ?></p>

                    <div class="mb-3 sm:mb-4 rounded-lg overflow-hidden shadow-lg" id="maps-container">
                        <iframe
                            id="google-maps"
                            src="<?= htmlspecialchars($gmaps_embed, ENT_QUOTES, 'UTF-8') ?>"
                            width="100%"
                            height="300"
                            class="border-0 transition-opacity duration-300 ease-in-out"
                            allowfullscreen=""
                            loading="lazy"
                            referrerpolicy="no-referrer-when-downgrade"
                            title="Lokasi Bina Ummah - Google Maps">
                        </iframe>
                        <iframe
                            id="osm-maps"
                            src="https://www.openstreetmap.org/export/embed.html?bbox=110.283323%2C-7.778611%2C110.303323%2C-7.758611&layer=mapnik&marker=-7.768611%2C110.293323"
                            width="100%"
                            height="300"
                            class="border-0 hidden transition-opacity duration-300 ease-in-out"
                            allowfullscreen=""
                            loading="lazy"
                            title="Lokasi Bina Ummah - OpenStreetMap">
                        </iframe>
                        <div id="maps-loading" class="hidden absolute inset-0 bg-white bg-opacity-75 flex items-center justify-center">
                            <div class="text-center">
                                <div class="w-8 h-8 border-4 border-green-500 border-t-transparent rounded-full animate-spin mx-auto mb-2"></div>
                                <p class="text-sm text-gray-600">Memuat peta...</p>
                            </div>
                        </div>
                        <div id="maps-static-fallback" class="hidden bg-gray-100 p-8 text-center rounded-lg">
                            <div class="w-16 h-16 bg-green-500 rounded-full flex items-center justify-center mx-auto mb-4">
                                <svg class="w-8 h-8 text-white" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M5.05 4.05a7 7 0 119.9 9.9L10 18.9l-4.95-4.95a7 7 0 010-9.9zM10 11a2 2 0 100-4 2 2 0 000 4z" clip-rule="evenodd"/>
                                </svg>
                            </div>
                            <h4 class="text-lg font-semibold text-gray-900 mb-2">Lokasi Bina Ummah</h4>
                            <p class="text-gray-600 mb-4">Jl. JAE Sumantoro No. 24, Sidoluhur, Godean, Sleman, Yogyakarta</p>
                            <div class="space-y-2">
                                <p class="text-sm text-gray-500">Koordinat: -7.768611, 110.293323</p>
                            </div>
                        </div>
                    </div>
                    <div class="text-center mb-3">
                        <span id="maps-status" class="text-xs text-gray-500"></span>
                    </div>

                    <script<?= csp_attr(); ?>>
                        class SmartMaps {
                            constructor() {
                                this.googleMaps = document.getElementById('google-maps');
                                this.osmMaps = document.getElementById('osm-maps');
                                this.loading = document.getElementById('maps-loading');
                                this.staticFallback = document.getElementById('maps-static-fallback');
                                this.status = document.getElementById('maps-status');

                                this.init();
                            }

                            init() {
                                this.status.textContent = 'Memuat Google Maps...';
                                this.checkGoogleMaps();
                            }

                            checkGoogleMaps() {
                                const timeout = setTimeout(() => {
                                    this.fallbackToOSM();
                                }, 4000); // 4 detik timeout

                                this.googleMaps.addEventListener('load', () => {
                                    clearTimeout(timeout);
                                    this.onGoogleMapsSuccess();
                                });

                                this.googleMaps.addEventListener('error', () => {
                                    clearTimeout(timeout);
                                    this.fallbackToOSM();
                                });
                            }

                            onGoogleMapsSuccess() {
                                this.status.textContent = 'Menampilkan Google Maps';
                                this.status.className = 'text-xs text-green-600';
                                console.log('Google Maps loaded successfully');
                            }

                            fallbackToOSM() {
                                console.log('Google Maps failed, switching to OpenStreetMap');

                                this.googleMaps.classList.add('opacity-0');

                                setTimeout(() => {
                                    this.googleMaps.classList.add('hidden');
                                    this.osmMaps.classList.remove('hidden');
                                    this.osmMaps.classList.add('opacity-0');

                                    setTimeout(() => {
                                        this.osmMaps.classList.remove('opacity-0');
                                        this.status.textContent = 'Menampilkan OpenStreetMap';
                                        this.status.className = 'text-xs text-blue-600';
                                    }, 50);
                                }, 300);

                                setTimeout(() => {
                                    this.checkOSMStatus();
                                }, 6000);
                            }

                            checkOSMStatus() {
                                const osmVisible = !this.osmMaps.classList.contains('hidden');
                                if (osmVisible && !this.osmMaps.contentDocument) {
                                    this.showStaticFallback();
                                }
                            }

                            showStaticFallback() {
                                this.osmMaps.classList.add('hidden');
                                this.staticFallback.classList.remove('hidden');
                                this.status.textContent = 'Menampilkan informasi lokasi';
                                this.status.className = 'text-xs text-gray-600';
                            }
                        }

                        document.addEventListener('DOMContentLoaded', () => {
                            new SmartMaps();
                        });
                    </script>                    <div class="text-center">
                        <a href="<?= htmlspecialchars($maps_url, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer"
                           class="inline-flex items-center bg-green-500 text-white px-3 sm:px-4 py-2 rounded-lg hover:bg-green-600 transition-all duration-200 transform hover:scale-105 text-sm sm:text-base">
                            <svg class="w-4 h-4 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M5.05 4.05a7 7 0 119.9 9.9L10 18.9l-4.95-4.95a7 7 0 010-9.9zM10 11a2 2 0 100-4 2 2 0 000 4z" clip-rule="evenodd"/>
                            </svg>
                            Buka di Google Maps
                        </a>
                    </div>
                </div>
                <div class="bg-gradient-to-br from-green-50 to-green-100 p-4 sm:p-6 rounded-xl border border-green-200 transform hover:scale-[1.01] transition-all duration-300">
                    <div class="flex items-center mb-4 sm:mb-6">
                        <div class="w-10 h-10 sm:w-12 sm:h-12 bg-green-500 rounded-lg flex items-center justify-center mr-3 sm:mr-4">
                            <svg class="w-5 h-5 sm:w-6 sm:h-6 text-white" fill="currentColor" viewBox="0 0 20 20">
                                <path d="M2 3a1 1 0 011-1h2.153a1 1 0 01.986.836l.74 4.435a1 1 0 01-.54 1.06l-1.548.773a11.037 11.037 0 006.105 6.105l.774-1.548a1 1 0 011.059-.54l4.435.74a1 1 0 01.836.986V17a1 1 0 01-1 1h-2C7.82 18 2 12.18 2 5V3z"/>
                            </svg>
                        </div>
                        <h3 class="text-lg sm:text-xl font-bold text-green-600">Hubungi Kami</h3>
                    </div>

                    <div class="mb-4 sm:mb-6">
                        <a href="<?= htmlspecialchars($url_wa, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer"
                           class="flex items-center justify-center bg-green-500 hover:bg-green-600 text-white p-3 sm:p-4 rounded-xl transition-all duration-200 shadow-lg hover:shadow-xl transform hover:scale-105">
                            <svg class="w-5 h-5 sm:w-6 sm:h-6 mr-2 sm:mr-3" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893A11.821 11.821 0 0020.885 3.106"/>
                            </svg>
                            <div class="text-left">
                                <div class="font-bold text-base sm:text-lg">WhatsApp</div>
                                <div class="text-xs sm:text-sm opacity-90">WhatsApp</div>
                            </div>
                        </a>
                    </div>
                    <div>
                        <h4 class="text-base sm:text-lg font-bold text-primary-600 mb-3 sm:mb-4 text-center">Follow Us</h4>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4">
                            <a href="<?= htmlspecialchars($url_ig, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer"
                               class="flex items-center justify-center bg-gradient-to-r from-pink-500 to-purple-600 hover:from-pink-600 hover:to-purple-700 text-white p-2 sm:p-3 rounded-lg transition-all duration-200 shadow-lg hover:shadow-xl transform hover:scale-105">
                                <svg class="w-4 h-4 sm:w-5 sm:h-5 mr-1 sm:mr-2" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.69 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/>
                                </svg>
                                <span class="text-xs sm:text-sm font-medium">Instagram</span>
                            </a>
                            <a href="<?= htmlspecialchars($url_fb, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer"
                               class="flex items-center justify-center bg-blue-600 hover:bg-blue-700 text-white p-2 sm:p-3 rounded-lg transition-all duration-200 shadow-lg hover:shadow-xl transform hover:scale-105">
                                <svg class="w-4 h-4 sm:w-5 sm:h-5 mr-1 sm:mr-2" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>
                                </svg>
                                <span class="text-xs sm:text-sm font-medium">Facebook</span>
                            </a>
                            <a href="<?= htmlspecialchars($url_yt, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer"
                               class="flex items-center justify-center bg-red-600 hover:bg-red-700 text-white p-2 sm:p-3 rounded-lg transition-all duration-200 shadow-lg hover:shadow-xl transform hover:scale-105">
                                <svg class="w-4 h-4 sm:w-5 sm:h-5 mr-1 sm:mr-2" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/>
                                </svg>
                                <span class="text-xs sm:text-sm font-medium">YouTube</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>

<?php include __DIR__ . '/../../../views/public/footer.php'; ?>
