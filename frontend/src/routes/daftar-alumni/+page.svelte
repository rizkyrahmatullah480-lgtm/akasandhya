<script lang="ts">
  import { onMount } from 'svelte';
  import { api } from '$lib/services/api';
  import {
    CheckCircle2,
    Copy,
    Download,
    GraduationCap,
    Link2,
    Loader2,
    Phone,
    QrCode,
    ShieldCheck,
    User,
    UserRound
  } from '@lucide/svelte';

  type RegistrationInfo = {
    event: {
      name: string;
      event_date: string;
      event_time: string;
      location: string;
      address?: string | null;
      description?: string | null;
    };
  };

  type RegistrationResult = {
    created: boolean;
    guest: {
      name: string;
      category: string;
      wali_angkatan?: string | null;
      santri_code?: string | null;
      unique_token: string;
    };
    event: {
      name: string;
      event_date: string;
      event_time: string;
      location: string;
      address?: string | null;
    };
    invitation: {
      invitation_url: string;
      qr_code_path?: string | null;
    };
  };

  let info = $state<RegistrationInfo | null>(null);
  let infoError = $state('');
  let loadingInfo = $state(true);

  let name = $state('');
  let angkatan = $state('');
  let phone = $state('');
  let submitting = $state(false);
  let error = $state('');
  let fieldErrors = $state<Record<string, string[]>>({});

  let result = $state<RegistrationResult | null>(null);
  let qrDataUrl = $state('');
  let generatingQr = $state(false);
  let copied = $state(false);

  const invitationUrl = $derived(result?.invitation?.invitation_url ?? '');

  onMount(async () => {
    try {
      const res = await api.getAlumniRegistrationInfo();
      info = res.data;
    } catch (err: any) {
      infoError = err.message || 'Gagal memuat informasi acara.';
    } finally {
      loadingInfo = false;
    }
  });

  $effect(() => {
    if (!invitationUrl) {
      qrDataUrl = '';
      return;
    }

    let cancelled = false;
    generatingQr = true;

    void (async () => {
      try {
        const QRCode = (await import('qrcode')).default;
        const dataUrl = await QRCode.toDataURL(invitationUrl, {
          width: 420,
          margin: 2,
          errorCorrectionLevel: 'H',
          color: { dark: '#221a1c', light: '#ffffff' }
        });
        if (!cancelled) qrDataUrl = dataUrl;
      } catch {
        if (!cancelled) qrDataUrl = '';
      } finally {
        if (!cancelled) generatingQr = false;
      }
    })();

    return () => {
      cancelled = true;
    };
  });

  function formatDate(value?: string | null) {
    if (!value) return '-';
    const date = new Date(value.slice(0, 10) + 'T00:00:00');
    if (isNaN(date.getTime())) return value;
    return date.toLocaleDateString('id-ID', {
      weekday: 'long',
      day: 'numeric',
      month: 'long',
      year: 'numeric'
    });
  }

  function resetForm() {
    name = '';
    angkatan = '';
    phone = '';
    error = '';
    fieldErrors = {};
    result = null;
    copied = false;
  }

  async function handleSubmit(event: SubmitEvent) {
    event.preventDefault();
    submitting = true;
    error = '';
    fieldErrors = {};

    try {
      const res = await api.registerAlumni({
        name: name.trim(),
        wali_angkatan: angkatan.trim() || undefined,
        whatsapp_number: phone.trim()
      });

      result = res.data;
    } catch (err: any) {
      error = err.message || 'Pendaftaran gagal. Coba lagi.';
      fieldErrors = err.errors ?? {};
    } finally {
      submitting = false;
    }
  }

  function fieldError(key: string) {
    return fieldErrors[key]?.[0];
  }

  async function copyInvitationLink() {
    if (!invitationUrl) return;

    try {
      await navigator.clipboard.writeText(invitationUrl);
      copied = true;
      setTimeout(() => (copied = false), 2000);
    } catch {
      // Fallback when clipboard access is blocked.
      const input = document.createElement('textarea');
      input.value = invitationUrl;
      document.body.appendChild(input);
      input.select();
      document.execCommand('copy');
      input.remove();
      copied = true;
      setTimeout(() => (copied = false), 2000);
    }
  }

  function downloadQr() {
    if (!qrDataUrl || !result) return;
    const link = document.createElement('a');
    link.href = qrDataUrl;
    link.download = `qr-${(result.guest.santri_code || result.guest.name)
      .toLowerCase()
      .replace(/[^a-z0-9]+/g, '-')}.png`;
    document.body.appendChild(link);
    link.click();
    link.remove();
  }
