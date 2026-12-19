// ============================================================
// script.js - interaksi StyleKu (Bootstrap 5.3, desktop), JavaScript biasa
// ============================================================
document.addEventListener("DOMContentLoaded", function () {
  var wadahToast = document.getElementById("toastWrap");
  var warnaToast = { success: "text-bg-success", danger: "text-bg-danger", warning: "text-bg-warning", info: "text-bg-dark" };
  var ikonToast  = { success: "bi-check-circle-fill", danger: "bi-x-circle-fill", warning: "bi-exclamation-circle-fill", info: "bi-info-circle-fill" };

  function tampilToast(tipe, pesan) {
    if (!wadahToast || !pesan) return;
    var el = document.createElement("div");
    el.className = "toast align-items-center border-0 " + (warnaToast[tipe] || warnaToast.info);
    el.setAttribute("role", "status");
    el.innerHTML = '<div class="d-flex"><div class="toast-body d-flex gap-2"><i class="bi ' + (ikonToast[tipe] || ikonToast.info) +
      '"></i><span></span></div><button type="button" class="btn-close me-2 m-auto" data-bs-dismiss="toast" aria-label="Tutup"></button></div>';
    el.querySelector("span").textContent = pesan;
    wadahToast.appendChild(el);
    el.addEventListener("hidden.bs.toast", function () { el.remove(); });
    new bootstrap.Toast(el, { delay: 4500 }).show();
  }

  // Pesan flash dari PHP (alert Bootstrap) -> toast mengambang
  function bacaFlash(doc) {
    var a = doc.querySelector(".alert-flash");
    if (!a) return null;
    var tipe = (a.className.match(/alert-(success|danger|warning|info)/) || [0, "info"])[1];
    return { tipe: tipe, pesan: a.textContent.replace(/\s+/g, " ").trim() };
  }
  var flashAwal = bacaFlash(document);
  if (flashAwal) { document.querySelector(".alert-flash").remove(); tampilToast(flashAwal.tipe, flashAwal.pesan); }

  function setBadge(jumlah) {
    document.querySelectorAll("[data-cart-count]").forEach(function (b) {
      b.textContent = jumlah;
      b.classList.toggle("d-none", !(parseInt(jumlah, 10) > 0));
      b.classList.remove("pop"); void b.offsetWidth; b.classList.add("pop");
    });
  }

  // ---------- Tambah ke keranjang tanpa reload (kartu & modal detail) ----------
  document.addEventListener("submit", function (ev) {
    var f = ev.target;
    if (!f.classList || !f.classList.contains("form-tambah")) return;
    ev.preventDefault();
    var tombol = f.querySelector(".btn-tambah"), teksAwal = tombol.innerHTML;
    tombol.disabled = true;
    tombol.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Menambahkan';
    fetch(f.action, { method: "POST", body: new FormData(f), credentials: "same-origin" })
      .then(function (r) { if (!r.ok) throw new Error("gagal"); return r.text(); })
      .then(function (html) {
        var doc = new DOMParser().parseFromString(html, "text/html");
        var badge = doc.querySelector("[data-cart-count]"), menu = doc.getElementById("miniCartMenu"), msg = bacaFlash(doc);
        if (badge) setBadge(badge.textContent.trim());
        if (menu) document.getElementById("miniCartMenu").innerHTML = menu.innerHTML;
        if (msg) tampilToast(msg.tipe, msg.pesan);
        if (msg && msg.tipe === "success") {
          tombol.innerHTML = '<i class="bi bi-check2 me-1"></i>Ditambahkan';
          setTimeout(function () { tombol.innerHTML = teksAwal; tombol.disabled = false; }, 1400);
          var md = f.closest(".modal"); if (md) bootstrap.Modal.getInstance(md).hide();
        } else { tombol.innerHTML = teksAwal; tombol.disabled = false; }
      })
      .catch(function () { f.submit(); });
  });

  // ---------- Modal detail produk (quick view) ----------
  var modalDetail = document.getElementById("modalDetail");
  document.addEventListener("click", function (ev) {
    var pemicu = ev.target.closest("[data-detail]");
    if (!pemicu || !modalDetail) return;
    var kartu = pemicu.closest(".produk-card"), d = kartu.dataset;
    document.getElementById("fotoDetail").src = d.foto;
    document.getElementById("katDetail").textContent = d.kat;
    document.getElementById("namaDetail").textContent = d.nama;
    document.getElementById("hargaDetail").textContent = d.harga;
    document.getElementById("stokDetail").textContent = d.stok > 0 ? "Stok tersisa " + d.stok + " pcs" : "Stok habis";
    document.getElementById("idDetail").value = d.id;
    document.getElementById("kembaliDetail").value = location.pathname.split("/").pop() + location.search;
    var wadah = document.getElementById("ukuranDetail"); wadah.innerHTML = "";
    d.ukuran.split(",").forEach(function (u, i) {
      u = u.trim();
      wadah.insertAdjacentHTML("beforeend", '<input type="radio" class="btn-check" name="ukuran" id="uk' + i + '" value="' + u + '"' + (i === 0 ? " checked" : "") +
        '><label class="chip" for="uk' + i + '">' + u + "</label>");
    });
    modalDetail.querySelector(".btn-tambah").disabled = d.stok <= 0;
    bootstrap.Modal.getOrCreateInstance(modalDetail).show();
  });

  // ---------- Filter & kategori tanpa reload penuh ----------
  var lastSearch = location.search;   // dipakai untuk membedakan back/forward filter dari klik link #anchor
  function muatKatalog(url, dorong) {
    var area = document.getElementById("areaKatalog");
    area.classList.add("memuat");
    fetch(url, { credentials: "same-origin" }).then(function (r) { return r.text(); }).then(function (html) {
      var baru = new DOMParser().parseFromString(html, "text/html").getElementById("areaKatalog");
      if (!baru) { location.href = url; return; }
      area.innerHTML = baru.innerHTML; area.classList.remove("memuat");
      if (dorong !== false) { history.pushState(null, "", url); lastSearch = location.search; }
      siapkanFoto();
    }).catch(function () { location.href = url; });
  }
  function urlDariForm() {
    var f = document.getElementById("formFilter");
    return "index.php?" + new URLSearchParams(new FormData(f)).toString();
  }
  document.addEventListener("change", function (ev) {
    if (ev.target.matches("[data-auto], [data-urut]") && document.getElementById("areaKatalog")) muatKatalog(urlDariForm());
  });
  document.addEventListener("submit", function (ev) {
    if (ev.target.id === "formFilter" && document.getElementById("areaKatalog")) { ev.preventDefault(); muatKatalog(urlDariForm()); }
  });
  document.addEventListener("click", function (ev) {
    var a = ev.target.closest("#areaKatalog a[data-ajax]");
    if (a) { ev.preventDefault(); muatKatalog(a.href); }
  });
  window.addEventListener("popstate", function () {
    // reload hanya bila filter (query) berubah; klik link #cara-pesan / #katalog tidak ikut memuat ulang
    if (document.getElementById("areaKatalog") && location.search !== lastSearch) location.reload();
  });

  // ---------- Modal konfirmasi ----------
  var modal = document.getElementById("modalKonfirm"), formTertunda = null;
  document.querySelectorAll("form[data-konfirm]").forEach(function (f) {
    f.addEventListener("submit", function (ev) {
      ev.preventDefault(); formTertunda = f;
      document.getElementById("isiKonfirm").textContent = f.dataset.konfirm;
      bootstrap.Modal.getOrCreateInstance(modal).show();
    });
  });
  document.getElementById("tombolLanjut").addEventListener("click", function () { if (formTertunda) formTertunda.submit(); });

  // ---------- Stepper jumlah di keranjang ----------
  document.querySelectorAll(".stepper").forEach(function (s) {
    var input = s.querySelector("input");
    s.querySelectorAll("[data-qty]").forEach(function (b) {
      b.addEventListener("click", function () {
        var baru = (parseInt(input.value, 10) || 1) + parseInt(b.dataset.qty, 10);
        input.value = Math.max(1, Math.min(baru, parseInt(input.max, 10) || 99));
        input.form.submit();
      });
    });
    input.addEventListener("change", function () { input.form.submit(); });
  });

  // ---------- Foto produk: hentikan efek loading ----------
  function siapkanFoto() {
    document.querySelectorAll(".foto-wrap img").forEach(function (img) {
      var wrap = img.closest(".foto-wrap");
      function siap() { wrap.classList.add("siap"); }
      if (img.complete && img.naturalWidth > 0) siap();
      else { img.addEventListener("load", siap); img.addEventListener("error", siap); }
    });
  }
  siapkanFoto();

  // ---------- Metode pembayaran ----------
  var radios = document.querySelectorAll('input[name="metode"]'), infoBox = document.getElementById("infoBayar");
  function tampilMetode() {
    var terpilih = null;
    radios.forEach(function (r) { r.closest(".opsi-bayar").classList.toggle("aktif", r.checked); if (r.checked) terpilih = r; });
    if (infoBox) { infoBox.classList.remove("text-danger"); infoBox.textContent = terpilih ? terpilih.dataset.ket : "Pilih salah satu metode pembayaran."; }
  }
  radios.forEach(function (r) { r.addEventListener("change", tampilMetode); });
  tampilMetode();

  // ---------- Validasi form checkout ----------
  var formCheckout = document.getElementById("formCheckout");
  if (formCheckout) {
    var kolom = document.querySelectorAll('[form="formCheckout"]:not([type=radio])');
    function tandai(el) { el.classList.toggle("is-invalid", !el.checkValidity()); }
    kolom.forEach(function (el) { el.addEventListener("input", function () { if (el.classList.contains("is-invalid")) tandai(el); }); });
    formCheckout.addEventListener("submit", function (ev) {
      if (!formCheckout.checkValidity()) {
        ev.preventDefault(); kolom.forEach(tandai);
        var pertama = document.querySelector('[form="formCheckout"]:invalid');
        if (pertama && pertama.name === "metode" && infoBox) { infoBox.classList.add("text-danger"); infoBox.textContent = "Pilih metode pembayaran dulu."; }
        if (pertama) pertama.focus();
        tampilToast("warning", "Lengkapi data yang ditandai merah, lalu coba lagi.");
      }
    });
  }
});
