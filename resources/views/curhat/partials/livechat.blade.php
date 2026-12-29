{{-- resources/views/curhat/partials/livechat.blade.php --}}
<section id="tab-riwayat" class="view-animate space-y-6">
  <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    {{-- Daftar Sesi Chat di Kiri --}}
    <div class="lg:col-span-4 space-y-3">
      @foreach($curhats as $sesi)
        <div class="p-4 rounded-2xl bg-white border border-purple-100">
          <span class="text-xs font-extrabold text-[#5500FF]">{{ $sesi->kategori }}</span>
          <h3 class="font-bold text-slate-900 text-sm">{{ $sesi->judul }}</h3>
          <p class="text-xs text-slate-500">{{ $sesi->nama_tampil }} • {{ $sesi->mood }}</p>
        </div>
      @endforeach
    </div>

    {{-- Ruang Live Chat Real-Time di Kanan --}}
    <div class="lg:col-span-8 glass-card rounded-[32px] overflow-hidden flex flex-col h-[540px]">
      <div id="livechat-messages-box" class="flex-1 p-6 space-y-4 overflow-y-auto">
        {{-- Gelembung chat dirender di sini --}}
      </div>
      <form id="form-livechat-send" class="p-4 bg-[#F7F5FD] border-t border-purple-100 flex gap-2">
        @csrf
        <input type="text" id="input-livechat-text" required placeholder="Ketik curhatanmu di sini..." class="flex-1 px-4 py-3 rounded-full border border-purple-200 bg-white text-sm" />
        <button type="submit" class="px-6 py-3 rounded-full violet-btn-gradient text-white text-sm font-bold">
          Kirim
        </button>
      </form>
    </div>
  </div>
</section>
