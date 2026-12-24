<div id="kotak" hidden class="fixed inset-x-0 top-0 z-40 p-3">
  <div class="card mx-auto max-w-xl !shadow-2xl">
    <p class="mb-2 font-bold">Tulis rumus</p>
    <math-field id="mf" math-virtual-keyboard-policy="manual" style="display:block;width:100%;font-size:1.5rem;padding:8px;background:#fff;color:#111"></math-field>
    <div class="mt-3 flex justify-end gap-3">
      <button type="button" id="batal" class="cursor-pointer">Batal</button>
      <button type="button" id="sisip" class="btn">Sisipkan</button>
    </div>
  </div>
</div>

<script type="module">
  import { MathfieldElement } from 'https://esm.run/mathlive@0.105.3';
  MathfieldElement.fontsDirectory = 'https://cdn.jsdelivr.net/npm/mathlive@0.105.3/fonts';
  const kotak = document.getElementById('kotak'), mf = document.getElementById('mf');
  let aktif, posisi, lama;

  const gambar = el => MathJax.startup.promise.then(() => MathJax.typesetPromise([el]));
  function chip(tex) {
    const s = document.createElement('span');
    s.contentEditable = 'false';
    s.dataset.tex = tex;
    s.className = 'mx-1 inline-block cursor-pointer rounded bg-slate-100 px-1';
    s.textContent = '$' + tex + '$';
    gambar(s);
    return s;
  }
  function baca(n) {
    if (n.nodeType === 3) return n.textContent.replace(/\u00a0/g, ' ').replace(/\$/g, '\\$');
    if (n.dataset?.tex !== undefined) return '$' + n.dataset.tex + '$';
    if (n.nodeName === 'BR') return '\n';
    let t = '';
    n.childNodes.forEach(c => {
      if (['DIV', 'P'].includes(c.nodeName) && t && !t.endsWith('\n')) t += '\n';
      t += baca(c);
    });
    return t;
  }
  function buka(editor, range, chipLama) {
    aktif = editor; posisi = range; lama = chipLama;
    mf.value = chipLama?.dataset.tex ?? '';
    kotak.hidden = false;
    setTimeout(() => { mf.focus(); window.mathVirtualKeyboard.show(); }, 50);
  }
  function tutup() { kotak.hidden = true; window.mathVirtualKeyboard.hide(); }

  document.querySelectorAll('textarea[name="teks"], textarea[name="baris"], input[name^="opsi["]').forEach(asli => {
    const bungkus = document.createElement('div'), ed = document.createElement('div'), tombol = document.createElement('button');
    bungkus.className = 'min-w-0 flex-1 sm:col-span-2';
    ed.contentEditable = 'true';
    ed.dir = 'auto';
    ed.className = 'input soal ' + (asli.tagName === 'TEXTAREA' ? 'min-h-28' : 'min-h-11');
    ed.setAttribute('aria-label', asli.placeholder || 'Kunci jawaban');
    asli.value.split(/((?<!\\)\$[^$]+(?<!\\)\$)/).forEach((p, i) =>
      ed.append(i % 2 ? chip(p.slice(1, -1)) : p.replace(/\\\$/g, '$')));
    tombol.type = 'button';
    tombol.textContent = '∑ Rumus';
    tombol.className = 'mt-1 text-sm font-semibold text-papan cursor-pointer';
    bungkus.append(ed, tombol);
    asli.after(bungkus);
    asli.hidden = true;
    asli.required = false;

    let terakhir;
    ed.onblur = () => { const s = getSelection(); if (s.rangeCount) terakhir = s.getRangeAt(0).cloneRange(); };
    tombol.onclick = () => buka(ed, terakhir);
    ed.onclick = e => { const c = e.target.closest('[data-tex]'); if (c) buka(ed, null, c); };
    ed.onpaste = e => { e.preventDefault(); document.execCommand('insertText', false, e.clipboardData.getData('text/plain')); };
    asli.form.addEventListener('submit', () => asli.value = baca(ed).trim());
  });

  document.getElementById('batal').onclick = tutup;
  document.getElementById('sisip').onclick = () => {
    if (mf.value) {
      const c = chip(mf.value);
      if (lama) lama.replaceWith(c);
      else if (posisi && aktif.contains(posisi.startContainer)) { posisi.deleteContents(); posisi.insertNode(c); c.after(' '); }
      else aktif.append(c, ' ');
    }
    tutup();
  };
  document.getElementById('pratinjau').hidden = true;
</script>
