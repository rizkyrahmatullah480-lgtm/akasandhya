<script lang="ts">
  import { toast } from '$lib/stores/toast';
  import { Copy, Download, ExternalLink, QrCode, X } from '@lucide/svelte';

  interface Props {
    open?: boolean;
    onclose: () => void;
  }

  let { open = false, onclose }: Props = $props();

  let registrationUrl = $state('');
  let qrDataUrl = $state('');
  let generating = $state(false);

  $effect(() => {
    if (!open) return;

    registrationUrl =
      typeof window !== 'undefined' ? `${window.location.origin}/daftar-alumni` : '/daftar-alumni';

    let cancelled = false;
    generating = true;

    void (async () => {
      try {
        const QRCode = (await import('qrcode')).default;
        const dataUrl = await QRCode.toDataURL(registrationUrl, {
          width: 700,
          margin: 2,
          errorCorrectionLevel: 'H',
          color: { dark: '#221a1c', light: '#ffffff' }
        });
        if (!cancelled) qrDataUrl = dataUrl;
      } catch {
        if (!cancelled) toast.error('QR pendaftaran alumni tidak berhasil dibuat.');
      } finally {
        if (!cancelled) generating = false;
      }
    })();

    return () => {
      cancelled = true;
    };
  });

  async function copyLink() {
    try {
      await navigator.clipboard.writeText(registrationUrl);
      toast.success('Link pendaftaran alumni disalin.');
    } catch {
      toast.error('Gagal menyalin link.');
    }
  }

  function downloadQr() {
    if (!qrDataUrl) return;
    const link = document.createElement('a');
    link.href = qrDataUrl;
    link.download = 'qr-daftar-alumni.png';
    document.body.appendChild(link);
    link.click();
    link.remove();
  }
</script>

{#if open}
  <div class="fixed inset-0 z-[80] flex items-center justify-center p-4">
    <button
      type="button"
      class="absolute inset-0 bg-black/80 backdrop-blur-sm"
      onclick={onclose}
      aria-label="Tutup QR"
    ></button>

    <div class="relative w-full max-w-md rounded-3xl border border-[#d4af37]/20 bg-[#0e0d0b] p-6 shadow-2xl">
      <div class="flex items-start justify-between gap-4">
        <div>
          <p class="text-[10px] font-bold uppercase tracking-[0.35em] text-[#d4af37]">QR Publik</p>
          <h3 class="mt-1 font-playfair text-2xl text-[#fff5d6]">Daftar Alumni</h3>
          <p class="mt-1 text-xs leading-5 text-stone-500">
            Alumni scan QR ini, lalu mengisi datanya sendiri. Mereka tidak bisa melihat data tamu
            lain.
          </p>
        </div>
        <button
          type="button"
          class="rounded-lg p-2 text-stone-500 hover:bg-white/5 hover:text-stone-200"
          onclick={onclose}
          aria-label="Tutup"
        >
          <X class="h-5 w-5" />
        </button>
      </div>

      <div class="mt-5 flex justify-center">
        <div class="rounded-2xl border border-[#d4af37]/25 bg-white p-4">
          {#if qrDataUrl}
            <img src={qrDataUrl} alt="QR pendaftaran alumni" class="h-64 w-64 rounded-xl" />
          {:else}
            <div class="flex h-64 w-64 items-center justify-center rounded-xl bg-stone-100 text-xs text-stone-500">
              {generating ? 'Menyiapkan QR...' : 'QR belum tersedia'}
            </div>
          {/if}
        </div>
      </div>

      <div class="mt-5">
        <label class="mb-1.5 block text-[11px] font-medium text-stone-500" for="alumni-registration-link">
          Link pendaftaran
        </label>
        <input
          id="alumni-registration-link"
          class="w-full rounded-xl border border-white/10 bg-black/20 px-3 py-2 text-xs text-stone-400"
          readonly
          value={registrationUrl}
        />
      </div>

      <div class="mt-4 grid grid-cols-2 gap-2">
        <button
          type="button"
          class="inline-flex items-center justify-center gap-2 rounded-xl border border-white/10 px-3 py-2.5 text-xs text-stone-300 hover:bg-white/5"
          onclick={copyLink}
        >
          <Copy class="h-4 w-4" /> Salin Link
        </button>
        <a
          class="inline-flex items-center justify-center gap-2 rounded-xl border border-white/10 px-3 py-2.5 text-xs text-stone-300 hover:bg-white/5"
          href={registrationUrl}
          target="_blank"
          rel="noopener noreferrer"
        >
          <ExternalLink class="h-4 w-4" /> Buka
        </a>
        <button
          type="button"
          class="col-span-2 inline-flex items-center justify-center gap-2 rounded-xl bg-[#d4af37] px-3 py-2.5 text-xs font-semibold text-[#080808] disabled:opacity-60"
          onclick={downloadQr}
          disabled={!qrDataUrl}
        >
          <Download class="h-4 w-4" /> Unduh QR (PNG)
        </button>
      </div>

      <p class="mt-4 flex items-center justify-center gap-1.5 text-[10px] text-stone-600">
        <QrCode class="h-3 w-3" /> QR hanya berisi link form pendaftaran, bukan data pribadi.
      </p>
    </div>
  </div>
{/if}
