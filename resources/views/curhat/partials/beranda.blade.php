{{-- resources/views/curhat/partials/beranda.blade.php --}}
<section id="tab-beranda" class="view-animate space-y-7">
  <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
    <div>
      <span class="inline-flex items-center gap-2 text-xs font-bold px-3 py-1 rounded-full bg-white/90 text-[#5500FF] border border-purple-200 shadow-sm mb-2">
        Ruang Aman & Live Chat Konseling Sebaya
      </span>
      <h1 class="text-3xl sm:text-4xl font-extrabold text-slate-900">
        Good morning, <span class="text-[#5500FF]">{{ auth()->user()->name ?? 'Suzie' }}</span> 👋
      </h1>
    </div>
  </div>

  {{-- Kartu Today's Practice & Morning Activation --}}
  <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <div class="lg:col-span-7 glass-card rounded-[32px] p-6 sm:p-8 flex items-center justify-between gap-6">
      <div class="space-y-4">
        <span class="inline-block px-4 py-1.5 rounded-full text-xs font-bold text-white bg-[#A67AFF]">Today's Practice</span>
        <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900">Focus Flow & Live Curhat</h2>
        <p class="text-slate-500 text-sm">Ngobrol langsung secara real-time dengan konselor sebaya & Hermes AI.</p>
      </div>
    </div>
  </div>
</section>
