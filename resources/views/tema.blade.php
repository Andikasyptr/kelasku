<script>
  const akar = document.documentElement;
  const simpan = localStorage.getItem('tema');
  akar.classList.toggle('dark', simpan ? simpan === 'gelap' : matchMedia('(prefers-color-scheme: dark)').matches);

  document.addEventListener('DOMContentLoaded', () => {
    const tombol = document.createElement('button');
    tombol.type = 'button';
    tombol.className = 'fixed right-4 bottom-20 md:bottom-4 z-30 rounded-full bg-papan px-4 py-2 text-sm font-semibold text-white shadow-lg cursor-pointer';
    const label = () => tombol.textContent = akar.classList.contains('dark') ? '☀️ Terang' : '🌙 Gelap';
    tombol.onclick = () => {
      akar.classList.toggle('dark');
      localStorage.setItem('tema', akar.classList.contains('dark') ? 'gelap' : 'terang');
      label();
    };
    label();
    document.body.append(tombol);
  });
</script>