</script>

<svelte:head>
  <title>Pendaftaran Alumni — Invitaku</title>
  <meta name="robots" content="noindex, nofollow" />
  <meta name="theme-color" content="#080808" />
</svelte:head>

<div class="min-h-screen overflow-hidden bg-[#080808] text-stone-100">
  <div class="pointer-events-none fixed inset-0">
    <div class="absolute -right-32 -top-32 h-96 w-96 rounded-full bg-[#d4af37]/10 blur-3xl"></div>
    <div class="absolute -left-32 bottom-0 h-80 w-80 rounded-full bg-sky-500/5 blur-3xl"></div>
  </div>

  <main class="relative mx-auto w-full max-w-2xl px-4 py-8 sm:px-6 sm:py-12">
    <div class="inline-flex items-center gap-2 text-xs uppercase tracking-[0.25em] text-stone-600">
      <GraduationCap class="h-4 w-4 text-[#d4af37]" /> Invitaku
    </div>

    <header class="mt-6 text-center">
      <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl border border-[#d4af37]/25 bg-[#d4af37]/10 text-[#d4af37]">
        <GraduationCap class="h-8 w-8" />
      </div>
      <p class="mt-5 text-[10px] font-bold uppercase tracking-[0.4em] text-[#d4af37]">
        Pendaftaran Tamu
      </p>
      <h1 class="mt-2 font-playfair text-3xl font-light text-[#fff5d6] sm:text-4xl">
        Daftar Alumni
      </h1>
      <p class="mx-auto mt-3 max-w-lg text-sm leading-7 text-stone-500">
        Isi data Anda di bawah ini. Data hanya dipakai untuk membuat undangan dan keperluan
        check-in acara.
      </p>
    </header>

    {#if loadingInfo}
      <div class="mt-8 flex items-center justify-center gap-2 rounded-2xl border border-white/5 bg-[#0e0d0b] px-5 py-10 text-sm text-stone-500">
        <Loader2 class="h-4 w-4 animate-spin text-[#d4af37]" /> Memuat informasi acara...
      </div>
    {:else if infoError}
      <div class="mt-8 rounded-2xl border border-rose-500/25 bg-rose-950/25 px-5 py-4 text-sm text-rose-200">
        {infoError}
      </div>
    {:else}
      {#if info}
        <section class="mt-7 rounded-3xl border border-[#d4af37]/15 bg-gradient-to-br from-[#14110a] via-[#0d0d0d] to-[#080808] p-5 sm:p-6">
          <p class="text-[10px] font-semibold uppercase tracking-[0.3em] text-[#d4af37]">
            {info.event.name}
          </p>
          <div class="mt-3 grid gap-2 text-xs text-stone-400 sm:grid-cols-2">
            <p>{formatDate(info.event.event_date)}</p>
            <p>{info.event.event_time?.slice(0, 5)} WIB</p>
            <p class="sm:col-span-2">{info.event.location}</p>
          </div>
          {#if info.event.description}
            <p class="mt-3 border-t border-white/5 pt-3 text-xs leading-6 text-stone-500">
              {info.event.description}
            </p>
          {/if}
        </section>
      {/if}

      {#if result}
        <section class="mt-6 rounded-3xl border border-emerald-500/25 bg-emerald-950/20 p-5 sm:p-7">
          <div class="flex items-start gap-4">
            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-emerald-500/15 text-emerald-400">
              <CheckCircle2 class="h-6 w-6" />
            </div>
            <div class="min-w-0">
              <h2 class="font-playfair text-2xl text-emerald-100">
                {result.created ? 'Pendaftaran Berhasil' : 'Anda Sudah Terdaftar'}
              </h2>
              <p class="mt-2 text-sm leading-6 text-emerald-100/70">
                {result.created
                  ? 'Data alumni sudah tersimpan dan undangan Anda sudah dibuat.'
                  : 'Nomor WhatsApp ini sudah terdaftar. Undangan Anda tetap bisa dibuka di bawah.'}
              </p>
              <p class="mt-3 text-sm text-emerald-200">
                {result.guest.name}
                {#if result.guest.santri_code}
                  · <span class="font-mono tracking-widest">{result.guest.santri_code}</span>
                {/if}
              </p>
            </div>
          </div>

          <div class="mt-6 grid gap-5 sm:grid-cols-[auto_1fr] sm:items-center">
            <div class="mx-auto rounded-2xl border border-[#d4af37]/20 bg-[#080808] p-3">
              {#if qrDataUrl}
                <img
                  src={qrDataUrl}
                  alt="QR undangan {result.guest.name}"
                  class="h-44 w-44 rounded-xl"
                />
              {:else}
                <div class="flex h-44 w-44 items-center justify-center rounded-xl bg-white/5 text-xs text-stone-500">
                  {generatingQr ? 'Menyiapkan QR...' : 'QR belum tersedia'}
                </div>
              {/if}
            </div>

            <div class="min-w-0 space-y-3">
              <p class="text-xs leading-6 text-stone-400">
                Simpan QR ini. Tunjukkan kepada petugas saat check-in di lokasi acara.
              </p>

              <div class="flex flex-col gap-2 sm:flex-row">
                <a
                  href={invitationUrl}
                  target="_blank"
                  rel="noopener noreferrer"
                  class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#d4af37] px-4 py-2.5 text-xs font-semibold text-[#080808] hover:brightness-110"
                >
                  <Link2 class="h-4 w-4" /> Buka Undangan
                </a>
                <button
                  type="button"
                  class="inline-flex items-center justify-center gap-2 rounded-xl border border-white/10 px-4 py-2.5 text-xs text-stone-300 hover:bg-white/5"
                  onclick={copyInvitationLink}
                >
                  <Copy class="h-4 w-4" /> {copied ? 'Tersalin' : 'Salin Link'}
                </button>
              </div>

              <button
                type="button"
                class="inline-flex items-center justify-center gap-2 rounded-xl border border-white/10 px-4 py-2.5 text-xs text-stone-300 hover:bg-white/5 disabled:opacity-50"
                onclick={downloadQr}
                disabled={!qrDataUrl}
              >
                <Download class="h-4 w-4" /> Unduh QR
              </button>
            </div>
          </div>

          <button
            type="button"
            class="mt-6 inline-flex items-center gap-2 text-xs font-medium text-emerald-300 hover:text-emerald-200"
            onclick={resetForm}
          >
            <UserRound class="h-4 w-4" /> Daftarkan alumni lain
          </button>
        </section>
      {:else}
        <form
          class="mt-6 space-y-5 rounded-3xl border border-white/5 bg-[#0e0d0b] p-5 sm:p-7"
          onsubmit={handleSubmit}
        >
          {#if error}
            <div class="rounded-2xl border border-rose-500/25 bg-rose-950/30 px-4 py-3 text-sm text-rose-200">
              {error}
              {#if Object.keys(fieldErrors).length}
                <ul class="mt-2 list-inside list-disc space-y-0.5 text-xs text-rose-300/80">
                  {#each Object.values(fieldErrors).flat() as message}
                    <li>{message}</li>
                  {/each}
                </ul>
              {/if}
            </div>
          {/if}

          <div class="flex items-center gap-3 rounded-2xl border border-sky-400/20 bg-sky-400/5 px-4 py-3">
            <UserRound class="h-5 w-5 text-sky-300" />
            <div>
              <p class="text-sm font-semibold text-sky-100">Tipe tamu: Alumni</p>
              <p class="text-[11px] text-sky-200/50">Form ini khusus pendaftaran alumni.</p>
            </div>
          </div>

          <div>
            <label class="mb-1.5 block text-sm font-medium text-stone-300" for="alumni-name">
              Nama Alumni <span class="text-rose-400">*</span>
            </label>
            <div class="relative">
              <User class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-stone-600" />
              <input
                id="alumni-name"
                class="w-full rounded-xl border border-white/10 bg-black/20 py-3 pl-10 pr-3.5 text-sm text-stone-100 placeholder:text-stone-600 outline-none transition focus:border-[#d4af37]/60 focus:ring-2 focus:ring-[#d4af37]/10"
                placeholder="Contoh: Fikri Maulana"
                bind:value={name}
                required
                autocomplete="name"
              />
            </div>
            {#if fieldError('name')}<p class="mt-1 text-xs text-rose-400">{fieldError('name')}</p>{/if}
          </div>

          <div>
            <label class="mb-1.5 block text-sm font-medium text-stone-300" for="alumni-angkatan">
              Angkatan <span class="text-stone-600">(opsional)</span>
            </label>
            <input
              id="alumni-angkatan"
              class="w-full rounded-xl border border-white/10 bg-black/20 px-3.5 py-3 text-sm text-stone-100 placeholder:text-stone-600 outline-none transition focus:border-[#d4af37]/60 focus:ring-2 focus:ring-[#d4af37]/10"
              placeholder="Contoh: Angkatan 2024"
              bind:value={angkatan}
              autocomplete="off"
            />
            {#if fieldError('wali_angkatan')}<p class="mt-1 text-xs text-rose-400">{fieldError('wali_angkatan')}</p>{/if}
          </div>

          <div>
            <label class="mb-1.5 block text-sm font-medium text-stone-300" for="alumni-phone">
              Nomor HP / WhatsApp <span class="text-rose-400">*</span>
            </label>
            <div class="relative">
              <Phone class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-stone-600" />
              <input
                id="alumni-phone"
                class="w-full rounded-xl border border-white/10 bg-black/20 py-3 pl-10 pr-3.5 text-sm text-stone-100 placeholder:text-stone-600 outline-none transition focus:border-[#d4af37]/60 focus:ring-2 focus:ring-[#d4af37]/10"
                placeholder="Contoh: 081234567890"
                bind:value={phone}
                required
                inputmode="tel"
                autocomplete="tel"
              />
            </div>
            {#if fieldError('whatsapp_number')}<p class="mt-1 text-xs text-rose-400">{fieldError('whatsapp_number')}</p>{/if}
          </div>

          <button
            type="submit"
            class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-[#d4af37] px-5 py-3 text-sm font-semibold text-[#080808] transition hover:brightness-110 disabled:opacity-60"
            disabled={submitting}
          >
            {#if submitting}
              <Loader2 class="h-4 w-4 animate-spin" /> Menyimpan data...
            {:else}
              <QrCode class="h-4 w-4" /> Daftar &amp; Buat Undangan
            {/if}
          </button>

          <p class="flex items-start gap-2 text-[11px] leading-5 text-stone-600">
            <ShieldCheck class="mt-0.5 h-3.5 w-3.5 shrink-0" />
            Halaman ini hanya untuk mengirim data pendaftaran. Daftar tamu dan data acara lainnya
            tidak dapat diakses dari halaman publik ini.
          </p>
        </form>
      {/if}
    {/if}
  </main>
</div>
