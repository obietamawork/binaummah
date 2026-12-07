// Admin Dokumentasi Detail Page Script
import { BaseManager } from '../managers/BaseManager.js';

class DokumentasiDetailPage extends BaseManager {
  constructor(){
    super();
    this.api = {
      detail: `${this.BASE}api/dokumentasi/detail.php`
    };
    this.docId = window.__DOK_DETAIL_ID__ || null;
  }
  getCsrfToken(){ const meta=document.querySelector('meta[name="csrf-token"]'); return meta?meta.getAttribute('content'):''; }
  async init(){
    if (!this.docId) return;
    await this.load();
  }
  async load(){
    const url = `${this.api.detail}?id=${this.docId}`;
    try {
      const res = await fetch(url);
      const json = await res.json();
      if (!json.success) throw new Error(json.message||'Not found');
      const d = json.data; this.data = d;
      this.render(d);
    } catch(e){
      console.error('Detail load error', e);
      const t = document.getElementById('detailTitle'); if(t) t.textContent='Tidak ditemukan';
      Swal && Swal.fire({icon:'error',title:'Gagal',text:'Data tidak ditemukan'});
    }
  }
  render(d){
    const fmtNum = n=>{n=Number(n||0); return n.toLocaleString('id-ID');};
    const fmtRp = n=>{n=Number(n||0); return 'Rp '+n.toLocaleString('id-ID');};
    const el = id=>document.getElementById(id);
    const titleEl=el('detailTitle'); if(titleEl) titleEl.textContent = d.judul||'Tanpa Judul';
    const metaEl=el('detailMeta'); if(metaEl) metaEl.textContent = `ID #${d.id}`;
    const locEl=el('detailLocation'); if(locEl) locEl.textContent = d.lokasi_kegiatan||'-';
    const dateEl=el('detailDate'); if(dateEl) dateEl.textContent = (d.tanggal_kegiatan||'').substring(0,10);
    const catEl=el('detailCategory'); if(catEl) catEl.textContent = d.nama_kategori || d.kategori_id || '-';
    const stEl=el('detailStatus'); if(stEl) stEl.textContent = d.status_publikasi||'-';
    const benEl=el('detailBeneficiaries'); if(benEl) benEl.textContent = d.penerima_donasi?fmtNum(d.penerima_donasi):'-';
    const donEl=el('detailDonation'); if(donEl) donEl.textContent = d.donasi_disalurkan?fmtRp(d.donasi_disalurkan):'-';
    const descEl=el('detailDescription'); if(descEl) descEl.innerHTML = (d.deskripsi||'').replace(/\n/g,'<br>');
  const editLink=document.getElementById('editLink'); if(editLink){ editLink.href = `${this.BASE}set/dokumentasi/edit/${d.id}`; editLink.classList.remove('hidden'); }

    // Media (images only + youtube embed). API returns media array? check keys.
    const mediaWrap = document.getElementById('mediaGallery');
    const ytContainer = document.getElementById('youtubeEmbeds');
    // build larger image gallery
    const media = (d.media && Array.isArray(d.media)) ? d.media : (d.media_list||[]);
    if (mediaWrap) {
      if (!media.length) {
        mediaWrap.classList.remove('hidden');
        mediaWrap.innerHTML = '<div class="aspect-video flex items-center justify-center text-gray-400">Tidak ada gambar</div>';
      } else {
        mediaWrap.classList.remove('hidden');
        mediaWrap.innerHTML = `<div class='grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4'>${media.filter(m=>m.tipe==='gambar').map(m=>`<div class='relative group'><img src='${this.toImageUrl(m)}' class='w-full h-48 object-cover rounded-lg border shadow-sm transition group-hover:shadow-md' alt='img'></div>`).join('')}</div>`;
      }
    }
    let ytUrls=[]; if (d.youtube_urls) { try { ytUrls = Array.isArray(d.youtube_urls)? d.youtube_urls: JSON.parse(d.youtube_urls); } catch(_){} } else if (d.youtube_url) { ytUrls=[d.youtube_url]; }
    ytUrls = ytUrls.filter(Boolean).slice(0,4);
    if(ytContainer){
      if(!ytUrls.length){ ytContainer.classList.add('hidden'); }
      else {
        ytContainer.classList.remove('hidden');
        ytContainer.className = 'grid grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-4';
        ytContainer.innerHTML = ytUrls.map(u=>{ const vid=this.extractYoutubeId(u); if(!vid) return ''; return `<div class='group relative rounded-lg overflow-hidden shadow border border-gray-200 bg-black aspect-[16/10]'>
  <iframe class='w-full h-full transition-transform duration-300 group-hover:scale-[1.02]' src='https://www.youtube.com/embed/${vid}' allowfullscreen loading='lazy' referrerpolicy='strict-origin-when-cross-origin'></iframe>
  <div class='absolute inset-0 pointer-events-none group-hover:ring-2 group-hover:ring-red-500/40 rounded-lg transition'></div>
</div>`; }).join('');
      }
    }
  }
  extractYoutubeId(url){ if(!url) return ''; const m=url.match(/(?:youtu.be\/|youtube(?:-nocookie)?\.com\/(?:watch\?v=|embed\/|v\/|shorts\/))([A-Za-z0-9_-]{11})/); return m?m[1]:''; }
  toImageUrl(m){
    const n = (m.nama||'').trim();
    if (/^https?:\/\//i.test(n)) return n;
    return `${this.BASE}assets/uploads/dokumentasi/${n}`;
  }
}
(new DokumentasiDetailPage()).initialize();
